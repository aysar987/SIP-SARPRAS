<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') · SIP-SARPRAS</title>
    @include('partials.favicon')
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'] } } } }</script>
</head>
<body class="font-sans antialiased text-slate-900">
<div class="min-h-screen flex flex-wrap">
    <section class="flex-[1_1_420px] bg-slate-900 text-white p-10 md:p-14 flex flex-col justify-between gap-10">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-12 w-auto">
            <span class="font-extrabold text-lg tracking-wide">SIP-SARPRAS</span>
        </div>
        <div class="max-w-md">
            <h2 class="text-4xl font-extrabold leading-tight">Pinjam ruangan dan barang kampus tanpa buku log.</h2>
            <p class="mt-4 text-slate-300">Cek jadwal, ajukan, dan unduh bukti peminjaman dari satu tempat.</p>
        </div>
        <div class="grid grid-cols-3 gap-3 text-sm">
            <div class="bg-slate-800 rounded-xl p-3"><div class="text-xs text-slate-400">Langkah 1</div><div class="font-bold">Cek kalender</div></div>
            <div class="bg-slate-800 rounded-xl p-3"><div class="text-xs text-slate-400">Langkah 2</div><div class="font-bold">Ajukan + surat</div></div>
            <div class="bg-slate-800 rounded-xl p-3"><div class="text-xs text-slate-400">Langkah 3</div><div class="font-bold">Ambil dengan QR</div></div>
        </div>
    </section>
    <section class="flex-[1_1_520px] flex items-center justify-center p-10">
        <div class="w-full max-w-md">@yield('content')</div>
    </section>
</div>
</body>
</html>
