<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Mail\TripInviteMail;
use Modules\Trip\Models\CarGroup;
use Modules\Trip\Models\Trip;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    private User $owner;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->owner = User::factory()->create();
        $this->trip = $this->makeTrip($this->owner);
    }

    private function invite(string $email, string $name = 'Bela')
    {
        return $this->actingAs($this->owner)->post("/trips/{$this->trip->id}/members", ['guest_name' => $name, 'invite_email' => $email]);
    }

    public function test_guest_without_email_takes_part_immediately(): void
    {
        $guest = $this->addGuest($this->trip, 'Bela');

        $this->assertTrue($guest->is_active);
        $this->assertSame('accepted', $guest->invite_status);
        $this->assertSame(2, $this->trip->fresh()->member_count);
        Mail::assertNothingSent();
    }

    public function test_invite_with_code_lets_someone_without_an_account_follow_the_trip(): void
    {
        $this->invite('Bela@Example.com')->assertSessionHas('success_otp', fn ($otp) => $otp['sent']);
        $member = $this->trip->members()->where('invite_email', 'bela@example.com')->first();
        Mail::assertSent(TripInviteMail::class, fn ($mail) => $mail->hasTo('bela@example.com') && str_contains($mail->render(), $member->invite_otp));
        auth()->logout();

        // Not before the code is entered, and never by putting a member ID in the address
        $this->get("/trips/{$this->trip->id}/guest")->assertRedirect("/trips/{$this->trip->id}/verify-otp");
        $this->get("/trips/{$this->trip->id}/guest?member=".$this->organiser($this->trip)->id)->assertRedirect("/trips/{$this->trip->id}/verify-otp");

        $this->post("/trips/{$this->trip->id}/verify-otp", ['email' => 'bela@example.com', 'otp' => $member->invite_otp])
            ->assertRedirect("/trips/{$this->trip->id}/guest");
        $this->get("/trips/{$this->trip->id}/guest")->assertOk()->assertSee('Viewing as Bela');

        $this->assertSame('accepted', $member->fresh()->invite_status);
        $this->assertNull($member->fresh()->invite_otp);

        // Verifying one trip opens only that trip
        $other = $this->makeTrip(User::factory()->create());
        auth()->logout();
        $this->get("/trips/{$other->id}/guest")->assertRedirect("/trips/{$other->id}/verify-otp");
    }

    public function test_join_codes_cannot_be_guessed(): void
    {
        $this->invite('bela@example.com');
        $member = $this->trip->members()->where('invite_email', 'bela@example.com')->first();
        $wrong = $member->invite_otp === '000000' ? '000001' : '000000';
        auth()->logout();

        $try = fn (string $otp, string $ip) => $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post("/trips/{$this->trip->id}/verify-otp", ['email' => 'bela@example.com', 'otp' => $otp]);

        foreach (range(1, 5) as $i) {
            $try($wrong, "10.0.0.{$i}")->assertSessionHasErrors('otp');
        }

        // Even the right code from a new address is refused while locked
        $try($member->invite_otp, '10.0.0.99')->assertSessionHasErrors('otp');
        $this->assertSame('pending', $member->fresh()->invite_status);
    }

    public function test_code_page_does_not_reveal_trips_or_who_was_invited(): void
    {
        $this->trip->update(['name' => 'Surprise party in Goa']);
        $this->invite('bela@example.com');
        auth()->logout();

        $this->get("/trips/{$this->trip->id}/verify-otp")->assertOk()->assertDontSee('Surprise party');

        // The same answer for someone who was invited and someone who was not
        foreach (['bela@example.com', 'nobody@example.com'] as $email) {
            $this->post("/trips/{$this->trip->id}/verify-otp", ['email' => $email, 'otp' => '000000'])
                ->assertSessionHasErrors(['otp' => 'That email and code don’t match an open invite. Check the code, or sign in if you have already joined.']);
        }
    }

    public function test_expired_codes_are_refused(): void
    {
        $this->invite('bela@example.com');
        $member = $this->trip->members()->where('invite_email', 'bela@example.com')->first();
        $member->update(['invite_token_expires_at' => now()->subMinute()]);

        $this->post("/trips/{$this->trip->id}/verify-otp", ['email' => 'bela@example.com', 'otp' => $member->invite_otp])->assertSessionHasErrors('otp');
        $this->assertSame('pending', $member->fresh()->invite_status);
    }

    public function test_invited_users_can_accept_or_decline_from_the_dashboard(): void
    {
        $friend = User::factory()->create(['email' => 'friend@example.com']);
        $this->invite('friend@example.com', 'Friend');
        $member = $this->trip->members()->where('user_id', $friend->id)->first();

        $this->actingAs($friend)->get('/dashboard')->assertSee('invited you to');
        $this->get("/trips/{$this->trip->id}")->assertForbidden();

        $this->actingAs(User::factory()->create())->post("/invitations/{$member->id}/accept")->assertNotFound();

        $this->actingAs($friend)->post("/invitations/{$member->id}/accept")->assertRedirect("/trips/{$this->trip->id}");
        $this->get("/trips/{$this->trip->id}")->assertOk();
        $this->post("/invitations/{$member->id}/decline")->assertNotFound();
    }

    public function test_declined_invites_give_no_access(): void
    {
        $friend = User::factory()->create(['email' => 'friend@example.com']);
        $this->invite('friend@example.com');
        $member = $this->trip->members()->where('user_id', $friend->id)->first();

        $this->actingAs($friend)->post("/invitations/{$member->id}/decline")->assertRedirect('/dashboard');

        $this->assertSame('declined', $member->fresh()->invite_status);
        $this->get("/trips/{$this->trip->id}")->assertForbidden();
    }

    public function test_invite_link_joins_once_and_can_be_revoked(): void
    {
        $friend = User::factory()->create();
        $old = "/trips/{$this->trip->id}/invite/{$this->trip->invite_token}";

        $this->actingAs($friend)->get($old)->assertRedirect("/trips/{$this->trip->id}");
        $this->get($old)->assertRedirect("/trips/{$this->trip->id}");
        $this->assertSame(1, $this->trip->members()->where('user_id', $friend->id)->count());

        $this->actingAs($this->owner)->post("/trips/{$this->trip->id}/invite-link/reset")->assertSessionHas('success');
        $this->actingAs(User::factory()->create())->get($old)->assertForbidden();
    }

    public function test_signing_up_from_an_invite_link_leads_back_to_the_trip(): void
    {
        auth()->logout();
        $link = "/trips/{$this->trip->id}/invite/{$this->trip->invite_token}";

        $this->get($link)->assertRedirect('/login');
        $this->post('/register', ['name' => 'New', 'email' => 'new@example.com', 'password' => 'password1', 'password_confirmation' => 'password1'])
            ->assertRedirect($link);
    }

    public function test_same_email_cannot_be_invited_twice(): void
    {
        $this->invite('bela@example.com');
        $this->invite('BELA@example.com', 'Again')->assertSessionHasErrorsIn('addMember', 'invite_email');
        $this->invite($this->owner->email, 'Myself')->assertSessionHasErrorsIn('addMember', 'invite_email');
    }

    public function test_invite_is_kept_when_the_mail_server_is_down(): void
    {
        Mail::shouldReceive('to')->andThrow(new TransportException('connection refused'));

        $this->invite('bela@example.com')->assertRedirect()->assertSessionHas('success_otp', fn ($otp) => $otp['sent'] === false && strlen($otp['otp']) === 6);
        $this->assertTrue($this->trip->members()->where('invite_email', 'bela@example.com')->exists());
    }

    public function test_members_with_history_cannot_be_removed(): void
    {
        $bela = $this->addGuest($this->trip, 'Bela');
        $chirag = $this->addGuest($this->trip, 'Chirag');
        CarGroup::create(['trip_id' => $this->trip->id, 'name' => 'Car', 'member_ids' => [$bela->id, $chirag->id]]);

        // A deleted expense still references whoever paid it
        $expense = $this->addExpense($this->owner, $this->trip, $bela, ['splits' => [$this->organiser($this->trip)->id => 1]]);
        $this->actingAs($this->owner)->delete("/expenses/{$expense->id}");

        $this->delete("/trips/{$this->trip->id}/members/{$bela->id}")->assertSessionHas('error');
        $this->assertModelExists($bela);

        $this->delete("/trips/{$this->trip->id}/members/{$chirag->id}")->assertSessionHas('success');
        $this->assertModelMissing($chirag);
        $this->assertSame([$bela->id], CarGroup::first()->member_ids);
    }

    public function test_organiser_cannot_lock_themselves_out(): void
    {
        $me = $this->organiser($this->trip);

        $this->actingAs($this->owner);
        $this->patch("/trips/{$this->trip->id}/members/{$me->id}/email", ['invite_email' => 'x@example.com'])->assertForbidden();
        $this->patch("/trips/{$this->trip->id}/members/{$me->id}/toggle")->assertForbidden();
        $this->delete("/trips/{$this->trip->id}/members/{$me->id}")->assertForbidden();
    }

    public function test_adding_an_email_keeps_an_offline_member_in_the_splits(): void
    {
        $bela = $this->addGuest($this->trip, 'Bela');

        $this->patch("/trips/{$this->trip->id}/members/{$bela->id}/email", ['invite_email' => 'bela@example.com'])->assertSessionHas('success_otp');

        $this->assertTrue($bela->fresh()->is_active);
        $this->assertSame('pending', $bela->fresh()->invite_status);
    }

    public function test_contact_details_and_codes_are_only_shown_to_the_organiser(): void
    {
        $friend = User::factory()->create();
        $this->addUser($this->trip, $friend);
        $this->invite('secret@example.com');
        $otp = $this->trip->members()->where('invite_email', 'secret@example.com')->value('invite_otp');

        $this->actingAs($friend)->get("/trips/{$this->trip->id}?tab=members")->assertOk()
            ->assertDontSee('secret@example.com')->assertDontSee($otp)->assertDontSee($this->trip->invite_token);
        $this->assertStringNotContainsString($otp, $this->trip->members()->get()->toJson());
        $this->assertStringNotContainsString($this->trip->invite_token, $this->trip->toJson());
    }
}
