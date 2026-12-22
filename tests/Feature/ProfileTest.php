<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_phone_and_upi_id_can_be_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'phone' => '+91 98765 43210', 'upi_id' => 'me@okbank'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['+91 98765 43210', 'me@okbank'], [$user->refresh()->phone, $user->upi_id]);

        $this->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'upi_id' => 'not a upi id'])->assertSessionHasErrors('upi_id');
    }

    public function test_changing_the_email_asks_for_confirmation_again(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => 'new@example.com']);

        $this->assertNull($user->refresh()->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create(['name' => 'Asha', 'email' => 'asha@example.com', 'phone' => '123', 'upi_id' => 'asha@okbank']);
        $friend = User::factory()->create();
        $trip = $this->makeTrip($friend);
        $member = $this->addUser($trip, $user);
        $this->addExpense($friend, $trip, $member, ['amount' => '100']);

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertSessionHasNoErrors()->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted($user);

        // Personal details are gone, the shared ledger is still readable
        $deleted = User::withTrashed()->find($user->id);
        $this->assertSame([null, null], [$deleted->phone, $deleted->upi_id]);
        $this->assertStringNotContainsString('asha', strtolower($deleted->name.$deleted->email));
        $this->assertSame('Asha', $member->fresh()->display_name);
        $this->actingAs($friend)->get("/trips/{$trip->id}")->assertOk()->assertSee('Asha');
        $this->assertBalanced($trip);

        // The address can be used to sign up again
        auth()->logout();
        $this->post('/register', ['name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'password1', 'password_confirmation' => 'password1'])->assertSessionHasNoErrors();
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
