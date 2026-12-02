@props(['title' => null])
<section {{ $attributes->merge(['class' => 'bg-white border border-slate-200 rounded-2xl p-5']) }}>
    @if ($title)
        <h2 class="text-lg font-extrabold mb-4">{{ $title }}</h2>
    @endif
    {{ $slot }}
</section>
