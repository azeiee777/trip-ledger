<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Modules\Core\Mail\TripInviteMail;
use Modules\Member\Models\Person;
use Modules\Member\Services\PersonLedger;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class PeopleTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    private User $asha;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->asha = User::factory()->create(['name' => 'Asha', 'email' => 'asha@example.com']);
    }

    private function person(string $name): Person
    {
        return Person::where('name', $name)->sole();
    }

    private function runBackfill(): void
    {
        $file = 'Modules/Member/database/migrations/2026_12_17_100002_save_existing_trip_members_as_people.php';
        (require base_path($file))->up();
    }

    public function test_every_account_is_a_person_and_stays_in_sync(): void
    {
        $this->assertSame('asha@example.com', $this->asha->person->email);

        $this->actingAs($this->asha)->patch('/profile', ['name' => 'Asha V', 'email' => 'asha@example.com', 'phone' => '98765 43210', 'upi_id' => 'asha@okbank']);

        $person = $this->asha->person()->first();
        $this->assertSame(['Asha V', '98765 43210', 'asha@okbank'], [$person->name, $person->phone, $person->upi_id]);
        $this->assertSame(1, Person::count());
    }

    public function test_existing_trip_members_become_people_without_changing_a_single_amount(): void
    {
        $rohan = User::factory()->create(['name' => 'Rohan']);

        $goa = $this->makeTrip($this->asha, ['name' => 'Goa']);
        $this->addUser($goa, $rohan);
        $imran = $this->addGuest($goa, 'Imran');
        $goa->members()->create(['guest_name' => 'Priya', 'invite_email' => 'priya@example.com', 'invite_status' => 'pending', 'is_active' => false, 'role' => 'member']);

        $ooty = $this->makeTrip($this->asha, ['name' => 'Ooty']);
        $this->addGuest($ooty, 'Imran')->update(['guest_phone' => '99999 00000']);
        $ooty->members()->create(['guest_name' => 'Imran', 'role' => 'member', 'invite_status' => 'accepted', 'is_active' => true]); // two Imrans on one trip

        $delhi = $this->makeTrip($rohan, ['name' => 'Delhi']);
        $this->addGuest($delhi, 'Imran'); // somebody else's Imran

        $this->addExpense($this->asha, $goa, $imran, ['amount' => '1000.01']);
        $this->addExpense($this->asha, $ooty, $this->organiser($ooty), ['amount' => '777.77']);
        $this->actingAs($this->asha)->post("/trips/{$goa->id}/settlements/calculate");
        $before = [$this->nets($goa), $this->nets($ooty), Settlement::all()->toArray(), $goa->fresh()->total_spend];

        // Back to how the previous version left the database
        TripMember::query()->update(['person_id' => null]);
        Person::query()->delete();

        $this->runBackfill();

        $this->assertSame(0, TripMember::whereNull('person_id')->count());
        $this->assertSame($before, [$this->nets($goa), $this->nets($ooty), Settlement::all()->toArray(), $goa->fresh()->total_spend]);

        // One Imran across Asha's trips, a second one because two share a trip, and Rohan's own
        $imrans = Person::where('name', 'Imran')->orderBy('id')->get();
        $this->assertSame([$this->asha->id, $this->asha->id, $rohan->id], $imrans->pluck('created_by')->all());
        $this->assertSame(2, $imrans[0]->memberships()->count());
        $this->assertSame('99999 00000', $imrans[0]->phone);

        $this->assertSame($rohan->id, $goa->members()->where('user_id', $rohan->id)->first()->person->user_id);
        $this->assertFalse($this->person('Priya')->hasAccount());
        $this->assertSame('priya@example.com', $this->person('Priya')->email);

        // Running it again changes nothing
        $count = Person::count();
        $this->runBackfill();
        $this->assertSame($count, Person::count());
    }

    public function test_creating_a_trip_adds_known_people_and_saves_new_names(): void
    {
        $old = $this->makeTrip($this->asha);
        $this->addGuest($old, 'Imran');
        $imran = $this->person('Imran');

        $this->actingAs($this->asha)->get('/trips/create')->assertOk()->assertSee('Imran');
        $this->post('/trips', [
            'name' => 'Spiti', 'trip_type' => 'road_trip', 'status' => 'upcoming',
            'people' => [$imran->id], 'new_people' => ['Sana', '  sana ', 'imran'],
        ])->assertSessionHasNoErrors();

        $trip = Trip::where('name', 'Spiti')->sole();
        $this->assertSame(['Asha', 'Imran', 'Sana', 'imran'], $trip->members()->with('user')->get()->map->display_name->sort()->values()->all());
        $this->assertSame(4, $trip->member_count);
        $this->assertTrue($trip->members()->where('person_id', $imran->id)->exists());
        $this->assertSame($this->asha->id, $this->person('Sana')->created_by);
        $this->assertSame('upcoming', $trip->status);

        // Next time Sana is in the list
        $this->get('/trips/create')->assertSee('Sana');
    }

    public function test_a_failed_trip_form_saves_nobody(): void
    {
        $people = Person::count();

        $this->actingAs($this->asha)->post('/trips', ['name' => '', 'trip_type' => 'road_trip', 'status' => 'upcoming', 'new_people' => ['Sana']])->assertSessionHasErrors('name');

        $this->assertSame([0, $people], [Trip::count(), Person::count()]);
    }

    public function test_people_with_an_email_share_expenses_at_once_and_are_invited(): void
    {
        $person = Person::create(['name' => 'Neha', 'email' => 'neha@example.com', 'created_by' => $this->asha->id]);

        $this->actingAs($this->asha)->post('/trips', ['name' => 'Spiti', 'trip_type' => 'road_trip', 'status' => 'upcoming', 'people' => [$person->id], 'invite' => 1])->assertRedirect();

        $member = TripMember::where('person_id', $person->id)->sole();
        $this->assertTrue($member->is_active);
        $this->assertSame('pending', $member->invite_status);
        Mail::assertSent(TripInviteMail::class, fn ($mail) => $mail->hasTo('neha@example.com'));

        $this->post('/trips', ['name' => 'Quiet', 'trip_type' => 'road_trip', 'status' => 'upcoming', 'people' => [$person->id]]);
        Mail::assertSentCount(1);
    }

    public function test_strangers_cannot_be_picked_opened_or_changed(): void
    {
        $other = User::factory()->create();
        $theirs = Person::create(['name' => 'Private Person', 'phone' => '12345 67890', 'created_by' => $other->id]);

        $this->actingAs($this->asha);
        $this->post('/trips', ['name' => 'X', 'trip_type' => 'road_trip', 'status' => 'upcoming', 'people' => [$theirs->id]])->assertSessionHasErrors('people');
        $this->post('/trips', ['name' => 'X', 'trip_type' => 'road_trip', 'status' => 'upcoming', 'people' => [$other->person->id]])->assertSessionHasErrors('people');
        $this->get("/people/{$theirs->id}")->assertForbidden();
        $this->get("/people/{$other->person->id}")->assertForbidden();
        $this->put("/people/{$theirs->id}", ['name' => 'Hacked'])->assertForbidden();
        $this->delete("/people/{$theirs->id}")->assertForbidden();
        $this->post("/people/{$theirs->id}/merge", ['into' => $this->asha->person->id])->assertForbidden();
        $this->post("/people/{$theirs->id}/settle", ['expected' => 0, 'payment_method' => 'upi'])->assertForbidden();
        $this->get('/people')->assertOk()->assertDontSee('Private Person');
    }

    public function test_contact_details_are_for_whoever_looks_after_the_person(): void
    {
        $trip = $this->makeTrip($this->asha);
        $friend = User::factory()->create();
        $this->addUser($trip, $friend);
        $this->addGuest($trip, 'Imran');
        $imran = $this->person('Imran');

        $this->actingAs($this->asha)->put("/people/{$imran->id}", [
            'name' => 'Imran Khan', 'phone' => '98765 43210', 'email' => 'Imran@Example.com', 'city' => 'Pune', 'food_preference' => 'veg',
        ])->assertSessionHasNoErrors();

        // The trip shows the new name straight away
        $this->assertSame('Imran Khan', $trip->members()->where('person_id', $imran->id)->first()->display_name);
        $this->get("/people/{$imran->id}")->assertSee('98765 43210')->assertSee('imran@example.com')->assertSee('wa.me/919876543210', false);

        $this->actingAs($friend)->get("/people/{$imran->id}")->assertOk()->assertSee('Imran Khan')->assertDontSee('98765 43210')->assertDontSee('imran@example.com')->assertDontSee('Pune');
        $this->put("/people/{$imran->id}", ['name' => 'X'])->assertForbidden();
    }

    public function test_amounts_per_person_add_up_across_trips(): void
    {
        $rohan = User::factory()->create(['name' => 'Rohan']);

        $goa = $this->makeTrip($this->asha, ['name' => 'Goa']);
        $r1 = $this->addUser($goa, $rohan);
        $this->addExpense($this->asha, $goa, $this->organiser($goa), ['amount' => '1000']); // Rohan owes 500

        $ooty = $this->makeTrip($rohan, ['name' => 'Ooty']);
        $a2 = $this->addUser($ooty, $this->asha);
        $this->addExpense($rohan, $ooty, $this->organiser($ooty), ['amount' => '300']); // Rohan gets 150 back

        // A trip of Rohan's that Asha is not on must not leak into her figures
        $secret = $this->makeTrip($rohan, ['name' => 'Secret']);
        $this->addGuest($secret, 'Zed');
        $this->addExpense($rohan, $secret, $this->organiser($secret), ['amount' => '9999']);

        $this->actingAs($this->asha)->post("/trips/{$goa->id}/settlements/calculate");
        $this->actingAs($rohan)->post("/trips/{$ooty->id}/settlements/calculate");

        $row = app(PersonLedger::class)->everyone($this->asha)->firstWhere('person.id', $rohan->person->id);
        $this->assertSame([2, 300.0, 650.0, -350.0, 350.0], [$row->trips, $row->paid, $row->share, $row->net, $row->between]);

        $this->actingAs($this->asha)->get("/people/{$rohan->person->id}")->assertOk()->assertSee('Goa')->assertSee('Ooty')->assertDontSee('Secret');
        $this->assertSame(-350.0, app(PersonLedger::class)->everyone($rohan)->firstWhere('person.id', $this->asha->person->id)->between);
    }

    public function test_settling_with_a_person_offsets_both_directions(): void
    {
        $rohan = User::factory()->create(['name' => 'Rohan']);
        $goa = $this->makeTrip($this->asha, ['name' => 'Goa']);
        $this->addUser($goa, $rohan);
        $chirag = $this->addGuest($goa, 'Chirag');
        $this->addExpense($this->asha, $goa, $this->organiser($goa), ['amount' => '900']);
        $ooty = $this->makeTrip($rohan, ['name' => 'Ooty']);
        $this->addUser($ooty, $this->asha);
        $this->addExpense($rohan, $ooty, $this->organiser($ooty), ['amount' => '100']);
        $this->actingAs($rohan)->post("/trips/{$ooty->id}/settlements/calculate");
        $this->actingAs($this->asha)->post("/trips/{$goa->id}/settlements/calculate");

        $url = "/people/{$rohan->person->id}";
        $settle = fn (int $expected) => $this->from($url)->post("{$url}/settle", ['expected' => $expected, 'payment_method' => 'upi']);

        // 300 owed to Asha, 50 owed by her
        $settle(30000)->assertSessionHas('error');
        $this->assertSame(0, Settlement::where('status', 'paid')->count());

        $settle(25000)->assertSessionHas('success');
        $this->assertSame(2, Settlement::where('status', 'paid')->count());
        $this->assertSame(0.0, app(PersonLedger::class)->of($rohan->person, $this->asha)->between);
        $this->assertBalanced($goa);
        $this->assertBalanced($ooty);

        // What Chirag owes is none of this payment's business
        $this->assertSame('pending', Settlement::where('payer_member_id', $chirag->id)->sole()->status);
        $settle(0)->assertSessionHas('error');
    }

    public function test_accepting_an_invite_joins_the_guest_with_their_account(): void
    {
        $goa = $this->makeTrip($this->asha, ['name' => 'Goa']);
        $this->actingAs($this->asha)->post("/trips/{$goa->id}/members", ['guest_name' => 'Neha K', 'invite_email' => 'neha@example.com']);
        $ooty = $this->makeTrip($this->asha, ['name' => 'Ooty']);
        $this->post("/trips/{$ooty->id}/people", ['people' => [$this->person('Neha K')->id]])->assertSessionHasNoErrors();
        auth()->logout();

        // Signing up is not enough: the address has to be confirmed first
        $this->post('/register', ['name' => 'Neha Kapoor', 'email' => 'neha@example.com', 'password' => 'password1', 'password_confirmation' => 'password1']);
        $neha = User::where('email', 'neha@example.com')->sole();
        $this->assertSame(0, TripMember::where('user_id', $neha->id)->count());

        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $neha->id, 'hash' => sha1($neha->email)]));
        $this->assertSame(2, TripMember::where('user_id', $neha->id)->count());
        $this->get("/trips/{$goa->id}")->assertForbidden();

        $member = $goa->members()->where('user_id', $neha->id)->sole();
        $this->actingAs($neha->fresh())->post("/invitations/{$member->id}/accept")->assertRedirect("/trips/{$goa->id}");

        $this->assertSame(0, Person::where('name', 'Neha K')->count());
        $this->assertSame(2, $neha->person->memberships()->count());
        $this->get("/trips/{$ooty->id}")->assertForbidden(); // joined one trip, not both
    }

    public function test_declining_leaves_the_person_out_of_new_expenses(): void
    {
        $friend = User::factory()->create(['email' => 'friend@example.com']);
        $trip = $this->makeTrip($this->asha);
        $this->actingAs($this->asha)->post("/trips/{$trip->id}/members", ['guest_name' => 'Friend', 'invite_email' => 'friend@example.com']);
        $member = $trip->members()->where('user_id', $friend->id)->sole();
        $this->assertTrue($member->is_active);

        $this->actingAs($friend)->post("/invitations/{$member->id}/decline");

        $this->assertFalse($member->fresh()->is_active);
        $this->assertSame(1, $trip->fresh()->member_count);
    }

    public function test_duplicates_can_be_merged_but_never_two_people_on_one_trip(): void
    {
        $goa = $this->makeTrip($this->asha, ['name' => 'Goa']);
        $this->addGuest($goa, 'Imran');
        $ooty = $this->makeTrip($this->asha, ['name' => 'Ooty']);
        $this->addGuest($ooty, 'Imran Khan');
        $this->addGuest($ooty, 'Sana');
        $this->addExpense($this->asha, $ooty, $this->organiser($ooty), ['amount' => '300']);
        [$imran, $khan, $sana] = [$this->person('Imran'), $this->person('Imran Khan'), $this->person('Sana')];
        $khan->update(['phone' => '98765 43210']);
        $nets = $this->nets($ooty);

        $this->post("/people/{$khan->id}/merge", ['into' => $sana->id])->assertSessionHasErrorsIn('merge', 'into');

        $this->post("/people/{$khan->id}/merge", ['into' => $imran->id])->assertRedirect("/people/{$imran->id}");
        $this->assertModelMissing($khan);
        $this->assertSame(2, $imran->memberships()->count());
        $this->assertSame('98765 43210', $imran->fresh()->phone);
        $this->assertSame('Imran', $ooty->members()->where('person_id', $imran->id)->sole()->display_name);
        $this->assertSame($nets, $this->nets($ooty));
    }

    public function test_merging_into_an_account_invites_instead_of_granting_access(): void
    {
        $rohan = User::factory()->create(['name' => 'Rohan']);
        $goa = $this->makeTrip($this->asha, ['name' => 'Goa']);
        $this->addUser($goa, $rohan);
        $ooty = $this->makeTrip($this->asha, ['name' => 'Ooty']);
        $this->addGuest($ooty, 'Rohan I');

        $this->post("/people/{$this->person('Rohan I')->id}/merge", ['into' => $rohan->person->id])->assertSessionHasNoErrors();

        $this->assertSame('pending', $ooty->members()->where('user_id', $rohan->id)->sole()->invite_status);
        $this->actingAs($rohan)->get("/trips/{$ooty->id}")->assertForbidden();
        $this->get('/dashboard')->assertSee('Ooty');
    }

    public function test_people_can_be_added_on_their_own_and_removed_while_unused(): void
    {
        $this->actingAs($this->asha)->post('/people', ['name' => 'Sana', 'upi_id' => 'bad upi'])->assertSessionHasErrorsIn('person', 'upi_id');
        $this->post('/people', ['name' => 'Sana', 'email' => 'sana@example.com'])->assertSessionHasNoErrors();
        $this->post('/people', ['name' => 'Again', 'email' => 'Sana@example.com'])->assertSessionHasErrorsIn('person', 'email');
        $sana = $this->person('Sana');

        $trip = $this->makeTrip($this->asha);
        $this->post("/trips/{$trip->id}/people", ['people' => [$sana->id]]);
        $this->delete("/people/{$sana->id}")->assertForbidden();

        $member = $trip->members()->where('person_id', $sana->id)->sole();
        $this->delete("/trips/{$trip->id}/members/{$member->id}");
        $this->delete("/people/{$sana->id}")->assertRedirect('/people');
        $this->assertModelMissing($sana);
    }

    public function test_the_receiver_can_confirm_a_payment(): void
    {
        $rohan = User::factory()->create();
        $trip = $this->makeTrip($this->asha);
        $r = $this->addUser($trip, $rohan);
        $this->addGuest($trip, 'Imran');
        $this->addExpense($this->asha, $trip, $r, ['amount' => '300']);
        $this->actingAs($this->asha)->post("/trips/{$trip->id}/settlements/calculate");

        $row = Settlement::where('receiver_member_id', $r->id)->whereNot('payer_member_id', $this->organiser($trip)->id)->sole();
        $this->actingAs($rohan)->patch("/settlements/{$row->id}/mark-paid", ['paid_amount' => '100', 'payment_method' => 'cash'])->assertSessionHasNoErrors();
        $this->assertSame('paid', $row->fresh()->status);
    }

    public function test_list_filters_and_query_count(): void
    {
        $trip = $this->makeTrip($this->asha);
        foreach (range(1, 12) as $i) {
            $this->addGuest($trip, "Guest {$i}");
        }
        $this->addExpense($this->asha, $trip, $trip->members()->where('guest_name', 'Guest 1')->first(), ['amount' => '1300']);

        $this->get('/people?show=gets')->assertSee('Guest 1')->assertDontSee('Guest 12');
        $this->get('/people?q=guest+12')->assertSee('Guest 12')->assertDontSee('Guest 3');
        $this->get('/people?show=nonsense&sort[]=x&q[]=y')->assertOk();

        DB::enableQueryLog();
        $this->get('/people')->assertOk();
        $this->assertLessThanOrEqual(22, count(DB::getQueryLog()));
    }
}
