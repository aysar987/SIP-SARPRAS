<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\Notifier;
use Illuminate\Console\Command;

/**
 * F-12 Kedaluwarsa otomatis (dijadwalkan tiap 15 menit di routes/console.php).
 * - Pending yang tidak diproses dalam N hari kerja, atau sudah melewati waktu mulai → Expired.
 * - Approved yang tidak diambil sampai waktu selesai → Expired.
 * Hanya mengubah status; baris pengajuan tidak dihapus.
 */
class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Ubah pengajuan Pending/Approved yang kedaluwarsa menjadi Expired dan kirim notifikasi';

    public function handle(): int
    {
        $now = now();
        $workdays = (int) config('sarpras.pending_expiry_workdays');

        $pending = Booking::where('status', Booking::PENDING)
            ->where(fn ($q) => $q->where('created_at', '<=', $now->copy()->subWeekdays($workdays))
                ->orWhere('start_at', '<=', $now))
            ->get();
        $approved = Booking::where('status', Booking::APPROVED)->where('end_at', '<=', $now)->get();

        foreach ($pending as $booking) {
            $reason = $booking->start_at->lte($now)
                ? 'Pengajuan belum diproses sampai waktu mulai.'
                : "Pengajuan tidak diproses dalam {$workdays} hari kerja.";
            $this->expire($booking, $reason);
        }
        foreach ($approved as $booking) {
            $this->expire($booking, 'Aset tidak diambil sampai waktu selesai.');
        }

        $total = $pending->count() + $approved->count();
        $this->info("{$total} pengajuan diubah menjadi Expired.");

        return self::SUCCESS;
    }

    protected function expire(Booking $booking, string $reason): void
    {
        $updated = Booking::whereKey($booking->id)->where('status', $booking->status)
            ->update(['status' => Booking::EXPIRED, 'updated_at' => now()]);
        if (! $updated) {
            return;
        }

        Notifier::log($booking, null, 'expired', $reason);
        Notifier::send($booking->user, "{$booking->code} kedaluwarsa", $reason . ' Slot sudah dilepas.', $booking);
    }
}
