<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Expense\Models\Expense;
use Modules\Member\Models\Person;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;
use Tests\TestCase;

class ImportTripsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->owner = User::factory()->create(['name' => 'Asha Rao', 'email' => 'asha@example.com']);
    }

    private function trip(array $changes = []): array
    {
        return array_replace([
            'name' => 'Hill trip', 'destination' => 'Hills', 'trip_type' => 'road_trip',
            'start_date' => null, 'end_date' => null, 'listed_on' => '2024-02-01',
            'owner_name' => 'Asha', 'people' => ['Ravi', 'Meena'],
            'cars' => ['Asha’s car' => ['Asha', 'Ravi']],
            'expenses' => [
                ['title' => 'Fuel', 'amount' => 1000, 'paid_by' => 'Asha', 'category' => 'CNG / Petrol', 'expense_date' => '2024-02-01', 'car' => 'Asha’s car'],
                ['title' => 'Lunch', 'amount' => 300, 'paid_by' => 'Ravi', 'category' => 'Food & Drinks', 'expense_date' => '2024-02-01', 'shared_by' => ['Asha', 'Ravi', 'Meena']],
                ['title' => 'Stay', 'amount' => 800, 'paid_by' => 'Asha', 'category' => 'Hotel / Stay', 'expense_date' => '2024-02-01', 'shared_by' => ['Asha' => 1, 'Ravi' => 1, 'Meena' => 2]],
                ['title' => 'Gift', 'amount' => 250, 'paid_by' => 'Meena', 'category' => 'Personal', 'expense_date' => '2024-02-01', 'personal' => true],
            ],
            'payments' => [['from' => 'Meena', 'to' => 'Asha', 'amount' => 100]],
            'expected' => [
                'total' => 2100,
                'paid' => ['Asha' => 1800, 'Ravi' => 300],
                'balance' => ['Asha' => 900, 'Ravi' => -500, 'Meena' => -400],
            ],
        ], $changes);
    }

    private function import(array $trips, array $options = [])
    {
        $file = tempnam(sys_get_temp_dir(), 'trips');
        file_put_contents($file, json_encode(['owner_email' => 'asha@example.com', 'trips' => $trips]));

        return $this->artisan('ledger:import', ['file' => $file, ...$options]);
    }

    public function test_it_brings_in_people_expenses_and_payments(): void
    {
        $ravi = Person::create(['name' => 'ravi', 'created_by' => $this->owner->id, 'email' => 'ravi@example.com']);

        $this->import([$this->trip()])->assertSuccessful();

        $trip = Trip::sole();
        $this->assertSame(['2100.00', 'completed', '2024-02-01'], [$trip->total_spend, $trip->status, $trip->created_at->toDateString()]);
        $this->assertSame(['per_car', 'equal', 'percentage', 'personal'], Expense::orderBy('id')->pluck('split_type')->all());

        // Known people are reused, and old trips never send or leave an invite
        $this->assertTrue($trip->members()->where('person_id', $ravi->id)->exists());
        $this->assertSame(0, TripMember::where('invite_status', 'pending')->count());
        Mail::assertNothingOutgoing();

        // Meena's payment counts, and the plan asks only for the rest
        $row = Settlement::where('paid_amount', '>', 0)->sole();
        $this->assertSame(['500.00', '100.00', 'partial'], [$row->amount, $row->paid_amount, $row->status]);

        $this->actingAs($this->owner)->get("/trips/{$trip->id}?tab=settlement")->assertOk();
    }

    public function test_running_it_again_changes_nothing(): void
    {
        $this->import([$this->trip()])->assertSuccessful();
        $this->import([$this->trip()])->expectsOutputToContain('skipped')->assertSuccessful();

        $this->assertSame([1, 4], [Trip::count(), Expense::count()]);
    }

    public function test_a_check_saves_nothing(): void
    {
        $this->import([$this->trip()], ['--check' => true])->assertSuccessful();

        $this->assertSame([0, 0, 1], [Trip::count(), Expense::count(), Person::count()]);
    }

    public function test_one_wrong_total_undoes_every_trip(): void
    {
        $wrong = $this->trip(['name' => 'Second trip']);
        $wrong['expected']['balance']['Ravi'] = -450;

        $this->import([$this->trip(), $wrong])->assertFailed();

        $this->assertSame([0, 0, 0], [Trip::count(), Expense::count(), Settlement::count()]);
    }
}
