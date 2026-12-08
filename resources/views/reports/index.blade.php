@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
@php
    $semesters = collect(range(now()->year - 2, now()->year))->flatMap(fn ($y) => [
        "{$y}-1" => "Ganjil {$y}/" . ($y + 1), "{$y}-2" => "Genap {$y}/" . ($y + 1),
    ]);
@endphp
<div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div>
        <h1 class="text-3xl font-extrabold">Laporan Peminjaman</h1>
        <p class="text-slate-600 mt-1">Periode: <strong>{{ $periodLabel }}</strong></p>
    </div>
    <x-button variant="secondary" :href="route('reports.pdf', [$mode => $periodValue])">Ekspor PDF</x-button>
</div>

<div class="flex flex-wrap gap-3 mb-6">
    <form method="GET" class="bg-white border border-slate-200 rounded-2xl p-4 flex flex-wrap gap-2 items-end">
        <div>
            <label for="bulan" class="block text-sm font-semibold mb-1.5">Bulan</label>
            <input id="bulan" type="month" name="bulan" value="{{ $mode === 'bulan' ? $periodValue : '' }}" class="min-h-11 rounded-xl border border-slate-300 px-3">
        </div>
        <x-button variant="secondary">Tampilkan</x-button>
    </form>
    <form method="GET" class="bg-white border border-slate-200 rounded-2xl p-4 flex flex-wrap gap-2 items-end">
        <div>
            <label for="semester" class="block text-sm font-semibold mb-1.5">Semester</label>
            <select id="semester" name="semester" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3">
                @foreach ($semesters as $v => $l)<option value="{{ $v }}" @selected($mode === 'semester' && $periodValue === $v)>{{ $l }}</option>@endforeach
            </select>
        </div>
        <x-button variant="secondary">Tampilkan</x-button>
    </form>
</div>

<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-6">
    @foreach ([
        ['Total pengajuan', $summary['total']],
        ['Disetujui', $summary['approved'] . ' (' . $summary['approved_pct'] . '%)'],
        ['Rata-rata waktu proses', $summary['avg_hours'] === null ? '–' : $summary['avg_hours'] . ' jam'],
        ['Terlambat kembali', $summary['late']],
        ['Aset rusak/hilang', $summary['damaged']],
    ] as [$label, $value])
        <x-card class="!p-4">
            <div class="text-xs font-semibold text-slate-600">{{ $label }}</div>
            <div class="text-2xl font-extrabold mt-1">{{ $value }}</div>
        </x-card>
    @endforeach
</div>

<x-card title="Utilisasi aset" class="mb-6">
    <p class="text-sm text-slate-600 -mt-2 mb-4">Jam terpakai (Ongoing/Completed) ÷ jam layanan {{ sprintf('%02d.00', config('sarpras.service_start_hour')) }}–{{ sprintf('%02d.00', config('sarpras.service_end_hour')) }} selama periode ({{ $utilization->first()['capacity'] ?? 0 }} jam).</p>
    <div class="flex flex-col gap-3">
        @foreach ($utilization as $row)
            <div class="grid grid-cols-[minmax(0,1fr)] sm:grid-cols-[220px_minmax(0,1fr)_110px] gap-1 sm:gap-3 items-center">
                <div class="text-sm font-semibold truncate">{{ $row['asset']->name }}</div>
                <div class="h-4 rounded-full bg-slate-100 overflow-hidden" role="img" aria-label="{{ $row['asset']->name }}: {{ $row['pct'] }} persen">
                    <div class="h-full rounded-full bg-blue-700" style="width: {{ $row['pct'] }}%"></div>
                </div>
                <div class="text-sm text-slate-700 sm:text-right">{{ $row['pct'] }}% · {{ $row['hours'] }} jam</div>
            </div>
        @endforeach
    </div>
</x-card>

<x-card title="Riwayat kondisi per aset">
    @forelse ($history as $h)
        <div class="border-t border-slate-100 pt-3 mt-3 first:border-0 first:pt-0 first:mt-0">
            <div class="flex flex-wrap justify-between gap-2">
                <div class="font-bold">{{ $h['asset']->name }} <span class="text-xs text-slate-500">{{ $h['asset']->code }}</span></div>
                <div class="text-sm text-slate-700">Pemegang terakhir: <strong>{{ $h['last_holder'] }}</strong> · {{ $h['last_at']->translatedFormat('d M Y') }}</div>
            </div>
            <div class="overflow-x-auto mt-2">
                <table class="w-full text-sm min-w-[560px]">
                    <thead class="text-left text-xs text-slate-600"><tr><th class="py-1 pr-3">Tanggal</th><th class="py-1 pr-3">Kode</th><th class="py-1 pr-3">Diambil</th><th class="py-1 pr-3">Kembali</th><th class="py-1">Catatan</th></tr></thead>
                    <tbody>
                    @foreach ($h['items'] as $d)
                        <tr class="border-t border-slate-50">
                            <td class="py-1 pr-3 whitespace-nowrap">{{ $d->booking->start_at->translatedFormat('d M Y') }}</td>
                            <td class="py-1 pr-3">{{ $d->booking->code }}</td>
                            <td class="py-1 pr-3">{{ \App\Models\BookingDetail::conditionLabel($d->condition_out) }}</td>
                            <td class="py-1 pr-3">
                                @if ($d->condition_in && $d->condition_in !== 'baik')
                                    <x-badge tone="red">{{ \App\Models\BookingDetail::conditionLabel($d->condition_in) }}</x-badge>
                                @else
                                    {{ \App\Models\BookingDetail::conditionLabel($d->condition_in) }}
                                @endif
                            </td>
                            <td class="py-1">{{ $d->note_in ?: '–' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <p class="text-slate-600">Belum ada peminjaman yang diambil pada periode ini.</p>
    @endforelse
</x-card>
@endsection
