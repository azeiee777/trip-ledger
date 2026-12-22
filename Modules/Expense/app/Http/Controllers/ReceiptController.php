<?php

namespace Modules\Expense\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Expense\Models\Expense;
use Modules\Expense\Support\Receipts;

class ReceiptController extends Controller
{
    /** Shows a receipt to people who can see the expense, and nobody else. */
    public function show(Request $request, Expense $expense)
    {
        $visible = Expense::visibleTo($request->user())->whereKey($expense->id)->exists();
        $path = $expense->receipt_image;

        abort_unless($visible && $path && Receipts::disk()->exists($path), 404);

        $mime = Receipts::mimeOf($path);
        $name = 'receipt-'.$expense->id.'.'.pathinfo($path, PATHINFO_EXTENSION);

        return Receipts::disk()->response($path, $name, array_filter([
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            // Images cannot run anything; PDFs open in the browser's own viewer
            'Content-Security-Policy' => $mime === 'application/pdf' ? null : "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]), 'inline');
    }
}
