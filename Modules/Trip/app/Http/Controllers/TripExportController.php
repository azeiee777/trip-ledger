<?php

namespace Modules\Trip\Http\Controllers;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\Csv;
use Modules\Core\Support\LocalTime;
use Modules\Member\Services\PersonStatement;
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

        return $pdf->download(Csv::filename($trip->name, 'Trip').'_Expense_Report.pdf');
    }

    /**
     * The trip report, or the statement of one person on the trip. Anyone who
     * can open the trip sees every balance on it, so they may download any of them.
     */
    public function download(Request $request, Trip $trip, PersonStatement $statements)
    {
        $this->authorize('view', $trip);

        $csv = $request->query('format') === 'csv';
        $person = $request->query('person');

        if (! is_string($person) || ! ctype_digit($person)) {
            return $csv
                ? redirect()->route('expenses.export', ['trip' => $trip->id])
                : redirect()->route('trips.export-pdf', $trip);
        }

        $member = $trip->members()->with('user')->findOrFail((int) $person);
        $statement = $statements->forMember($member, $request->user());
        $file = Csv::filename("{$trip->name} {$member->display_name}", 'Statement').'_Statement';

        if ($csv) {
            return Csv::download($file.'.csv', $statements->rows(collect([$statement])));
        }

        return Pdf::loadView('member::statement-pdf', [
            'name' => $member->display_name,
            'title' => "{$member->display_name} – {$trip->name}",
            'subtitle' => collect([$trip->name, $trip->destination, $trip->date_range])->filter()->implode('  ·  '),
            'trips' => collect([$statement]),
            'totals' => $statement->totals,
            'agrees' => $statement->agrees,
            'generatedAt' => LocalTime::now(),
        ])->setPaper('a4', 'portrait')->setOption('isFontSubsettingEnabled', true)->download($file.'.pdf');
    }
}
