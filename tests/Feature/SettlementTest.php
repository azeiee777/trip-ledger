<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Services\SettlementEngine;
use Modules\Expense\Models\ExpenseSplit;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class SettlementTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    private User $owner;

    private Trip $trip;

    private TripMember $a;

    private TripMember $b;

    private TripMember $c;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->owner = User::factory()->create(['upi_id' => 'asha@okbank']);
        $this->trip = $this->makeTrip($this->owner);
        $this->a = $this->organiser($this->trip);
        $this->b = $this->addGuest($this->trip, 'Bela');
        $this->c = $this->addGuest($this->trip, 'Chirag');
    }

    private function calculate(): void
    {
        $this->actingAs($this->owner)->post("/trips/{$this->trip->id}/settlements/calculate")->assertSessionHas('success');
    }

    private function pay(Settlement $settlement, string $amount, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->owner)->patch("/settlements/{$settlement->id}/mark-paid", ['paid_amount' => $amount, 'payment_method' => 'upi']);
    }

    /** What is still due, as "payer>receiver" => amount. */
    private function due(): array
    {
        return Settlement::where('trip_id', $this->trip->id)->where('status', '!=', 'paid')->get()
            ->mapWithKeys(fn ($s) => ["{$s->payer_member_id}>{$s->receiver_member_id}" => $s->remaining_amount])->all();
    }

    /** The plan must always clear exactly what the ledger says is outstanding. */
    private function assertPlanClearsLedger(): void
    {
        $nets = $this->nets($this->trip);

        foreach (Settlement::where('trip_id', $this->trip->id)->where('status', '!=', 'paid')->get() as $s) {
            $nets[$s->payer_member_id] += $s->remaining_amount;
            $nets[$s->receiver_member_id] -= $s->remaining_amount;
        }

        foreach ($nets as $net) {
            $this->assertEqualsWithDelta(0, $net, 0.001);
        }
    }

    public function test_full_workflow_from_expenses_to_settled(): void
    {
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '900']);
        $this->addExpense($this->owner, $this->trip, $this->b, ['amount' => '300']);

        // 1200 shared by three: A is 500 up, B 100 down, C 400 down
        $this->assertEquals([$this->a->id => 500.0, $this->b->id => -100.0, $this->c->id => -400.0], $this->nets($this->trip));

        $this->calculate();
        $this->assertEquals(["{$this->c->id}>{$this->a->id}" => 400.0, "{$this->b->id}>{$this->a->id}" => 100.0], $this->due());

        foreach (Settlement::all() as $settlement) {
            $this->pay($settlement, $settlement->amount)->assertSessionHasNoErrors();
        }

        $this->assertSame([], $this->due());
        $this->assertEquals([0.0, 0.0, 0.0], array_values($this->nets($this->trip)));
        $this->get("/trips/{$this->trip->id}?tab=settlement")->assertSee('Everyone is settled');

        // Recalculating a settled trip must not invent new debts
        $this->calculate();
        $this->assertSame([], $this->due());
    }

    public function test_new_expense_after_payment_only_asks_for_the_difference(): void
    {
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '300']);
        $this->calculate();
        $this->pay(Settlement::where('payer_member_id', $this->b->id)->first(), '100');

        // B already paid 100 of the first dinner; the second one adds 50 more
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '150']);

        $this->assertEquals(["{$this->b->id}>{$this->a->id}" => 50.0, "{$this->c->id}>{$this->a->id}" => 150.0], $this->due());
        $this->assertPlanClearsLedger();
    }

    public function test_payments_survive_when_the_plan_changes_direction(): void
    {
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '300']);
        $this->calculate();
        $this->pay(Settlement::where('payer_member_id', $this->b->id)->first(), '100');

        // B now pays for something big, so the others owe B
        $this->addExpense($this->owner, $this->trip, $this->b, ['amount' => '900']);

        $this->assertEquals(100.0, (float) Settlement::sum('paid_amount'));
        $this->assertPlanClearsLedger();
        $this->assertBalanced($this->trip);
    }

    public function test_part_payments_accumulate_and_cannot_exceed_what_is_due(): void
    {
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '300']);
        $this->calculate();
        $settlement = Settlement::where('payer_member_id', $this->b->id)->first();

        $this->pay($settlement, '33.35')->assertSessionHasNoErrors();
        $this->assertSame(['partial', '33.35'], [$settlement->fresh()->status, $settlement->fresh()->paid_amount]);

        $this->pay($settlement, '66.66')->assertSessionHasErrorsIn("settlement{$settlement->id}", ['paid_amount' => 'Only ₹66.65 is left to pay.']);
        $this->assertSame('33.35', $settlement->fresh()->paid_amount);

        $this->pay($settlement, '66.65')->assertSessionHasNoErrors();
        $this->assertSame('paid', $settlement->fresh()->status);

        $this->pay($settlement, '1')->assertSessionHasErrorsIn("settlement{$settlement->id}", 'paid_amount');
        $this->assertSame('100.00', $settlement->fresh()->paid_amount);
    }

    public function test_deleting_an_expense_closes_part_paid_rows_instead_of_losing_the_payment(): void
    {
        $expense = $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '300']);
        $this->calculate();
        $this->pay(Settlement::where('payer_member_id', $this->b->id)->first(), '40');

        $this->actingAs($this->owner)->delete("/expenses/{$expense->id}");

        // B handed over 40 for nothing, so A owes it back
        $this->assertEquals(["{$this->a->id}>{$this->b->id}" => 40.0], $this->due());
        $this->assertEquals(40.0, (float) Settlement::where('status', 'paid')->sum('paid_amount'));
        $this->assertPlanClearsLedger();
    }

    public function test_organiser_can_reverse_a_payment(): void
    {
        $member = User::factory()->create();
        $d = $this->addUser($this->trip, $member);
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '400']);
        $this->calculate();
        $settlement = Settlement::where('payer_member_id', $d->id)->first();
        $this->pay($settlement, '100', $member)->assertSessionHasNoErrors();

        $this->actingAs($member)->patch("/settlements/{$settlement->id}/reopen")->assertForbidden();
        $this->actingAs($this->owner)->patch("/settlements/{$settlement->id}/reopen")->assertSessionHas('success');

        $this->assertSame('pending', $settlement->fresh()->status);
        $this->assertEquals(100.0, $this->due()["{$d->id}>{$this->a->id}"]);
        $this->assertPlanClearsLedger();
    }

    public function test_only_the_payer_or_organiser_records_payments(): void
    {
        [$payer, $bystander, $outsider] = User::factory()->count(3)->create();
        $d = $this->addUser($this->trip, $payer);
        $this->addUser($this->trip, $bystander);
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '500']);
        $this->calculate();
        $settlement = Settlement::where('payer_member_id', $d->id)->first();

        $this->pay($settlement, '10', $bystander)->assertForbidden();
        $this->pay($settlement, '10', $outsider)->assertForbidden();
        $this->pay($settlement, '10', $payer)->assertSessionHasNoErrors();
        $this->actingAs($payer)->post("/trips/{$this->trip->id}/settlements/calculate")->assertForbidden();
    }

    public function test_deactivated_members_still_owe_what_they_owe(): void
    {
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '300']);
        $this->actingAs($this->owner)->patch("/trips/{$this->trip->id}/members/{$this->c->id}/toggle")->assertSessionHas('success');

        $this->assertEquals([$this->a->id => 200.0, $this->b->id => -100.0, $this->c->id => -100.0], $this->nets($this->trip));
        $this->calculate();
        $this->assertCount(2, $this->due());
        $this->assertPlanClearsLedger();

        // …but they are left out of what comes next
        $next = $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '100']);
        $this->assertEquals([$this->a->id => '50.00', $this->b->id => '50.00'], $this->shares($next));
    }

    public function test_incomplete_legacy_splits_are_pointed_out(): void
    {
        $expense = $this->addExpense($this->owner, $this->trip, $this->a, ['title' => 'Old hotel bill']);
        ExpenseSplit::where('expense_id', $expense->id)->where('trip_member_id', $this->c->id)->delete();

        $this->assertCount(1, app(SettlementEngine::class)->unbalancedExpenses($this->trip));
        $this->actingAs($this->owner)->get("/trips/{$this->trip->id}?tab=settlement")->assertSee('not fully split')->assertSee('Old hotel bill');
    }

    public function test_plans_stored_by_the_previous_version_are_flagged_and_repaired(): void
    {
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '450']);

        // The old engine ignored earlier payments when it priced the next plan: B
        // paid 100 of a 150 share and was then asked for the full 150 again.
        $row = fn (TripMember $payer, $amount, $paid, $status) => Settlement::create([
            'trip_id' => $this->trip->id, 'payer_member_id' => $payer->id, 'receiver_member_id' => $this->a->id,
            'amount' => $amount, 'paid_amount' => $paid, 'status' => $status,
        ]);
        $paid = $row($this->b, 100, 100, 'paid');
        $row($this->b, 150, 0, 'pending');
        $row($this->c, 150, 0, 'pending');

        $tab = "/trips/{$this->trip->id}?tab=settlement";
        $this->get($tab)->assertSee('out of date');
        $this->get('/settlements')->assertSee('out of date');

        $this->calculate();

        $this->assertEquals(["{$this->b->id}>{$this->a->id}" => 50.0, "{$this->c->id}>{$this->a->id}" => 150.0], $this->due());
        $this->assertSame('100.00', $paid->fresh()->paid_amount);
        $this->assertPlanClearsLedger();
        $this->get($tab)->assertDontSee('out of date');
        $this->get('/settlements')->assertDontSee('out of date');
    }

    public function test_current_plans_are_never_called_outdated(): void
    {
        $outdated = fn () => app(SettlementEngine::class)->outdatedPlans([$this->trip->id])->all();

        $this->assertSame([], $outdated());
        $expense = $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '100']);
        $this->calculate();
        $this->assertSame([], $outdated());
        $this->pay(Settlement::first(), '10.01');
        $this->assertSame([], $outdated());
        $this->addExpense($this->owner, $this->trip, $this->b, ['amount' => '333.33']);
        $this->assertSame([], $outdated());
        $this->actingAs($this->owner)->delete("/expenses/{$expense->id}");
        $this->assertSame([], $outdated());

        // Incomplete splits have their own warning; recalculating cannot fix them
        $broken = $this->addExpense($this->owner, $this->trip, $this->a);
        ExpenseSplit::where('expense_id', $broken->id)->limit(1)->delete();
        $this->assertSame([], $outdated());
    }

    public function test_upi_link_is_complete_and_only_offered_to_the_payer(): void
    {
        $payer = User::factory()->create();
        $d = $this->addUser($this->trip, $payer);
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '401', 'splits' => [$d->id => 1]]);
        $this->calculate();

        $link = Settlement::first()->load('receiver.user', 'payer.user')->upi_link;
        $this->assertStringStartsWith('upi://pay?pa=asha%40okbank&', $link);
        $this->assertStringContainsString('&am=401.00&', $link);

        $this->actingAs($payer)->get('/settlements')->assertSee('Pay with UPI');
        $this->actingAs($this->owner)->get('/settlements')->assertOk()->assertDontSee('Pay with UPI');
    }

    public function test_random_histories_always_balance(): void
    {
        mt_srand(42);
        $members = [$this->a, $this->b, $this->c, $this->addGuest($this->trip, 'Dia'), $this->addGuest($this->trip, 'Eshan')];
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '1000']);
        $this->calculate();

        foreach (range(1, 25) as $ignored) {
            $open = Settlement::where('trip_id', $this->trip->id)->where('status', '!=', 'paid')->inRandomOrder(mt_rand())->first();

            if ($open && mt_rand(0, 2) === 0) {
                $this->pay($open, number_format(max(0.01, round($open->remaining_amount * mt_rand(1, 100) / 100, 2)), 2, '.', ''))->assertSessionHasNoErrors();
            } else {
                $sharers = array_slice($members, 0, mt_rand(1, 5));
                $this->addExpense($this->owner, $this->trip, $members[mt_rand(0, 4)], [
                    'amount' => number_format(mt_rand(1, 500000) / 100, 2, '.', ''),
                    'splits' => collect($sharers)->mapWithKeys(fn ($m) => [$m->id => 1])->all(),
                ]);
            }

            $this->assertBalanced($this->trip);
            $this->assertPlanClearsLedger();
        }
    }

    public function test_finished_trips_can_be_settled_in_one_go(): void
    {
        $owner = User::factory()->create();
        $trips = collect(['First', 'Second', 'Still going'])->map(function (string $name) use ($owner) {
            $trip = $this->makeTrip($owner, ['name' => $name, 'status' => $name === 'Still going' ? 'ongoing' : 'completed']);
            $this->addGuest($trip, 'Ravi');
            $this->actingAs($owner)->post("/trips/{$trip->id}/expenses", [
                'title' => 'Stay', 'amount' => 901, 'paid_by_member_id' => $this->organiser($trip)->id, 'split_type' => 'equal', 'expense_date' => '2024-02-01',
            ])->assertSessionHasNoErrors();

            return $trip;
        });
        [$first, $second, $ongoing] = $trips->pluck('id');

        $this->artisan('ledger:settle', ['trips' => "$first,$second", '--check' => true])->assertSuccessful();
        $this->assertSame(0, Settlement::count());

        // One trip that is not finished holds back all of them
        $this->artisan('ledger:settle', ['trips' => "$first,$ongoing"])->assertFailed();
        $this->assertSame(0, Settlement::count());

        $this->artisan('ledger:settle', ['trips' => "$first,$second"])->assertSuccessful();
        $this->assertSame(['450.50', '450.50'], Settlement::where('status', 'paid')->pluck('paid_amount')->all());
        $this->assertEquals([0, 0], app(SettlementEngine::class)->ledger($trips[0])->pluck('net')->all());

        // It can be reversed on the site like any other payment
        $payment = Settlement::where('trip_id', $first)->sole();
        $this->actingAs($owner)->get("/trips/{$first}?tab=settlement")->assertOk();
        $this->actingAs($owner)->patch("/settlements/{$payment->id}/reopen")->assertSessionHas('success');
        $this->assertSame('pending', $payment->fresh()->status);
    }
}
