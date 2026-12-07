@extends('layouts.app')
@section('title', $asset->exists ? 'Ubah Aset' : 'Tambah Aset')
@section('content')
<div class="text-sm text-slate-600"><a href="{{ route('admin.assets.index') }}" class="text-blue-700">Kelola Aset</a> / {{ $asset->exists ? $asset->code : 'Baru' }}</div>
<h1 class="text-3xl font-extrabold mt-1 mb-6">{{ $asset->exists ? 'Ubah Aset' : 'Tambah Aset' }}</h1>

<x-card class="max-w-3xl">
    <form method="POST" action="{{ $asset->exists ? route('admin.assets.update', $asset) : route('admin.assets.store') }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4" novalidate>
        @csrf
        @if ($asset->exists) @method('PUT') @endif
        <x-input name="code" label="Kode aset" :value="$asset->code" required maxlength="20" />
        <x-input name="name" label="Nama aset" :value="$asset->name" required maxlength="100" />
        <x-input name="type" label="Jenis" type="select" required>
            @foreach (['prasarana' => 'Prasarana (ruang)', 'sarana' => 'Sarana (barang)'] as $v => $l)
                <option value="{{ $v }}" @selected(old('type', $asset->type) === $v)>{{ $l }}</option>
            @endforeach
        </x-input>
        <x-input name="category_id" label="Kategori" type="select" required>
            <option value="">Pilih kategori</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" data-type="{{ $c->type }}" @selected((string) old('category_id', $asset->category_id) === (string) $c->id)>{{ $c->name }} ({{ ucfirst($c->type) }})</option>
            @endforeach
        </x-input>
        <x-input name="capacity" label="Kapasitas (orang, untuk Prasarana)" type="number" min="1" :value="$asset->capacity" />
        <x-input name="stock" label="Stok (unit, untuk Sarana)" type="number" min="1" :value="$asset->stock"
                 :hint="isset($borrowed) && $borrowed ? 'Sedang dipinjam: ' . $borrowed . ' unit. Stok tidak boleh di bawah angka ini.' : null" />
        <x-input name="location" label="Lokasi" :value="$asset->location" maxlength="100" />
        <x-input name="condition_status" label="Kondisi" type="select" required>
            @foreach (\App\Models\Asset::CONDITION_LABELS as $v => $l)
                <option value="{{ $v }}" @selected(old('condition_status', $asset->condition_status) === $v)>{{ $l }}</option>
            @endforeach
        </x-input>
        <div class="sm:col-span-2"><x-input name="description" label="Deskripsi" type="textarea" :value="$asset->description" /></div>
        <div class="sm:col-span-2">
            @if ($asset->photo_path)
                <img src="{{ asset('storage/' . $asset->photo_path) }}" alt="Foto {{ $asset->name }}" class="w-32 h-24 object-cover rounded-xl mb-2">
            @endif
            <x-input name="photo" label="Foto (opsional)" type="file" accept="image/jpeg,image/png" :hint="'JPG/PNG, maksimal ' . (config('sarpras.asset_photo_max_kilobytes') / 1024) . ' MB.'" />
        </div>
        <div class="sm:col-span-2 flex gap-2 justify-end">
            <x-button variant="secondary" :href="route('admin.assets.index')">Batal</x-button>
            <x-button>Simpan</x-button>
        </div>
    </form>
</x-card>
@endsection
