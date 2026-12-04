<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Booking;
use App\Models\BookingDetail;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * F-05 Validasi anti-bentrok.
 *
 * Aturan:
 * - Prasarana bentrok bila ada pengajuan aktif (Pending, Approved, Ongoing) yang waktunya
 *   beririsan, termasuk jeda (buffer) 30 menit sebelum dan sesudah (FR-05.2, TC-05.2).
 * - Sarana tidak boleh melebihi stok: jumlah yang sudah dipinjam pada waktu yang beririsan
 *   ditambah jumlah yang diminta harus <= stok total.
 * - Aset Maintenance/Rusak tidak dapat dipinjam (FR-05.8).
 * - Identitas peminjam lain tidak pernah dikembalikan (FR-05.6).
 */
class AvailabilityService
{
    /**
     * @param  array<int,int>  $items  asset_id => quantity
     * @return array<int,array{asset_id:int,type:string,message:string,available?:int}>
     */
    public function check(array $items, CarbonInterface $start, CarbonInterface $end, ?int $excludeBookingId = null): array
    {
        $issues = [];
        $assets = Asset::whereIn('id', array_keys($items))->get()->keyBy('id');

        foreach ($items as $assetId => $qty) {
            /** @var Asset|null $asset */
            $asset = $assets->get($assetId);
            if (! $asset) {
                continue;
            }

            if (! $asset->isBorrowable()) {
                $issues[] = [
                    'asset_id' => $asset->id,
                    'type' => 'unavailable',
                    'message' => "Aset {$asset->name} sedang tidak dapat dipinjam.",
                ];
                continue;
            }

            if ($asset->isPrasarana()) {
                if ($this->prasaranaConflicts($asset, $start, $end, $excludeBookingId)) {
                    $issues[] = [
                        'asset_id' => $asset->id,
                        'type' => 'conflict',
                        'message' => "Aset {$asset->name} sudah tidak tersedia pada "
                            . $start->translatedFormat('D, d M Y, H.i') . '–' . $end->format('H.i')
                            . ' karena sudah diajukan pihak lain.',
                    ];
                }
            } else {
                $available = $this->saranaAvailable($asset, $start, $end, $excludeBookingId);
                if ($qty > $available) {
                    $issues[] = [
                        'asset_id' => $asset->id,
                        'type' => 'stock',
                        'available' => $available,
                        'message' => "{$asset->name}: diminta {$qty}, sisa {$available} pada jam tersebut.",
                    ];
                }
            }
        }

        return $issues;
    }

    public function prasaranaConflicts(Asset $asset, CarbonInterface $start, CarbonInterface $end, ?int $excludeBookingId = null): bool
    {
        return $this->overlapping($asset->id, $start, $end, config('sarpras.buffer_minutes'), $excludeBookingId)->exists();
    }

    /**
     * Sisa stok Sarana berdasarkan pemakaian puncak pada setiap titik rentang.
     */
    public function saranaAvailable(Asset $asset, CarbonInterface $start, CarbonInterface $end, ?int $excludeBookingId = null): int
    {
        $details = BookingDetail::query()
            ->where('asset_id', $asset->id)
            ->whereHas('booking', function ($query) use ($start, $end, $excludeBookingId) {
                $query->whereIn('status', Booking::ACTIVE)
                    ->where('start_at', '<', $end)
                    ->where('end_at', '>', $start)
                    ->when($excludeBookingId, fn ($query) => $query->where('id', '!=', $excludeBookingId));
            })
            ->with('booking:id,start_at,end_at')
            ->get();

        $events = [];
        foreach ($details as $detail) {
            $from = max($start->getTimestamp(), $detail->booking->start_at->getTimestamp());
            $to = min($end->getTimestamp(), $detail->booking->end_at->getTimestamp());
            $events[] = [$from, $detail->quantity];
            $events[] = [$to, -$detail->quantity];
        }

        usort($events, fn (array $left, array $right) => $left[0] <=> $right[0] ?: $left[1] <=> $right[1]);
        $used = 0;
        $peak = 0;
        foreach ($events as [, $change]) {
            $used += $change;
            $peak = max($peak, $used);
        }

        return max(0, $asset->stock - $peak);
    }

    protected function overlapping(int $assetId, CarbonInterface $start, CarbonInterface $end, int $bufferMinutes, ?int $excludeBookingId)
    {
        $from = $start->copy()->subMinutes($bufferMinutes);
        $to = $end->copy()->addMinutes($bufferMinutes);

        return BookingDetail::query()
            ->where('asset_id', $assetId)
            ->whereHas('booking', function ($q) use ($from, $to, $excludeBookingId) {
                $q->whereIn('status', Booking::ACTIVE)
                    ->where('start_at', '<', $to)
                    ->where('end_at', '>', $from)
                    ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId));
            });
    }

    /**
     * Maksimal 3 alternatif (FR-05.7). Setiap alternatif punya label dan aksi untuk formulir:
     * - ['kind' => 'time', 'start' => ..., 'end' => ...]
     * - ['kind' => 'asset', 'from' => id, 'to' => id]
     * - ['kind' => 'qty', 'asset' => id, 'qty' => n]
     *
     * @param  array<int,int>  $items
     * @param  array<int,array>  $issues
     */
    public function alternatives(array $items, CarbonInterface $start, CarbonInterface $end, array $issues): Collection
    {
        $alts = collect();
        $duration = $start->diffInMinutes($end);

        foreach ($issues as $issue) {
            $asset = Asset::find($issue['asset_id']);
            if (! $asset) {
                continue;
            }

            if ($issue['type'] === 'stock' && ($issue['available'] ?? 0) > 0) {
                $alts->push([
                    'kind' => 'qty', 'asset' => $asset->id, 'qty' => $issue['available'],
                    'label' => "{$asset->name} × {$issue['available']} (kurangi jumlah)",
                ]);
            }

            if (in_array($issue['type'], ['conflict', 'stock'], true)) {
                // Jam kosong terdekat untuk SEMUA aset sekaligus (satu jadwal per pengajuan).
                $slot = $this->nextFreeSlot($items, $start, $duration);
                if ($slot) {
                    $alts->push([
                        'kind' => 'time', 'start' => $slot[0]->format('Y-m-d\TH:i'), 'end' => $slot[1]->format('Y-m-d\TH:i'),
                        'label' => 'Jam kosong terdekat: ' . $slot[0]->translatedFormat('D, d M') . ' · '
                            . $slot[0]->format('H.i') . '–' . $slot[1]->format('H.i'),
                    ]);
                }
            }

            // Aset sejenis (kategori sama) yang bebas pada jam yang sama.
            if (in_array($issue['type'], ['conflict', 'unavailable', 'stock'], true)) {
                $similar = Asset::where('category_id', $asset->category_id)
                    ->where('id', '!=', $asset->id)
                    ->where('condition_status', 'baik')
                    ->whereNotIn('id', array_keys($items))
                    ->get()
                    ->filter(fn (Asset $a) => $a->isPrasarana()
                        ? ! $this->prasaranaConflicts($a, $start, $end)
                        : $this->saranaAvailable($a, $start, $end) >= ($items[$asset->id] ?? 1))
                    ->take(2);
                foreach ($similar as $a) {
                    $alts->push([
                        'kind' => 'asset', 'from' => $asset->id, 'to' => $a->id,
                        'label' => "{$a->name} (kategori sama) · " . $start->format('H.i') . '–' . $end->format('H.i'),
                    ]);
                }
            }
        }

        return $alts->unique('label')->take(config('sarpras.max_alternatives'))->values();
    }

    /**
     * Cari slot berdurasi sama, mulai dari setelah jadwal yang diminta, dalam jam layanan
     * 07.00–21.00, maksimal 7 hari ke depan, dengan langkah 30 menit.
     *
     * @param  array<int,int>  $items
     * @return array{0:\Carbon\CarbonInterface,1:\Carbon\CarbonInterface}|null
     */
    public function nextFreeSlot(array $items, CarbonInterface $start, int $durationMinutes): ?array
    {
        $candidate = $start->copy()->addMinutes(30);
        $limit = $start->copy()->addDays(7);

        while ($candidate->lessThan($limit)) {
            $candEnd = $candidate->copy()->addMinutes($durationMinutes);
            $dayStart = $candidate->copy()->setTime(config('sarpras.service_start_hour'), 0);
            $dayEnd = $candidate->copy()->setTime(config('sarpras.service_end_hour'), 0);

            if ($candidate->lessThan($dayStart)) {
                $candidate = $dayStart;
                continue;
            }
            if ($candEnd->greaterThan($dayEnd)) {
                $candidate = $candidate->copy()->addDay()->setTime(config('sarpras.service_start_hour'), 0);
                continue;
            }
            if (empty($this->check($items, $candidate, $candEnd))) {
                return [$candidate, $candEnd];
            }
            $candidate = $candidate->copy()->addMinutes(30);
        }

        return null;
    }

    /**
     * Status ringkas untuk katalog pada tanggal tertentu (F-03), tanpa nama peminjam.
     *
     * @return array{label:string,tone:string,ranges:array<int,string>}
     */
    public function dayStatus(Asset $asset, CarbonInterface $date): array
    {
        if (! $asset->isBorrowable()) {
            return ['label' => $asset->conditionLabel() . ' · tidak bisa dipilih', 'tone' => 'muted', 'ranges' => []];
        }

        $dayStart = $date->copy()->startOfDay();
        $dayEnd = $date->copy()->endOfDay();
        $details = $this->overlapping($asset->id, $dayStart, $dayEnd, 0, null)->with('booking')->get();

        if ($asset->isPrasarana()) {
            $ranges = $details->sortBy('booking.start_at')
                ->map(fn ($d) => $d->booking->start_at->format('H.i') . '–' . $d->booking->end_at->format('H.i'))
                ->values()->all();

            return empty($ranges)
                ? ['label' => 'Tersedia', 'tone' => 'ok', 'ranges' => []]
                : ['label' => 'Dipinjam ' . implode(', ', $ranges), 'tone' => 'busy', 'ranges' => $ranges];
        }

        $available = $this->saranaAvailable($asset, $dayStart, $dayEnd);

        return [
            'label' => "Sisa {$available} dari {$asset->stock}",
            'tone' => $available > 0 ? 'ok' : 'busy',
            'ranges' => [],
        ];
    }
}
