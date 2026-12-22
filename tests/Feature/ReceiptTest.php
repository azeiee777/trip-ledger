<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Expense\Models\Expense;
use Modules\Trip\Models\Trip;
use Modules\Trip\Models\TripMember;
use Tests\Support\BuildsTrips;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use BuildsTrips, RefreshDatabase;

    // A real 1×1 JPEG, so the type check sees an image
    private const JPEG = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';

    private User $owner;

    private Trip $trip;

    private TripMember $a;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');

        $this->owner = User::factory()->create();
        $this->trip = $this->makeTrip($this->owner);
        $this->a = $this->organiser($this->trip);
        $this->addGuest($this->trip, 'Bela');
    }

    private function photo(string $name = 'bill.jpg'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::JPEG));
    }

    public function test_a_receipt_is_saved_privately_with_the_expense(): void
    {
        $expense = $this->addExpense($this->owner, $this->trip, $this->a, ['receipt' => $this->photo()]);

        $this->assertNotNull($expense->receipt_image);
        $this->assertStringStartsWith('receipts/'.$this->trip->id.'/', $expense->receipt_image);
        Storage::disk('local')->assertExists($expense->receipt_image);

        $this->actingAs($this->owner)->get(route('expenses.receipt', $expense))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get(route('trips.show', ['trip' => $this->trip, 'tab' => 'expenses']))->assertSee(route('expenses.receipt', $expense));
    }

    public function test_only_people_on_the_trip_can_open_a_receipt(): void
    {
        $expense = $this->addExpense($this->owner, $this->trip, $this->a, ['receipt' => $this->photo()]);

        $this->actingAs(User::factory()->create())->get(route('expenses.receipt', $expense))->assertNotFound();
        auth()->logout();
        $this->get(route('expenses.receipt', $expense))->assertRedirect('/login');
    }

    public function test_only_photos_and_pdfs_are_accepted(): void
    {
        $this->postExpense($this->owner, $this->trip, $this->a, ['receipt' => UploadedFile::fake()->createWithContent('bill.php', '<?php echo 1;')])
            ->assertSessionHasErrors('receipt');
        $this->postExpense($this->owner, $this->trip, $this->a, ['receipt' => UploadedFile::fake()->create('huge.pdf', 9000, 'application/pdf')])
            ->assertSessionHasErrors('receipt');
        $this->assertSame(0, Expense::count());

        $pdf = UploadedFile::fake()->createWithContent('bill.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $expense = $this->addExpense($this->owner, $this->trip, $this->a, ['receipt' => $pdf]);
        $this->actingAs($this->owner)->get(route('expenses.receipt', $expense))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_replacing_or_removing_a_receipt_keeps_the_old_file(): void
    {
        $expense = $this->addExpense($this->owner, $this->trip, $this->a, ['receipt' => $this->photo()]);
        $first = $expense->receipt_image;
        $form = fn (array $extra) => [
            'title' => $expense->title, 'amount' => $expense->amount, 'expense_date' => $expense->expense_date->format('Y-m-d'),
            'paid_by_member_id' => $this->a->id, 'split_type' => 'equal', ...$extra,
        ];

        $this->actingAs($this->owner)->put(route('expenses.update', $expense), $form(['title' => 'Changed']))->assertSessionHasNoErrors();
        $this->assertSame($first, $expense->fresh()->receipt_image, 'Saving without a new file keeps the receipt');

        $this->put(route('expenses.update', $expense), $form(['receipt' => $this->photo('new.jpg')]));
        $second = $expense->fresh()->receipt_image;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertExists([$first, $second]);

        $this->put(route('expenses.update', $expense), $form(['remove_receipt' => '1']));
        $this->assertNull($expense->fresh()->receipt_image);
        Storage::disk('local')->assertExists($second);
        $this->get(route('expenses.receipt', $expense))->assertNotFound();
    }
}
