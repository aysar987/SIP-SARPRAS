@extends('layouts.app')
@section('title', $asset->name)
@push('head')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
@endpush
@section('content')
@php $canBook = auth()->user()->isPeminjam() && $asset->isBorrowable(); @endphp
<div class="text-sm text-slate-600"><a href="{{ route('catalog.index') }}" class="text-blue-700">Katalog</a> / {{ $asset->code }}</div>
<div class="flex flex-wrap items-end justify-between gap-3 mt-1 mb-6">
    <div class="flex flex-wrap items-center gap-4">
        @if ($asset->photo_path)
            <img src="{{ asset('storage/' . $asset->photo_path) }}" alt="Foto {{ $asset->name }}" class="w-24 h-20 rounded-xl object-cover">
        @endif
        <div>
            <h1 class="text-3xl font-extrabold">{{ $asset->name }}</h1>
            <p class="text-slate-600 mt-1">
                {{ ucfirst($asset->type) }} · {{ $asset->category->name }} ·
                {{ $asset->isPrasarana() ? ($asset->capacity . ' orang') : ('stok ' . $asset->stock . ' unit') }}
                · {{ $asset->location }} · Kondisi {{ $asset->conditionLabel() }}
            </p>
        </div>
    </div>
    @if ($canBook)
        <x-button :href="route('bookings.create', ['asset' => $asset->id])">Ajukan dengan aset ini</x-button>
    @endif
</div>

@if ($asset->description)
    <x-card class="mb-5"><p class="text-slate-700 whitespace-pre-line">{{ $asset->description }}</p></x-card>
@endif

<x-card title="Jadwal ketersediaan">
    <div id="calendar" class="text-sm"></div>
    <noscript><p class="text-slate-600">Aktifkan JavaScript untuk melihat kalender.</p></noscript>
    <div class="mt-4 flex flex-wrap gap-3 text-sm text-slate-700">
        <span class="inline-flex items-center gap-2"><span class="w-3 h-3 rounded bg-slate-600"></span> Terisi (Approved/Ongoing)</span>
        <span class="inline-flex items-center gap-2"><span class="w-3 h-3 rounded bg-amber-700"></span> Menunggu verifikasi (Pending)</span>
    </div>
    <p class="mt-2 text-sm text-slate-600">
        Slot terisi tidak menampilkan nama peminjam.
        @if ($asset->isPrasarana()) Ruangan diberi jeda {{ config('sarpras.buffer_minutes') }} menit sebelum dan sesudah setiap peminjaman. @endif
        @if ($canBook) Klik atau seret pada slot kosong untuk mengajukan dengan jadwal tersebut. @endif
    </p>
</x-card>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canBook = @json($canBook);
    const createUrl = @json(route('bookings.create', ['asset' => $asset->id]));
    const pad = n => String(n).padStart(2, '0');
    // timeZone UTC: jam dari server (Asia/Makassar) tampil apa adanya, tanpa konversi browser.
    const fmt = d => `${d.getUTCFullYear()}-${pad(d.getUTCMonth() + 1)}-${pad(d.getUTCDate())}T${pad(d.getUTCHours())}:${pad(d.getUTCMinutes())}`;
    const openForm = (start, end) => { window.location = `${createUrl}&start_at=${encodeURIComponent(fmt(start))}&end_at=${encodeURIComponent(fmt(end))}`; };
    const mobile = window.innerWidth < 768;

    const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
        timeZone: 'UTC',
        locale: 'id',
        initialView: mobile ? 'timeGridDay' : 'timeGridWeek',
        headerToolbar: { left: 'prev,next today', center: 'title', right: mobile ? 'timeGridDay,listWeek' : 'timeGridWeek,dayGridMonth,listWeek' },
        buttonText: { today: 'Hari ini', week: 'Minggu', month: 'Bulan', day: 'Hari', list: 'Daftar' },
        allDaySlot: false,
        slotMinTime: @json(sprintf('%02d:00:00', config('sarpras.service_start_hour'))),
        slotMaxTime: @json(sprintf('%02d:00:00', config('sarpras.service_end_hour'))),
        slotDuration: '00:30:00',
        height: 'auto',
        nowIndicator: true,
        events: @json(route('catalog.events', $asset)),
        selectable: canBook,
        selectMirror: true,
        selectMinDistance: 5, // klik biasa memakai dateClick (2 jam), seret memakai select
        selectOverlap: @json(! $asset->isPrasarana()),
        select: info => openForm(info.start, info.end),
        dateClick: info => {
            if (!canBook || info.allDay) return;
            openForm(info.date, new Date(info.date.getTime() + 2 * 60 * 60 * 1000));
        },
        noEventsText: 'Tidak ada jadwal terisi.',
    });
    calendar.render();
});
</script>
@endpush
