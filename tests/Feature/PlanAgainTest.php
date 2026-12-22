<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class PlanAgainTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    public function test_a_new_trip_can_start_with_the_same_people(): void
    {
        $me = User::factory()->create();
        $old = $this->makeTrip($me, ['name' => 'Goa 2026', 'destination' => 'Palolem', 'trip_type' => 'flight']);
        $old->update(['budget' => 40000]);
        $this->organiser($old);
        $bela = $this->addGuest($old, 'Bela');
        $gone = $this->addGuest($old, 'Chirag');
        $gone->update(['is_active' => false]);

        $page = $this->actingAs($me)->get(route('trips.create', ['from' => $old->id]))->assertOk();
        $page->assertSee('Starting from Goa 2026');
        $page->assertSee('value="Palolem"', false);
        $page->assertViewHas('picked', [$bela->person_id]);

        $this->get(route('trips.show', $old))->assertSee(route('trips.create', ['from' => $old->id]));
    }

    public function test_someone_elses_trip_cannot_be_copied(): void
    {
        $theirs = $this->makeTrip(User::factory()->create(), ['destination' => 'Secret place']);

        $this->actingAs(User::factory()->create())->get(route('trips.create', ['from' => $theirs->id]))
            ->assertOk()->assertDontSee('Secret place')->assertDontSee('Starting from');
    }
}
