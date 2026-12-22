<?php

namespace Modules\Member\Http\Controllers;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Core\Services\AuditLogService;
use Modules\Core\Support\Csv;
use Modules\Core\Support\LocalTime;
use Modules\Core\Support\Money;
use Modules\Expense\Models\Expense;
use Modules\Member\Http\Requests\PersonRequest;
use Modules\Member\Models\Person;
use Modules\Member\Services\PeopleDirectory;
use Modules\Member\Services\PersonLedger;
use Modules\Member\Services\PersonStatement;
use Modules\Settlement\Models\Settlement;

class PeopleController extends Controller
{
    private const FILTERS = ['owes' => 'Owe', 'gets' => 'Get back', 'settled' => 'Settled', 'guests' => 'No account'];

    private const SORTS = ['balance' => 'Largest balance', 'name' => 'Name', 'trips' => 'Most trips'];

    public function __construct(private PersonLedger $ledger) {}

    public function index(Request $request)
    {
        $list = $this->list($request);
        $mine = Person::lookedAfterBy($request->user())->pluck('id');

        return view('member::people', [
            ...$list,
            'person' => null,
            'incomplete' => $list['rows']->filter(fn ($row) => $row->person->missing_details && $mine->contains($row->person->id))->take(6),
        ]);
    }

    /** Everything about one person on the trips the user can open, as PDF or spreadsheet. */
    public function export(Request $request, Person $person, PersonStatement $statements)
    {
        $this->authorize('view', $person);

        $user = $request->user();
        $statement = $statements->forPerson($person, $user);
        $file = Csv::filename($person->name, 'Person').'_TripLedger';

        if ($request->query('format') === 'csv') {
            return Csv::download($file.'.csv', $statements->rows($statement->trips));
        }

        $isMe = $person->user_id === $user->id;
        $details = $user->can('viewDetails', $person) ? array_filter([
            'Phone' => $person->phone,
            'Email' => $person->email,
            'UPI ID' => $person->upi_id,
            'City' => $person->city,
            'Food' => $person->food_label,
            'Emergency contact' => $person->emergency_contact,
        ]) : [];
        $count = $statement->trips->count();

        return Pdf::loadView('member::statement-pdf', [
            'name' => $person->name,
            'title' => "{$person->name} – all trips",
            'subtitle' => ($isMe ? 'Your trips' : 'Trips together').' · '.$count.' '.Str::plural('trip', $count),
            'trips' => $statement->trips,
            'totals' => $statement->totals,
            'agrees' => $statement->agrees,
            'details' => $details,
            'due' => $statement->due,
            'generatedAt' => LocalTime::now(),
        ])->setPaper('a4', 'portrait')->setOption('isFontSubsettingEnabled', true)->download($file.'.pdf');
    }

    public function show(Request $request, Person $person)
    {
        $this->authorize('view', $person);

        $account = $this->ledger->of($person, $request->user());
        $memberIds = $account->trips->pluck('member.id');

        // What they paid for or share in, with their own part of each expense
        $expenses = Expense::countable()
            ->whereIn('trip_id', $account->trips->pluck('trip.id'))
            ->where(fn ($q) => $q
                ->whereIn('paid_by_member_id', $memberIds)
                ->orWhereHas('splits', fn ($s) => $s->whereIn('trip_member_id', $memberIds)->where('is_excluded', false)))
            ->with(['trip', 'category', 'paidByMember.user', 'splits' => fn ($s) => $s->whereIn('trip_member_id', $memberIds)])
            ->latest('expense_date')->latest('id')
            ->take(8)->get();

        $canMerge = $request->user()->can('merge', $person);

        // Trips with money still open that nobody has worked out payments for
        $planned = Settlement::whereIn('trip_id', $account->trips->pluck('trip.id'))->distinct()->pluck('trip_id');
        $unplanned = $account->trips->filter(fn ($row) => $row->net != 0 && ! $planned->contains($row->trip->id))->pluck('trip')->values();

        return view('member::people', [
            ...$this->list($request),
            'person' => $person->load('creator'),
            'account' => $account,
            'expenses' => $expenses,
            'memberIds' => $memberIds,
            'unplanned' => $unplanned,
            'isMe' => $person->user_id === $request->user()->id,
            'canSeeDetails' => $request->user()->can('viewDetails', $person),
            'canEdit' => $request->user()->can('update', $person),
            'canDelete' => $request->user()->can('delete', $person),
            'mergeTargets' => $canMerge
                ? Person::visibleTo($request->user())->others($request->user())->whereKeyNot($person->id)->orderBy('name')->get()
                : collect(),
        ]);
    }

    public function store(PersonRequest $request)
    {
        $person = Person::create([...$request->validated(), 'created_by' => $request->user()->id]);

        return redirect()->route('people.show', $person)->with('success', "{$person->name} added.");
    }

    public function update(PersonRequest $request, Person $person)
    {
        $person->update($request->validated());

        return redirect()->route('people.show', $person)->with('success', "{$person->name} updated.");
    }

    public function destroy(Person $person)
    {
        $this->authorize('delete', $person);

        $person->delete();

        return redirect()->route('people.index')->with('success', "{$person->name} removed from your people.");
    }

    public function merge(Request $request, Person $person, PeopleDirectory $directory)
    {
        $this->authorize('merge', $person);

        $validated = $request->validateWithBag('merge', ['into' => ['required', 'integer']], ['into.required' => 'Choose who this is.']);
        $into = Person::visibleTo($request->user())->others($request->user())->findOrFail($validated['into']);

        try {
            $directory->merge($person, $into);
        } catch (DomainException $e) {
            return back()->withErrors(['into' => $e->getMessage()], 'merge');
        }

        return redirect()->route('people.show', $into)->with('success', "{$person->name} and {$into->name} are now one person.");
    }

    /**
     * Close everything between the user and one person in a single step. Debts in
     * both directions are offset, so only the difference changes hands.
     */
    public function settle(Request $request, Person $person, AuditLogService $auditLog)
    {
        $this->authorize('view', $person);

        $validated = $request->validateWithBag('settle', [
            'expected' => ['required', 'integer'],
            'payment_method' => ['required', Rule::in(array_keys(Settlement::METHODS))],
            'payment_note' => ['nullable', 'string', 'max:200'],
        ], [], ['payment_method' => 'method', 'payment_note' => 'note']);

        $user = $request->user();

        $outcome = DB::transaction(function () use ($user, $person, $validated, $auditLog) {
            $ids = $this->ledger->of($person, $user)->due->pluck('id');
            $rows = Settlement::whereIn('id', $ids)->where('status', '!=', 'paid')->lockForUpdate()
                ->with(['trip', 'payer.user', 'payer.person', 'receiver.user'])->get();

            $owedToUser = $rows->filter(fn (Settlement $s) => $s->payer->person_id === $person->id);
            $net = $owedToUser->sum(fn ($s) => Money::toMinor($s->remaining_amount))
                - $rows->diff($owedToUser)->sum(fn ($s) => Money::toMinor($s->remaining_amount));

            // Somebody added an expense or paid since the dialog was opened
            if ($rows->isEmpty() || $net !== (int) $validated['expected']) {
                return null;
            }

            foreach ($rows as $row) {
                $this->authorize('pay', $row);
                $amount = $row->remaining_amount;

                $row->update([
                    'paid_amount' => $row->amount,
                    'status' => 'paid',
                    'payment_method' => $validated['payment_method'],
                    'payment_note' => ($validated['payment_note'] ?? null) ?: ($rows->count() > 1 ? 'Settled together' : null),
                    'settled_at' => now(),
                ]);

                $auditLog->log($row->trip_id, $user->id, 'payment_recorded', null, [
                    'payer' => $row->payer->display_name,
                    'receiver' => $row->receiver->display_name,
                    'amount' => Money::toDecimal(Money::toMinor($amount)),
                ]);
            }

            return $rows->count();
        });

        $back = redirect()->route('people.show', $person);

        return $outcome
            ? $back->with('success', "You and {$person->name} are settled.".($outcome > 1 ? " {$outcome} payments were recorded." : ''))
            : $back->with('error', 'The amounts changed in the meantime. Check them and try again.');
    }

    private function list(Request $request): array
    {
        $everyone = $this->ledger->everyone($request->user());

        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $filter = is_string($request->query('show')) && array_key_exists($request->query('show'), self::FILTERS) ? $request->query('show') : null;
        $sort = is_string($request->query('sort')) && array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'balance';

        $rows = $everyone
            ->when($search !== '', fn (Collection $c) => $c->filter(fn ($row) => Str::contains(Str::lower($row->person->name.' '.$row->person->city), Str::lower($search))))
            ->when($filter, fn (Collection $c) => $c->filter(fn ($row) => match ($filter) {
                'owes' => $row->net < 0,
                'gets' => $row->net > 0,
                'settled' => $row->net == 0,
                'guests' => ! $row->person->hasAccount(),
            }));

        $rows = match ($sort) {
            'name' => $rows->sortBy(fn ($row) => Str::lower($row->person->name)),
            'trips' => $rows->sortByDesc('trips'),
            'balance' => $rows->sortByDesc(fn ($row) => abs($row->net)),
        };

        return [
            'rows' => $rows->values(),
            'counts' => [
                '' => $everyone->count(),
                'owes' => $everyone->where('net', '<', 0)->count(),
                'gets' => $everyone->where('net', '>', 0)->count(),
                'settled' => $everyone->where('net', 0.0)->count(),
                'guests' => $everyone->filter(fn ($row) => ! $row->person->hasAccount())->count(),
            ],
            'owedToYou' => (float) $everyone->sum(fn ($row) => max(0, $row->between)),
            'youOwe' => (float) $everyone->sum(fn ($row) => max(0, -$row->between)),
            'filters' => self::FILTERS,
            'sorts' => self::SORTS,
            ...compact('search', 'filter', 'sort'),
        ];
    }
}
