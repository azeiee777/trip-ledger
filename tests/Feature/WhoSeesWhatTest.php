<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Modules\Member\Models\Person;
use Modules\Trip\Models\Trip;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

/** Contact details stay with the people the privacy page names. */
class WhoSeesWhatTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    private User $owner;

    private User $lender;

    private User $member;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        // The lender paid, so everyone else owes them
        $this->owner = User::factory()->create(['name' => 'Asha', 'phone' => '9000000001', 'upi_id' => 'asha@okbank']);
        $this->lender = User::factory()->create(['name' => 'Bela', 'phone' => '9000000002', 'upi_id' => 'bela@okbank']);
        $this->member = User::factory()->create(['name' => 'Chirag', 'phone' => '9000000003', 'upi_id' => 'chirag@okbank']);
        $this->trip = $this->makeTrip($this->owner);
        $this->organiser($this->trip);
        $lender = $this->addUser($this->trip, $this->lender);
        $this->addUser($this->trip, $this->member);
        $this->addExpense($this->owner, $this->trip, $lender, ['amount' => '900']);
        $this->actingAs($this->owner)->post("/trips/{$this->trip->id}/settlements/calculate");
    }

    private function settlementTab(User $as): string
    {
        return rawurldecode($this->actingAs($as)->get(route('trips.show', ['trip' => $this->trip, 'tab' => 'settlement']))->assertOk()->getContent());
    }

    public function test_the_shared_list_only_carries_upi_ids_the_viewer_may_see(): void
    {
        $this->assertStringContainsString('(UPI: bela@okbank)', $this->settlementTab($this->owner));
        $this->assertStringContainsString('(UPI: bela@okbank)', $this->settlementTab($this->lender));

        // Chirag owes Bela, so he gets a pay button, but the list he can send on names no UPI IDs
        $page = $this->settlementTab($this->member);
        $this->assertStringContainsString('Share on WhatsApp', $page);
        $this->assertStringNotContainsString('(UPI:', $page);
    }

    public function test_a_phone_number_is_only_in_the_reminder_link_for_those_who_may_see_it(): void
    {
        $this->assertStringContainsString('https://wa.me/919000000003?', $this->settlementTab($this->owner));

        // Bela may remind Chirag, but picks the chat herself: his number is not hers to see
        $page = $this->settlementTab($this->lender);
        $this->assertStringContainsString('Remind Chirag on WhatsApp', $page);
        $this->assertStringNotContainsString('9000000003', $page);
        $this->assertStringNotContainsString('9000000001', $page);
    }

    public function test_search_does_not_give_away_where_someone_lives(): void
    {
        Person::where('user_id', $this->member->id)->update(['city' => 'Shillong']);

        $this->actingAs($this->lender)->getJson('/search?q=shillong')->assertExactJson(['results' => []]);
        $this->getJson('/search?q=chirag')->assertJsonPath('results.0.title', 'Chirag')->assertJsonPath('results.0.subtitle', '');
        $this->actingAs($this->owner)->getJson('/search?q=shillong')->assertJsonPath('results.0.subtitle', 'Shillong');
    }

    public function test_deleting_an_account_erases_its_sign_in_secrets_and_sessions(): void
    {
        config(['session.driver' => 'database']);
        $two = app(TwoFactor::class);
        $this->member->forceFill(['two_factor_secret' => $two->newSecret(), 'two_factor_recovery_codes' => $two->newRecoveryCodes(), 'two_factor_confirmed_at' => now()])->save();
        DB::table('sessions')->insert(['id' => 'phone', 'user_id' => $this->member->id, 'ip_address' => '10.0.0.9', 'user_agent' => 'x', 'payload' => '', 'last_activity' => now()->timestamp]);

        $this->actingAs($this->member)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $row = DB::table('users')->find($this->member->id);
        $this->assertSame([null, null, null], [$row->two_factor_secret, $row->two_factor_recovery_codes, $row->two_factor_confirmed_at]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $this->member->id]);
    }

    public function test_only_an_owner_with_the_password_downloads_the_backup(): void
    {
        $folder = storage_path('app/private/backups');
        $file = $folder.'/tripledger-29990101-000000.sql.gz';
        File::ensureDirectoryExists($folder);
        File::put($file, gzencode('-- test'));
        config(['ledger.admins' => [$this->owner->id]]);

        try {
            $this->actingAs($this->member)->post('/admin/backup', ['password' => 'password'])->assertForbidden();
            $this->actingAs($this->owner)->post('/admin/backup', ['password' => 'wrong'])->assertSessionHasErrors('password', null, 'backup');
            $this->post('/admin/backup', ['password' => 'password'])->assertOk()->assertDownload(basename($file));
            $this->get('/admin')->assertSee('Download backup');
        } finally {
            File::delete($file);
        }
    }
}
