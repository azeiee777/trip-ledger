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
}
