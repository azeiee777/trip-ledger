<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\Money;
use Modules\Expense\Models\Expense;
use Modules\Member\Models\Person;
use Modules\Member\Services\PersonLedger;
use Modules\Member\Services\PersonStatement;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

/**
 * Statements must tell the same story as the trip: whatever the split, the
 * rounding, the payments or the expenses that do not count.
 */
class StatementTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    private User $asha;

    private User $kiran;

    private Trip $trip;

    /** @var array<string, TripMember> */
    private array $m;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->asha = User::factory()->create(['name' => 'Asha']);
        $this->kiran = User::factory()->create(['name' => 'Kiran']);
        $this->trip = $this->makeTrip($this->asha, ['name' => 'Hill trip']);
        $this->m = [
            'Asha' => $this->organiser($this->trip),
            'Ravi' => $this->addGuest($this->trip, 'Ravi'),
            'Meena' => $this->addGuest($this->trip, 'Meena'),
            'Kiran' => $this->addUser($this->trip, $this->kiran),
        ];
        [$asha, $ravi, $meena, $kiran] = array_values(array_map(fn ($m) => $m->id, $this->m));

        // Every kind of split, with amounts that do not divide evenly
        $this->addExpense($this->asha, $this->trip, $this->m['Asha'], ['title' => 'Stay', 'amount' => '1000.01']);
        $this->addExpense($this->asha, $this->trip, $this->m['Ravi'], ['title' => '=HYPERLINK("x")', 'amount' => '900.00', 'split_type' => 'custom', 'splits' => [$asha => 100, $ravi => 300, $meena => 500]]);
        $this->addExpense($this->asha, $this->trip, $this->m['Meena'], ['title' => 'Tickets', 'amount' => '100.01', 'split_type' => 'percentage', 'splits' => [$asha => 33.33, $ravi => 33.33, $kiran => 33.34]]);
        $this->actingAs($this->asha)->post("/trips/{$this->trip->id}/car-groups", ['name' => 'Innova', 'member_ids' => [$ravi, $meena, $kiran]])->assertSessionHasNoErrors();
        $this->addExpense($this->asha, $this->trip, $this->m['Ravi'], ['title' => 'Fuel', 'amount' => '1000.00', 'split_type' => 'per_car', 'car_group_id' => $this->trip->carGroups()->value('id'), 'splits' => null]);

        // None of these count towards anybody's balance
        $this->addExpense($this->asha, $this->trip, $this->m['Asha'], ['title' => 'Shawl', 'amount' => '250.00', 'split_type' => 'personal', 'splits' => null]);
        $this->addExpense($this->kiran, $this->trip, $this->m['Kiran'], ['title' => 'Waiting', 'amount' => '400.00']);
        $rejected = $this->addExpense($this->kiran, $this->trip, $this->m['Kiran'], ['title' => 'Rejected', 'amount' => '700.00']);
        $this->actingAs($this->asha)->post("/expenses/{$rejected->id}/reject", ['reason' => 'Duplicate'])->assertSessionHas('success');
        $deleted = $this->addExpense($this->asha, $this->trip, $this->m['Asha'], ['title' => 'Deleted', 'amount' => '555.00']);
        $this->actingAs($this->asha)->delete("/expenses/{$deleted->id}")->assertSessionHasNoErrors();

        // One payment in full, one in part, and somebody left out of new expenses
        $this->actingAs($this->asha)->post("/trips/{$this->trip->id}/settlements/calculate")->assertSessionHas('success');
        $plan = Settlement::orderByDesc('amount')->get();
        $this->actingAs($this->asha)->patch("/settlements/{$plan[0]->id}/mark-paid", ['paid_amount' => $plan[0]->amount, 'payment_method' => 'upi'])->assertSessionHas('success');
        $this->actingAs($this->asha)->patch("/settlements/{$plan[1]->id}/mark-paid", ['paid_amount' => '50.00', 'payment_method' => 'cash'])->assertSessionHas('success');
        $this->actingAs($this->asha)->patch("/trips/{$this->trip->id}/members/{$meena}/toggle")->assertSessionHasNoErrors();
    }

    private function statement(string $name, ?User $viewer = null): object
    {
        return app(PersonStatement::class)->forMember($this->m[$name]->fresh(), $viewer ?? $this->asha);
    }

    /** @return array<int, array<string, string>> */
    private function csv(string $url, User $as): array
    {
        $body = $this->actingAs($as)->get($url)->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->streamedContent();
        $lines = array_map(str_getcsv(...), explode("\n", trim(substr($body, 3))));

        return array_map(fn ($row) => array_combine($lines[0], $row), array_slice($lines, 1));
    }

    /** @return array<string, mixed> what the PDF view was given */
    private function pdfData(string $url, User $as): array
    {
        $data = [];
        View::composer('member::statement-pdf', function ($view) use (&$data) {
            $data = $view->getData();
        });

        $this->actingAs($as)->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');

        return $data;
    }

    public function test_every_statement_matches_the_trip_ledger(): void
    {
        $ledger = app(SettlementEngine::class)->ledger($this->trip);
        $nets = 0;

        foreach (array_keys($this->m) as $name) {
            $s = $this->statement($name);
            $row = $ledger[$this->m[$name]->id];

            $this->assertTrue($s->agrees, "$name's lines must add up to the ledger");
            $this->assertSame([Money::toMinor($row->paid), Money::toMinor($row->share), Money::toMinor($row->sent), Money::toMinor($row->received), Money::toMinor($row->net)], array_values($s->totals), $name);
            $this->assertSame($s->totals['share'], $s->expenses->sum('share'));
            $this->assertSame($s->totals['paid'], $s->expenses->sum('paid'));
            $nets += $s->totals['net'];
        }

        $this->assertSame(0, $nets, 'Everybody together must come to zero');
        $this->assertBalanced($this->trip);
    }

    public function test_only_expenses_that_count_are_lines(): void
    {
        $titles = fn (object $s) => $s->expenses->map(fn ($line) => $line->expense->title)->all();

        $this->assertSame(['Stay', '=HYPERLINK("x")', 'Tickets'], $titles($this->statement('Asha')));
        $this->assertSame(['Stay', 'Tickets', 'Fuel'], $titles($this->statement('Kiran')));
        // Meena no longer takes part in new expenses, but her history stays
        $this->assertSame(['Stay', '=HYPERLINK("x")', 'Tickets', 'Fuel'], $titles($this->statement('Meena')));

        $this->assertSame(['Shawl'], $this->statement('Asha')->personal->pluck('title')->all());
        $this->assertSame(1, $this->statement('Kiran')->waiting);
        // It was split equally, so everybody on the trip is waiting for it
        $this->assertSame(1, $this->statement('Asha')->waiting);

        // A personal expense is private to whoever recorded it and the organiser
        $this->assertTrue($this->statement('Asha', $this->kiran)->personal->isEmpty());
    }

    public function test_the_trip_download_gives_one_persons_statement(): void
    {
        $id = $this->trip->id;

        foreach (array_keys($this->m) as $name) {
            $s = $this->statement($name);
            $rows = collect($this->csv("/trips/$id/export?person={$this->m[$name]->id}&format=csv", $this->kiran));
            $lines = $rows->where('Type', 'Expense');
            $total = $rows->firstWhere('Type', 'Total');

            $this->assertSame($s->expenses->count(), $lines->count());
            $this->assertSame($s->totals['share'], $lines->sum(fn ($r) => Money::toMinor($r['Share'] ?: 0)));
            $this->assertSame($s->totals['paid'], $lines->sum(fn ($r) => Money::toMinor($r['Paid'] ?: 0)));
            $this->assertSame($s->totals['sent'], $rows->where('Type', 'Payment made')->sum(fn ($r) => Money::toMinor($r['Payment made'])));
            $this->assertSame($s->totals['received'], $rows->where('Type', 'Payment received')->sum(fn ($r) => Money::toMinor($r['Payment received'])));
            $this->assertSame(Money::toDecimal($s->totals['net']), $total['Balance'], $name);
        }

        // Text that a spreadsheet would run as a formula is defused, numbers are not
        $asha = collect($this->csv("/trips/$id/export?person={$this->m['Asha']->id}&format=csv", $this->asha));
        $this->assertSame("'=HYPERLINK(\"x\")", $asha->pluck('Description')->first(fn ($d) => str_contains($d, 'HYPERLINK')));
        $this->assertMatchesRegularExpression('/^-?\d+\.\d{2}$/', $asha->firstWhere('Type', 'Total')['Balance']);

        $pdf = $this->pdfData("/trips/$id/export?person={$this->m['Ravi']->id}", $this->asha);
        $this->assertSame('Ravi', $pdf['name']);
        $this->assertSame($this->statement('Ravi')->totals, $pdf['totals']);
        $this->assertTrue($pdf['agrees']);
    }

    public function test_the_whole_trip_and_strangers(): void
    {
        $id = $this->trip->id;

        $this->actingAs($this->asha)->get("/trips/$id/export")->assertRedirect("/trips/$id/export-pdf");
        $this->actingAs($this->asha)->get("/trips/$id/export?person=all&format=csv")->assertRedirect(route('expenses.export', ['trip' => $id]));

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->get("/trips/$id/export?person={$this->m['Ravi']->id}")->assertForbidden();

        // A member of another trip cannot be read through this one
        $other = $this->makeTrip($stranger);
        $this->actingAs($this->asha)->get("/trips/$id/export?person={$this->organiser($other)->id}")->assertNotFound();
    }

    public function test_a_person_export_covers_every_trip_together(): void
    {
        // Ravi is on a second trip with Asha
        $second = $this->makeTrip($this->asha, ['name' => 'Second trip']);
        $this->actingAs($this->asha)->post("/trips/{$second->id}/people", ['people' => [$this->m['Ravi']->person_id]])->assertSessionHasNoErrors();
        $ravi = $second->members()->where('person_id', $this->m['Ravi']->person_id)->sole();
        $this->addExpense($this->asha, $second, $ravi, ['title' => 'Lunch', 'amount' => '333.33']);

        $person = Person::findOrFail($this->m['Ravi']->person_id);
        $person->update(['phone' => '98765 43210']);
        $account = app(PersonLedger::class)->of($person, $this->asha);

        $pdf = $this->pdfData("/people/{$person->id}/export", $this->asha);
        $this->assertSame(['Second trip', 'Hill trip'], $pdf['trips']->pluck('trip.name')->all());
        $this->assertSame([Money::toMinor($account->paid), Money::toMinor($account->share), Money::toMinor($account->net)], [$pdf['totals']['paid'], $pdf['totals']['share'], $pdf['totals']['net']]);
        $this->assertTrue($pdf['agrees']);
        $this->assertSame('98765 43210', $pdf['details']['Phone']);

        $rows = collect($this->csv("/people/{$person->id}/export?format=csv", $this->asha));
        $this->assertSame(['Second trip', 'Hill trip'], $rows->where('Type', 'Total')->pluck('Trip')->all());
        $this->assertSame($pdf['totals']['net'], $rows->where('Type', 'Total')->sum(fn ($r) => Money::toMinor($r['Balance'])));

        // Somebody who only shares a trip sees the money, not the contact details
        $this->assertSame([], $this->pdfData("/people/{$person->id}/export", $this->kiran)['details']);

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->get("/people/{$person->id}/export")->assertForbidden();
    }

    public function test_the_pages_offer_the_downloads(): void
    {
        $this->actingAs($this->kiran)->get("/trips/{$this->trip->id}?tab=settlement")->assertOk()
            ->assertSee('export-trip')
            ->assertSee(route('trips.export', ['trip' => $this->trip->id, 'person' => $this->m['Meena']->id]), false);

        $this->actingAs($this->asha)->get("/people/{$this->m['Ravi']->person_id}")->assertOk()
            ->assertSee(route('people.export', [$this->m['Ravi']->person_id, 'format' => 'csv']), false);
    }

    public function test_an_expense_shared_by_nobody_else_still_counts_for_the_payer(): void
    {
        // Paid by Asha, shared only by Ravi: Asha has a line with a share of nothing
        $this->addExpense($this->asha, $this->trip, $this->m['Asha'], ['title' => 'Gift for Ravi', 'amount' => '120.00', 'split_type' => 'custom', 'splits' => [$this->m['Ravi']->id => 120]]);

        $line = $this->statement('Asha')->expenses->first(fn ($l) => $l->expense->title === 'Gift for Ravi');
        $this->assertSame([12000, 0], [$line->paid, $line->share]);
        $this->assertTrue($this->statement('Asha')->agrees);
        $this->assertTrue($this->statement('Ravi')->agrees);
    }
}
