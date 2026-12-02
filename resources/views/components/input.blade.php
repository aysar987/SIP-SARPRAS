@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null])
@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], ['-', '', '-'], $name));
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $errors->has($key);
@endphp
<div>
    <label for="{{ $id }}" class="block text-sm font-semibold mb-1.5">{{ $label }}@if ($required) *@endif</label>
    @if ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->merge(['class' => 'w-full min-h-11 rounded-xl border bg-white px-3 ' . ($hasError ? 'border-red-600' : 'border-slate-300')]) }} @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ $slot }}</select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->merge(['rows' => 3, 'class' => 'w-full rounded-xl border px-4 py-2 ' . ($hasError ? 'border-red-600' : 'border-slate-300')]) }}>{{ old($key, $value) }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" @if ($type !== 'file' && $type !== 'password') value="{{ old($key, $value) }}" @endif
            {{ $attributes->except('id')->merge(['class' => 'w-full min-h-11 rounded-xl border px-4 ' . ($type === 'file' ? 'py-2 text-sm ' : '') . ($hasError ? 'border-red-600' : 'border-slate-300')]) }}
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @endif
    @if ($hint)<p class="mt-1 text-xs text-slate-600">{{ $hint }}</p>@endif
    @error($key)<p id="{{ $id }}-error" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
</div>
