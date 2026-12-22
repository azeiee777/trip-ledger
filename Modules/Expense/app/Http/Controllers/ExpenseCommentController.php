<?php

namespace Modules\Expense\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Core\Services\AuditLogService;
use Modules\Expense\Models\Expense;
use Modules\Expense\Models\ExpenseComment;

/** Questions and answers about one expense, between the people on the trip. */
class ExpenseCommentController extends Controller
{
    public function __construct(private AuditLogService $auditLog) {}

    public function store(Request $request, Expense $expense)
    {
        $this->authorize('comment', $expense);
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);

        $expense->comments()->create(['user_id' => $request->user()->id, 'body' => trim($data['body'])]);
        $this->auditLog->log($expense->trip_id, $request->user()->id, 'comment_added', null, ['title' => $expense->title]);

        return $this->back($expense)->with('success', 'Comment added.');
    }

    public function destroy(Request $request, ExpenseComment $comment)
    {
        $expense = $comment->expense;
        abort_unless($expense && ($comment->user_id === $request->user()->id || $expense->trip?->isManagedBy($request->user())), 403);

        $comment->delete();

        return $this->back($expense)->with('success', 'Comment removed.');
    }

    private function back(Expense $expense)
    {
        return redirect()->to(route('trips.show', ['trip' => $expense->trip_id, 'tab' => 'expenses', 'open' => $expense->id]).'#expense-'.$expense->id);
    }
}
