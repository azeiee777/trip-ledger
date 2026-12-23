<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Support\Currencies;
use Modules\Expense\Models\Expense;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class ForeignCurrencyTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    private User $owner;

    private Trip $trip;

    private TripMember $a;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->owner = User::factory()->create();
        $this->trip = $this->makeTrip($this->owner, ['trip_type' => 'international']);
        $this->a = $this->organiser($this->trip);
        $this->addGuest($this->trip, 'Bela');
        $this->addGuest($this->trip, 'Chirag');
    }

    public function test_a_foreign_amount_is_converted_on_the_server_and_split_in_rupees(): void
    {
        // The amount the browser sends is ignored: the server works it out
        $expense = $this->addExpense($this->owner, $this->trip, $this->a, [
            'amount' => '1.00', 'currency' => 'usd', 'original_amount' => '45.50', 'exchange_rate' => '83.215',
        ]);

        $this->assertSame('USD', $expense->currency);
        $this->assertSame('45.50', $expense->original_amount);
        $this->assertSame('3786.28', $expense->amount); // 45.50 × 83.215 = 3786.2825
        $this->assertSame(378628, collect($this->shares($expense))->sum(fn ($s) => (int) round($s * 100)));
        $this->assertBalanced($this->trip);

        $this->get(route('trips.show', ['trip' => $this->trip, 'tab' => 'expenses']))->assertSee('$45.50');
    }

    public function test_the_rate_is_required_and_rupee_expenses_carry_no_foreign_details(): void
    {
        $this->postExpense($this->owner, $this->trip, $this->a, ['currency' => 'EUR', 'original_amount' => '20'])
            ->assertSessionHasErrors('exchange_rate');
        $this->postExpense($this->owner, $this->trip, $this->a, ['currency' => 'XYZ', 'original_amount' => '20', 'exchange_rate' => '2'])
            ->assertSessionHasErrors('currency');
        $this->assertSame(0, Expense::count());

        $expense = $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '300.00', 'currency' => 'INR', 'original_amount' => '5', 'exchange_rate' => '90']);
        $this->assertSame('300.00', $expense->amount);
        $this->assertNull($expense->currency);
        $this->assertNull($expense->original_amount);
    }

    public function test_new_expenses_start_in_the_currency_of_the_one_before(): void
    {
        $form = fn () => str_replace('\\u0022', '"', $this->actingAs($this->owner)->get(route('trips.show', ['trip' => $this->trip, 'tab' => 'expenses']))->getContent());

        $this->addExpense($this->owner, $this->trip, $this->a, ['currency' => 'THB', 'original_amount' => '1000', 'exchange_rate' => '2.45']);
        $this->assertSame('2450.00', Expense::first()->amount);
        $this->assertStringContainsString('"currency":"THB"', $form());

        // Back home and paying in rupees again
        $this->addExpense($this->owner, $this->trip, $this->a);
        $this->assertStringContainsString('"currency":"INR"', $form());
    }

    public function test_conversion_rounds_to_the_nearest_paisa(): void
    {
        $this->assertSame('0.01', Currencies::toRupees('0.01', '0.5'));   // 0.5 paise rounds up
        $this->assertSame('8350.00', Currencies::toRupees('100', '83.5'));
        $this->assertSame('5.50', Currencies::toRupees('25000', '0.00022'));
        $this->assertSame('3786.28', Currencies::toRupees('45.50', '83.215'));
    }
}
