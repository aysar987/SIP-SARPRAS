<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIP-SARPRAS')</title>
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    {{-- MVP: Tailwind lewat CDN; migrasikan ke Vite di Tahap 6. --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'] } } } }</script>
    @stack('head')
</head>
<body class="bg-[#F4F6FA] text-slate-900 font-sans antialiased">
@php
    $user = auth()->user();
    $unread = \App\Models\AppNotification::where('user_id', $user->id)->whereNull('read_at')->count();
    $nav = match (true) {
        $user->isAdmin() => array_merge([
            ['admin.bookings.index', 'Pengajuan', 'admin.bookings.*'],
            ['admin.handover.index', 'Serah Terima', 'admin.handover.*'],
            ['admin.assets.index', 'Kelola Aset', 'admin.assets.*'],
            ['admin.categories.index', 'Kategori', 'admin.categories.*'],
            ['reports.index', 'Laporan', 'reports.*'],
        ], $user->role === \App\Models\User::SUPER_ADMIN ? [['admin.accounts.index', 'Kelola Akun', 'admin.accounts.*']] : [], [
            ['catalog.index', 'Katalog', 'catalog.*'],
        ]),
        $user->isPeminjam() => [
            ['catalog.index', 'Katalog', 'catalog.*'],
            ['bookings.create', 'Ajukan Peminjaman', 'bookings.create'],
            ['bookings.index', 'Status Pengajuan', 'bookings.index'],
        ],
        default => [['reports.index', 'Laporan', 'reports.*'], ['catalog.index', 'Katalog', 'catalog.*']],
    };
    $nav[] = ['password.edit', 'Ganti Kata Sandi', 'password.*'];
@endphp
<div class="min-h-screen md:flex">
    {{-- Layar < 768 px: menu atas dengan tombol Menu. Layar ≥ 768 px: menu samping. --}}
    <nav class="bg-[#0F172A] text-slate-300 md:w-60 md:shrink-0 md:min-h-screen md:p-4 md:flex md:flex-col" aria-label="Menu utama">
        <div class="flex items-center justify-between gap-2 px-4 py-2 md:p-0 md:pb-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 px-2 min-h-11">
                <img src="{{ asset('images/logo.png') }}" alt="" class="h-10 w-auto">
                <span><span class="block text-white font-extrabold">SIP-SARPRAS</span><span class="block text-xs text-slate-400">Peminjaman Sarpras</span></span>
            </a>
            <button type="button" id="menu-toggle" class="md:hidden min-h-11 min-w-11 px-3 rounded-lg border border-slate-600 text-white text-sm font-bold" aria-expanded="false" aria-controls="menu-items">Menu</button>
        </div>
        <div id="menu-items" class="hidden md:flex flex-col gap-1 px-4 pb-4 md:p-0 md:flex-1">
            @foreach ($nav as [$route, $label, $pattern])
                <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif class="min-h-11 flex items-center px-3 rounded-lg text-sm {{ request()->routeIs($pattern) ? 'bg-blue-700 text-white font-bold' : 'hover:bg-slate-800 hover:text-white' }}">{{ $label }}</a>
            @endforeach
            <form method="POST" action="{{ route('logout') }}" class="md:mt-auto">
                @csrf
                <button class="min-h-11 w-full text-left px-3 rounded-lg text-sm hover:bg-slate-800 hover:text-white">Keluar</button>
            </form>
        </div>
    </nav>
    <div class="flex-1 min-w-0">
        <header class="bg-white border-b border-slate-200 px-4 md:px-6 py-3 flex items-center justify-end gap-4">
            <a href="{{ route('notifications.index') }}" class="relative min-h-11 min-w-11 flex items-center justify-center rounded-lg border border-slate-300" aria-label="Notifikasi, {{ $unread }} belum dibaca">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 8a6 6 0 1112 0c0 7 3 8 3 8H3s3-1 3-8M10 20a2 2 0 004 0"/></svg>
                @if ($unread)
                    <span class="absolute top-1 right-1 min-w-[18px] h-[18px] rounded-full bg-red-700 text-white text-[11px] font-bold flex items-center justify-center">{{ $unread }}</span>
                @endif
            </a>
            <div class="text-sm min-w-0">
                <div class="font-bold truncate">{{ $user->name }}</div>
                <div class="text-xs text-slate-600 truncate">{{ $user->roleLabel() }}{{ $user->organization ? ' · '.$user->organization : '' }}</div>
            </div>
        </header>
        <main class="p-4 sm:p-6 md:p-8 max-w-6xl">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
<script>
    document.getElementById('menu-toggle').addEventListener('click', function () {
        const items = document.getElementById('menu-items');
        const open = items.classList.toggle('hidden') === false;
        this.setAttribute('aria-expanded', open);
    });
</script>
@stack('scripts')
</body>
</html>
