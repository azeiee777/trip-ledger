<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function code(string $secret, int $offset = 0): string
    {
        $engine = new Google2FA;

        return $engine->oathTotp($secret, $engine->getTimestamp() + $offset);
    }

    private function withTwoFactor(): User
    {
        $two = app(TwoFactor::class);

        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => $two->newSecret(),
            'two_factor_recovery_codes' => $two->newRecoveryCodes(),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $user->fresh();
    }

    public function test_setting_up_two_step_sign_in_needs_the_password_and_a_working_code(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/two-factor', ['password' => 'wrong'])->assertSessionHasErrors('password', null, 'twoFactorOn');
        $this->assertNull($user->fresh()->two_factor_secret);

        $this->post('/two-factor', ['password' => 'password'])->assertRedirect();
        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertFalse($user->hasTwoFactor());
        $this->get('/profile')->assertOk()->assertSee('Enter the code it shows')->assertSee('<svg', false);

        // Stored encrypted, not as the plain key
        $this->assertStringNotContainsString($user->two_factor_secret, (string) \DB::table('users')->where('id', $user->id)->value('two_factor_secret'));

        $this->post('/two-factor/confirm', ['code' => '000000'])->assertSessionHasErrors('code', null, 'twoFactor');
        $this->assertFalse($user->fresh()->hasTwoFactor());

        $this->post('/two-factor/confirm', ['code' => $this->code($user->two_factor_secret)])->assertSessionHas('recovery_codes');
        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->get('/profile')->assertSee('Save these recovery codes now')->assertSee($user->fresh()->two_factor_recovery_codes[0]);
        $this->get('/profile')->assertDontSee('Save these recovery codes now');
    }

    public function test_signing_in_with_two_step_sign_in_asks_for_a_code(): void
    {
        $user = $this->withTwoFactor();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');

        $this->get('/two-factor-challenge')->assertOk()->assertSee('Enter your code');
        $this->post('/two-factor-challenge', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/two-factor-challenge', ['code' => $this->code($user->two_factor_secret)])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_code_works_only_once(): void
    {
        $user = $this->withTwoFactor();
        $code = $this->code($user->two_factor_secret);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['code' => $code]);
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_recovery_code_signs_in_once(): void
    {
        $user = $this->withTwoFactor();
        $code = $user->two_factor_recovery_codes[3];

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['recovery_code' => strtoupper($code)])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);
        $this->assertNotContains($code, $user->fresh()->two_factor_recovery_codes);

        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['recovery_code' => $code])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_the_code_step_cannot_be_reached_without_the_password_and_guessing_is_limited(): void
    {
        $user = $this->withTwoFactor();

        $this->get('/two-factor-challenge')->assertRedirect('/login');
        $this->post('/two-factor-challenge', ['code' => $this->code($user->two_factor_secret)])->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        foreach (range(1, 5) as $try) {
            $this->post('/two-factor-challenge', ['code' => '000000']);
        }
        $this->post('/two-factor-challenge', ['code' => $this->code($user->two_factor_secret)])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_the_password_step_expires(): void
    {
        $user = $this->withTwoFactor();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->travel(11)->minutes();
        $this->post('/two-factor-challenge', ['code' => $this->code($user->two_factor_secret)])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_turning_it_off_and_new_recovery_codes_need_the_password(): void
    {
        $user = $this->withTwoFactor();
        $old = $user->two_factor_recovery_codes;

        $this->actingAs($user)->post('/two-factor/recovery-codes', ['password' => 'nope'])->assertSessionHasErrors('password', null, 'recoveryCodes');
        $this->post('/two-factor/recovery-codes', ['password' => 'password'])->assertSessionHas('recovery_codes');
        $this->assertNotEquals($old, $user->fresh()->two_factor_recovery_codes);

        $this->delete('/two-factor', ['password' => 'nope'])->assertSessionHasErrors('password', null, 'twoFactorOff');
        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->delete('/two-factor', ['password' => 'password']);
        $this->assertFalse($user->fresh()->hasTwoFactor());
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_the_support_command_turns_it_off(): void
    {
        $user = $this->withTwoFactor();

        $this->artisan('ledger:two-factor-off', ['user' => $user->id])->assertSuccessful();
        $this->assertFalse($user->fresh()->hasTwoFactor());
    }

    public function test_signing_in_without_two_step_sign_in_is_unchanged(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => 'on'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_signing_out_other_devices_removes_their_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['remember_token' => 'old-token']);
        \DB::table('sessions')->insert([
            ['id' => 'other-phone', 'user_id' => $user->id, 'ip_address' => '10.0.0.1', 'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Mobile Safari/604.1', 'payload' => '', 'last_activity' => now()->subHour()->timestamp],
            ['id' => 'someone-else', 'user_id' => $user->id + 1, 'ip_address' => '10.0.0.2', 'user_agent' => 'x', 'payload' => '', 'last_activity' => now()->timestamp],
        ]);

        $this->actingAs($user)->get('/profile')->assertSee('Safari on iPhone')->assertSee('Sign out everywhere else');

        $this->delete('/sessions/others', ['password' => 'nope'])->assertSessionHasErrors('password', null, 'devices');
        $this->assertDatabaseHas('sessions', ['id' => 'other-phone']);

        $this->delete('/sessions/others', ['password' => 'password'])->assertSessionHas('success');
        $this->assertDatabaseMissing('sessions', ['id' => 'other-phone']);
        $this->assertDatabaseHas('sessions', ['id' => 'someone-else']);
        $this->assertNotEquals('old-token', $user->fresh()->remember_token);
    }

    public function test_the_row_count_guard_notices_lost_rows(): void
    {
        $file = storage_path('framework/testing/counts.json');
        User::factory()->count(2)->create();

        $this->artisan('ledger:counts', ['--save' => $file])->assertSuccessful();
        User::factory()->create();
        $this->artisan('ledger:counts', ['--compare' => $file])->assertSuccessful();

        User::query()->limit(2)->get()->each->forceDelete();
        $this->artisan('ledger:counts', ['--compare' => $file])->expectsOutputToContain('users')->assertFailed();

        @unlink($file);
    }

    public function test_new_passwords_need_letters_and_numbers(): void
    {
        $this->post('/register', ['name' => 'A', 'email' => 'a@example.com', 'password' => 'onlyletters', 'password_confirmation' => 'onlyletters'])
            ->assertSessionHasErrors('password');
        $this->assertGuest();
    }
}
