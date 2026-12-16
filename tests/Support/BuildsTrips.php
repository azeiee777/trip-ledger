<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Modules\Core\Models\Category;
use Modules\Core\Services\SettlementEngine;
use Modules\Expense\Models\Expense;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;

/** Sets up trips through the same HTTP endpoints the browser uses. */
trait BuildsTrips
{
    protected function makeTrip(User $owner, array $attributes = []): Trip
    {
        $this->actingAs($owner)->post('/trips', [
            'name' => 'Test trip', 'trip_type' => 'road_trip', 'status' => 'ongoing', ...$attributes,
        ])->assertSessionHasNoErrors()->assertRedirect();

        return Trip::latest('id')->first();
    }

    protected function organiser(Trip $trip): TripMember
    {
        return $trip->members()->where('role', 'admin')->first();
    }

    protected function addGuest(Trip $trip, string $name): TripMember
    {
        $this->actingAs($trip->owner)->post("/trips/{$trip->id}/members", ['guest_name' => $name])->assertSessionHasNoErrors();

        return $trip->members()->where('guest_name', $name)->first();
    }

    protected function addUser(Trip $trip, User $user): TripMember
    {
        return $trip->members()->create([
            'user_id' => $user->id, 'role' => 'member', 'invite_status' => 'accepted', 'is_active' => true, 'joined_at' => now(),
        ]);
    }

    protected function postExpense(User $as, Trip $trip, TripMember $payer, array $attributes = []): TestResponse
    {
        return $this->actingAs($as)->post("/trips/{$trip->id}/expenses", [
            '_form' => 'expense',
            '_submission' => (string) Str::uuid(),
            'title' => 'Dinner',
            'amount' => '300.00',
            'expense_date' => '2026-05-10',
            'category_id' => Category::firstOrCreate(['name' => 'Food'], ['icon' => 'utensils'])->id,
            'paid_by_member_id' => $payer->id,
            'split_type' => 'equal',
            'splits' => $trip->activeMembers()->pluck('id')->mapWithKeys(fn ($id) => [$id => 1])->all(),
            ...$attributes,
        ]);
    }

    protected function addExpense(User $as, Trip $trip, TripMember $payer, array $attributes = []): Expense
    {
        $this->postExpense($as, $trip, $payer, $attributes)->assertSessionHasNoErrors();

        return Expense::latest('id')->first();
    }

    /** Shares by member ID, as strings with two decimals. */
    protected function shares(Expense $expense): array
    {
        return $expense->splits()->orderBy('trip_member_id')->pluck('share_amount', 'trip_member_id')->all();
    }

    /** Net balance by member ID: positive gets money back. Always sums to zero on a healthy trip. */
    protected function nets(Trip $trip): array
    {
        return app(SettlementEngine::class)->ledger($trip)->map->net->all();
    }

    protected function assertBalanced(Trip $trip): void
    {
        $this->assertEqualsWithDelta(0, array_sum($this->nets($trip)), 0.001, 'Balances on the trip must add up to zero.');
    }
}
