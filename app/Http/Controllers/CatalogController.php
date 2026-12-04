<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Booking;
use App\Models\Category;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/** F-03 Katalog dan kalender ketersediaan. Slot terisi tampil tanpa nama peminjam. */
class CatalogController extends Controller
{
    public function index(Request $request, AvailabilityService $availability)
    {
        $date = $request->filled('date') ? Carbon::parse($request->input('date')) : now()->addDay();

        $assets = Asset::with('category')
            ->when($request->input('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->input('category'), fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->input('q'), fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")))
            ->orderBy('type')->orderBy('name')
            ->get()
            ->map(function (Asset $a) use ($availability, $date) {
                $a->day_status = $availability->dayStatus($a, $date);

                return $a;
            });

        return view('catalog.index', [
            'assets' => $assets,
            'categories' => Category::orderBy('name')->get(),
            'date' => $date,
        ]);
    }

    public function show(Asset $asset)
    {
        $asset->load('category');

        return view('catalog.show', compact('asset'));
    }

    /**
     * Data FullCalendar. Hanya waktu dan status, tanpa nama atau data peminjam (FR-05.6).
     * Waktu dikirim tanpa offset dan kalender memakai timeZone UTC, sehingga jam tampil apa
     * adanya dalam zona aplikasi (Asia/Makassar).
     */
    public function events(Request $request, Asset $asset): JsonResponse
    {
        $range = validator($request->query(), [
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
        ])->validate();
        $start = Carbon::parse(substr($range['start'], 0, 19));
        $end = Carbon::parse(substr($range['end'], 0, 19));

        $events = Booking::active()
            ->whereHas('details', fn ($query) => $query->where('asset_id', $asset->id))
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->with(['details' => fn ($query) => $query->where('asset_id', $asset->id)])
            ->orderBy('start_at')
            ->get(['id', 'start_at', 'end_at', 'status'])
            ->map(fn (Booking $booking) => [
                'start' => $booking->start_at->format('Y-m-d\\TH:i:s'),
                'end' => $booking->end_at->format('Y-m-d\\TH:i:s'),
                'status' => $booking->status,
                'color' => $booking->status === Booking::PENDING ? '#B45309' : '#475569',
                'title' => $asset->isPrasarana() ? 'Terisi' : $booking->details->sum('quantity') . ' unit',
            ]);

        return response()->json($events);
    }
}
