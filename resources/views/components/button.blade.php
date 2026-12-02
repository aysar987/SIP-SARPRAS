@props(['variant' => 'primary', 'href' => null, 'type' => 'submit'])
@php
    $classes = 'min-h-11 inline-flex items-center justify-center gap-2 px-5 rounded-xl font-bold text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2 disabled:opacity-50 ' . match ($variant) {
        'secondary' => 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
        'danger' => 'bg-red-700 text-white hover:bg-red-800',
        'ghost' => 'text-blue-700 hover:bg-blue-50',
        default => 'bg-blue-700 text-white hover:bg-blue-800',
    };
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
