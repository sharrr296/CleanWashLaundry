<!DOCTYPE html>
<html lang="id" class="dark scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CleanWash Laundry Kediri')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-black text-zinc-100 antialiased">
    {{-- Top Navigation --}}
    <header class="sticky top-0 z-40 border-b border-zinc-800 bg-black">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                <span class="relative flex h-9 w-8 items-end justify-center rounded-t-xl rounded-b-md bg-yellow-400 pb-1" aria-hidden="true">
                    <span class="absolute left-1/2 top-1.5 h-1.5 w-1.5 -translate-x-1/2 rounded-full bg-black"></span>
                </span>
                <span class="font-display text-2xl font-bold leading-none tracking-tight text-white">CleanWash</span>
            </a>

            <nav class="hidden items-center gap-7 text-sm font-medium text-zinc-300 md:flex">
                <a href="{{ route('landing') }}#beranda" class="transition-colors hover:text-yellow-400">Beranda</a>
                <a href="{{ route('landing') }}#layanan" class="transition-colors hover:text-yellow-400">Layanan dan tarif</a>
                <a href="{{ route('landing') }}#pembayaran" class="transition-colors hover:text-yellow-400">Cara bayar</a>
                <a href="{{ route('landing') }}#kontak" class="transition-colors hover:text-yellow-400">Lokasi dan kontak</a>
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="inline-flex items-center rounded-md bg-yellow-400 px-4 py-2 text-sm font-semibold text-black transition-colors hover:bg-yellow-300">
                        Dashboard ({{ auth()->user()->peran }})
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center rounded-md bg-yellow-400 px-4 py-2 text-sm font-semibold text-black transition-colors hover:bg-yellow-300">
                        Masuk petugas
                    </a>
                @endauth
            </div>
        </div>
    </header>

    @if (session('success'))
        <div class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-md border-l-4 border-yellow-400 bg-zinc-900 px-4 py-3 text-sm text-zinc-100">
                {{ session('success') }}
            </div>
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    <footer class="mt-20 border-t border-zinc-800 bg-black py-8">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 text-sm text-zinc-500 sm:flex-row sm:px-6 lg:px-8">
            <p><span class="font-semibold text-zinc-300">CleanWash Laundry</span>, sistem informasi manajemen laundry berbasis UML</p>
            <p>Politeknik Negeri Malang PSDKU Kota Kediri, {{ date('Y') }}</p>
        </div>
    </footer>
</body>
</html>
