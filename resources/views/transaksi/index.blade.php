@extends('layouts.app')

@section('title', 'Daftar Transaksi & Nota — CleanWash')
@section('header', 'Daftar Transaksi Laundry')

@section('content')
<div class="space-y-6">
    {{-- Filter & Search Bar --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 rounded-lg border border-zinc-800 bg-zinc-900 p-4">
        <form action="{{ route('transaksi.index') }}" method="GET" class="flex flex-1 flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari No. Nota, nama, atau telepon..."
                   class="w-full sm:w-64 rounded-md border border-zinc-800 bg-zinc-950 px-3.5 py-2 text-sm text-white placeholder-zinc-500 focus:border-yellow-400 focus:outline-none">

            <select name="status" class="rounded-md border border-zinc-800 bg-zinc-950 px-3.5 py-2 text-sm text-white focus:border-yellow-400 focus:outline-none">
                <option value="">Semua Status Proses</option>
                @foreach (['Diterima', 'Dicuci', 'Dikeringkan', 'Disetrika', 'Selesai', 'Diambil', 'Dibatalkan'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>

            <select name="pembayaran" class="rounded-md border border-zinc-800 bg-zinc-950 px-3.5 py-2 text-sm text-white focus:border-yellow-400 focus:outline-none">
                <option value="">Semua Pembayaran</option>
                @foreach (['Belum Lunas', 'DP', 'Lunas', 'Bayar Setelah Ambil'] as $pb)
                    <option value="{{ $pb }}" @selected(request('pembayaran') === $pb)>{{ $pb }}</option>
                @endforeach
            </select>

            <button type="submit" class="rounded-md bg-zinc-800 px-4 py-2 text-sm font-bold text-white hover:bg-zinc-700 transition">
                Filter
            </button>
            @if (request()->hasAny(['search', 'status', 'pembayaran']))
                <a href="{{ route('transaksi.index') }}" class="text-xs font-semibold text-zinc-400 hover:text-yellow-400">Reset</a>
            @endif
        </form>

        @if (auth()->user()->hasRole('Kasir'))
            <a href="{{ route('transaksi.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-md bg-yellow-400 px-5 py-2.5 text-sm font-bold text-zinc-950 hover:bg-yellow-300 transition">
                <span>+ Buat Transaksi</span>
            </a>
        @endif
    </div>

    {{-- Table --}}
    <div class="overflow-hidden rounded-lg border border-zinc-800 bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-800 bg-zinc-900/80 text-xs text-zinc-400">
                    <tr>
                        <th class="px-5 py-3.5">No. Nota & Tgl</th>
                        <th class="px-5 py-3.5">Pelanggan</th>
                        <th class="px-5 py-3.5">Layanan & Kuantitas</th>
                        <th class="px-5 py-3.5">Status Proses</th>
                        <th class="px-5 py-3.5">Pembayaran</th>
                        <th class="px-5 py-3.5 text-right">Sisa Tagihan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/70">
                    @forelse ($transaksis as $t)
                        <tr class="hover:bg-zinc-900/50 transition">
                            <td class="px-5 py-4">
                                <a href="{{ route('transaksi.show', $t) }}" class="font-mono text-sm font-bold text-yellow-400 hover:underline">{{ $t->no_nota }}</a>
                                <div class="text-xs text-zinc-500">{{ $t->tgl_terima->format('d M Y H:i') }}, {{ $t->metode_serah }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-white">{{ $t->pelanggan->nama }}</div>
                                <span class="inline-block rounded px-1.5 py-0.5 text-xs font-bold {{ $t->pelanggan->bolehBayarSetelahAmbil() ? 'bg-yellow-400/15 text-yellow-300' : 'bg-zinc-800 text-zinc-400' }}">
                                    {{ $t->pelanggan->tipe_pelanggan }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-medium text-zinc-200">{{ $t->hargaLayanan->layanan->nama_layanan }} ({{ $t->hargaLayanan->tingkat_kecepatan }})</div>
                                <div class="text-xs text-zinc-400">
                                    {{ (float) $t->kuantitas_final }} {{ $t->hargaLayanan->layanan->unit_label }}
                                    × Rp {{ number_format($t->harga_satuan, 0, ',', '.') }}
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-bold
                                    {{ $t->status_proses === 'Selesai' ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' :
                                       ($t->status_proses === 'Diambil' ? 'bg-zinc-800 text-zinc-300' :
                                       ($t->status_proses === 'Dibatalkan' ? 'bg-red-500/15 text-red-300 border border-red-500/30' :
                                       'bg-yellow-400/15 text-yellow-300 border border-yellow-400/30')) }}">
                                    {{ $t->status_proses }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-bold
                                    {{ $t->status_pembayaran === 'Lunas' ? 'bg-emerald-500/15 text-emerald-300' :
                                       ($t->status_pembayaran === 'DP' ? 'bg-yellow-400/15 text-yellow-300' :
                                       'bg-zinc-800 text-zinc-300') }}">
                                    {{ $t->status_pembayaran }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right font-mono font-bold {{ $t->sisa_tagihan === 0 ? 'text-emerald-400' : 'text-white' }}">
                                Rp {{ number_format($t->sisa_tagihan, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('transaksi.show', $t) }}"
                                   class="inline-flex rounded-md border border-zinc-700 px-3 py-1.5 text-xs font-bold text-zinc-200 hover:border-yellow-400 hover:text-yellow-400 transition">
                                    Detail / Nota
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-zinc-500">Belum ada transaksi yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $transaksis->links() }}</div>
</div>
@endsection
