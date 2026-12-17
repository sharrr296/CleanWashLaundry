@extends('layouts.app')

@section('title', 'Dashboard — CleanWash')
@section('header', 'Dashboard Operasional')

@section('content')
<div class="space-y-8">
    {{-- Welcome Banner --}}
    <div class="flex flex-col justify-between gap-5 border-b border-zinc-800 pb-7 md:flex-row md:items-end">
        <div>
            <p class="text-sm text-zinc-400">Masuk sebagai {{ $user->peran }}</p>
            <h2 class="mt-1 text-3xl font-bold text-white sm:text-4xl">Halo, {{ $user->name }}</h2>
            <p class="mt-1.5 text-zinc-400">Gerai, antrean produksi, dan jadwal kurir hari ini ada di bawah.</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            @if ($user->hasRole('Kasir'))
                <a href="{{ route('transaksi.create') }}"
                   class="inline-flex items-center rounded-md bg-yellow-400 px-5 py-2.5 text-sm font-bold text-black transition-colors hover:bg-yellow-300">
                    + Transaksi baru
                </a>
            @endif
            @if ($user->hasRole('Produksi'))
                <a href="{{ route('produksi.index') }}"
                   class="inline-flex items-center rounded-md border border-zinc-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:border-yellow-400 hover:text-yellow-400">
                    Antrean produksi
                </a>
            @endif
            @if ($user->hasRole(['Kurir', 'Kasir']))
                <a href="{{ route('pengantaran.index') }}"
                   class="inline-flex items-center rounded-md border border-zinc-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:border-yellow-400 hover:text-yellow-400">
                    Jadwal pengantaran
                </a>
            @endif
            @if ($user->hasRole('Admin'))
                <a href="{{ route('master.kompensasi') }}"
                   class="inline-flex items-center rounded-md bg-yellow-400 px-5 py-2.5 text-sm font-bold text-black transition-colors hover:bg-yellow-300">
                    Kelola petugas &amp; kompensasi
                </a>
                <a href="{{ route('laporan.index') }}"
                   class="inline-flex items-center rounded-md border border-zinc-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:border-yellow-400 hover:text-yellow-400">
                    Laporan keuangan
                </a>
            @endif
        </div>
    </div>

    {{-- Pending Online Payments Alert --}}
    @if ($user->hasRole('Kasir') && $pendingOnlinePayments->isNotEmpty())
        <div class="rounded-lg border border-amber-400/40 bg-amber-400/10 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <span class="text-xs font-bold text-amber-300">Pembayaran online menunggu verifikasi ({{ $stats['pembayaran_pending'] }})</span>
                    <p class="text-xs text-zinc-300 mt-0.5">Pelanggan mengirimkan bukti bayar via website. Cek nota di bawah untuk memverifikasi.</p>
                </div>
            </div>
            <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($pendingOnlinePayments as $pay)
                    <a href="{{ route('transaksi.show', $pay->transaksi) }}"
                       class="rounded-md border border-amber-400/30 bg-zinc-950/80 p-3 hover:border-yellow-400 transition block">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs font-bold text-yellow-400">{{ $pay->transaksi->no_nota }}</span>
                            <span class="rounded bg-amber-400/20 px-2 py-0.5 text-xs font-bold text-amber-300">{{ $pay->metode }}</span>
                        </div>
                        <p class="mt-1 text-xs font-bold text-white">{{ $pay->transaksi->pelanggan->nama }}</p>
                        <p class="mt-0.5 font-mono text-sm font-bold text-emerald-400">Rp {{ number_format($pay->jumlah, 0, ',', '.') }}</p>
                        <p class="mt-0.5 text-xs text-zinc-400">Pengirim: {{ $pay->nama_pengirim ?? '-' }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Ringkasan angka --}}
    <div class="grid overflow-hidden rounded-lg border border-zinc-800 bg-zinc-900 sm:grid-cols-2 lg:grid-cols-4 [&>div]:border-b [&>div]:border-zinc-800 lg:[&>div]:border-b-0 lg:[&>div]:border-r lg:[&>div:last-child]:border-r-0 [&>div:last-child]:border-b-0 sm:[&>div:nth-last-child(-n+2)]:border-b-0 sm:[&>div:nth-child(odd)]:border-r lg:[&>div:nth-child(odd)]:border-r">
        <div class="p-5">
            <span class="text-sm text-zinc-400">Pemasukan Hari Ini</span>
            <p class="mt-2 font-display text-3xl font-bold text-yellow-400">Rp {{ number_format($stats['pemasukan_hari_ini'], 0, ',', '.') }}</p>
            <span class="mt-1 block text-xs text-zinc-500">Uang muka & pelunasan masuk</span>
        </div>

        <div class="p-5">
            <span class="text-sm text-zinc-400">Cucian Aktif</span>
            <p class="mt-2 font-display text-3xl font-bold text-white">{{ $stats['total_aktif'] }} <span class="text-sm font-semibold text-zinc-400">nota</span></p>
            <span class="mt-1 block text-xs text-yellow-400">{{ $stats['siap_ambil'] }} nota berstatus Selesai (siap ambil/antar)</span>
        </div>

        <div class="p-5">
            <span class="text-sm text-zinc-400">Sisa Tagihan Aktif</span>
            <p class="mt-2 font-display text-3xl font-bold text-white">Rp {{ number_format($stats['piutang_aktif'], 0, ',', '.') }}</p>
            <span class="mt-1 block text-xs text-zinc-500">Termasuk tagihan pelanggan Tempo</span>
        </div>

        <div class="p-5">
            <span class="text-sm text-zinc-400">Pengantaran &amp; Insiden</span>
            <p class="mt-2 font-display text-3xl font-bold text-white">{{ $stats['pengantaran_aktif'] }} <span class="text-sm font-semibold text-zinc-400">trip</span></p>
            <span class="mt-1 block text-xs text-zinc-500">{{ $stats['voucher_aktif'] }} voucher, {{ $stats['total_pelanggan'] }} pelanggan, {{ $stats['total_kerusakan'] }} insiden</span>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Recent Transactions --}}
        <div class="lg:col-span-2 rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-base font-bold text-white">Transaksi Terbaru</h3>
                <a href="{{ route('transaksi.index') }}" class="text-xs font-bold text-yellow-400 hover:underline">Lihat semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-zinc-800 text-xs text-zinc-500">
                            <th class="pb-3 pr-4">No. Nota</th>
                            <th class="pb-3 pr-4">Pelanggan</th>
                            <th class="pb-3 pr-4">Layanan</th>
                            <th class="pb-3 pr-4">Status</th>
                            <th class="pb-3 text-right">Sisa Tagihan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800/70">
                        @forelse ($recentTransaksis as $t)
                            <tr class="hover:bg-zinc-900/50 transition">
                                <td class="py-3 pr-4 font-mono text-xs font-bold">
                                    <a href="{{ route('transaksi.show', $t) }}" class="text-yellow-400 hover:underline">{{ $t->no_nota }}</a>
                                </td>
                                <td class="py-3 pr-4">
                                    <div class="font-semibold text-white">{{ $t->pelanggan->nama }}</div>
                                    <div class="text-xs text-zinc-500">{{ $t->pelanggan->tipe_pelanggan }}</div>
                                </td>
                                <td class="py-3 pr-4 text-xs text-zinc-300">
                                    {{ $t->hargaLayanan->layanan->nama_layanan }}
                                    <span class="text-zinc-500">({{ (float) $t->kuantitas_final }} {{ $t->hargaLayanan->layanan->unit_label }})</span>
                                </td>
                                <td class="py-3 pr-4">
                                    <span class="inline-flex rounded-md px-2 py-0.5 text-xs font-bold
                                        {{ $t->status_proses === 'Selesai' ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' :
                                           ($t->status_proses === 'Dibatalkan' ? 'bg-red-500/15 text-red-300 border border-red-500/30' :
                                           'bg-yellow-400/15 text-yellow-300 border border-yellow-400/30') }}">
                                        {{ $t->status_proses }}
                                    </span>
                                </td>
                                <td class="py-3 text-right font-mono text-xs font-bold {{ $t->sisa_tagihan === 0 ? 'text-emerald-400' : 'text-white' }}">
                                    Rp {{ number_format($t->sisa_tagihan, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-zinc-500">Belum ada transaksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Active Deliveries --}}
        <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-base font-bold text-white">Jadwal Kurir Aktif</h3>
                @if ($user->hasRole(['Kurir', 'Kasir']))
                    <a href="{{ route('pengantaran.index') }}" class="text-xs font-bold text-yellow-400 hover:underline">Kelola</a>
                @endif
            </div>
            <div class="space-y-3">
                @forelse ($activeDeliveries as $dlv)
                    <div class="rounded-md border {{ $dlv->status === 'Gagal' ? 'border-red-500/40 bg-red-500/5' : 'border-zinc-800 bg-zinc-900/60' }} p-3.5">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs font-bold text-yellow-400">{{ $dlv->kode_pengantaran }}</span>
                            <span class="rounded-md px-2 py-0.5 text-xs font-bold  {{ $dlv->status === 'Gagal' ? 'bg-red-500/20 text-red-300' : 'bg-yellow-400/15 text-yellow-300' }}">
                                {{ $dlv->status }}
                            </span>
                        </div>
                        <p class="mt-1.5 text-xs text-zinc-300">
                            {{ $dlv->jenis }}, {{ $dlv->detailPengantarans->count() }} nota, Kurir: {{ $dlv->petugas->name }}
                        </p>
                        <p class="mt-1 text-xs text-zinc-500">Jadwal: {{ $dlv->tgl_jadwal->format('d M Y H:i') }}</p>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-zinc-500">Tidak ada jadwal pengantaran aktif.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
