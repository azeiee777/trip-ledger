<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Trip\Models\Trip;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    public function test_a_trip_says_where_it_is_in_time(): void
    {
        // Still the 20th in UTC, already the 21st in India
        $this->travelTo(Carbon::parse('2026-12-20 20:00', 'UTC'));
        $label = fn (?string $start, ?string $end) => (new Trip(['start_date' => $start, 'end_date' => $end]))->timing_label;

        $this->assertSame('Day 1 of 5', $label('2026-12-21', '2026-12-25'));
        $this->assertSame('Day 3 of 3', $label('2026-12-19', '2026-12-21'));
        $this->assertSame('Day 1 of 1', $label('2026-12-21', null));
        $this->assertSame('Tomorrow', $label('2026-12-22', '2026-12-25'));
        $this->assertSame('In 10 days', $label('2026-12-31', null));
        $this->assertSame('18 – 20 Dec 2026', $label('2026-12-18', '2026-12-20'));
        $this->assertNull($label(null, null));
    }

    public function test_the_sidebar_marks_the_page_and_the_trip_you_are_on(): void
    {
        $user = User::factory()->create();
        config(['ledger.admins' => []]);
        $trip = $this->makeTrip($user, ['name' => 'Goa', 'status' => 'ongoing', 'start_date' => null, 'end_date' => null]);
        $this->organiser($trip);

        $current = function (string $url): array {
            preg_match_all('/<a href="[^"]*" class="nav-link[^"]*"\s+aria-current="page"\s+title="([^"]+)"/', $this->get($url)->assertOk()->getContent(), $found);

            return array_values(array_unique($found[1]));
        };

        $this->actingAs($user);
        $this->assertSame(['Dashboard'], $current('/dashboard'));
        $this->assertSame(['Activity'], $current('/activity'));
        $this->assertSame(['Account settings'], $current('/profile'));
        $this->assertSame(['Trips'], $current("/trips/{$trip->id}"));

        $this->get("/trips/{$trip->id}")->assertSee('nav-link nav-trip is-open', false)->assertSee('Open trips')->assertDontSee('Owner console');
        $this->get('/dashboard')->assertDontSee('nav-link nav-trip is-open', false);
    }

    public function test_open_trips_are_listed_by_what_comes_next(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 06:00', 'UTC'));
        $user = User::factory()->create();

        foreach ([
            ['No dates', 'upcoming', null], ['Next year', 'upcoming', '2027-02-01'], ['This weekend', 'upcoming', '2026-12-12'],
            ['On it now', 'ongoing', '2026-12-08'], ['Over', 'completed', '2026-11-01'],
        ] as [$name, $status, $start]) {
            $this->organiser($this->makeTrip($user, ['name' => $name, 'status' => $status, 'start_date' => $start, 'end_date' => null]));
        }

        preg_match_all('/class="nav-link nav-trip"\s+title="([^"]+)"/', $this->actingAs($user)->get('/people')->assertOk()->getContent(), $found);

        // Listed twice: in the sidebar and in the phone menu
        $this->assertSame(['On it now', 'This weekend', 'Next year', 'No dates'], array_values(array_unique($found[1])));
    }
}
