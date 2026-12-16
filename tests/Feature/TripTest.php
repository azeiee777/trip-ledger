<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\CarGroup;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripStop;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class TripTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->owner = User::factory()->create();
    }

    public function test_creating_a_trip_makes_the_creator_its_organiser(): void
    {
        $trip = $this->makeTrip($this->owner, ['name' => 'Goa', 'start_date' => '2026-12-28', 'end_date' => '2027-01-02']);

        $this->assertSame($this->owner->id, $this->organiser($trip)->user_id);
        $this->assertSame(1, $trip->member_count);
        $this->assertSame('28 Dec 2026 – 2 Jan 2027', $trip->date_range);
    }

    public function test_trip_validation(): void
    {
        $this->actingAs($this->owner)->post('/trips', ['name' => '', 'trip_type' => 'spaceship', 'status' => 'ongoing', 'start_date' => '2026-05-10', 'end_date' => '2026-05-01'])
            ->assertSessionHasErrors(['name', 'trip_type', 'end_date']);
        $this->assertSame(0, Trip::count());
    }

    public function test_editing_and_deleting_a_trip(): void
    {
        $trip = $this->makeTrip($this->owner);

        $this->put("/trips/{$trip->id}", ['name' => 'Renamed', 'trip_type' => 'family', 'status' => 'completed'])->assertRedirect("/trips/{$trip->id}");
        $this->assertSame(['Renamed', 'completed'], [$trip->refresh()->name, $trip->status]);

        $this->delete("/trips/{$trip->id}")->assertRedirect('/trips');
        $this->assertSoftDeleted($trip);
        $this->get("/trips/{$trip->id}")->assertNotFound();
        $this->get('/trips')->assertDontSee('Renamed</span>', false);
    }

    public function test_list_search_filters_and_pages_work_together(): void
    {
        foreach (range(1, 14) as $i) {
            $this->makeTrip($this->owner, ['name' => "Beach {$i}", 'status' => 'completed']);
        }
        $this->makeTrip($this->owner, ['name' => 'Snow', 'destination' => 'Manali', 'status' => 'upcoming', 'trip_type' => 'flight']);

        $this->get('/trips?status=completed')->assertDontSee('Manali')->assertSee('status=completed&amp;page=2', false);
        $this->get('/trips?status=completed&page=2')->assertSee('Beach 1')->assertDontSee('Manali');
        $this->get('/trips?q=manali')->assertSee('Manali')->assertDontSee('Beach 1');
        $this->get('/trips?status=active')->assertSee('Manali')->assertDontSee('Beach 1');
        $this->get('/trips?type=flight&status=completed')->assertSee('No trips match');
        $this->get('/trips?status[]=x&type=bogus&sort=bogus')->assertOk();
    }

    public function test_itinerary_lists_stops_in_time_order_and_edits_them(): void
    {
        $trip = $this->makeTrip($this->owner);
        $stop = fn (array $data) => $this->post("/trips/{$trip->id}/stops", ['place_type' => 'other', 'visit_date' => '2026-05-10', ...$data]);

        $stop(['name' => 'Evening aarti', 'visit_time' => '18:30'])->assertSessionHasNoErrors();
        $stop(['name' => 'Breakfast', 'visit_time' => '08:15'])->assertSessionHasNoErrors();
        $stop(['name' => 'Anytime walk'])->assertSessionHasNoErrors();

        $this->get("/trips/{$trip->id}?tab=itinerary")->assertOk()->assertSeeInOrder(['Breakfast', '8:15 AM', 'Evening aarti', '6:30 PM', 'Anytime walk']);

        $first = TripStop::where('name', 'Breakfast')->first();
        $this->put("/trips/{$trip->id}/stops/{$first->id}", ['name' => 'Late breakfast', 'place_type' => 'restaurant', 'visit_time' => ''])->assertSessionHasNoErrors();
        $this->assertSame(['Late breakfast', null], [$first->refresh()->name, $first->visit_time]);

        $this->delete("/trips/{$trip->id}/stops/{$first->id}")->assertSessionHas('success');
        $this->assertModelMissing($first);

        $stop(['name' => ''])->assertSessionHasErrorsIn('stop', 'name');
    }

    public function test_stops_only_link_to_shared_expenses_of_the_same_trip(): void
    {
        $trip = $this->makeTrip($this->owner);
        $me = $this->organiser($trip);
        $shared = $this->addExpense($this->owner, $trip, $me);
        $personal = $this->addExpense($this->owner, $trip, $me, ['split_type' => 'personal', 'splits' => null]);
        $other = $this->makeTrip($this->owner);
        $foreign = $this->addExpense($this->owner, $other, $this->organiser($other));

        $link = fn ($expense) => $this->post("/trips/{$trip->id}/stops", ['name' => 'Stop', 'place_type' => 'other', 'expense_id' => $expense->id]);
        $link($personal)->assertSessionHasErrorsIn('stop', 'expense_id');
        $link($foreign)->assertSessionHasErrorsIn('stop', 'expense_id');
        $link($shared)->assertSessionHasNoErrors();
    }

    public function test_outsiders_cannot_read_or_change_anything(): void
    {
        $trip = $this->makeTrip($this->owner);
        $me = $this->organiser($trip);
        $guest = $this->addGuest($trip, 'Bela');
        $expense = $this->addExpense($this->owner, $trip, $me);
        $this->post("/trips/{$trip->id}/settlements/calculate");
        $settlement = Settlement::first();
        $stop = $trip->stops()->create(['name' => 'Stop', 'place_type' => 'other']);
        $car = CarGroup::create(['trip_id' => $trip->id, 'name' => 'Car', 'member_ids' => [$me->id]]);

        $requests = [
            ['get', "/trips/{$trip->id}"], ['get', "/trips/{$trip->id}?tab=expenses"], ['get', "/trips/{$trip->id}/edit"], ['get', "/trips/{$trip->id}/report"],
            ['get', "/trips/{$trip->id}/export-pdf"], ['get', "/trips/{$trip->id}/settlements"], ['put', "/trips/{$trip->id}"], ['delete', "/trips/{$trip->id}"],
            ['post', "/trips/{$trip->id}/expenses"], ['get', "/expenses/{$expense->id}/edit"], ['put', "/expenses/{$expense->id}"], ['delete', "/expenses/{$expense->id}"],
            ['post', "/expenses/{$expense->id}/approve"], ['post', "/expenses/{$expense->id}/reject"],
            ['post', "/trips/{$trip->id}/members"], ['put', "/trips/{$trip->id}/members/{$guest->id}"], ['delete', "/trips/{$trip->id}/members/{$guest->id}"],
            ['patch', "/trips/{$trip->id}/members/{$guest->id}/toggle"], ['patch', "/trips/{$trip->id}/members/{$guest->id}/email"], ['post', "/trips/{$trip->id}/members/{$guest->id}/resend-invite"],
            ['post', "/trips/{$trip->id}/invite-link/reset"], ['post', "/trips/{$trip->id}/car-groups"], ['delete', "/trips/{$trip->id}/car-groups/{$car->id}"],
            ['post', "/trips/{$trip->id}/settlements/calculate"], ['patch', "/settlements/{$settlement->id}/mark-paid"], ['patch', "/settlements/{$settlement->id}/reopen"],
            ['post', "/trips/{$trip->id}/stops"], ['put', "/trips/{$trip->id}/stops/{$stop->id}"], ['delete', "/trips/{$trip->id}/stops/{$stop->id}"],
        ];

        $this->actingAs(User::factory()->create());
        foreach ($requests as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        foreach (['/dashboard', '/trips', '/expenses', '/settlements', '/reports', '/activity', "/expenses?trip={$trip->id}"] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Dinner');
        }

        auth()->logout();
        foreach ($requests as [$method, $url]) {
            $this->{$method}($url)->assertRedirect('/login');
        }
    }

    public function test_members_can_read_but_not_manage(): void
    {
        $trip = $this->makeTrip($this->owner);
        $friend = User::factory()->create();
        $this->addUser($trip, $friend);

        $this->actingAs($friend);
        foreach (['overview', 'expenses', 'settlement', 'members', 'itinerary', 'activity'] as $tab) {
            $this->get("/trips/{$trip->id}?tab={$tab}")->assertOk()->assertDontSee('Edit trip');
        }
        $this->get("/trips/{$trip->id}/report")->assertOk();
        $this->get("/trips/{$trip->id}/edit")->assertForbidden();
        $this->post("/trips/{$trip->id}/members", ['guest_name' => 'X'])->assertForbidden();
        $this->delete("/trips/{$trip->id}")->assertForbidden();
    }

    public function test_children_of_another_trip_cannot_be_reached_through_your_own(): void
    {
        $theirs = $this->makeTrip(User::factory()->create());
        $member = $this->organiser($theirs);
        $stop = $theirs->stops()->create(['name' => 'Stop', 'place_type' => 'other']);
        $car = CarGroup::create(['trip_id' => $theirs->id, 'name' => 'Car', 'member_ids' => []]);
        $mine = $this->makeTrip($this->owner);

        $this->delete("/trips/{$mine->id}/members/{$member->id}")->assertNotFound();
        $this->patch("/trips/{$mine->id}/members/{$member->id}/toggle")->assertNotFound();
        $this->delete("/trips/{$mine->id}/stops/{$stop->id}")->assertNotFound();
        $this->delete("/trips/{$mine->id}/car-groups/{$car->id}")->assertNotFound();
    }
}
