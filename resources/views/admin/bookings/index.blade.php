@extends('layouts.app')
@section('title', 'Daftar Pengajuan')
@section('content')
<h1 class="text-3xl font-extrabold mb-5">Daftar Pengajuan</h1>

<div class="grid gap-3 grid-cols-2 lg:grid-cols-4 mb-5">
    @foreach ([
        ['Menunggu (Pending)', $summary['pending'], false],
        ['Lewat ' . config('sarpras.pending_expiry_workdays') . ' hari kerja', $summary['overdue'], $summary['overdue'] > 0],
        ['Serah terima hari ini', $summary['handover_today'], false],
        ['Sedang dipinjam', $summary['ongoing'], false],
    ] as [$label, $value, $alert])
        <div class="bg-white rounded-2xl p-4 border {{ $alert ? 'border-red-300' : 'border-slate-200' }}">
            <div class="text-sm text-slate-600 font-semibold">{{ $label }}</div>
            <div class="text-3xl font-extrabold mt-1 {{ $alert ? 'text-red-700' : '' }}">{{ $value }}</div>
        </div>
    @endforeach
</div>

<form method="GET" class="bg-white border border-slate-200 rounded-2xl p-3 flex flex-wrap gap-2 items-center mb-5">
    <select name="status" aria-label="Status" class="min-h-11 rounded-xl border border-slate-300 px-3">
        <option value="all" @selected($status === 'all')>Semua status</option>
        @foreach (\App\Models\Booking::LABELS as $k => $l)
            <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
        @endforeach
    </select>
    <input type="date" name="from" value="{{ request('from') }}" aria-label="Dari tanggal" class="min-h-11 rounded-xl border border-slate-300 px-3">
    <input type="date" name="to" value="{{ request('to') }}" aria-label="Sampai tanggal" class="min-h-11 rounded-xl border border-slate-300 px-3">
    <input name="q" value="{{ request('q') }}" aria-label="Cari" placeholder="Cari kode booking atau nama kegiatan" class="min-h-11 flex-1 min-w-[200px] rounded-xl border border-slate-300 px-3">
    <button class="min-h-11 px-5 rounded-xl border border-slate-300 font-semibold">Terapkan</button>
    <a href="{{ route('admin.bookings.index') }}" class="min-h-11 inline-flex items-center px-4 text-sm text-blue-700 font-semibold">Reset</a>
</form>

<div class="bg-white border border-slate-200 rounded-2xl overflow-x-auto">
    <table class="w-full text-sm min-w-[820px]">
        <thead class="bg-slate-50 text-left text-xs text-slate-600">
            <tr><th class="p-3">Kode</th><th class="p-3">Kegiatan</th><th class="p-3">Peminjam</th><th class="p-3">Jadwal</th><th class="p-3">Diajukan ↑</th><th class="p-3">Umur</th><th class="p-3">Status</th><th class="p-3"><span class="sr-only">Aksi</span></th></tr>
        </thead>
        <tbody>
        @forelse ($bookings as $b)
            @php
                $ageDays = (int) $b->created_at->diffInWeekdays(now());
                $overdue = $b->status === 'pending' && $ageDays >= 2;
            @endphp
            <tr class="border-t border-slate-100">
                <td class="p-3 font-semibold whitespace-nowrap">{{ $b->code }}</td>
                <td class="p-3">{{ $b->activity_name }}</td>
                <td class="p-3">{{ $b->user->name }}<div class="text-xs text-slate-600">{{ $b->user->organization }}</div></td>
                <td class="p-3 whitespace-nowrap">{{ $b->start_at->translatedFormat('d M, H.i') }}–{{ $b->end_at->format('H.i') }}</td>
                <td class="p-3 whitespace-nowrap">{{ $b->created_at->translatedFormat('d M, H.i') }}</td>
                <td class="p-3 whitespace-nowrap {{ $overdue ? 'text-red-700 font-bold' : '' }}">{{ $ageDays < 1 ? 'baru' : $ageDays . ' hari kerja' }}</td>
                <td class="p-3">@include('partials.status', ['booking' => $b])</td>
                <td class="p-3"><a href="{{ route('admin.bookings.show', $b) }}" class="min-h-11 inline-flex items-center px-4 rounded-xl border border-slate-300 font-semibold">Periksa</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="p-6 text-center text-slate-600">Tidak ada pengajuan untuk filter ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $bookings->links() }}</div>
@endsection
