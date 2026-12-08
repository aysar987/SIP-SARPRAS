<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\Category;
use App\Models\User;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Tes fitur tahap lanjutan: F-02, F-12 kedaluwarsa, F-10/F-11, kelola akun, kalender, stok puncak, rate limit. */
class LanjutanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2030-01-07 08:00:00')); // Senin
        Storage::fake('local');
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function asset(string $type = Asset::PRASARANA, int $stock = 1): Asset
    {
        $cat = Category::firstOrCreate(['name' => 'Uji ' . $type, 'type' => $type]);

        return Asset::create([
            'code' => 'UJI-' . uniqid(), 'name' => 'Aset ' . $type, 'category_id' => $cat->id,
            'type' => $type, 'stock' => $stock, 'capacity' => $type === Asset::PRASARANA ? 50 : null, 'condition_status' => 'baik',
        ]);
    }

    protected function booking(Asset $asset, string $start, string $end, string $status, int $qty = 1, ?User $user = null): Booking
    {
        $b = Booking::create([
            'code' => Booking::generateCode(), 'user_id' => ($user ?? User::factory()->create())->id,
            'activity_name' => 'Uji', 'start_at' => $start, 'end_at' => $end,
            'letter_path' => 'letters/x.pdf', 'status' => $status,
        ]);
        $b->details()->create(['asset_id' => $asset->id, 'quantity' => $qty]);

        return $b;
    }

    /** F-02 Kelola aset. */
    public function test_kelola_aset(): void
    {
        $admin = User::factory()->admin()->create();
        $cat = Category::create(['name' => 'Elektronik', 'type' => Asset::SARANA]);

        $this->actingAs(User::factory()->create())->get(route('admin.assets.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.assets.index'))->assertOk();
        $this->get(route('admin.assets.create'))->assertOk();
        $this->post(route('admin.assets.store'), [
            'code' => 'SR-MIC', 'name' => 'Mikrofon', 'category_id' => $cat->id, 'type' => 'sarana',
            'stock' => 5, 'condition_status' => 'baik', 'photo' => UploadedFile::fake()->image('mic.jpg'),
        ])->assertRedirect(route('admin.assets.index'));
        $mic = Asset::where('code', 'SR-MIC')->firstOrFail();
        Storage::disk('public')->assertExists($mic->photo_path);
        $this->get(route('admin.assets.edit', $mic))->assertOk();

        // Stok tidak boleh di bawah jumlah yang sedang dipinjam.
        $this->booking($mic, '2030-01-07 07:00', '2030-01-07 12:00', Booking::ONGOING, 3);
        $payload = ['code' => 'SR-MIC', 'name' => 'Mikrofon', 'category_id' => $cat->id, 'type' => 'sarana', 'condition_status' => 'baik'];
        $this->put(route('admin.assets.update', $mic), $payload + ['stock' => 2])->assertSessionHasErrors('stock');
        $this->put(route('admin.assets.update', $mic), $payload + ['stock' => 3])->assertSessionHasNoErrors();

        // Aset dengan pengajuan aktif tidak boleh dihapus.
        $this->delete(route('admin.assets.destroy', $mic))->assertSessionHas('error');
        $this->assertModelExists($mic);

        // Kategori: tambah, tidak bisa hapus bila dipakai.
        $this->get(route('admin.categories.index'))->assertOk();
        $this->post(route('admin.categories.store'), ['name' => 'Mebel', 'type' => 'sarana'])->assertSessionHasNoErrors();
        $this->delete(route('admin.categories.destroy', $cat))->assertSessionHas('error');
        $this->delete(route('admin.categories.destroy', Category::where('name', 'Mebel')->first()))->assertSessionHas('success');
    }

    /** F-12 Kedaluwarsa otomatis. */
    public function test_bookings_expire(): void
    {
        $aula = $this->asset();
        Carbon::setTestNow(Carbon::parse('2030-01-02 09:00')); // Rabu
        $stale = $this->booking($aula, '2030-01-20 08:00', '2030-01-20 10:00', Booking::PENDING);
        Carbon::setTestNow(Carbon::parse('2030-01-07 08:00')); // Senin: lewat 2 hari kerja
        $fresh = $this->booking($aula, '2030-01-21 08:00', '2030-01-21 10:00', Booking::PENDING);
        $started = $this->booking($aula, '2030-01-07 07:00', '2030-01-07 07:30', Booking::PENDING);
        $notPicked = $this->booking($aula, '2030-01-06 08:00', '2030-01-06 10:00', Booking::APPROVED);
        $upcoming = $this->booking($aula, '2030-01-08 08:00', '2030-01-08 10:00', Booking::APPROVED);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(Booking::EXPIRED, $stale->fresh()->status);
        $this->assertSame(Booking::EXPIRED, $started->fresh()->status);
        $this->assertSame(Booking::EXPIRED, $notPicked->fresh()->status);
        $this->assertSame(Booking::PENDING, $fresh->fresh()->status);
        $this->assertSame(Booking::APPROVED, $upcoming->fresh()->status);
        $this->assertTrue(AppNotification::where('user_id', $stale->user_id)->where('title', 'like', '%kedaluwarsa%')->exists());

        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events());
        $this->assertTrue($events->contains(fn ($e) => str_contains($e->command, 'bookings:expire') && $e->expression === '*/15 * * * *'));
    }

    /** F-10 dan F-11 Laporan. */
    public function test_laporan(): void
    {
        $pimpinan = User::factory()->create(['role' => User::PIMPINAN]);
        $holder = User::factory()->create(['name' => 'Pemegang Uji']);
        $aula = $this->asset();
        $b = $this->booking($aula, '2030-01-03 07:00', '2030-01-03 21:00', Booking::COMPLETED, 1, $holder);
        $b->update(['approved_at' => $b->created_at->copy()->addHours(2), 'is_late' => true]);
        $b->details()->first()->update(['condition_out' => 'baik', 'condition_in' => 'rusak_ringan', 'note_in' => 'Kursi patah']);

        $this->actingAs(User::factory()->create())->get(route('reports.index'))->assertForbidden();

        $this->actingAs($pimpinan)->get('/')->assertRedirect(route('reports.index'));
        $res = $this->get(route('reports.index', ['bulan' => '2030-01']))->assertOk();
        // Januari 2030: 31 hari × 14 jam = 434 jam; terpakai 14 jam = 3,2%.
        $res->assertSee('434 jam')->assertSee('3.2%')->assertSee('Pemegang Uji')->assertSee('Kursi patah');
        $this->assertSame(1, $res->viewData('summary')['late']);
        $this->assertSame(1, $res->viewData('summary')['damaged']);
        $this->assertSame(2.0, (float) $res->viewData('summary')['avg_hours']);

        $this->get(route('reports.index', ['semester' => '2029-1']))->assertOk()->assertSee('Ganjil 2029/2030');
        $this->get(route('reports.pdf', ['bulan' => '2030-01']))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    /** F-01 Kelola akun dan ganti kata sandi. */
    public function test_kelola_akun(): void
    {
        $super = User::factory()->create(['role' => User::SUPER_ADMIN]);
        $locked = User::factory()->create(['locked_until' => now()->addMinutes(10), 'failed_attempts' => 0]);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.accounts.index'))->assertForbidden();

        $this->actingAs($super)->get(route('admin.accounts.index'))->assertOk();
        $this->post(route('admin.accounts.store'), [
            'name' => 'Admin Baru', 'identifier' => 'ADM777', 'email' => 'baru@sarpras.test', 'role' => User::ADMIN,
        ])->assertSessionHas('temporary_password');
        $new = User::where('identifier', 'ADM777')->firstOrFail();

        $this->put(route('admin.accounts.update', $new), ['name' => 'Admin Baru', 'identifier' => 'ADM777', 'email' => 'baru@sarpras.test', 'role' => User::PIMPINAN]);
        $this->assertSame(User::PIMPINAN, $new->fresh()->role);

        $this->patch(route('admin.accounts.toggleActive', $new), ['is_active' => 0]);
        $this->assertFalse($new->fresh()->is_active);
        $this->patch(route('admin.accounts.toggleActive', $super), ['is_active' => 0])->assertSessionHas('error');
        $this->assertTrue($super->fresh()->is_active);

        $this->patch(route('admin.accounts.unlock', $locked));
        $this->assertFalse($locked->fresh()->isLocked());

        $res = $this->post(route('admin.accounts.resetPassword', $locked));
        $this->assertTrue(Hash::check(session('temporary_password'), $locked->fresh()->password));

        // Ganti kata sandi sendiri.
        $this->get(route('password.edit'))->assertOk();
        $this->put(route('password.update'), ['current_password' => 'salah', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasErrors('current_password');
        $this->put(route('password.update'), ['current_password' => 'password', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('rahasia123', $super->fresh()->password));
    }

    /** F-03 Kalender: event tanpa identitas peminjam, prefill formulir. */
    public function test_kalender_events_dan_prefill(): void
    {
        $peminjam = User::factory()->create();
        $other = User::factory()->create(['name' => 'Rahasia Orang Lain']);
        $aula = $this->asset();
        $this->booking($aula, '2030-01-09 08:00', '2030-01-09 10:00', Booking::APPROVED, 1, $other);
        $this->booking($aula, '2030-01-09 13:00', '2030-01-09 14:00', Booking::CANCELLED, 1, $other);

        $this->actingAs($peminjam)->get(route('catalog.show', $aula))->assertOk()->assertSee('fullcalendar');
        $res = $this->getJson(route('catalog.events', [$aula, 'start' => '2030-01-06T00:00:00+08:00', 'end' => '2030-01-13T00:00:00+08:00']))
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.start', '2030-01-09T08:00:00');
        $this->assertStringNotContainsString('Rahasia', $res->getContent());
        $this->assertStringNotContainsString((string) $other->identifier, $res->getContent());

        $this->get(route('bookings.create', ['asset' => $aula->id, 'start_at' => '2030-01-10T09:00', 'end_at' => '2030-01-10T11:00']))
            ->assertOk()->assertSee('value="2030-01-10T09:00"', false)->assertSee('value="2030-01-10T11:00"', false);
    }

    /** F-04: pengajuan minimal N jam (config sarpras.minimum_advance_hours = 6) sebelum mulai. */
    public function test_batas_minimal_waktu_pengajuan(): void
    {
        $this->assertSame(6, config('sarpras.minimum_advance_hours'));
        $peminjam = User::factory()->create();
        $aula = $this->asset();
        $payload = fn (string $start, string $end) => [
            'activity_name' => 'Rapat Uji', 'start_at' => $start, 'end_at' => $end,
            'items' => [['asset_id' => $aula->id, 'quantity' => 1]],
            'letter' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ];

        // Sekarang Senin 08.00: mulai 13.00 (5 jam lagi) ditolak, mulai 14.00 (6 jam lagi) diterima.
        $this->actingAs($peminjam)->post(route('bookings.store'), $payload('2030-01-07 13:00', '2030-01-07 15:00'))
            ->assertSessionHasErrors(['start_at' => 'Waktu mulai minimal 6 jam dari sekarang.']);
        $this->post(route('bookings.store'), $payload('2030-01-07 14:00', '2030-01-07 16:00'))->assertSessionHasNoErrors();
        $this->assertSame(1, Booking::where('status', Booking::PENDING)->count());
    }

    /** F-04: jam mulai dan selesai harus kelipatan 30 menit (config sarpras.slot_minutes). */
    public function test_jam_pengajuan_kelipatan_30_menit(): void
    {
        $this->actingAs(User::factory()->create());
        $aula = $this->asset();
        $payload = fn (string $start, string $end) => [
            'activity_name' => 'Rapat Uji', 'start_at' => $start, 'end_at' => $end,
            'items' => [['asset_id' => $aula->id, 'quantity' => 1]],
            'letter' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ];

        $this->post(route('bookings.store'), $payload('2030-01-08T14:09', '2030-01-08T16:00'))
            ->assertSessionHasErrors(['start_at' => 'Jam mulai harus kelipatan 30 menit, misalnya 13.00 atau 13.30.']);
        $this->post(route('bookings.store'), $payload('2030-01-08T14:00', '2030-01-08T15:45'))
            ->assertSessionHasErrors(['end_at' => 'Jam selesai harus kelipatan 30 menit, misalnya 13.00 atau 13.30.']);
        $this->post(route('bookings.store'), $payload('2030-01-08T13:30', '2030-01-08T15:00'))->assertSessionHasNoErrors();
        $this->assertSame(1, Booking::count());
    }

    /** Stok sarana dihitung dari pemakaian puncak. */
    public function test_stok_dari_pemakaian_puncak(): void
    {
        $proyektor = $this->asset(Asset::SARANA, 3);
        // Dua pengajuan tidak saling beririsan, masing-masing 2 unit: puncak 2, bukan 4.
        $this->booking($proyektor, '2030-01-10 08:00', '2030-01-10 10:00', Booking::APPROVED, 2);
        $this->booking($proyektor, '2030-01-10 10:00', '2030-01-10 12:00', Booking::APPROVED, 2);
        $svc = app(AvailabilityService::class);

        $this->assertSame(1, $svc->saranaAvailable($proyektor, Carbon::parse('2030-01-10 08:00'), Carbon::parse('2030-01-10 12:00')));
        $this->assertEmpty($svc->check([$proyektor->id => 1], Carbon::parse('2030-01-10 08:00'), Carbon::parse('2030-01-10 12:00')));
        $this->assertNotEmpty($svc->check([$proyektor->id => 2], Carbon::parse('2030-01-10 09:00'), Carbon::parse('2030-01-10 11:00')));
    }

    /** Rate limit login dan pengajuan; halaman error berbahasa Indonesia. */
    public function test_rate_limit_dan_halaman_error(): void
    {
        foreach (range(1, config('sarpras.rate_limits.login_per_minute')) as $i) {
            $this->post(route('login.attempt'), ['login' => 'tidakada', 'password' => 'x'])->assertRedirect();
        }
        $this->post(route('login.attempt'), ['login' => 'tidakada', 'password' => 'x'])->assertStatus(429)->assertSee('Terlalu banyak permintaan');

        $peminjam = User::factory()->create();
        $this->actingAs($peminjam);
        foreach (range(1, config('sarpras.rate_limits.booking_per_minute')) as $i) {
            $this->post(route('bookings.store'), [])->assertStatus(302);
        }
        $this->post(route('bookings.store'), [])->assertStatus(429);

        $this->get('/halaman-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->get(route('bookings.show', 999999))->assertNotFound()->assertSee('Pengajuan tidak ditemukan.');
        $this->get(route('admin.assets.index'))->assertForbidden()->assertSee('Akses ditolak');
    }
}
