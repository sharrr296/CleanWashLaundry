<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CleanWash Workspace')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-black text-zinc-100 antialiased" x-data="{ sidebarOpen: false }">
    <div class="flex min-h-screen">
        {{-- Mobile overlay --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
             class="fixed inset-0 z-40 bg-black/80 lg:hidden no-print"></div>

        {{-- Sidebar --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-zinc-800 bg-black transition-transform duration-200 lg:static lg:translate-x-0 no-print">
            <div class="flex h-16 items-center justify-between px-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                    <span class="relative flex h-8 w-7 items-end justify-center rounded-t-[10px] rounded-b-[5px] bg-yellow-400 pb-1" aria-hidden="true">
                        <span class="absolute left-1/2 top-1.5 h-1.5 w-1.5 -translate-x-1/2 rounded-full bg-black"></span>
                    </span>
                    <span>
                        <span class="block font-display text-xl font-bold leading-none tracking-tight text-white">CleanWash</span>
                        <span class="mt-1 block text-xs leading-none text-zinc-500">Kasir dan produksi</span>
                    </span>
                </a>
                <button @click="sidebarOpen = false" class="rounded-md p-1.5 text-zinc-400 hover:bg-zinc-900 lg:hidden" aria-label="Tutup menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            @php
                $user = auth()->user();
                $navItem = fn (bool $active) => $active
                    ? 'cw-nav-active'
                    : 'text-zinc-300 hover:bg-zinc-900 hover:text-white';
            @endphp

            <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-3">
                <div class="px-3 pb-1.5 pt-1 text-xs font-medium text-zinc-500">Operasional</div>

                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors {{ $navItem(request()->routeIs('dashboard')) }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>Dashboard</span>
                </a>

                @if ($user->hasRole('Kasir'))
                    <a href="{{ route('transaksi.create') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors {{ $navItem(request()->routeIs('transaksi.create')) }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Buat Transaksi Baru</span>
                </a>
                @endif

                <a href="{{ route('transaksi.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors {{ $navItem(request()->routeIs('transaksi.index', 'transaksi.show')) }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Daftar Transaksi &amp; Nota</span>
                </a>

                @if ($user->hasRole('Produksi'))
                    <a href="{{ route('produksi.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors {{ $navItem(request()->routeIs('produksi.*')) }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Antrean Produksi</span>
                </a>
                @endif

                @if ($user->hasRole(['Kurir', 'Kasir']))
                    <a href="{{ route('pengantaran.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors {{ $navItem(request()->routeIs('pengantaran.*')) }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                    <span>Kurir &amp; Pengantaran</span>
                </a>
                @endif

                @if ($user->hasRole('Admin'))
                    <a href="{{ route('laporan.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors {{ $navItem(request()->routeIs('laporan.*')) }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Laporan Keuangan</span>
                </a>
                @endif

                @if ($user->hasRole(['Admin', 'Kasir']))
                    <div class="px-3 pb-1.5 pt-5 text-xs font-medium text-zinc-500">Data master</div>

                    <a href="{{ route('master.pelanggan') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors {{ $navItem(request()->routeIs('master.pelanggan*')) }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Data Pelanggan</span>
                </a>

                    <a href="{{ route('master.layanan') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors {{ $navItem(request()->routeIs('master.layanan*')) }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    <span>Layanan, Tarif &amp; Tahap</span>
                </a>
                @endif

                @if ($user->hasRole('Admin'))
                    <a href="{{ route('master.voucher') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors {{ $navItem(request()->routeIs('master.voucher*')) }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                    <span>Voucher Promo</span>
                </a>

                    <a href="{{ route('master.kompensasi') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors {{ $navItem(request()->routeIs('master.kompensasi*', 'master.petugas*')) }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span>Kompensasi &amp; Petugas</span>
                </a>
                @endif

                <div class="px-3 pb-1.5 pt-5 text-xs font-medium text-zinc-500">Umum</div>
                <a href="{{ route('landing') }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors text-zinc-300 hover:bg-zinc-900 hover:text-white">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3"/></svg>
                    <span>Halaman Utama</span>
                </a>
            </nav>

            {{-- User Footer --}}
            <div class="border-t border-zinc-800 p-3">
                <div class="flex items-center justify-between gap-3 px-2 py-1">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-white">{{ $user->name }}</p>
                        <span class="mt-0.5 inline-flex items-center gap-1.5 text-xs text-zinc-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-yellow-400"></span>
                            {{ $user->peran }}
                        </span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium text-zinc-400 transition-colors hover:bg-zinc-900 hover:text-red-300">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-zinc-800 bg-black px-4 sm:px-6 no-print">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = true" class="rounded-md p-2 text-zinc-400 hover:bg-zinc-900 lg:hidden" aria-label="Buka menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1 class="font-display text-lg font-bold tracking-tight text-white sm:text-xl">@yield('header', 'Workspace')</h1>
                </div>

                <form action="{{ route('transaksi.index') }}" method="GET" class="hidden items-center gap-2 sm:flex">
                    <div class="relative">
                        <input type="text" name="search" placeholder="Cari nomor nota atau nama pelanggan"
                               class="w-72 rounded-md border border-zinc-800 bg-zinc-950 py-2 pl-9 pr-3 text-sm text-white placeholder-zinc-500 focus:border-yellow-400 focus:outline-none">
                        <svg class="absolute left-3 top-2.5 h-4 w-4 text-zinc-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                </form>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @if (session('success'))
                    <div class="mb-6 flex items-center justify-between rounded-md border-l-4 border-yellow-400 bg-zinc-900 px-4 py-3 text-sm text-zinc-100 no-print" x-data="{ show: true }" x-show="show">
                        <span>{{ session('success') }}</span>
                        <button @click="show = false" class="ml-4 text-zinc-400 hover:text-white" aria-label="Tutup pesan">&times;</button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 rounded-md border-l-4 border-red-500 bg-zinc-900 px-4 py-3 text-sm text-red-200 no-print">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-md border-l-4 border-red-500 bg-zinc-900 px-4 py-3 text-sm text-red-200 no-print">
                        <p class="mb-1 font-semibold">Ada isian yang perlu diperbaiki:</p>
                        <ul class="list-disc space-y-0.5 pl-5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
