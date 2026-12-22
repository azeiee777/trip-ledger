<?php

namespace Tests\Feature;

use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Trip\Models\Trip;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

/** Every screen renders, with nothing in it and with a full trip in it. */
class PagesTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function urls(?Trip $trip = null): array
    {
        $urls = ['/dashboard', '/dashboard?period=month', '/dashboard?period=quarter', '/dashboard?period=year', '/dashboard?period=custom&from=2026-01-01&to=2026-12-31',
            '/dashboard?period=custom&from=rubbish', '/dashboard?period[]=x', '/trips?sort[]=x&type[]=y', '/people', '/people?sort[]=x', '/activity', '/trips', '/trips/create', '/expenses', '/expenses/export', '/settlements', '/reports', '/reports?period=year', '/profile'];

        if ($trip) {
            $urls = [...$urls, ...array_map(fn ($tab) => "/trips/{$trip->id}?tab={$tab}", ['overview', 'expenses', 'settlement', 'members', 'itinerary', 'activity', 'bogus']),
                "/trips/{$trip->id}/edit", "/trips/{$trip->id}/report", "/trips/{$trip->id}/export-pdf", "/trips/{$trip->id}?tab=expenses&add=1"];
        }

        return $urls;
    }

    private function busyTrip(User $owner, int $people = 3, int $expenses = 3): Trip
    {
        $trip = $this->makeTrip($owner, ['name' => 'O\'Brien & "friends" <b>']);
        $me = $this->organiser($trip);
        $members = collect(range(1, $people))->map(fn ($i) => $this->addGuest($trip, "Guest {$i}"));

        foreach (range(1, $expenses) as $i) {
            $this->addExpense($owner, $trip, $i % 2 ? $me : $members[0], ['title' => "Meal <i>{$i}</i>", 'amount' => (string) (100 * $i + 0.01), 'expense_date' => now()->subDays($i)->toDateString()]);
        }
        $this->post("/trips/{$trip->id}/settlements/calculate");

        return $trip;
    }

    public function test_public_pages(): void
    {
        foreach (['/', '/login', '/register', '/forgot-password', '/reset-password/token'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/nope')->assertNotFound()->assertSee('Page not found');
        $this->get('/api/v1/trips')->assertNotFound();
    }

    public function test_new_account_sees_helpful_empty_pages(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ($this->urls() as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/dashboard')->assertSee('Plan your first trip');
    }

    public function test_every_page_renders_with_data_and_escapes_names(): void
    {
        $trip = $this->busyTrip(User::factory()->create());

        foreach ($this->urls($trip) as $url) {
            $response = $this->get($url)->assertOk();

            if (! str_contains($url, 'export')) {
                $response->assertDontSee('<b>', false)->assertDontSee('Meal <i>', false);
                $this->assertWellFormed($response->getContent(), $url);
            }
        }
    }

    /** A stray or missing tag can hide half a page without any error, so check with a real HTML parser. */
    private function assertWellFormed(string $html, string $url): void
    {
        libxml_use_internal_errors(true);
        libxml_clear_errors();
        HTMLDocument::createFromString($html);
        $errors = array_map(fn ($e) => trim($e->message)." (line {$e->line})", libxml_get_errors());
        libxml_clear_errors();

        $this->assertSame([], $errors, "{$url} has broken markup");
    }

    public function test_unverified_accounts_are_asked_to_confirm_their_email(): void
    {
        $this->actingAs(User::factory()->unverified()->create());

        $this->get('/dashboard')->assertRedirect('/verify-email');
        $this->get('/verify-email')->assertOk();
        $this->get('/profile')->assertOk()->assertSee('Confirm your email address');
    }

    public function test_query_count_does_not_grow_with_the_data(): void
    {
        $count = function (string $url): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($url)->assertOk();

            return count(DB::getQueryLog());
        };

        $owner = User::factory()->create();
        $small = $this->busyTrip($owner, 3, 3);
        $pages = fn (Trip $trip) => ['/dashboard', '/trips', '/expenses', '/settlements', '/reports', "/trips/{$trip->id}", "/trips/{$trip->id}?tab=expenses", "/trips/{$trip->id}?tab=members", "/trips/{$trip->id}?tab=settlement", "/trips/{$trip->id}/report"];
        $before = array_map($count, $pages($small));

        $large = $this->busyTrip($owner, 12, 15);
        $after = array_map($count, $pages($large));

        foreach ($pages($large) as $i => $url) {
            $this->assertLessThanOrEqual($before[$i] + 3, $after[$i], "{$url} went from {$before[$i]} to {$after[$i]} queries");
            // A fixed ceiling as well, so one page cannot quietly become slow
            $this->assertLessThanOrEqual(34, $after[$i], "{$url} runs {$after[$i]} queries");
        }
    }

    public function test_dashboard_figures_match_the_records(): void
    {
        $this->travelTo('2026-03-31 12:00:00'); // a month end, where naive month arithmetic skips February

        $owner = User::factory()->create();
        $trip = $this->makeTrip($owner);
        $me = $this->organiser($trip);
        $bela = $this->addGuest($trip, 'Bela');
        $this->addExpense($owner, $trip, $me, ['amount' => '1000', 'expense_date' => '2026-02-10']);
        $this->addExpense($owner, $trip, $bela, ['amount' => '300', 'expense_date' => '2026-03-05']);
        $this->addExpense($owner, $trip, $me, ['amount' => '99', 'expense_date' => '2026-03-06', 'split_type' => 'personal', 'splits' => null]);

        $all = $this->get('/dashboard')->viewData('trend');
        $this->assertSame(1300.0, $this->get('/dashboard')->viewData('groupSpend'));
        $this->assertSame(650.0, $this->get('/dashboard')->viewData('myShare'));
        $this->assertSame(1000.0, $this->get('/dashboard')->viewData('myPaid'));
        $this->assertSame(350.0, $this->get('/dashboard')->viewData('owedToYou'));
        $this->assertSame(['Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar'], array_column($all['points'], 'label'));
        $this->assertSame([1000.0, 300.0], array_slice(array_column($all['points'], 'group'), -2));
        $this->assertSame([500.0, 150.0], array_slice(array_column($all['points'], 'mine'), -2));

        $month = $this->get('/dashboard?period=month');
        $this->assertSame(300.0, $month->viewData('groupSpend'));
        $this->assertCount(31, $month->viewData('trend')['points']);
        // A balance is what is owed today, whatever period is selected
        $this->assertSame(350.0, $month->viewData('owedToYou'));
    }

    public function test_today_follows_the_display_timezone(): void
    {
        $this->travelTo('2026-03-31 20:00:00'); // 1:30 am on 1 April in India
        $trip = $this->makeTrip(User::factory()->create());

        $this->get("/trips/{$trip->id}?tab=expenses")->assertSee('value="2026-04-01"', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
