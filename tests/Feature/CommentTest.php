<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Expense\Models\ExpenseComment;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    public function test_people_on_the_trip_can_comment_and_remove_their_own_comments(): void
    {
        Mail::fake();
        [$owner, $friend, $stranger] = User::factory()->count(3)->create();
        $trip = $this->makeTrip($owner);
        $payer = $this->organiser($trip);
        $this->addUser($trip, $friend);
        $expense = $this->addExpense($owner, $trip, $payer, ['title' => 'Houseboat']);

        $this->actingAs($friend)->post(route('expenses.comments.store', $expense), ['body' => 'Was breakfast included?'])
            ->assertRedirect(route('trips.show', ['trip' => $trip, 'tab' => 'expenses', 'open' => $expense->id]).'#expense-'.$expense->id);
        $this->actingAs($owner)->post(route('expenses.comments.store', $expense), ['body' => 'Yes, and dinner.']);

        $page = $this->get(route('trips.show', ['trip' => $trip, 'tab' => 'expenses', 'open' => $expense->id]));
        $page->assertSee('Was breakfast included?')->assertSee('Yes, and dinner.');
        $this->assertSame(2, $expense->comments()->count());

        $this->actingAs($stranger)->post(route('expenses.comments.store', $expense), ['body' => 'hi'])->assertForbidden();
        $this->actingAs($friend)->post(route('expenses.comments.store', $expense), ['body' => ''])->assertSessionHasErrors('body');

        $ownerComment = ExpenseComment::where('user_id', $owner->id)->first();
        $friendComment = ExpenseComment::where('user_id', $friend->id)->first();
        $this->actingAs($friend)->delete(route('expenses.comments.destroy', $ownerComment))->assertForbidden();
        $this->actingAs($friend)->delete(route('expenses.comments.destroy', $friendComment))->assertRedirect();
        $this->assertSoftDeleted($friendComment);
        $this->actingAs($owner)->delete(route('expenses.comments.destroy', $ownerComment))->assertRedirect();

        $this->get(route('trips.show', ['trip' => $trip, 'tab' => 'activity']))->assertOk()->assertSee('commented on Houseboat');
    }

    public function test_personal_expenses_take_comments_only_from_whoever_can_see_them(): void
    {
        Mail::fake();
        [$owner, $friend] = User::factory()->count(2)->create();
        $trip = $this->makeTrip($owner);
        $this->organiser($trip);
        $mine = $this->addUser($trip, $friend);
        $expense = $this->addExpense($friend, $trip, $mine, ['split_type' => 'personal', 'splits' => null]);

        $this->actingAs($friend)->post(route('expenses.comments.store', $expense), ['body' => 'Note to self'])->assertRedirect();
        $this->actingAs($owner)->post(route('expenses.comments.store', $expense), ['body' => 'Seen'])->assertRedirect();
        $this->actingAs(User::factory()->create())->post(route('expenses.comments.store', $expense), ['body' => 'x'])->assertForbidden();
    }

    public function test_commenting_returns_to_the_same_page_of_the_list(): void
    {
        Mail::fake();
        $owner = User::factory()->create();
        $trip = $this->makeTrip($owner);
        $expense = $this->addExpense($owner, $trip, $this->organiser($trip));
        $send = fn (string $from) => $this->actingAs($owner)->from($from)->post(route('expenses.comments.store', $expense), ['body' => 'Hi']);

        $send(url("/trips/{$trip->id}?tab=expenses&page=3&q=din"))
            ->assertRedirect(url("/trips/{$trip->id}?tab=expenses&page=3&q=din&open={$expense->id}")."#expense-{$expense->id}");
        $send(url('/expenses?page=2'))->assertRedirect(url("/expenses?page=2&open={$expense->id}")."#expense-{$expense->id}");
        $send('https://elsewhere.example/trips/1')->assertRedirect(route('trips.show', ['trip' => $trip, 'tab' => 'expenses', 'open' => $expense->id])."#expense-{$expense->id}");
    }
}
