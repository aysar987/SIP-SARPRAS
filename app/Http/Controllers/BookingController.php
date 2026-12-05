<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Asset;
use App\Models\Booking;
use App\Services\AvailabilityService;
use App\Services\Notifier;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Sisi Peminjam: F-04 pengajuan, F-07 status, F-09 bukti, F-12 pembatalan. */
class BookingController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status');
        $base = $request->user()->bookings();

        $counts = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $bookings = $base->with('details.asset', 'approver')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('bookings.index', compact('bookings', 'counts', 'status'));
    }

    public function create(Request $request)
    {
        $assets = Asset::with('category')->orderBy('type')->orderBy('name')->get();
        $preselect = $request->integer('asset') ?: null;
        $prefill = validator($request->query(), [
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date'],
        ])->validate();
        $startAt = isset($prefill['start_at']) ? Carbon::parse($prefill['start_at'])->format('Y-m-d\TH:i') : null;
        $endAt = isset($prefill['end_at']) ? Carbon::parse($prefill['end_at'])->format('Y-m-d\TH:i') : null;

        return view('bookings.create', compact('assets', 'preselect', 'startAt', 'endAt'));
    }

    public function store(StoreBookingRequest $request, AvailabilityService $availability)
    {
        $data = $request->validated();
        $user = $request->user();
        $start = Carbon::parse($data['start_at']);
        $end = Carbon::parse($data['end_at']);

        // FR-04.12: isian tetap tersimpan saat ditolak. Surat disimpan sementara agar tidak perlu diunggah ulang.
        if ($request->hasFile('letter')) {
            if ($old = $request->session()->pull('pending_letter')) {
                Storage::disk('local')->delete($old['path']);
            }
            $request->session()->put('pending_letter', [
                'path' => $request->file('letter')->store('letters/tmp', 'local'),
                'name' => $request->file('letter')->getClientOriginalName(),
            ]);
        }

        $assets = Asset::whereIn('id', collect($data['items'])->pluck('asset_id'))->get()->keyBy('id');
        $items = [];
        foreach ($data['items'] as $row) {
            $asset = $assets[$row['asset_id']];
            $items[$asset->id] = $asset->isPrasarana() ? 1 : (int) $row['quantity'];
        }

        $result = DB::transaction(function () use ($items, $start, $end, $availability, $data, $user, $request) {
            // Kunci baris aset agar dua pengajuan bersamaan tidak lolos bersama (EX-1).
            Asset::whereIn('id', array_keys($items))->lockForUpdate()->get();

            $issues = $availability->check($items, $start, $end);
            if ($issues) {
                return ['issues' => $issues];
            }

            $letter = $request->session()->get('pending_letter');
            $booking = Booking::create([
                'code' => Booking::generateCode(),
                'user_id' => $user->id,
                'activity_name' => $data['activity_name'],
                'start_at' => $start,
                'end_at' => $end,
                'letter_path' => $letter['path'],
                'status' => Booking::PENDING,
            ]);
            $finalPath = 'letters/' . $booking->code . '.pdf';
            Storage::disk('local')->move($letter['path'], $finalPath);
            $booking->update(['letter_path' => $finalPath]);

            foreach ($items as $assetId => $qty) {
                $booking->details()->create(['asset_id' => $assetId, 'quantity' => $qty]);
            }

            return ['booking' => $booking];
        });

        if (isset($result['issues'])) {
            return back()->withInput()->with([
                'conflicts' => $result['issues'],
                'alternatives' => $availability->alternatives($items, $start, $end, $result['issues'])->all(),
            ]);
        }

        $booking = $result['booking'];
        $request->session()->forget('pending_letter');
        Notifier::log($booking, $user, 'submitted', 'Diajukan oleh ' . $user->name);
        Notifier::send($user, "Pengajuan {$booking->code} diterima sistem", 'Menunggu verifikasi admin.', $booking);
        Notifier::admins("Pengajuan baru {$booking->code}", $booking->activity_name, $booking);

        return redirect()->route('bookings.show', $booking)
            ->with('success', "Pengajuan terkirim. Kode booking {$booking->code}. Status Pending.");
    }

    public function show(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);
        $booking->load('details.asset', 'approver', 'logs.user');

        return view('bookings.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);

        if ($booking->status !== Booking::PENDING) {
            return back()->with('error', "Pengajuan berstatus {$booking->statusLabel()} tidak dapat dibatalkan.");
        }

        // Decision Log 1: pembatalan hanya mengubah status, riwayat tetap utuh.
        $booking->update(['status' => Booking::CANCELLED]);
        Notifier::log($booking, $request->user(), 'cancelled', 'Dibatalkan oleh peminjam');

        return back()->with('success', "Pengajuan {$booking->code} dibatalkan. Slot sudah dilepas.");
    }

    /** F-09 Bukti peminjaman PDF. QR hanya berisi kode booking (FR-09.4). */
    public function proof(Request $request, Booking $booking)
    {
        $user = $request->user();
        if ($booking->user_id !== $user->id && ! $user->isAdmin()) {
            abort(404, 'Pengajuan tidak ditemukan.'); // EX-2: pesan sama untuk kode milik orang lain
        }

        if (! $booking->canDownloadProof()) {
            return back()->with('error', "Bukti hanya tersedia untuk pengajuan yang sudah disetujui. Status pengajuan Anda: {$booking->statusLabel()}.");
        }

        $booking->load('details.asset', 'user', 'approver');
        $options = new QROptions();
        $options->outputType = QROutputInterface::GDIMAGE_PNG;
        $options->scale = 6;
        $qr = (new QRCode($options))->render($booking->code);

        return Pdf::loadView('bookings.proof', compact('booking', 'qr'))
            ->setPaper('a4')
            ->download("Bukti-{$booking->code}.pdf");
    }

    protected function authorizeOwner(Request $request, Booking $booking): void
    {
        $user = $request->user();
        if ($booking->user_id !== $user->id && ! $user->isAdmin()) {
            abort(404, 'Pengajuan tidak ditemukan.');
        }
    }
}
