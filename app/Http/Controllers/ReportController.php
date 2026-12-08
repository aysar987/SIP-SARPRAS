<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Booking;
use App\Models\BookingDetail;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

/** F-10 Riwayat kondisi dan F-11 Laporan utilisasi. Pimpinan (baca-saja) dan admin. */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        return view('reports.index', $this->build($request));
    }

    public function pdf(Request $request)
    {
        $data = $this->build($request);

        return Pdf::loadView('reports.pdf', $data)->setPaper('a4')
            ->download('Laporan-SIP-SARPRAS-' . str($data['periodLabel'])->slug() . '.pdf');
    }

    /** Periode: ?bulan=YYYY-MM atau ?semester=YYYY-1 (Ganjil, Agu–Jan) / YYYY-2 (Genap, Feb–Jul). */
    public static function period(Request $request): array
    {
        $semester = (string) $request->input('semester');
        if (preg_match('/^(\d{4})-([12])$/', $semester, $m)) {
            $year = (int) $m[1];
            $start = $m[2] === '1' ? Carbon::create($year, 8, 1) : Carbon::create($year + 1, 2, 1);
            $end = $start->copy()->addMonths(6);
            $label = 'Semester ' . ($m[2] === '1' ? 'Ganjil' : 'Genap') . " {$year}/" . ($year + 1);

            return [$start, $end, $label, 'semester', $semester];
        }

        $month = (string) $request->input('bulan');
        $start = preg_match('/^\d{4}-\d{2}$/', $month) ? Carbon::createFromFormat('Y-m-d', "{$month}-01")->startOfDay() : now()->startOfMonth();
        $end = $start->copy()->addMonth();

        return [$start, $end, $start->translatedFormat('F Y'), 'bulan', $start->format('Y-m')];
    }

    protected function build(Request $request): array
    {
        [$start, $end, $periodLabel, $mode, $periodValue] = self::period($request);

        $bookings = Booking::whereBetween('start_at', [$start, $end->copy()->subSecond()])->get();
        $total = $bookings->count();
        $processed = $bookings->filter(fn ($b) => $b->approved_at !== null);
        $approved = $processed->where('status', '!=', Booking::REJECTED)->count();
        $avgHours = $processed->isEmpty() ? null
            : round($processed->avg(fn ($b) => $b->created_at->diffInMinutes($b->approved_at)) / 60, 1);

        $damaged = BookingDetail::whereIn('booking_id', $bookings->pluck('id'))
            ->whereIn('condition_in', ['rusak_ringan', 'rusak_berat', 'hilang'])->count();

        $summary = [
            'total' => $total,
            'approved' => $approved,
            'approved_pct' => $total ? round($approved / $total * 100) : 0,
            'avg_hours' => $avgHours,
            'late' => $bookings->where('is_late', true)->count(),
            'damaged' => $damaged,
        ];

        $utilization = $this->utilization($start, $end);
        $history = $this->conditionHistory($start, $end);

        return compact('start', 'end', 'periodLabel', 'mode', 'periodValue', 'summary', 'utilization', 'history');
    }

    /** Utilisasi = jam terpakai (Ongoing/Completed) ÷ jam layanan pada periode. */
    protected function utilization(CarbonInterface $start, CarbonInterface $end)
    {
        $open = (int) config('sarpras.service_start_hour');
        $close = (int) config('sarpras.service_end_hour');
        $days = (int) $start->diffInDays($end);
        $capacityHours = max(1, $days * ($close - $open));

        $details = BookingDetail::with('booking')
            ->whereHas('booking', fn ($q) => $q->whereIn('status', [Booking::ONGOING, Booking::COMPLETED])
                ->where('start_at', '<', $end)->where('end_at', '>', $start))
            ->get()->groupBy('asset_id');

        return Asset::with('category')->orderBy('type')->orderBy('name')->get()->map(function (Asset $asset) use ($details, $start, $end, $open, $close, $capacityHours) {
            $minutes = 0;
            foreach ($details->get($asset->id, collect()) as $d) {
                $minutes += $this->serviceMinutes($d->booking->start_at, $d->booking->end_at, $start, $end, $open, $close);
            }
            $hours = round($minutes / 60, 1);

            return [
                'asset' => $asset,
                'hours' => $hours,
                'capacity' => $capacityHours,
                'pct' => min(100, round($hours / $capacityHours * 100, 1)),
            ];
        })->sortByDesc('pct')->values();
    }

    /** Menit pemakaian yang jatuh di dalam jam layanan dan periode. */
    public function serviceMinutes(CarbonInterface $from, CarbonInterface $to, CarbonInterface $periodStart, CarbonInterface $periodEnd, int $open, int $close): int
    {
        $from = $from->max($periodStart);
        $to = $to->min($periodEnd);
        $minutes = 0;
        for ($day = $from->copy()->startOfDay(); $day->lt($to); $day->addDay()) {
            $a = $from->max($day->copy()->setTime($open, 0));
            $b = $to->min($day->copy()->setTime($close, 0));
            if ($b->gt($a)) {
                $minutes += (int) $a->diffInMinutes($b);
            }
        }

        return $minutes;
    }

    /** Riwayat kondisi per aset dan pemegang terakhir. */
    protected function conditionHistory(CarbonInterface $start, CarbonInterface $end)
    {
        $rows = BookingDetail::with('asset', 'booking.user')
            ->whereHas('booking', fn ($q) => $q->whereIn('status', [Booking::ONGOING, Booking::COMPLETED])
                ->where('start_at', '<', $end)->where('end_at', '>', $start))
            ->get()
            ->sortByDesc(fn ($d) => $d->booking->start_at)
            ->groupBy('asset_id');

        return $rows->map(function ($items) {
            $last = $items->first();

            return [
                'asset' => $last->asset,
                'last_holder' => $last->booking->user->name . ($last->booking->user->organization ? ' · ' . $last->booking->user->organization : ''),
                'last_at' => $last->booking->start_at,
                'items' => $items->values(),
            ];
        })->sortBy('asset.name')->values();
    }
}
