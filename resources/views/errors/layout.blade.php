<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · SIP-SARPRAS</title>
    @include('partials.favicon')
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'] } } } }</script>
</head>
<body class="bg-[#F4F6FA] font-sans text-slate-900 antialiased min-h-screen flex items-center justify-center p-4">
<main class="bg-white border border-slate-200 rounded-2xl p-8 max-w-md w-full text-center">
    <img src="{{ asset('images/logo-blue.png') }}" alt="SIP-SARPRAS" class="h-14 w-auto mx-auto mb-4">
    <div class="text-5xl font-extrabold text-blue-700">@yield('code')</div>
    <h1 class="text-2xl font-extrabold mt-3">@yield('heading')</h1>
    <p class="text-slate-600 mt-2">@yield('message')</p>
    <div class="mt-6 flex flex-wrap justify-center gap-2">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="min-h-11 inline-flex items-center px-5 rounded-xl border border-slate-300 font-bold text-sm">Kembali</a>
        <a href="{{ url('/') }}" class="min-h-11 inline-flex items-center px-5 rounded-xl bg-blue-700 text-white font-bold text-sm">Ke beranda</a>
    </div>
</main>
</body>
</html>
