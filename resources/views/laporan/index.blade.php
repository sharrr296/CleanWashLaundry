@extends('layouts.app')

@section('title', 'Laporan Keuangan & Operasional — CleanWash')
@section('header', 'Laporan Keuangan & Operasional')

@section('content')
<div class="space-y-6">
    {{-- Filter Tanggal --}}
    <div class="flex flex-wrap items-end justify-between gap-4 rounded-lg border border-zinc-800 bg-zinc-900 p-4 no-print">
        <form action="{{ route('laporan.index') }}" method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-bold text-zinc-400 mb-1">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ $dari }}" required
                       class="rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-white focus:border-yellow-400 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-zinc-400 mb-1">Sampai Tanggal</label>
                <input type="date" name="sampai" value="{{ $sampai }}" required
                       class="rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-white focus:border-yellow-400 focus:outline-none">
            </div>
            <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950 hover:bg-yellow-300 transition">
                Tampilkan Laporan
            </button>
        </form>

        <button type="button" onclick="window.print()"
                class="rounded-md border border-zinc-700 bg-zinc-900 px-4 py-2 text-xs font-bold text-white hover:border-yellow-400 hover:text-yellow-400 transition">
            Cetak Laporan
        </button>
    </div>

    <div class="print-card space-y-6 rounded-lg border border-zinc-800 bg-zinc-900 p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-800 pb-4">
            <div>
                <h2 class="text-lg font-bold text-white">Ringkasan Periode {{ \Carbon\Carbon::parse($dari)->format('d M Y') }} – {{ \Carbon\Carbon::parse($sampai)->format('d M Y') }}</h2>
                <p class="text-xs text-zinc-400">{{ $ringkasan['jumlah_transaksi'] }} transaksi diterima ({{ $ringkasan['transaksi_batal'] }} dibatalkan)</p>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-lg border border-zinc-800 bg-zinc-950/70 p-4">
                <span class="text-xs font-bold text-zinc-400">Kas Masuk Bersih</span>
                <p class="mt-1.5 text-2xl font-bold text-yellow-400 font-mono">Rp {{ number_format($ringkasan['pemasukan_bersih'], 0, ',', '.') }}</p>
                <span class="mt-1 block text-xs text-zinc-500">Masuk Rp {{ number_format($ringkasan['total_masuk'], 0, ',', '.') }}, Refund Rp {{ number_format($ringkasan['total_refund'], 0, ',', '.') }}</span>
            </div>

            <div class="rounded-lg border border-zinc-800 bg-zinc-950/70 p-4">
                <span class="text-xs font-bold text-zinc-400">Piutang / Sisa Tagihan</span>
                <p class="mt-1.5 text-2xl font-bold text-white font-mono">Rp {{ number_format($ringkasan['total_piutang'], 0, ',', '.') }}</p>
                <span class="mt-1 block text-xs text-zinc-500">{{ $piutangAktif->count() }} nota belum lunas / Tempo</span>
            </div>

            <div class="rounded-lg border border-zinc-800 bg-zinc-950/70 p-4">
                <span class="text-xs font-bold text-zinc-400">Total Kompensasi</span>
                <p class="mt-1.5 text-2xl font-bold text-red-300 font-mono">Rp {{ number_format($ringkasan['total_kompensasi'], 0, ',', '.') }}</p>
                <span class="mt-1 block text-xs text-zinc-500">{{ $ringkasan['jumlah_kerusakan'] }} insiden rusak/hilang</span>
            </div>

            <div class="rounded-lg border border-zinc-800 bg-zinc-950/70 p-4">
                <span class="text-xs font-bold text-zinc-400">Rincian Kas per Metode</span>
                <div class="mt-2 space-y-1 text-xs">
                    @foreach ($perMetode as $metode => $nominal)
                        <div class="flex justify-between">
                            <span class="text-zinc-400">{{ $metode }}</span>
                            <span class="font-mono font-bold text-white">Rp {{ number_format($nominal['bersih'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Rekap Layanan & Piutang --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-lg border border-zinc-800 bg-zinc-950/60 p-5">
                <h3 class="text-sm font-bold text-yellow-400 mb-3">Rekapitulasi per Layanan</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-zinc-800 text-zinc-400">
                            <tr>
                                <th class="pb-2 pr-3">Layanan</th>
                                <th class="pb-2 pr-3">Nota</th>
                                <th class="pb-2 pr-3">Volume</th>
                                <th class="pb-2 text-right">Omzet</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-800/70">
                            @forelse ($rekapLayanan as $item)
                                <tr>
                                    <td class="py-2.5 pr-3 font-semibold text-white">{{ $item['nama'] }}</td>
                                    <td class="py-2.5 pr-3 text-zinc-300">{{ $item['jumlah_nota'] }}</td>
                                    <td class="py-2.5 pr-3 font-mono text-zinc-300">{{ $item['total_kuantitas'] }} {{ $item['unit'] }}</td>
                                    <td class="py-2.5 text-right font-mono font-bold text-yellow-400">Rp {{ number_format($item['total_omzet'], 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-zinc-500">Belum ada transaksi pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-lg border border-zinc-800 bg-zinc-950/60 p-5">
                <h3 class="text-sm font-bold text-yellow-400 mb-3">Daftar Piutang &amp; Tagihan Tempo</h3>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    @forelse ($piutangAktif as $trx)
                        <div class="flex items-center justify-between rounded-md border border-zinc-800 bg-zinc-900/60 px-3 py-2 text-xs">
                            <div>
                                <a href="{{ route('transaksi.show', $trx) }}" class="font-mono font-bold text-yellow-400 hover:underline">{{ $trx->no_nota }}</a>
                                <span class="ml-1 font-semibold text-white">{{ $trx->pelanggan->nama }}</span>
                                <span class="block text-xs text-zinc-400">{{ $trx->pelanggan->tipe_pelanggan }}, {{ $trx->status_proses }} ({{ $trx->status_pembayaran }})</span>
                            </div>
                            <span class="font-mono font-bold text-white">Rp {{ number_format($trx->sisa_tagihan, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-zinc-500">Tidak ada piutang aktif.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Log Pembayaran & Kerusakan --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-lg border border-zinc-800 bg-zinc-950/60 p-5">
                <h3 class="text-sm font-bold text-yellow-400 mb-3">Mutasi Pembayaran Periode Ini</h3>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    @forelse ($pembayarans as $pay)
                        <div class="flex items-center justify-between rounded-md border border-zinc-800 bg-zinc-900/60 px-3 py-2 text-xs">
                            <div>
                                <span class="font-bold text-white">{{ $pay->jenis }} ({{ $pay->metode }})</span>
                                <span class="ml-1 font-mono text-yellow-400">{{ $pay->transaksi?->no_nota }}</span>
                                <span class="block text-xs text-zinc-400">{{ $pay->tgl_bayar->format('d M Y H:i') }}, {{ $pay->petugas?->name }}</span>
                            </div>
                            <span class="font-mono font-bold {{ $pay->jenis === 'Pengembalian' ? 'text-red-400' : 'text-emerald-400' }}">
                                {{ $pay->jenis === 'Pengembalian' ? '-' : '+' }} Rp {{ number_format($pay->jumlah, 0, ',', '.') }}
                            </span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-zinc-500">Belum ada pembayaran pada periode ini.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-lg border border-zinc-800 bg-zinc-950/60 p-5">
                <h3 class="text-sm font-bold text-red-300 mb-3">Laporan Kerusakan &amp; Kehilangan</h3>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    @forelse ($laporanKerusakans as $lap)
                        <div class="rounded-md border border-red-500/20 bg-red-500/5 px-3 py-2 text-xs">
                            <div class="flex justify-between font-bold">
                                <span class="font-mono text-red-300">{{ $lap->no_laporan }} ({{ $lap->jenis_kejadian }})</span>
                                <span class="font-mono text-yellow-400">Rp {{ number_format($lap->nilai_kompensasi, 0, ',', '.') }}</span>
                            </div>
                            <p class="mt-0.5 text-white">{{ $lap->transaksi?->no_nota }} — {{ $lap->detailPakaian?->jenis_pakaian }}</p>
                            <p class="text-zinc-400">{{ $lap->keterangan }}</p>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-zinc-500">Tidak ada laporan kerusakan atau kehilangan pada periode ini.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
