@extends('layouts.app')
@section('title', 'Kategori Aset')
@section('content')
<div class="text-sm text-slate-600"><a href="{{ route('admin.assets.index') }}" class="text-blue-700">Kelola Aset</a> / Kategori</div>
<h1 class="text-3xl font-extrabold mt-1 mb-6">Kategori Aset</h1>

<x-card title="Tambah kategori" class="mb-5">
    <form method="POST" action="{{ route('admin.categories.store') }}" class="flex flex-wrap gap-3 items-end" novalidate>
        @csrf
        <div class="flex-1 min-w-[200px]"><x-input name="name" label="Nama kategori" required maxlength="60" /></div>
        <div class="min-w-[160px]">
            <x-input name="type" label="Jenis" type="select" required>
                <option value="prasarana" @selected(old('type') === 'prasarana')>Prasarana</option>
                <option value="sarana" @selected(old('type') === 'sarana')>Sarana</option>
            </x-input>
        </div>
        <x-button>Tambah</x-button>
    </form>
</x-card>

<div class="flex flex-col gap-3">
    @forelse ($categories as $c)
        <x-card class="!p-4">
            <div class="flex flex-wrap gap-3 items-end">
                <form method="POST" action="{{ route('admin.categories.update', $c) }}" class="flex flex-1 flex-wrap gap-3 items-end">
                    @csrf @method('PUT')
                    <div class="flex-1 min-w-[180px]">
                        <label for="cat-name-{{ $c->id }}" class="block text-sm font-semibold mb-1.5">Nama</label>
                        <input id="cat-name-{{ $c->id }}" name="name" value="{{ $c->name }}" maxlength="60" class="w-full min-h-11 rounded-xl border border-slate-300 px-4">
                    </div>
                    <div class="min-w-[150px]">
                        <label for="cat-type-{{ $c->id }}" class="block text-sm font-semibold mb-1.5">Jenis</label>
                        <select id="cat-type-{{ $c->id }}" name="type" class="w-full min-h-11 rounded-xl border border-slate-300 bg-white px-3">
                            <option value="prasarana" @selected($c->type === 'prasarana')>Prasarana</option>
                            <option value="sarana" @selected($c->type === 'sarana')>Sarana</option>
                        </select>
                    </div>
                    <span class="min-h-11 inline-flex items-center text-sm text-slate-600">{{ $c->assets_count }} aset</span>
                    <x-button variant="secondary">Simpan</x-button>
                </form>
                <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" onsubmit="return confirm('Hapus kategori {{ $c->name }}?')">
                    @csrf @method('DELETE')
                    <x-button variant="danger" :disabled="$c->assets_count > 0">Hapus</x-button>
                </form>
            </div>
        </x-card>
    @empty
        <p class="text-slate-600">Belum ada kategori.</p>
    @endforelse
</div>
@endsection
