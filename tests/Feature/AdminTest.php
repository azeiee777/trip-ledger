<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    public function test_only_owners_open_the_console(): void
    {
        Mail::fake();
        [$owner, $someone] = User::factory()->count(2)->create();
        config(['ledger.admins' => [$owner->id]]);

        $trip = $this->makeTrip($someone, ['name' => 'Private family trip']);
        $this->addExpense($someone, $trip, $this->organiser($trip), ['amount' => '1234.50', 'title' => 'Secret dinner']);

        $this->actingAs($someone)->get('/admin')->assertForbidden();
        $this->actingAs($someone)->get('/dashboard')->assertDontSee('Owner console');

        $this->actingAs($owner)->get('/dashboard')->assertSee('Owner console');
        $this->get('/admin')->assertOk()
            ->assertSee('Sign-ups per week')
            ->assertSee('₹1,234.50')
            ->assertSee('Server health')
            ->assertDontSee('Private family trip')
            ->assertDontSee('Secret dinner')
            ->assertDontSee($someone->email);
    }

    public function test_nobody_is_an_owner_unless_configured(): void
    {
        config(['ledger.admins' => []]);
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        auth()->logout();
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_public_pages_load(): void
    {
        $this->get('/')->assertOk()->assertSee('Free while we grow')->assertSee(route('privacy'));
        $this->get('/privacy')->assertOk()->assertSee('What we store');
        $this->get('/terms')->assertOk()->assertSee('Terms of use');
    }
}
