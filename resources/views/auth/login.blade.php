@extends('layouts.guest')

@section('title', 'Masuk Petugas — CleanWash')

@section('content')
<div class="mx-auto max-w-md px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
    {{-- Login Form --}}
    <div>
        <h1 class="font-display text-3xl font-bold text-white sm:text-4xl">Masuk ke workspace CleanWash</h1>
        <p class="mt-2 text-sm text-zinc-400">Pakai akun kasir, produksi, kurir, atau admin.</p>

        @if ($errors->any())
            <div class="mt-5 rounded-md border-l-4 border-red-500 bg-zinc-900 px-4 py-3 text-sm text-red-200">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" class="mt-7 space-y-4">
            @csrf
            <div>
                <label class="mb-1.5 block text-sm font-medium text-zinc-200">Username petugas</label>
                <input type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                       placeholder="admin"
                       class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-4 py-3 text-sm text-white placeholder-zinc-600 focus:border-yellow-400 focus:outline-none">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-zinc-200">Kata sandi</label>
                <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••"
                       class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-4 py-3 text-sm text-white placeholder-zinc-600 focus:border-yellow-400 focus:outline-none">
            </div>
            <div class="flex items-center text-sm text-zinc-400">
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <input type="checkbox" name="remember" class="rounded border-zinc-700 bg-zinc-900 text-yellow-400 focus:ring-yellow-400">
                    <span>Ingat sesi saya</span>
                </label>
            </div>
            <button type="submit"
                    class="w-full rounded-md bg-yellow-400 py-3 text-sm font-bold text-black transition-colors hover:bg-yellow-300">
                Masuk
            </button>
        </form>
    </div>
</div>
@endsection
