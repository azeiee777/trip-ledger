<?php

namespace Modules\Expense\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Mail\ExpenseDecisionMail;
use Modules\Core\Services\AuditLogService;
use Modules\Core\Services\SettlementEngine;
use Modules\Expense\Models\Expense;

class ExpenseApprovalController extends Controller
{
    public function __construct(
        private SettlementEngine $engine,
        private AuditLogService $auditLog,
    ) {}

    public function approve(Request $request, Expense $expense)
    {
        return $this->decide($request, $expense, 'approved', [
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);
    }

    public function reject(Request $request, Expense $expense)
    {
        $validated = $request->validate(['reason' => 'nullable|string|max:500']);

        return $this->decide($request, $expense, 'rejected', [
            'rejection_reason' => $validated['reason'] ?? null,
        ]);
    }

    private function decide(Request $request, Expense $expense, string $decision, array $attributes)
    {
        $this->authorize('review', $expense);

        $trip = $expense->trip;

        $decided = DB::transaction(function () use ($expense, $trip, $decision, $attributes) {
            // Re-read under a lock: two tabs must not both decide the same expense
            $fresh = Expense::whereKey($expense->id)->lockForUpdate()->first();

            if (! $fresh?->isPendingApproval()) {
                return false;
            }

            $expense->update(['approval_status' => $decision, ...$attributes]);
            $trip->refreshTotals();
            $this->engine->syncPlan($trip);

            return true;
        });

        $back = redirect()->route('trips.show', ['trip' => $trip, 'tab' => 'expenses']);

        if (! $decided) {
            $message = 'This expense has already been reviewed.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : $back->with('error', $message);
        }

        $this->auditLog->log($trip->id, $request->user()->id, "expense_{$decision}", null, $expense->attributesToArray());
        $this->sendDecisionMail($expense, $decision);

        return $request->expectsJson()
            ? response()->json(['success' => true])
            : $back->with('success', "“{$expense->title}” {$decision}.");
    }

    private function sendDecisionMail(Expense $expense, string $decision): void
    {
        if (! $expense->createdBy?->email) {
            return;
        }

        try {
            Mail::to($expense->createdBy->email)->send(
                new ExpenseDecisionMail($expense->trip, $expense, $decision, $expense->rejection_reason)
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
