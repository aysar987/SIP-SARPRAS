@extends('layouts.app')
@section('title', 'Katalog Aset')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3 mb-6">
    <div>
        <h1 class="text-3xl font-extrabold">Katalog Aset</h1>
        <p class="text-slate-600 mt-1">Cek ketersediaan ruangan dan barang sebelum mengajukan.</p>
    </div>
    @if (auth()->user()->isPeminjam())
        <a href="{{ route('bookings.create') }}" class="min-h-11 inline-flex items-center px-5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold">+ Ajukan Peminjaman</a>
    @endif
</div>

<form method="GET" class="bg-white border border-slate-200 rounded-2xl p-3 flex flex-wrap gap-2 items-center mb-6">
    <select name="type" aria-label="Jenis aset" class="min-h-11 rounded-xl border border-slate-300 px-3">
        <option value="">Semua jenis</option>
        <option value="prasarana" @selected(request('type') === 'prasarana')>Prasarana</option>
        <option value="sarana" @selected(request('type') === 'sarana')>Sarana</option>
    </select>
    <select name="category" aria-label="Kategori" class="min-h-11 rounded-xl border border-slate-300 px-3">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)
            <option value="{{ $c->id }}" @selected((string) request('category') === (string) $c->id)>{{ $c->name }}</option>
        @endforeach
    </select>
    <input type="date" name="date" aria-label="Tanggal" value="{{ $date->format('Y-m-d') }}" class="min-h-11 rounded-xl border border-slate-300 px-3">
    <input name="q" value="{{ request('q') }}" aria-label="Cari aset" placeholder="Cari nama atau kode aset" class="min-h-11 flex-1 min-w-[180px] rounded-xl border border-slate-300 px-3">
    <button class="min-h-11 px-5 rounded-xl border border-slate-300 font-semibold bg-white hover:bg-slate-50">Terapkan</button>
</form>

<p class="text-sm text-slate-600 mb-3">Status pada {{ $date->translatedFormat('l, d F Y') }}</p>
<div class="grid gap-4 grid-cols-[repeat(auto-fill,minmax(220px,1fr))]">
    @forelse ($assets as $asset)
        @php
            $tone = ['ok' => 'bg-green-100 text-green-800', 'busy' => 'bg-amber-100 text-amber-800', 'muted' => 'bg-slate-100 text-slate-600'][$asset->day_status['tone']];
        @endphp
        <article class="bg-white border border-slate-200 rounded-2xl overflow-hidden flex flex-col {{ $asset->isBorrowable() ? '' : 'opacity-75' }}">
            <div class="h-24 flex items-center justify-center {{ $asset->isPrasarana() ? 'bg-blue-100' : 'bg-sky-100' }}">
                <span class="text-xs font-bold tracking-widest text-slate-700">{{ strtoupper($asset->type) }}</span>
            </div>
            <div class="p-4 flex flex-col gap-1.5 flex-1">
                <a href="{{ route('catalog.show', $asset) }}" class="font-bold hover:text-blue-700">{{ $asset->name }}</a>
                <div class="text-sm text-slate-600">
                    {{ $asset->category->name }} ·
                    {{ $asset->isPrasarana() ? ($asset->capacity . ' orang') : ('stok ' . $asset->stock . ' unit') }}
                </div>
                <span class="self-start mt-1 inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold {{ $tone }}">{{ $asset->day_status['label'] }}</span>
                <div class="mt-auto pt-3 flex gap-2">
                    <a href="{{ route('catalog.show', $asset) }}" class="text-sm font-semibold text-blue-700">Lihat kalender</a>
                    @if (auth()->user()->isPeminjam() && $asset->isBorrowable())
                        <a href="{{ route('bookings.create', ['asset' => $asset->id]) }}" class="ml-auto text-sm font-semibold text-blue-700">Ajukan</a>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <p class="text-slate-600">Tidak ada aset yang cocok dengan filter.</p>
    @endforelse
</div>
@endsection
