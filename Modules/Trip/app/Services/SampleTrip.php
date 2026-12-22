<?php

namespace Modules\Trip\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Category;
use Modules\Core\Services\ExpenseSplitService;
use Modules\Core\Services\SettlementEngine;
use Modules\Core\Support\LocalTime;
use Modules\Member\Models\Person;
use Modules\Trip\Models\Trip;

/**
 * A ready-made trip for someone who has just signed up, so they can see
 * splits, balances and settling up before entering their own. Its people are
 * marked "(sample)" and are removed again with the trip.
 */
class SampleTrip
{
    public const SUFFIX = ' (sample)';

    public function __construct(
        private ExpenseSplitService $splits,
        private SettlementEngine $engine,
    ) {}

    public function createFor(User $user): Trip
    {
        return DB::transaction(function () use ($user) {
            $today = LocalTime::now();
            $trip = Trip::create([
                'user_id' => $user->id,
                'name' => 'Goa long weekend',
                'destination' => 'Goa',
                'description' => "A sample trip to try things out. Change anything, then delete it from the trip's edit page.",
                'trip_type' => 'flight',
                'status' => 'ongoing',
                'start_date' => $today->subDays(2)->toDateString(),
                'end_date' => $today->addDay()->toDateString(),
                'budget' => 60000,
                'is_sample' => true,
            ]);

            $me = $trip->members()->create(['user_id' => $user->id, 'role' => 'admin', 'invite_status' => 'accepted', 'is_active' => true, 'joined_at' => now()]);
            [$riya, $kabir, $meera] = collect(['Riya', 'Kabir', 'Meera'])->map(fn ($name) => $trip->members()->create([
                'guest_name' => $name.self::SUFFIX, 'role' => 'member', 'invite_status' => 'accepted', 'is_active' => true, 'joined_at' => now(),
            ]))->all();

            $category = fn (string $name) => Category::where('name', $name)->value('id');
            $all = [$me->id => 1, $riya->id => 1, $kabir->id => 1, $meera->id => 1];

            foreach ([
                [$me, 'Flights to Goa', 24000, 'equal', $all, 'Miscellaneous', 2],
                [$meera, 'Villa in Assagao, 3 nights', 18000, 'equal', $all, 'Hotel / Stay', 2],
                [$riya, 'Dinner at the beach shack', 3600, 'custom', [$me->id => 1000, $riya->id => 800, $kabir->id => 1200, $meera->id => 600], 'Food & Drinks', 1],
                [$kabir, 'Scooters for two days', 1800, 'equal', [$me->id => 1, $kabir->id => 1, $meera->id => 1], 'CNG / Petrol', 1],
                [$me, 'Groceries and water', 1450, 'percentage', [$me->id => 40, $riya->id => 20, $kabir->id => 20, $meera->id => 20], 'Food & Drinks', 1],
                [$riya, 'Parasailing', 6000, 'equal', [$me->id => 1, $riya->id => 1, $kabir->id => 1], 'Adventure', 0],
            ] as [$payer, $title, $amount, $type, $shares, $categoryName, $daysAgo]) {
                $this->splits->createWithSplits($trip, [
                    'trip_id' => $trip->id,
                    'paid_by_member_id' => $payer->id,
                    'category_id' => $category($categoryName),
                    'title' => $title,
                    'amount' => $amount,
                    'split_type' => $type,
                    'expense_date' => $today->subDays($daysAgo)->toDateString(),
                    'created_by' => $user->id,
                    'approval_status' => 'approved',
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ], $shares);
            }

            $this->engine->generateSettlements($trip);

            return $trip;
        });
    }

    /** People added only for a sample trip go when it goes. */
    public function cleanUp(Trip $trip): void
    {
        Person::whereNull('user_id')
            ->where('created_by', $trip->user_id)
            ->where('name', 'like', '%'.self::SUFFIX)
            ->whereIn('id', $trip->members()->pluck('person_id')->filter())
            ->whereDoesntHave('memberships', fn ($m) => $m->where('trip_id', '!=', $trip->id))
            ->get()
            ->each->delete();
    }
}
