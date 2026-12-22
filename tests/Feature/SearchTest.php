<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    public function test_search_finds_only_what_the_user_can_open(): void
    {
        Mail::fake();
        $me = User::factory()->create();
        $other = User::factory()->create();

        $mine = $this->makeTrip($me, ['name' => 'Goa beach week', 'destination' => 'Palolem']);
        $payer = $this->organiser($mine);
        $this->addGuest($mine, 'Goanna Rao');
        $this->addExpense($me, $mine, $payer, ['title' => 'Goan fish thali']);

        $theirs = $this->makeTrip($other, ['name' => 'Goa secret trip']);
        $this->addExpense($other, $theirs, $this->organiser($theirs), ['title' => 'Goa secret dinner']);

        $results = collect($this->actingAs($me)->getJson('/search?q=goa')->assertOk()->json('results'));

        $this->assertEqualsCanonicalizing(['Goa beach week', 'Goanna Rao', 'Goan fish thali'], $results->pluck('title')->all());
        $this->assertSame(['Trips', 'People', 'Expenses'], $results->pluck('group')->all());
        $this->assertNotContains('Goa secret trip', $results->pluck('title'));

        $this->getJson('/search?q=palolem')->assertJsonPath('results.0.title', 'Goa beach week');
        $this->getJson('/search?q=g')->assertExactJson(['results' => []]);
        $this->getJson('/search?q=%25')->assertExactJson(['results' => []]);
        $this->get('/dashboard')->assertSee('quick-search');
    }

    public function test_search_needs_an_account(): void
    {
        $this->getJson('/search?q=goa')->assertUnauthorized();
    }
}
