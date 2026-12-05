<div data-row class="flex flex-wrap items-center gap-2 rounded-xl p-2 {{ $conflict ? 'bg-red-50 ring-1 ring-red-200' : '' }}">
    <select name="items[{{ $i }}][asset_id]" aria-label="Pilih aset" class="flex-1 min-w-[220px] min-h-11 rounded-xl border border-slate-300 px-3">
        <option value="">Pilih aset…</option>
        @foreach ($assets->groupBy('type') as $type => $group)
            <optgroup label="{{ ucfirst($type) }}">
                @foreach ($group as $a)
                    <option value="{{ $a->id }}" @selected((string) ($row['asset_id'] ?? '') === (string) $a->id) @disabled(! $a->isBorrowable())>
                        {{ $a->name }}{{ $a->isBorrowable() ? '' : ' (' . $a->conditionLabel() . ')' }}{{ $a->isPrasarana() ? '' : ' · stok ' . $a->stock }}
                    </option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    <input type="number" min="1" name="items[{{ $i }}][quantity]" value="{{ $row['quantity'] ?? 1 }}" aria-label="Jumlah" class="w-24 min-h-11 rounded-xl border border-slate-300 px-3 read-only:bg-slate-100">
    @if ($conflict)
        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-800">Bentrok</span>
    @endif
    <button type="button" onclick="removeRow(this)" class="min-h-11 px-3 rounded-xl border border-slate-300 text-sm">Hapus</button>
</div>
