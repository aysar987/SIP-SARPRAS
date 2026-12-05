@extends('layouts.app')
@section('title', 'Ajukan Peminjaman')
@section('content')
@php
    $rows = old('items', [['asset_id' => $preselect, 'quantity' => 1]]);
    $conflicts = session('conflicts', []);
    $conflictIds = collect($conflicts)->pluck('asset_id')->all();
    $alternatives = session('alternatives', []);
    $pendingLetter = session('pending_letter');
    $assetJson = $assets->map(fn ($a) => ['id' => $a->id, 'type' => $a->type, 'ok' => $a->isBorrowable()])->values();
@endphp

<div class="text-sm text-slate-600"><a href="{{ route('catalog.index') }}" class="text-blue-700">Katalog</a> / Ajukan Peminjaman</div>
<h1 class="text-3xl font-extrabold mt-1 mb-6">Ajukan Peminjaman</h1>

@if ($conflicts)
    <section role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-5">
        @foreach ($conflicts as $c)
            <p class="font-bold text-red-800">{{ $c['message'] }}</p>
        @endforeach
        <p class="text-sm text-red-900 mt-1">Isian Anda yang lain tetap tersimpan.</p>
        @if ($alternatives)
            <div class="mt-4 grid gap-3 grid-cols-[repeat(auto-fit,minmax(220px,1fr))]">
                @foreach ($alternatives as $alt)
                    <div class="bg-white border border-red-200 rounded-xl p-3 flex flex-col gap-2">
                        <div class="text-sm font-bold">{{ $alt['label'] }}</div>
                        <button type="button" class="min-h-11 rounded-xl border border-slate-300 font-semibold hover:bg-slate-50"
                                data-alt='@json($alt)' onclick="applyAlt(this)">Pakai alternatif</button>
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-slate-600 mt-3">Setelah memilih alternatif, tekan Ajukan lagi.</p>
        @endif
    </section>
@endif

<form id="booking-form" method="POST" action="{{ route('bookings.store') }}" enctype="multipart/form-data" class="flex flex-wrap gap-6 items-start" novalidate>
    @csrf
    <div class="flex-[2_1_480px] min-w-0 flex flex-col gap-5">
        <section class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-4">
            <h2 class="text-lg font-extrabold">1. Kegiatan dan jadwal</h2>
            <div>
                <label for="activity_name" class="block text-sm font-semibold mb-1.5">Nama kegiatan *</label>
                <input id="activity_name" name="activity_name" maxlength="100" value="{{ old('activity_name') }}" class="w-full min-h-11 rounded-xl border px-4 {{ $errors->has('activity_name') ? 'border-red-600' : 'border-slate-300' }}">
                @error('activity_name')<p class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label for="start_at" class="block text-sm font-semibold mb-1.5">Mulai *</label>
                    <input id="start_at" type="datetime-local" step="{{ config('sarpras.slot_minutes') * 60 }}" name="start_at" value="{{ old('start_at', $startAt ?? null) }}" class="w-full min-h-11 rounded-xl border px-4 {{ $errors->has('start_at') ? 'border-red-600' : 'border-slate-300' }}">
                    @error('start_at')<p class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="end_at" class="block text-sm font-semibold mb-1.5">Selesai *</label>
                    <input id="end_at" type="datetime-local" step="{{ config('sarpras.slot_minutes') * 60 }}" name="end_at" value="{{ old('end_at', $endAt ?? null) }}" class="w-full min-h-11 rounded-xl border px-4 {{ $errors->has('end_at') ? 'border-red-600' : 'border-slate-300' }}">
                    @error('end_at')<p class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="text-sm text-blue-900 bg-blue-50 rounded-xl px-3 py-2">Satu jadwal untuk semua aset. Jam mulai dan selesai kelipatan {{ config('sarpras.slot_minutes') }} menit (misalnya 13.00 atau 13.30). Ajukan minimal {{ config('sarpras.minimum_advance_hours') }} jam sebelum mulai; ruangan diberi jeda {{ config('sarpras.buffer_minutes') }} menit.</p>
        </section>

        <section class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-3">
            <h2 class="text-lg font-extrabold">2. Aset yang dipinjam</h2>
            @error('items')<p class="text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            <div id="rows" class="flex flex-col gap-2">
                @foreach ($rows as $i => $row)
                    @include('bookings._item_row', ['i' => $i, 'row' => $row, 'conflict' => in_array((int) ($row['asset_id'] ?? 0), $conflictIds)])
                @endforeach
            </div>
            <template id="row-template">
                @include('bookings._item_row', ['i' => '__I__', 'row' => ['asset_id' => null, 'quantity' => 1], 'conflict' => false])
            </template>
            <button type="button" onclick="addRow()" class="self-start min-h-11 px-4 rounded-xl border border-dashed border-slate-400 font-semibold">+ Tambah aset</button>
            <p class="text-xs text-slate-600">Jumlah hanya untuk Sarana. Prasarana selalu 1. Aset Maintenance/Rusak tidak bisa dipilih.</p>
        </section>

        <section class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-3">
            <h2 class="text-lg font-extrabold">3. Surat pengantar *</h2>
            @if ($pendingLetter)
                <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    Tersimpan: <strong>{{ $pendingLetter['name'] }}</strong>. Unggah lagi hanya jika ingin mengganti.
                </div>
            @endif
            <input type="file" name="letter" accept="application/pdf" aria-label="Surat pengantar PDF" class="block w-full text-sm file:mr-3 file:min-h-11 file:px-4 file:rounded-xl file:border-0 file:bg-slate-100 file:font-semibold">
            <p class="text-xs text-slate-600">PDF, maksimal {{ config('sarpras.letter_max_kilobytes') / 1024 }} MB.</p>
            @error('letter')<p class="text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
        </section>
    </div>

    <aside class="flex-[1_1_280px] bg-white border border-slate-200 rounded-2xl p-5 flex flex-col gap-3 sticky top-6">
        <h2 class="text-lg font-extrabold">Kirim pengajuan</h2>
        <ul class="text-sm text-slate-700 list-disc pl-5 space-y-1">
            <li>Diproses admin dalam {{ config('sarpras.pending_expiry_workdays') }} hari kerja; lewat dari itu atau melewati waktu mulai otomatis Expired</li>
            <li>Status awal: Pending</li>
            <li>Pending bisa dibatalkan</li>
        </ul>
        <button class="min-h-12 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold">Ajukan</button>
        <a href="{{ route('catalog.index') }}" class="min-h-11 inline-flex items-center justify-center rounded-xl border border-slate-300 font-semibold">Batal</a>
    </aside>
</form>

<script>
    const ASSETS = @json($assetJson);
    let nextIndex = {{ count($rows) }};

    // Bulatkan jam ke kelipatan slot terdekat (mis. 14.09 → 14.00, 14.20 → 14.30). Server tetap memvalidasi.
    const SLOT = {{ (int) config('sarpras.slot_minutes') }};
    ['start_at', 'end_at'].forEach(id => document.getElementById(id).addEventListener('change', e => {
        const v = e.target.value;
        if (!v) return;
        const [date, time] = v.split('T');
        const [h, m] = time.split(':').map(Number);
        const total = Math.round((h * 60 + m) / SLOT) * SLOT;
        if (total === h * 60 + m || total >= 24 * 60) return;
        e.target.value = `${date}T${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
    }));

    function addRow() {
        const html = document.getElementById('row-template').innerHTML.replaceAll('__I__', nextIndex++);
        document.getElementById('rows').insertAdjacentHTML('beforeend', html);
        syncQty();
    }
    function removeRow(btn) {
        const rows = document.querySelectorAll('#rows [data-row]');
        if (rows.length > 1) btn.closest('[data-row]').remove();
    }
    // Isian jumlah hanya aktif untuk Sarana.
    function syncQty() {
        document.querySelectorAll('#rows [data-row]').forEach(row => {
            const sel = row.querySelector('select');
            const qty = row.querySelector('input[type=number]');
            const asset = ASSETS.find(a => String(a.id) === sel.value);
            const isPrasarana = !asset || asset.type === 'prasarana';
            qty.readOnly = isPrasarana;
            if (isPrasarana) qty.value = 1;
        });
    }
    document.addEventListener('change', e => { if (e.target.matches('#rows select')) syncQty(); });
    syncQty();

    // FR-05.7: terapkan alternatif ke formulir, lalu peminjam menekan Ajukan lagi.
    function applyAlt(btn) {
        const alt = JSON.parse(btn.dataset.alt);
        if (alt.kind === 'time') {
            document.getElementById('start_at').value = alt.start;
            document.getElementById('end_at').value = alt.end;
        }
        document.querySelectorAll('#rows [data-row]').forEach(row => {
            const sel = row.querySelector('select');
            if (alt.kind === 'asset' && sel.value === String(alt.from)) sel.value = String(alt.to);
            if (alt.kind === 'qty' && sel.value === String(alt.asset)) row.querySelector('input[type=number]').value = alt.qty;
        });
        syncQty();
        btn.textContent = 'Dipakai. Tekan Ajukan.';
        btn.disabled = true;
    }
</script>
@endsection
