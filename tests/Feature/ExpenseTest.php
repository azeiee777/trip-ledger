<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Mail\ExpenseDecisionMail;
use Modules\Core\Mail\ExpensePendingApprovalMail;
use Modules\Expense\Models\Expense;
use Modules\Trip\Models\CarGroup;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class ExpenseTest extends TestCase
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

        $this->owner = User::factory()->create(['name' => 'Asha']);
        $this->trip = $this->makeTrip($this->owner);
        $this->a = $this->organiser($this->trip);
        $this->b = $this->addGuest($this->trip, 'Bela');
        $this->c = $this->addGuest($this->trip, 'Chirag');
    }

    public function test_equal_split_hands_out_every_paisa(): void
    {
        $expense = $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '100.00']);

        $this->assertEquals([$this->a->id => '33.34', $this->b->id => '33.33', $this->c->id => '33.33'], $this->shares($expense));
        $this->assertSame('100.00', $this->trip->fresh()->total_spend);
        $this->assertBalanced($this->trip);
    }

    public function test_equal_split_only_charges_the_selected_people(): void
    {
        $expense = $this->addExpense($this->owner, $this->trip, $this->a, ['splits' => [$this->b->id => 1, $this->c->id => 1]]);

        $this->assertEquals([$this->b->id => '150.00', $this->c->id => '150.00'], $this->shares($expense));
        $this->assertEquals([$this->a->id => 300.0, $this->b->id => -150.0, $this->c->id => -150.0], $this->nets($this->trip));
    }

    public function test_equal_split_needs_at_least_one_person(): void
    {
        $this->postExpense($this->owner, $this->trip, $this->a, ['splits' => null])->assertSessionHasErrors('splits');
        $this->assertSame(0, Expense::count());
    }

    public function test_custom_amounts_must_add_up_and_may_leave_people_blank(): void
    {
        $custom = fn (array $splits) => ['split_type' => 'custom', 'splits' => $splits];

        $this->postExpense($this->owner, $this->trip, $this->a, $custom([$this->a->id => '100', $this->b->id => '150']))
            ->assertSessionHasErrors(['splits' => 'The amounts add up to ₹250.00, but the expense is ₹300.00.']);
        $this->assertSame(0, Expense::count());

        $expense = $this->addExpense($this->owner, $this->trip, $this->a, $custom([$this->a->id => '100', $this->b->id => '200', $this->c->id => '']));
        $this->assertEquals([$this->a->id => '100.00', $this->b->id => '200.00'], $this->shares($expense));
        $this->assertBalanced($this->trip);
    }

    public function test_percentages_must_total_one_hundred_and_split_exactly(): void
    {
        $percent = fn ($x, $y, $z) => ['amount' => '100.01', 'split_type' => 'percentage', 'splits' => [$this->a->id => $x, $this->b->id => $y, $this->c->id => $z]];

        $this->postExpense($this->owner, $this->trip, $this->a, $percent('33.33', '33.33', '33.33'))->assertSessionHasErrors('splits');
        $this->postExpense($this->owner, $this->trip, $this->a, $percent('60', '60', ''))->assertSessionHasErrors('splits');

        $expense = $this->addExpense($this->owner, $this->trip, $this->a, $percent('33.33', '33.33', '33.34'));
        $this->assertEqualsWithDelta(100.01, array_sum($this->shares($expense)), 0.0001);
        $this->assertBalanced($this->trip);
    }

    public function test_car_group_split_charges_only_that_car_without_losing_paise(): void
    {
        $this->postExpense($this->owner, $this->trip, $this->a, ['split_type' => 'per_car', 'splits' => null])->assertSessionHasErrors('car_group_id');

        $this->actingAs($this->owner)->post("/trips/{$this->trip->id}/car-groups", ['name' => 'Innova', 'member_ids' => [$this->a->id, $this->b->id, $this->c->id]])->assertSessionHasNoErrors();
        $car = CarGroup::first();

        $expense = $this->addExpense($this->owner, $this->trip, $this->b, ['amount' => '1000.00', 'split_type' => 'per_car', 'car_group_id' => $car->id, 'splits' => null]);
        $this->assertEqualsWithDelta(1000, array_sum($this->shares($expense)), 0.0001);
        $this->assertBalanced($this->trip);
    }

    public function test_people_and_cars_from_other_trips_are_rejected(): void
    {
        $otherOwner = User::factory()->create();
        $other = $this->makeTrip($otherOwner);
        $stranger = $this->organiser($other);
        $car = CarGroup::create(['trip_id' => $other->id, 'name' => 'Theirs', 'member_ids' => [$stranger->id]]);

        $this->postExpense($this->owner, $this->trip, $stranger)->assertSessionHasErrors('paid_by_member_id');
        $this->postExpense($this->owner, $this->trip, $this->a, ['splits' => [$this->a->id => 1, $stranger->id => 1]])->assertSessionHasErrors('splits');
        $this->postExpense($this->owner, $this->trip, $this->a, ['split_type' => 'custom', 'splits' => [$stranger->id => 300]])->assertSessionHasErrors('splits');
        $this->postExpense($this->owner, $this->trip, $this->a, ['split_type' => 'per_car', 'car_group_id' => $car->id])->assertSessionHasErrors('car_group_id');
        $this->assertSame(0, Expense::count());
    }

    public function test_invalid_amounts_and_dates_are_rejected(): void
    {
        foreach (['0', '-5', '10.555', '99999999', 'abc', ''] as $amount) {
            $this->postExpense($this->owner, $this->trip, $this->a, ['amount' => $amount])->assertSessionHasErrors('amount');
        }
        $this->postExpense($this->owner, $this->trip, $this->a, ['expense_date' => '0202-05-10'])->assertSessionHasErrors('expense_date');
        $this->assertSame(0, Expense::count());
    }

    public function test_the_same_submission_is_only_recorded_once(): void
    {
        $payload = ['_submission' => 'a1b2c3d4-e5f6-7890'];

        $this->postExpense($this->owner, $this->trip, $this->a, $payload)->assertRedirect();
        $this->postExpense($this->owner, $this->trip, $this->a, $payload)->assertRedirect()->assertSessionHas('success');

        $this->assertSame(1, Expense::count());
    }

    public function test_editing_rebuilds_shares_and_totals(): void
    {
        $expense = $this->addExpense($this->owner, $this->trip, $this->a);

        $this->actingAs($this->owner)->put("/expenses/{$expense->id}", [
            '_form' => 'expense', 'title' => 'Dinner', 'amount' => '90', 'expense_date' => '2026-05-11', 'paid_by_member_id' => $this->b->id,
            'split_type' => 'equal', 'splits' => [$this->a->id => 1, $this->b->id => 1],
        ])->assertSessionHasNoErrors();

        $this->assertEquals([$this->a->id => '45.00', $this->b->id => '45.00'], $this->shares($expense));
        $this->assertSame('90.00', $this->trip->fresh()->total_spend);
        $this->assertBalanced($this->trip);
    }

    public function test_edit_form_keeps_excluded_people_excluded(): void
    {
        $expense = $this->addExpense($this->owner, $this->trip, $this->a, ['splits' => [$this->a->id => 1, $this->b->id => 1]]);

        $html = $this->actingAs($this->owner)->get("/expenses/{$expense->id}/edit")->assertOk()->getContent();
        preg_match('/expenseForm\(JSON\.parse\(\'(.+?)\'\)\)/', html_entity_decode($html), $match);
        $state = json_decode(stripslashes(json_decode('"'.str_replace('"', '\"', $match[1]).'"')), true) ?? json_decode(json_decode('"'.$match[1].'"'), true);

        $this->assertSame([true, true, false], array_column($state['people'], 'included'));
    }

    public function test_deleting_an_expense_restores_balances(): void
    {
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '60']);
        $second = $this->addExpense($this->owner, $this->trip, $this->b, ['amount' => '30']);

        $this->actingAs($this->owner)->delete("/expenses/{$second->id}")->assertRedirect();

        $this->assertSoftDeleted($second);
        $this->assertSame('60.00', $this->trip->fresh()->total_spend);
        $this->assertEquals([$this->a->id => 40.0, $this->b->id => -20.0, $this->c->id => -20.0], $this->nets($this->trip));
    }

    public function test_member_expenses_wait_for_approval_before_they_count(): void
    {
        $member = User::factory()->create();
        $membership = $this->addUser($this->trip, $member);

        $expense = $this->addExpense($member, $this->trip, $membership, ['amount' => '400']);
        $this->assertSame('pending_approval', $expense->approval_status);
        $this->assertSame('0.00', $this->trip->fresh()->total_spend);
        Mail::assertSent(ExpensePendingApprovalMail::class, fn ($mail) => $mail->hasTo($this->owner->email) && str_contains($mail->render(), 'status=pending_approval'));

        $this->actingAs($member)->post("/expenses/{$expense->id}/approve")->assertForbidden();
        $this->actingAs($this->owner)->post("/expenses/{$expense->id}/approve")->assertSessionHas('success');
        $this->assertSame('400.00', $this->trip->fresh()->total_spend);
        Mail::assertSent(ExpenseDecisionMail::class, fn ($mail) => $mail->hasTo($member->email));

        // Deciding twice changes nothing
        $this->actingAs($this->owner)->post("/expenses/{$expense->id}/reject")->assertSessionHas('error');
        $this->assertSame('approved', $expense->fresh()->approval_status);

        // Editing sends it back for review
        $this->actingAs($member)->put("/expenses/{$expense->id}", [
            '_form' => 'expense', 'title' => 'Dinner', 'amount' => '500', 'expense_date' => '2026-05-11', 'paid_by_member_id' => $membership->id,
            'split_type' => 'equal', 'splits' => [$membership->id => 1],
        ])->assertSessionHasNoErrors();
        $this->assertSame('pending_approval', $expense->fresh()->approval_status);
        $this->assertSame('0.00', $this->trip->fresh()->total_spend);
    }

    public function test_rejected_expenses_do_not_count(): void
    {
        $member = User::factory()->create();
        $expense = $this->addExpense($member, $this->trip, $this->addUser($this->trip, $member));

        $this->actingAs($this->owner)->post("/expenses/{$expense->id}/reject", ['reason' => 'Duplicate'])->assertSessionHas('success');

        $this->assertSame('Duplicate', $expense->fresh()->rejection_reason);
        $this->assertSame('0.00', $this->trip->fresh()->total_spend);
    }

    public function test_personal_expenses_stay_private_and_out_of_the_ledger(): void
    {
        [$member, $other] = User::factory()->count(2)->create();
        $mine = $this->addUser($this->trip, $member);
        $this->addUser($this->trip, $other);

        $expense = $this->addExpense($member, $this->trip, $mine, ['title' => 'Secret souvenir', 'split_type' => 'personal', 'splits' => null]);

        $this->assertSame('approved', $expense->approval_status);
        $this->assertSame(0, $expense->splits()->count());
        $this->assertSame('0.00', $this->trip->fresh()->total_spend);
        Mail::assertNothingSent();

        foreach (["/trips/{$this->trip->id}?tab=expenses", '/expenses', '/dashboard', '/activity', "/trips/{$this->trip->id}?tab=activity", '/expenses/export'] as $url) {
            $read = fn (User $user) => ($r = $this->actingAs($user)->get($url)->assertOk()) && str_contains($url, 'export') ? $r->streamedContent() : $r->getContent();
            $this->assertStringContainsString('Secret souvenir', $read($member), "{$url} for its author");
            $this->assertStringContainsString('Secret souvenir', $read($this->owner), "{$url} for the organiser");
            $this->assertStringNotContainsString('Secret souvenir', $read($other), "{$url} for another member");
        }
    }

    public function test_members_cannot_change_expenses_on_closed_trips(): void
    {
        $member = User::factory()->create();
        $membership = $this->addUser($this->trip, $member);
        $expense = $this->addExpense($member, $this->trip, $membership);
        $this->trip->update(['status' => 'completed']);

        $this->postExpense($member, $this->trip, $membership)->assertForbidden();
        $this->actingAs($member)->get("/expenses/{$expense->id}/edit")->assertForbidden();
        $this->actingAs($member)->delete("/expenses/{$expense->id}")->assertForbidden();

        $this->postExpense($this->owner, $this->trip, $this->a)->assertSessionHasNoErrors();
    }

    public function test_search_filters_sorting_and_export_agree(): void
    {
        $this->addExpense($this->owner, $this->trip, $this->a, ['title' => 'Petrol', 'amount' => '500', 'expense_date' => '2026-05-01']);
        $this->addExpense($this->owner, $this->trip, $this->b, ['title' => 'Breakfast', 'amount' => '120', 'expense_date' => '2026-05-03']);
        $this->addExpense($this->owner, $this->trip, $this->b, ['title' => '=HYPERLINK("x")', 'amount' => '80', 'expense_date' => '2026-05-05']);

        $this->actingAs($this->owner);
        $this->get('/expenses?q=break')->assertSee('Breakfast')->assertDontSee('Petrol');
        $this->get("/trips/{$this->trip->id}?tab=expenses&payer={$this->a->id}")->assertSee('Petrol')->assertDontSee('Breakfast');
        $this->get('/expenses?from=2026-05-02&to=2026-05-04')->assertSee('Breakfast')->assertDontSee('Petrol');
        $this->get('/expenses?sort=amount&dir=asc')->assertSeeInOrder(['Breakfast', 'Petrol']);
        $this->get('/expenses?sort=amount&dir=desc')->assertSeeInOrder(['Petrol', 'Breakfast']);
        $this->get('/expenses?mine=1')->assertSee('Petrol')->assertDontSee('Breakfast');

        // Nonsense in the address is ignored instead of crashing
        $this->get('/expenses?from=nope&to=2026-13-45&sort[]=x&dir=sideways&status=zzz&q[]=a')->assertOk()->assertSee('Petrol');

        $csv = $this->get('/expenses/export?q=break')->assertOk()->streamedContent();
        $this->assertStringContainsString('Breakfast', $csv);
        $this->assertStringNotContainsString('Petrol', $csv);

        // Titles cannot smuggle formulas into a spreadsheet
        $this->assertStringContainsString("'=HYPERLINK", $this->get('/expenses/export')->streamedContent());
    }

    public function test_pagination_keeps_filters(): void
    {
        config(['ledger.per_page' => 2]);
        foreach (['One', 'Two', 'Three'] as $title) {
            $this->addExpense($this->owner, $this->trip, $this->a, ['title' => "Snack {$title}"]);
        }

        $this->actingAs($this->owner)->get('/expenses?q=snack')->assertSee('q=snack&amp;page=2', false);
        $this->get('/expenses?q=snack&page=2')->assertOk()->assertSee('3–3');
    }
}
