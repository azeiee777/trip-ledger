<?php

namespace Modules\Expense\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Mail\ExpensePendingApprovalMail;
use Modules\Core\Models\Category;
use Modules\Core\Services\AuditLogService;
use Modules\Core\Services\ExpenseSplitService;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\Csv;
use Modules\Expense\Http\Requests\ExpenseRequest;
use Modules\Expense\Models\Expense;
use Modules\Expense\Support\ExpenseFilters;
use Modules\Expense\Support\Receipts;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

class ExpenseController extends Controller
{
    public function __construct(
        private ExpenseSplitService $splitService,
        private SettlementEngine $engine,
        private AuditLogService $auditLog,
        private Receipts $receipts,
    ) {}

    /** Every expense across the user's trips. */
    public function index(Request $request)
    {
        $user = $request->user();
        $filters = new ExpenseFilters($request);

        $matching = fn () => $filters->apply(Expense::visibleTo($user), $user);

        $expenses = $filters->order($matching())
            ->with(['trip', 'category', 'paidByMember.user', 'splits.member.user', 'carGroup', 'createdBy', 'comments.user'])
            ->paginate(config('ledger.per_page'))
            ->withQueryString();

        return view('expense::index', [
            'expenses' => $expenses,
            'filters' => $filters,
            'matchingTotal' => $matching()->countable()->sum('amount'),
            'trips' => Trip::visibleTo($user)->orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    /** CSV of the current view: same filters, same order, no pagination. */
    public function export(Request $request)
    {
        $user = $request->user();
        $filters = new ExpenseFilters($request);

        $expenses = $filters->order($filters->apply(Expense::visibleTo($user), $user))
            ->with(['trip', 'category', 'paidByMember.user', 'splits.member.user']);

        return Csv::download('tripledger-expenses-'.now()->format('Y-m-d').'.csv', (function () use ($expenses) {
            yield ['Date', 'Trip', 'Expense', 'Category', 'Paid by', 'Amount (INR)', 'Split', 'Split between', 'Status', 'Note', 'Paid in', 'Rate (INR)'];

            foreach ($expenses->lazy(200) as $expense) {
                yield [
                    $expense->expense_date->format('Y-m-d'),
                    $expense->trip->name,
                    $expense->title,
                    $expense->category?->name,
                    $expense->paidByMember?->display_name,
                    $expense->amount,
                    $expense->split_label,
                    $expense->splits->where('is_excluded', false)->map(fn ($s) => $s->member?->display_name.' '.$s->share_amount)->implode('; '),
                    Expense::STATUSES[$expense->approval_status]['label'] ?? $expense->approval_status,
                    $expense->note,
                    $expense->currency ? $expense->currency.' '.$expense->original_amount : null,
                    $expense->exchange_rate ? (float) $expense->exchange_rate : null,
                ];
            }
        })());
    }

    public function store(ExpenseRequest $request, Trip $trip)
    {
        $toExpenses = redirect()->route('trips.show', ['trip' => $trip, 'tab' => 'expenses']);

        // The form carries a one-time key, so a double click or a resent request
        // cannot record the same expense twice.
        $key = $this->submissionKey($request);

        if ($key && ! Cache::add($key, true, now()->addHour())) {
            return $toExpenses->with('success', 'That expense was already saved.');
        }

        $isAdmin = $trip->isManagedBy($request->user());

        // Approval decides whether an expense counts towards the group ledger.
        // Personal expenses never do, so there is nothing to approve.
        $approved = $isAdmin || $request->input('split_type') === 'personal';

        try {
            $expense = $this->splitService->createWithSplits($trip, [
                ...$request->expenseData(),
                'receipt_image' => $request->hasFile('receipt') ? $this->receipts->store($request->file('receipt'), $trip) : null,
                'trip_id' => $trip->id,
                'created_by' => $request->user()->id,
                'approval_status' => $approved ? 'approved' : 'pending_approval',
                'approved_by' => $isAdmin ? $request->user()->id : null,
                'approved_at' => $approved ? now() : null,
            ], $request->splits(), $request->carGroup());
        } catch (\Throwable $e) {
            if ($key) {
                Cache::forget($key); // nothing was saved, so let them try again
            }

            throw $e;
        }

        $this->engine->syncPlan($trip);
        $this->auditLog->log($trip->id, $request->user()->id, 'expense_created', null, $expense->attributesToArray());

        if (! $approved) {
            $this->notifyAdminOfPendingExpense($trip, $expense);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'expense' => $expense->load('category', 'paidByMember')]);
        }

        return $toExpenses->with('success', $approved
            ? "“{$expense->title}” added."
            : "“{$expense->title}” sent to the trip organiser for approval.");
    }

    public function edit(Expense $expense)
    {
        $this->authorize('update', $expense);

        $expense->load('splits');
        $trip = $expense->trip;

        // People who were deactivated since stay selectable on the expenses they
        // are already part of; otherwise saving would silently drop their share.
        $involved = $expense->splits->pluck('trip_member_id')->push($expense->paid_by_member_id);

        $members = $trip->members()->with('user')->orderBy('id')->get()
            ->filter(fn (TripMember $m) => $m->is_active || $involved->contains($m->id))
            ->values();

        return view('expense::edit', [
            'expense' => $expense,
            'trip' => $trip,
            'members' => $members,
            'carGroups' => $trip->carGroups,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(ExpenseRequest $request, Expense $expense)
    {
        $trip = $expense->trip;
        $before = $expense->attributesToArray();
        $data = $request->expenseData();

        if ($request->hasFile('receipt')) {
            $data['receipt_image'] = $this->receipts->store($request->file('receipt'), $trip);
        } elseif ($request->boolean('remove_receipt')) {
            $data['receipt_image'] = null;
        }

        $isAdmin = $trip->isManagedBy($request->user());
        $needsApproval = ! $isAdmin && $data['split_type'] !== 'personal';

        // Changes by regular members go back to the organiser for review
        if (! $isAdmin) {
            $data += [
                'approval_status' => $needsApproval ? 'pending_approval' : 'approved',
                'approved_by' => null,
                'approved_at' => $needsApproval ? null : now(),
                'rejection_reason' => null,
            ];
        }

        $expense = $this->splitService->updateWithSplits($expense, $trip, $data, $request->splits(), $request->carGroup());

        $this->engine->syncPlan($trip);
        $this->auditLog->log($trip->id, $request->user()->id, 'expense_updated', $before, $expense->attributesToArray());

        if ($needsApproval) {
            $this->notifyAdminOfPendingExpense($trip, $expense);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'expense' => $expense->load('category', 'paidByMember')]);
        }

        return redirect()->route('trips.show', ['trip' => $trip, 'tab' => 'expenses'])
            ->with('success', $needsApproval ? 'Changes sent to the trip organiser for approval.' : 'Expense updated.');
    }

    public function destroy(Request $request, Expense $expense)
    {
        $this->authorize('delete', $expense);

        $trip = $expense->trip;
        $before = $expense->attributesToArray();

        $expense->delete();
        $trip->refreshTotals();
        $this->engine->syncPlan($trip);

        $this->auditLog->log($trip->id, $request->user()->id, 'expense_deleted', $before, null);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('trips.show', ['trip' => $trip, 'tab' => 'expenses'])->with('success', 'Expense deleted.');
    }

    private function submissionKey(Request $request): ?string
    {
        $key = $request->input('_submission');

        return is_string($key) && preg_match('/^[\w-]{8,64}$/', $key)
            ? "expense-submission:{$request->user()->id}:{$key}"
            : null;
    }

    private function notifyAdminOfPendingExpense(Trip $trip, Expense $expense): void
    {
        if (! $trip->owner?->email) {
            return;
        }

        // Approving changes data, so the email links to the review screen
        // instead of to the approve/reject actions themselves.
        $reviewUrl = route('trips.show', ['trip' => $trip, 'tab' => 'expenses', 'status' => 'pending_approval']);

        try {
            Mail::to($trip->owner->email)->send(new ExpensePendingApprovalMail($trip, $expense, $reviewUrl));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
