@props(['tone' => 'slate'])
@php
    $tones = [
        'amber' => 'bg-amber-100 text-amber-800', 'blue' => 'bg-blue-100 text-blue-800',
        'violet' => 'bg-violet-100 text-violet-800', 'green' => 'bg-green-100 text-green-800',
        'red' => 'bg-red-100 text-red-800', 'orange' => 'bg-orange-100 text-orange-800',
        'slate' => 'bg-slate-100 text-slate-600',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold whitespace-nowrap ' . ($tones[$tone] ?? $tone)]) }}>{{ $slot }}</span>
