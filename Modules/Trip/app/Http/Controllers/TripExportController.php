<?php

namespace Modules\Trip\Http\Controllers;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\LocalTime;
use Modules\Trip\Models\Trip;

class TripExportController extends Controller
{
    public function pdf(Trip $trip, SettlementEngine $engine)
    {
        $this->authorize('view', $trip);

        // Only approved group expenses
        $expenses = $trip->expenses()->countable()
            ->with(['category', 'paidByMember.user', 'splits.member.user', 'carGroup'])
            ->orderBy('expense_date')->orderBy('id')
            ->get();

        $pdf = Pdf::loadView('trip::export-pdf', [
            'trip' => $trip,
            'expenses' => $expenses,
            'ledger' => $engine->ledger($trip),
            'settlements' => $trip->settlements()->with(['payer.user', 'receiver.user'])->orderBy('id')->get(),
            'generatedAt' => LocalTime::now(),
        ])->setPaper('a4', 'portrait')->setOption('isFontSubsettingEnabled', true);

        $name = trim(preg_replace('/[^A-Za-z0-9\-]+/', '_', $trip->name), '_') ?: 'Trip';

        return $pdf->download($name.'_Expense_Report.pdf');
    }
}
