<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Member\Models\Person;
use Modules\Trip\Models\Trip;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class SampleTripTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    public function test_a_new_account_can_try_a_sample_trip_and_delete_it_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertSee('Try a sample trip');
        $this->post(route('trips.sample'))->assertRedirect();

        $trip = Trip::where('user_id', $user->id)->sole();
        $this->assertTrue($trip->is_sample);
        $this->assertSame(4, $trip->members()->count());
        $this->assertSame(6, $trip->expenses()->count());
        $this->assertSame('54850.00', $trip->fresh()->total_spend);
        $this->assertBalanced($trip);
        $this->assertGreaterThan(0, $trip->settlements()->count());
        $this->get(route('trips.show', $trip))->assertSee('This is a sample trip');

        // Asking again opens the same sample instead of making another
        $this->post(route('trips.sample'))->assertRedirect(route('trips.show', $trip));
        $this->assertSame(1, Trip::where('user_id', $user->id)->count());

        // A real trip with a sample person keeps that person
        $real = $this->makeTrip($user);
        $real->members()->create(['person_id' => Person::where('name', 'Riya (sample)')->value('id'), 'guest_name' => 'Riya (sample)', 'role' => 'member', 'invite_status' => 'accepted', 'is_active' => true]);

        $this->delete(route('trips.destroy', $trip))->assertRedirect();
        $this->assertSoftDeleted($trip);
        $this->assertSame(['Riya (sample)'], Person::whereNull('user_id')->where('created_by', $user->id)->pluck('name')->all());
    }

    public function test_sample_trips_are_left_out_of_the_owner_figures(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        config(['ledger.admins' => [$user->id]]);
        $this->actingAs($user)->post(route('trips.sample'));

        $this->get('/admin')->assertOk()->assertSee('₹0.00')->assertDontSee('₹54,850.00');
    }
}
