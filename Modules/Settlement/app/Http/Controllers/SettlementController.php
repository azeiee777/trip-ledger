<?php

namespace Modules\Settlement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Core\Mail\PaymentReminderMail;
use Modules\Core\Services\AuditLogService;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\Money;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

class SettlementController extends Controller
{
    public function __construct(
        private SettlementEngine $engine,
        private AuditLogService $auditLog,
    ) {}

    /** Everything the user still has to pay or collect, across all trips. */
    public function overview(Request $request)
    {
        $user = $request->user();

        $memberships = TripMember::where('user_id', $user->id)
            ->where('invite_status', 'accepted')
            ->whereHas('trip')
            ->with('trip')
            ->get();

        $positions = $this->engine->positions($memberships->pluck('id'));

        $balances = $memberships
            ->map(fn (TripMember $m) => (object) ['trip' => $m->trip, 'net' => Money::fromMinor($positions[$m->id]['net'])])
            ->filter(fn ($row) => $row->net != 0.0)
            ->sortBy('net')
            ->values();

        $mine = Settlement::query()
            ->whereIn('trip_id', $memberships->pluck('trip_id'))
            ->where(fn ($q) => $q
                ->whereIn('payer_member_id', $memberships->pluck('id'))
                ->orWhereIn('receiver_member_id', $memberships->pluck('id')))
            ->with(['trip', 'payer.user', 'payer.person', 'receiver.user'])
            ->orderByDesc('settled_at')
            ->orderByDesc('id')
            ->get();

        $open = $mine->where('status', '!=', 'paid');
        $planned = $open->pluck('trip_id')->unique();

        return view('settlement::index', [
            'balances' => $balances,
            'youOwe' => Money::fromMinor($balances->sum(fn ($b) => max(0, -Money::toMinor($b->net)))),
            'owedToYou' => Money::fromMinor($balances->sum(fn ($b) => max(0, Money::toMinor($b->net)))),
            'toPay' => $open->whereIn('payer_member_id', $memberships->pluck('id'))->values(),
            'toCollect' => $open->whereIn('receiver_member_id', $memberships->pluck('id'))->values(),
            'unplanned' => $balances->reject(fn ($b) => $planned->contains($b->trip->id))->values(),
            'history' => $mine->where('status', 'paid')->values(),
            'outdated' => $memberships->whereIn('trip_id', $this->engine->outdatedPlans($memberships->pluck('trip_id')))->pluck('trip')->values(),
        ]);
    }

    /** Old address of a trip's settlements; they live on the trip page. */
    public function index(Trip $trip)
    {
        $this->authorize('view', $trip);

        return redirect()->route('trips.show', ['trip' => $trip, 'tab' => 'settlement']);
    }

    public function calculate(Request $request, Trip $trip)
    {
        $this->authorize('update', $trip);

        $this->engine->generateSettlements($trip);
        $this->auditLog->log($trip->id, $request->user()->id, 'settlements_calculated');

        return redirect()->route('trips.show', ['trip' => $trip, 'tab' => 'settlement'])
            ->with('success', 'The settlement plan is up to date.');
    }

    /** Emails the payer what they owe, at most once a day per payment. */
    public function remind(Request $request, Settlement $settlement)
    {
        $this->authorize('remind', $settlement);
        $settlement->load(['trip', 'payer.user', 'payer.person', 'receiver.user']);
        $back = redirect()->route('trips.show', ['trip' => $settlement->trip_id, 'tab' => 'settlement']);
        $email = $settlement->payerEmail();

        if (! $email) {
            return $back->with('error', "There is no email address for {$settlement->payer->display_name}. Add one on the People tab, or send them the trip link.");
        }

        if ($hours = $settlement->remindableIn()) {
            return $back->with('error', "{$settlement->payer->display_name} was reminded recently. You can remind them again in {$hours} ".Str::plural('hour', $hours).'.');
        }

        Mail::to($email)->send(new PaymentReminderMail(
            $settlement,
            $request->user()->name,
            route('trips.show', ['trip' => $settlement->trip_id, 'tab' => 'settlement']),
        ));

        $settlement->forceFill(['reminded_at' => now()])->save();
        $this->auditLog->log($settlement->trip_id, $request->user()->id, 'payment_reminded', null, [
            'settlement_id' => $settlement->id,
            'payer' => $settlement->payer->display_name,
            'receiver' => $settlement->receiver->display_name,
            'amount' => $settlement->remaining_amount,
        ]);

        return $back->with('success', "Reminder sent to {$settlement->payer->display_name}.");
    }

    public function markPaid(Request $request, Settlement $settlement)
    {
        $this->authorize('pay', $settlement);

        $bag = "settlement{$settlement->id}";

        $validated = $request->validateWithBag($bag, [
            'paid_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'payment_method' => ['required', Rule::in(array_keys(Settlement::METHODS))],
            'payment_note' => ['nullable', 'string', 'max:255'],
        ], ['paid_amount.decimal' => 'Use at most two decimal places.'], ['paid_amount' => 'amount', 'payment_note' => 'note']);

        $settlement = DB::transaction(function () use ($settlement, $validated, $bag) {
            // Locked re-read so two simultaneous payments cannot overwrite each other
            $row = Settlement::whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            $remaining = Money::toMinor($row->amount) - Money::toMinor($row->paid_amount);
            $payment = Money::toMinor($validated['paid_amount']);

            if ($payment > $remaining) {
                throw ValidationException::withMessages([
                    'paid_amount' => $remaining > 0
                        ? 'Only '.Money::format(Money::fromMinor($remaining)).' is left to pay.'
                        : 'This settlement is already paid in full.',
                ])->errorBag($bag);
            }

            $status = $payment === $remaining ? 'paid' : 'partial';

            $row->update([
                'paid_amount' => Money::toDecimal(Money::toMinor($row->paid_amount) + $payment),
                'status' => $status,
                'payment_method' => $validated['payment_method'],
                'payment_note' => $validated['payment_note'] ?? null,
                'settled_at' => $status === 'paid' ? now() : $row->settled_at,
            ]);

            return $row;
        });

        $this->logPayment($request, $settlement, 'payment_recorded', $validated['paid_amount']);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'status' => $settlement->status, 'settlement' => $settlement->fresh()]);
        }

        return back(fallback: route('trips.show', ['trip' => $settlement->trip_id, 'tab' => 'settlement']))
            ->with('success', $settlement->status === 'paid' ? 'Payment recorded. This one is settled.' : 'Part payment recorded.');
    }

    /** Undo the payments recorded on a settlement, for example after a typo. */
    public function reopen(Request $request, Settlement $settlement)
    {
        $this->authorize('reopen', $settlement);

        $reversed = $settlement->paid_amount;

        if (Money::toMinor($reversed) === 0) {
            return back()->with('error', 'There is no payment to reverse.');
        }

        DB::transaction(function () use ($settlement) {
            Settlement::whereKey($settlement->id)->lockForUpdate()->first();

            $settlement->update([
                'paid_amount' => 0,
                'status' => 'pending',
                'payment_method' => null,
                'payment_note' => null,
                'settled_at' => null,
            ]);

            // The debt is open again, so re-price the whole plan
            $this->engine->generateSettlements($settlement->trip);
        });

        $this->logPayment($request, $settlement, 'payment_reversed', $reversed);

        return redirect()->route('trips.show', ['trip' => $settlement->trip, 'tab' => 'settlement'])
            ->with('success', 'Payment reversed. The amount is due again.');
    }

    private function logPayment(Request $request, Settlement $settlement, string $action, int|float|string $amount): void
    {
        $this->auditLog->log($settlement->trip_id, $request->user()->id, $action, null, [
            'payer' => $settlement->payer->display_name,
            'receiver' => $settlement->receiver->display_name,
            'amount' => Money::toDecimal(Money::toMinor($amount)),
        ]);
    }
}
