<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Booking;
use App\Services\AvailabilityService;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** F-06 Verifikasi dan persetujuan. */
class BookingReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status', Booking::PENDING);

        $bookings = Booking::with('user', 'details.asset')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->input('from'), fn ($q, $d) => $q->whereDate('start_at', '>=', $d))
            ->when($request->input('to'), fn ($q, $d) => $q->whereDate('start_at', '<=', $d))
            ->when($request->input('q'), fn ($q, $s) => $q->where(fn ($q) => $q->where('code', 'like', "%{$s}%")->orWhere('activity_name', 'like', "%{$s}%")))
            ->orderBy('created_at') // FR-06.2: Pending terlama di atas
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'pending' => Booking::where('status', Booking::PENDING)->count(),
            'overdue' => Booking::where('status', Booking::PENDING)->where('created_at', '<', now()->subWeekdays(config('sarpras.pending_expiry_workdays')))->count(),
            'handover_today' => Booking::where('status', Booking::APPROVED)->whereDate('start_at', today())->count(),
            'ongoing' => Booking::where('status', Booking::ONGOING)->count(),
        ];

        return view('admin.bookings.index', compact('bookings', 'status', 'summary'));
    }

    public function show(Booking $booking, AvailabilityService $availability)
    {
        $booking->load('user', 'details.asset', 'approver', 'logs.user');

        $issues = [];
        if ($booking->status === Booking::PENDING) {
            $items = $booking->details->mapWithKeys(fn ($d) => [$d->asset_id => $d->quantity])->all();
            $issues = $availability->check($items, $booking->start_at, $booking->end_at, $booking->id);
        }

        return view('admin.bookings.show', compact('booking', 'issues'));
    }

    public function letter(Booking $booking)
    {
        abort_unless(Storage::disk('local')->exists($booking->letter_path), 404, 'Surat tidak ditemukan.');

        return Storage::disk('local')->response($booking->letter_path, "Surat-{$booking->code}.pdf");
    }

    public function approve(Request $request, Booking $booking, AvailabilityService $availability)
    {
        $admin = $request->user();

        $error = DB::transaction(function () use ($booking, $availability, $admin) {
            $fresh = Booking::whereKey($booking->id)->lockForUpdate()->first();
            if ($fresh->status !== Booking::PENDING) {
                return "Pengajuan ini sudah berstatus {$fresh->statusLabel()} dan tidak dapat diproses."; // FR-06.9
            }

            $items = $fresh->details->mapWithKeys(fn ($d) => [$d->asset_id => $d->quantity])->all();
            Asset::whereIn('id', array_keys($items))->lockForUpdate()->get();

            // FR-06.5: jalankan ulang F-05 saat Setujui.
            if ($availability->check($items, $fresh->start_at, $fresh->end_at, $fresh->id)) {
                return 'Jadwal sudah terisi pengajuan lain, pengajuan tidak dapat disetujui.';
            }

            $fresh->update(['status' => Booking::APPROVED, 'approved_by' => $admin->id, 'approved_at' => now()]);

            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        $booking->refresh();
        Notifier::log($booking, $admin, 'approved', 'Disetujui oleh ' . $admin->name);
        Notifier::send($booking->user, "{$booking->code} disetujui. Bukti siap diunduh.", 'Ambil aset paling cepat ' . (config('sarpras.pickup_window_minutes') / 60) . ' jam sebelum waktu mulai.', $booking);

        return redirect()->route('admin.bookings.show', $booking)
            ->with('success', "{$booking->code} disetujui. Peminjam sudah diberi notifikasi.");
    }

    public function reject(Request $request, Booking $booking)
    {
        $data = $request->validate(
            ['reason' => ['required', 'string', 'min:10', 'max:500']],
            ['reason.required' => 'Alasan penolakan wajib diisi, minimal 10 karakter.',
                'reason.min' => 'Alasan penolakan wajib diisi, minimal 10 karakter.']
        );
        $admin = $request->user();

        $error = DB::transaction(function () use ($booking, $data, $admin) {
            $fresh = Booking::whereKey($booking->id)->lockForUpdate()->first();
            if ($fresh->status !== Booking::PENDING) {
                return "Pengajuan ini sudah berstatus {$fresh->statusLabel()} dan tidak dapat diproses.";
            }
            $fresh->update(['status' => Booking::REJECTED, 'reject_reason' => $data['reason'], 'approved_by' => $admin->id, 'approved_at' => now()]);

            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        $booking->refresh();
        Notifier::log($booking, $admin, 'rejected', 'Ditolak: ' . $data['reason']);
        Notifier::send($booking->user, "{$booking->code} ditolak", $data['reason'], $booking);

        return redirect()->route('admin.bookings.show', $booking)
            ->with('success', "{$booking->code} ditolak. Alasan sudah dikirim ke peminjam.");
    }
}
