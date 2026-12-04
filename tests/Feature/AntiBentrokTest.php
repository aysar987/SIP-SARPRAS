<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Booking;
use App\Models\Category;
use App\Models\User;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Skenario uji dari dokumen spesifikasi. */
class AntiBentrokTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAsset(string $type = Asset::PRASARANA, int $stock = 1): Asset
    {
        $cat = Category::create(['name' => 'Uji', 'type' => $type]);

        return Asset::create([
            'code' => 'UJI-' . uniqid(), 'name' => 'Aula A', 'category_id' => $cat->id,
            'type' => $type, 'stock' => $stock, 'condition_status' => 'baik',
        ]);
    }

    protected function makeBooking(Asset $asset, string $start, string $end, string $status = Booking::APPROVED, int $qty = 1): Booking
    {
        $b = Booking::create([
            'code' => Booking::generateCode(), 'user_id' => User::factory()->create()->id,
            'activity_name' => 'Uji', 'start_at' => $start, 'end_at' => $end,
            'letter_path' => 'letters/x.pdf', 'status' => $status,
        ]);
        $b->details()->create(['asset_id' => $asset->id, 'quantity' => $qty]);

        return $b;
    }

    /** TC-05.2: BK Approved 08.00–12.00. Ajukan 12.15 bentrok (buffer 30 menit), 12.30 lolos. */
    public function test_tc_05_2_buffer_30_menit(): void
    {
        $aula = $this->makeAsset();
        $this->makeBooking($aula, '2030-01-10 08:00', '2030-01-10 12:00');
        $svc = app(AvailabilityService::class);

        $this->assertNotEmpty($svc->check([$aula->id => 1], Carbon::parse('2030-01-10 12:15'), Carbon::parse('2030-01-10 14:00')));
        $this->assertEmpty($svc->check([$aula->id => 1], Carbon::parse('2030-01-10 12:30'), Carbon::parse('2030-01-10 14:00')));
    }

    public function test_pengajuan_dibatalkan_tidak_mengunci_slot(): void
    {
        $aula = $this->makeAsset();
        $this->makeBooking($aula, '2030-01-10 08:00', '2030-01-10 12:00', Booking::CANCELLED);

        $this->assertEmpty(app(AvailabilityService::class)->check([$aula->id => 1], Carbon::parse('2030-01-10 09:00'), Carbon::parse('2030-01-10 10:00')));
    }

    public function test_stok_sarana_tidak_boleh_terlampaui(): void
    {
        $proyektor = $this->makeAsset(Asset::SARANA, 3);
        $this->makeBooking($proyektor, '2030-01-10 08:00', '2030-01-10 12:00', Booking::PENDING, 2);
        $svc = app(AvailabilityService::class);

        $this->assertEmpty($svc->check([$proyektor->id => 1], Carbon::parse('2030-01-10 09:00'), Carbon::parse('2030-01-10 10:00')));
        $issues = $svc->check([$proyektor->id => 2], Carbon::parse('2030-01-10 09:00'), Carbon::parse('2030-01-10 10:00'));
        $this->assertSame('stock', $issues[0]['type']);
    }

    public function test_akun_terkunci_setelah_5_kali_gagal(): void
    {
        $user = User::factory()->create(['identifier' => 'D121241015']);
        $this->assertFalse(password_verify('salah', $user->password));

        foreach (range(1, 5) as $attempt) {
            $response = $this->post('/login', ['login' => 'D121241015', 'password' => 'salah']);
            $response->assertSessionHas('login_error');
            $storedUser = $user->fresh();
            $this->assertSame($attempt === 5 ? 0 : $attempt, $storedUser->failed_attempts);
        }

        $lockedUser = $user->fresh();
        $this->assertSame(0, $lockedUser->failed_attempts);
        $this->assertNotNull($lockedUser->locked_until);
        $this->assertTrue($lockedUser->isLocked());
        $this->post('/login', ['login' => 'D121241015', 'password' => 'password'])
            ->assertSessionHas('login_error');
        $this->assertGuest();
    }

    /** TC-06.9: admin kedua tidak bisa memproses pengajuan yang sudah Approved. */
    public function test_tc_06_9_status_sudah_berubah(): void
    {
        $aula = $this->makeAsset();
        $booking = $this->makeBooking($aula, '2030-01-10 08:00', '2030-01-10 12:00', Booking::APPROVED);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.bookings.reject', $booking), ['reason' => 'Surat belum ditandatangani pembina'])
            ->assertSessionHas('error', 'Pengajuan ini sudah berstatus Approved dan tidak dapat diproses.');
    }
}
