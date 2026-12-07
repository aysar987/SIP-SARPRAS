@extends('layouts.app')
@section('title', 'Kelola Aset')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <h1 class="text-3xl font-extrabold">Kelola Aset</h1>
    <div class="flex flex-wrap gap-2">
        <x-button variant="secondary" :href="route('admin.categories.index')">Kategori</x-button>
        <x-button :href="route('admin.assets.create')">+ Tambah aset</x-button>
    </div>
</div>

<form method="GET" class="bg-white border border-slate-200 rounded-2xl p-4 flex flex-wrap gap-2 items-end mb-5">
    <div class="flex-1 min-w-[200px]"><x-input name="q" label="Cari kode atau nama" :value="request('q')" /></div>
    <div class="min-w-[160px]">
        <x-input name="type" label="Jenis" type="select">
            <option value="">Semua</option>
            <option value="prasarana" @selected(request('type') === 'prasarana')>Prasarana</option>
            <option value="sarana" @selected(request('type') === 'sarana')>Sarana</option>
        </x-input>
    </div>
    <x-button variant="secondary">Terapkan</x-button>
</form>

<div class="bg-white border border-slate-200 rounded-2xl overflow-x-auto">
    <table class="w-full text-sm min-w-[720px]">
        <thead class="bg-slate-50 text-left text-xs text-slate-600"><tr><th class="p-3">Aset</th><th class="p-3">Kategori</th><th class="p-3">Kapasitas/Stok</th><th class="p-3">Kondisi</th><th class="p-3 text-right">Aksi</th></tr></thead>
        <tbody>
        @forelse ($assets as $asset)
            <tr class="border-t border-slate-100">
                <td class="p-3">
                    <div class="flex items-center gap-3">
                        @if ($asset->photo_path)
                            <img src="{{ asset('storage/' . $asset->photo_path) }}" alt="" class="w-10 h-10 rounded-lg object-cover">
                        @endif
                        <div><div class="font-bold">{{ $asset->name }}</div><div class="text-xs text-slate-600">{{ $asset->code }} · {{ $asset->location }}</div></div>
                    </div>
                </td>
                <td class="p-3">{{ $asset->category->name }} <span class="text-xs text-slate-500">({{ ucfirst($asset->type) }})</span></td>
                <td class="p-3">{{ $asset->isPrasarana() ? $asset->capacity . ' orang' : $asset->stock . ' unit' }}</td>
                <td class="p-3"><x-badge :tone="['baik' => 'green', 'maintenance' => 'amber', 'rusak' => 'red'][$asset->condition_status] ?? 'slate'">{{ $asset->conditionLabel() }}</x-badge></td>
                <td class="p-3">
                    <div class="flex justify-end gap-2">
                        <x-button variant="secondary" :href="route('admin.assets.edit', $asset)">Ubah</x-button>
                        <form method="POST" action="{{ route('admin.assets.destroy', $asset) }}" onsubmit="return confirm('Hapus aset {{ $asset->code }}?')">
                            @csrf @method('DELETE')
                            <x-button variant="danger">Hapus</x-button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-6 text-center text-slate-600">Belum ada aset.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $assets->links() }}</div>
@endsection
