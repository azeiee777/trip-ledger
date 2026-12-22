<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Mail\PaymentReminderMail;
use Modules\Settlement\Models\Settlement;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class ReminderAndBudgetTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    private User $owner;

    private User $payerUser;

    private Trip $trip;

    private TripMember $a;

    private TripMember $payer;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->owner = User::factory()->create(['name' => 'Asha', 'upi_id' => 'asha@okbank']);
        $this->payerUser = User::factory()->create(['name' => 'Bela']);
        $this->trip = $this->makeTrip($this->owner);
        $this->a = $this->organiser($this->trip);
        $this->payer = $this->addUser($this->trip, $this->payerUser);
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '1000']);
        $this->actingAs($this->owner)->post("/trips/{$this->trip->id}/settlements/calculate");
    }

    private function settlement(): Settlement
    {
        return Settlement::where('payer_member_id', $this->payer->id)->firstOrFail();
    }

    public function test_the_person_owed_can_remind_the_payer_once_a_day(): void
    {
        $s = $this->settlement();

        $this->actingAs($this->owner)->get(route('trips.show', ['trip' => $this->trip, 'tab' => 'settlement']))->assertSee('Remind');
        $this->post(route('settlements.remind', $s))->assertSessionHas('success');

        Mail::assertSent(PaymentReminderMail::class, function (PaymentReminderMail $mail) {
            $html = $mail->render();

            return $mail->hasTo($this->payerUser->email)
                && str_contains($html, '₹500.00')
                && str_contains($html, 'upi://pay')
                && str_contains($html, 'asha@okbank');
        });
        $this->assertNotNull($s->fresh()->reminded_at);

        $this->post(route('settlements.remind', $s))->assertSessionHas('error');
        Mail::assertSentCount(1);

        $this->travel(25)->hours();
        $this->post(route('settlements.remind', $s))->assertSessionHas('success');
        Mail::assertSentCount(2);
    }

    public function test_only_the_person_owed_or_the_organiser_can_remind(): void
    {
        $s = $this->settlement();

        $this->actingAs($this->payerUser)->post(route('settlements.remind', $s))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('settlements.remind', $s))->assertForbidden();
        Mail::assertNothingSent();
    }

    public function test_paid_payments_and_guests_without_email_are_not_reminded(): void
    {
        $guest = $this->addGuest($this->trip, 'Chirag');
        $this->addExpense($this->owner, $this->trip, $this->a, ['amount' => '900']);
        $this->post("/trips/{$this->trip->id}/settlements/calculate");

        $toGuest = Settlement::where('payer_member_id', $guest->id)->firstOrFail();
        $this->post(route('settlements.remind', $toGuest))->assertSessionHas('error');
        Mail::assertNothingSent();

        $s = $this->settlement();
        $this->patch("/settlements/{$s->id}/mark-paid", ['paid_amount' => $s->remaining_amount, 'payment_method' => 'cash']);
        $this->post(route('settlements.remind', $s))->assertForbidden();
    }

    public function test_a_trip_can_have_a_budget(): void
    {
        $data = ['name' => $this->trip->name, 'trip_type' => 'road_trip', 'status' => 'ongoing'];

        $this->put(route('trips.update', $this->trip), [...$data, 'budget' => '12.345'])->assertSessionHasErrors('budget');
        $this->put(route('trips.update', $this->trip), [...$data, 'budget' => '800'])->assertSessionHasNoErrors();
        $this->assertSame('800.00', $this->trip->fresh()->budget);

        $this->get(route('trips.show', $this->trip))->assertSee('₹200.00 over budget')->assertSee('125% used');

        $this->put(route('trips.update', $this->trip), [...$data, 'budget' => '']);
        $this->assertNull($this->trip->fresh()->budget);
        $this->get(route('trips.show', $this->trip))->assertDontSee('% used');
    }

    public function test_settle_ups_and_reminders_can_be_shared_on_whatsapp(): void
    {
        $this->payerUser->forceFill(['phone' => '98765 43210'])->save();
        $page = $this->actingAs($this->owner)->get(route('trips.show', ['trip' => $this->trip, 'tab' => 'settlement']));

        $page->assertSee('Share on WhatsApp');
        $page->assertSee('https://wa.me/?text='.rawurlencode("*{$this->trip->name}*: who pays whom"), false);
        $page->assertSee('https://wa.me/919876543210?text='.rawurlencode('Hi Bela, a reminder from '.$this->trip->name.': you owe Asha ₹500.00.'), false);
        $page->assertSee(rawurlencode('UPI: asha@okbank'), false);

        // The payer is not offered a reminder to themselves
        $this->actingAs($this->payerUser)->get(route('trips.show', ['trip' => $this->trip, 'tab' => 'settlement']))
            ->assertDontSee('https://wa.me/919876543210', false);
    }

    public function test_whatsapp_numbers_are_normalised(): void
    {
        $this->assertSame('919876543210', \App\Support\WhatsApp::number('+91 98765-43210'));
        $this->assertSame('919876543210', \App\Support\WhatsApp::number('09876543210'));
        $this->assertSame('447700900123', \App\Support\WhatsApp::number('+44 7700 900123'));
        $this->assertNull(\App\Support\WhatsApp::number('12345'));
        $this->assertSame('https://wa.me/?text=a%20b', \App\Support\WhatsApp::link('a b'));
    }
}
