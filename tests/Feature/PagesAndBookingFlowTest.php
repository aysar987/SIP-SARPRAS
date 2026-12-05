<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Booking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PagesAndBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2030-01-01 08:00:00'));
        Storage::fake('local');
        Storage::fake('public');
        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_get_pages_render_for_sample_accounts(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
        $this->get('/')->assertRedirect(route('login'));

        $borrower = User::where('identifier', 'D121211001')->firstOrFail();
        $admin = User::where('identifier', 'ADM001')->firstOrFail();
        $asset = Asset::where('code', 'PR-AULA-01')->firstOrFail();
        $booking = $this->makeApprovedBooking($borrower, $admin, $asset);

        $this->post(route('login.attempt'), ['login' => 'D121211001', 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($borrower);
        $this->get('/')->assertRedirect(route('catalog.index'));
        $this->get(route('catalog.index'))->assertOk();
        $this->get(route('catalog.show', $asset))->assertOk();
        $this->get(route('notifications.index'))->assertOk();
        $this->get(route('bookings.index'))->assertOk();
        $this->get(route('bookings.create'))->assertOk();
        $this->get(route('bookings.show', $booking))->assertOk();
        $this->get(route('bookings.proof', $booking))->assertOk();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.attempt'), ['login' => 'ADM001', 'password' => 'password'])
            ->assertRedirect(route('admin.bookings.index'));
        $this->assertAuthenticatedAs($admin);
        $this->get('/')->assertRedirect(route('admin.bookings.index'));
        $this->get(route('admin.bookings.index'))->assertOk();
        $this->get(route('admin.bookings.show', $booking))->assertOk();
        $this->get(route('admin.bookings.letter', $booking))->assertOk();
        $this->get(route('admin.handover.index'))->assertOk();
    }

    public function test_borrower_booking_approval_pdf_and_damaged_return_flow(): void
    {
        $borrower = User::where('identifier', 'D121211001')->firstOrFail();
        $admin = User::where('identifier', 'ADM001')->firstOrFail();
        $asset = Asset::where('code', 'PR-AULA-01')->firstOrFail();
        $startAt = Carbon::now()->addDays(2)->setTime(10, 0);
        $endAt = $startAt->copy()->addHours(2);

        $this->actingAs($borrower)
            ->post(route('bookings.store'), [
                'activity_name' => 'Seminar Mahasiswa',
                'start_at' => $startAt->format('Y-m-d H:i:s'),
                'end_at' => $endAt->format('Y-m-d H:i:s'),
                'items' => [['asset_id' => $asset->id, 'quantity' => 1]],
                'letter' => UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\nSurat pengantar\n"),
            ])
            ->assertRedirect();

        $booking = Booking::where('user_id', $borrower->id)->firstOrFail();
        $this->assertSame(Booking::PENDING, $booking->status);

        $this->actingAs($admin)
            ->post(route('admin.bookings.approve', $booking))
            ->assertRedirect();
        $this->assertSame(Booking::APPROVED, $booking->fresh()->status);

        $this->actingAs($borrower)
            ->get(route('bookings.proof', $booking))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        Carbon::setTestNow($startAt->copy()->subHour());
        $detail = $booking->details()->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.handover.checkout', $booking), [
                'conditions' => [$detail->id => 'baik'],
            ])
            ->assertRedirect();
        $this->assertSame(Booking::ONGOING, $booking->fresh()->status);

        Carbon::setTestNow($endAt->copy()->addMinute());
        $this->post(route('admin.handover.checkin', $booking), [
            'conditions' => [$detail->id => 'rusak_ringan'],
            'notes' => [$detail->id => 'Retak kecil pada bagian samping.'],
            'photos' => [$detail->id => UploadedFile::fake()->image('rusak.jpg')],
        ])->assertRedirect();

        $this->assertSame(Booking::COMPLETED, $booking->fresh()->status);
        $this->assertTrue($booking->fresh()->is_late);
        $this->assertSame('rusak_ringan', $detail->fresh()->condition_in);
        $this->assertSame('Retak kecil pada bagian samping.', $detail->fresh()->note_in);
        Storage::disk('public')->assertExists($detail->fresh()->photo_in_path);
    }

    private function makeApprovedBooking(User $borrower, User $admin, Asset $asset): Booking
    {
        $booking = Booking::create([
            'code' => Booking::generateCode(),
            'user_id' => $borrower->id,
            'activity_name' => 'Uji halaman',
            'start_at' => Carbon::now()->addDays(2),
            'end_at' => Carbon::now()->addDays(2)->addHours(2),
            'letter_path' => 'letters/uji.pdf',
            'status' => Booking::APPROVED,
            'approved_by' => $admin->id,
            'approved_at' => Carbon::now(),
        ]);
        $booking->details()->create(['asset_id' => $asset->id, 'quantity' => 1]);
        Storage::disk('local')->put($booking->letter_path, "%PDF-1.4\nSurat uji\n");

        return $booking;
    }
}
