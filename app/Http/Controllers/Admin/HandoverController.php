<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * F-08 Serah terima (ambil) dan pengembalian.
 * - Ambil: status Approved, paling cepat 1 jam sebelum waktu mulai.
 * - Kembali: status Ongoing; kondisi per aset; catatan wajib selain Baik; foto wajib untuk rusak.
 * - Terlambat hanya penanda, tanpa denda. Stok Sarana tidak diubah otomatis (Decision Log 9).
 */
class HandoverController extends Controller
{
    public function index(Request $request)
    {
        $code = trim((string) $request->input('code'));
        $booking = null;
        $notFound = null;

        if ($code !== '') {
            $booking = Booking::with('user', 'details.asset')->where('code', strtoupper($code))->first();
            $notFound = $booking ? null : 'Pengajuan tidak ditemukan.';
        }

        $today = Booking::with('user')
            ->whereIn('status', [Booking::APPROVED, Booking::ONGOING])
            ->where('start_at', '<=', now()->endOfDay())
            ->orderBy('start_at')
            ->limit(10)
            ->get();

        return view('admin.handover.index', compact('code', 'booking', 'today', 'notFound'));
    }

    public function checkout(Request $request, Booking $booking)
    {
        if ($booking->status !== Booking::APPROVED) {
            return back()->with('error', "Pengajuan berstatus {$booking->statusLabel()}, tidak dapat diserahterimakan.");
        }

        $opensAt = $booking->start_at->copy()->subMinutes(config('sarpras.pickup_window_minutes'));
        if (now()->lt($opensAt)) {
            return back()->with('error', 'Serah terima baru dapat dilakukan mulai ' . $opensAt->format('H.i') . ' pada ' . $opensAt->translatedFormat('d M Y') . '.');
        }

        $rules = [];
        foreach ($booking->details as $d) {
            $rules["conditions.{$d->id}"] = ['required', 'in:baik,rusak_ringan,rusak_berat'];
        }
        $data = $request->validate($rules, ['conditions.*.required' => 'Pilih kondisi saat diambil untuk setiap aset.']);

        DB::transaction(function () use ($booking, $data, $request) {
            foreach ($booking->details as $d) {
                $d->update(['condition_out' => $data['conditions'][$d->id]]);
            }
            $booking->update(['status' => Booking::ONGOING, 'picked_up_at' => now(), 'picked_up_by' => $request->user()->id]);
        });

        Notifier::log($booking, $request->user(), 'picked_up', 'Aset diambil, diserahkan oleh ' . $request->user()->name);
        Notifier::send($booking->user, "{$booking->code} sudah diambil", 'Kembalikan sebelum ' . $booking->end_at->format('d M Y, H.i') . '.', $booking);

        return redirect()->route('admin.handover.index', ['code' => $booking->code])
            ->with('success', "Serah terima {$booking->code} tercatat. Status Ongoing.");
    }

    public function checkin(Request $request, Booking $booking)
    {
        if ($booking->status !== Booking::ONGOING) {
            return back()->with('error', "Pengajuan berstatus {$booking->statusLabel()}, belum dapat dikembalikan.");
        }

        $rules = [];
        $messages = [
            'conditions.*.required' => 'Pilih kondisi saat kembali untuk setiap aset.',
            'notes.*.required_unless' => 'Catatan wajib diisi untuk kondisi selain Baik.',
            'photos.*.required_if' => 'Foto wajib untuk Rusak Ringan dan Rusak Berat.',
            'photos.*.image' => 'Foto harus berformat JPG atau PNG, maksimal ' . (config('sarpras.return_photo_max_kilobytes') / 1024) . ' MB.',
            'photos.*.max' => 'Foto harus berformat JPG atau PNG, maksimal ' . (config('sarpras.return_photo_max_kilobytes') / 1024) . ' MB.',
        ];
        foreach ($booking->details as $d) {
            $rules["conditions.{$d->id}"] = ['required', 'in:baik,rusak_ringan,rusak_berat,hilang'];
            $rules["notes.{$d->id}"] = ["required_unless:conditions.{$d->id},baik", 'nullable', 'string', 'max:500'];
            $rules["photos.{$d->id}"] = ["required_if:conditions.{$d->id},rusak_ringan,rusak_berat", 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:' . config('sarpras.return_photo_max_kilobytes')];
        }
        $data = $request->validate($rules, $messages);

        $late = now()->gt($booking->end_at);
        $reminders = [];

        DB::transaction(function () use ($booking, $data, $request, $late, &$reminders) {
            foreach ($booking->details as $d) {
                $cond = $data['conditions'][$d->id];
                $photo = $request->file("photos.{$d->id}")?->store("returns/{$booking->code}", 'public');
                $d->update(['condition_in' => $cond, 'note_in' => $data['notes'][$d->id] ?? null, 'photo_in_path' => $photo]);

                if ($cond !== 'baik' && ! $d->asset->isPrasarana()) {
                    $reminders[] = "{$d->asset->name} dikembalikan " . BookingDetail::conditionLabel($cond)
                        . '. Stok tidak diubah otomatis. Sesuaikan stok di Kelola Aset bila unit tidak bisa dipakai.';
                }
            }
            $booking->update(['status' => Booking::COMPLETED, 'returned_at' => now(), 'returned_by' => $request->user()->id, 'is_late' => $late]);
        });

        Notifier::log($booking, $request->user(), 'returned', 'Aset dikembalikan' . ($late ? ' (terlambat)' : ''));
        Notifier::send($booking->user, "{$booking->code} selesai", $late ? 'Pengembalian tercatat terlambat.' : 'Terima kasih sudah mengembalikan tepat waktu.', $booking);

        return redirect()->route('admin.handover.index', ['code' => $booking->code])
            ->with('success', "Pengembalian {$booking->code} tercatat. Status Completed." . ($late ? ' Ditandai terlambat.' : ''))
            ->with('reminders', $reminders);
    }
}
