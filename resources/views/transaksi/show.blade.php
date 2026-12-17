@extends('layouts.app')

@section('title', 'Nota ' . $transaksi->no_nota . ' — CleanWash')
@section('header', 'Detail Transaksi & Nota')

@section('content')
<div class="space-y-6" x-data="{
    modalBayar: false,
    modalRefund: false,
    modalAmbil: false,
    modalUbah: false,
    modalBatal: false,
}">
    {{-- Top Action Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="{{ route('transaksi.index') }}" class="text-sm font-semibold text-zinc-400 hover:text-yellow-400">← Kembali ke Daftar</a>

        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="window.print()"
                    class="rounded-md border border-zinc-700 bg-zinc-900 px-4 py-2 text-xs font-bold text-white hover:border-yellow-400 hover:text-yellow-400 transition">
                Cetak Nota
            </button>

            @if (auth()->user()->hasRole('Kasir'))
                @if ($transaksi->sisa_tagihan > 0 && $transaksi->status_proses !== 'Dibatalkan')
                    <button type="button" @click="modalBayar = true"
                            class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950 hover:bg-yellow-300 transition">
                        + Catat Pembayaran
                    </button>
                @endif

                @if ($transaksi->kelebihanBayar() > 0)
                    <button type="button" @click="modalRefund = true"
                            class="rounded-md border border-amber-400/40 bg-amber-400/15 px-4 py-2 text-xs font-bold text-amber-300 hover:bg-amber-400/25 transition">
                        ↩ Kembalikan Kelebihan (Rp {{ number_format($transaksi->kelebihanBayar(), 0, ',', '.') }})
                    </button>
                @endif

                @if ($transaksi->status_proses === 'Selesai')
                    <button type="button" @click="modalAmbil = true"
                            class="rounded-md bg-emerald-400 px-4 py-2 text-xs font-bold text-zinc-950 hover:bg-emerald-300 transition">
                        ✓ Konfirmasi Pengambilan
                    </button>
                @endif

                @if ($transaksi->bisaDiubahAtauDibatalkan())
                    <button type="button" @click="modalUbah = true"
                            class="rounded-md border border-zinc-700 bg-zinc-900 px-4 py-2 text-xs font-bold text-zinc-200 hover:border-yellow-400 transition">
                        Ubah Layanan
                    </button>
                    <button type="button" @click="modalBatal = true"
                            class="rounded-md border border-red-500/40 bg-red-500/10 px-4 py-2 text-xs font-bold text-red-300 hover:bg-red-500/20 transition">
                        Batalkan
                    </button>
                @endif
            @endif
        </div>
    </div>

    {{-- Nota Header Card --}}
    <div class="print-card rounded-lg border border-yellow-400/30 bg-zinc-900 p-6 sm:p-8">
        <div class="flex flex-col md:flex-row md:items-start justify-between gap-6 border-b border-zinc-800 pb-6">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="font-mono text-2xl font-bold text-yellow-400">{{ $transaksi->no_nota }}</span>
                    <span class="rounded-md bg-yellow-400/15 border border-yellow-400/30 px-3 py-1 text-xs font-bold text-yellow-300">
                        {{ $transaksi->status_proses }}
                    </span>
                    <span class="rounded-md px-3 py-1 text-xs font-bold {{ $transaksi->status_pembayaran === 'Lunas' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-zinc-800 text-zinc-200' }}">
                        {{ $transaksi->status_pembayaran }}
                    </span>
                </div>
                <p class="mt-2 text-sm text-zinc-400">
                    Diterima: <strong class="text-white">{{ $transaksi->tgl_terima->format('d M Y H:i') }}</strong>,
                    Metode: <strong class="text-white">{{ $transaksi->metode_serah }}</strong>,
                    Kasir: <strong class="text-white">{{ $transaksi->petugas->name }}</strong>
                </p>
                <div class="mt-3 rounded-md border border-zinc-800 bg-zinc-950/60 p-3.5 text-sm">
                    <p class="font-bold text-white">{{ $transaksi->pelanggan->nama }}
                        <span class="ml-1.5 rounded bg-yellow-400/15 px-2 py-0.5 text-xs font-bold text-yellow-400">{{ $transaksi->pelanggan->tipe_pelanggan }}</span>
                    </p>
                    <p class="text-xs text-zinc-400 mt-0.5">{{ $transaksi->pelanggan->no_telepon }}, {{ $transaksi->pelanggan->alamat }}</p>
                    @if ($transaksi->catatan_khusus)
                        <p class="mt-1.5 text-xs text-yellow-300">Catatan: "{{ $transaksi->catatan_khusus }}"</p>
                    @endif
                </div>
            </div>

            {{-- Financial Summary --}}
            <div class="w-full md:w-80 rounded-lg border border-zinc-800 bg-zinc-950/80 p-5 space-y-2 text-sm">
                <div class="flex justify-between text-zinc-400">
                    <span>Layanan</span>
                    <span class="font-bold text-white">{{ $transaksi->hargaLayanan->layanan->nama_layanan }} ({{ $transaksi->hargaLayanan->tingkat_kecepatan }})</span>
                </div>
                <div class="flex justify-between text-zinc-400">
                    <span>Kuantitas Awal / Final</span>
                    <span class="font-mono text-white">
                        {{ (float) $transaksi->kuantitas_awal }} <strong>{{ (float) $transaksi->kuantitas_final }} {{ $transaksi->hargaLayanan->layanan->unit_label }}</strong>
                    </span>
                </div>
                <div class="flex justify-between text-zinc-400">
                    <span>Harga Snapshot</span>
                    <span class="font-mono text-white">Rp {{ number_format($transaksi->harga_satuan, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between border-t border-zinc-800 pt-2 text-zinc-300">
                    <span>Total Harga</span>
                    <span class="font-mono font-bold">Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }}</span>
                </div>
                @if ($transaksi->diskon_tipe > 0)
                    <div class="flex justify-between text-emerald-400">
                        <span>Diskon {{ $transaksi->pelanggan->tipe_pelanggan }} ({{ $transaksi->diskon_tipe_persen }}%)</span>
                        <span class="font-mono">- Rp {{ number_format($transaksi->diskon_tipe, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if ($transaksi->diskon_voucher > 0)
                    <div class="flex justify-between text-emerald-400">
                        <span>Voucher ({{ $transaksi->voucher?->no_voucher }})</span>
                        <span class="font-mono">- Rp {{ number_format($transaksi->diskon_voucher, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if ($transaksi->total_kompensasi > 0)
                    <div class="flex justify-between text-yellow-400">
                        <span>Potongan Kompensasi</span>
                        <span class="font-mono">- Rp {{ number_format($transaksi->total_kompensasi, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if ($transaksi->biaya_pembatalan > 0)
                    <div class="flex justify-between text-red-300">
                        <span>Biaya Pembatalan</span>
                        <span class="font-mono">Rp {{ number_format($transaksi->biaya_pembatalan, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-zinc-400">
                    <span>Total Terbayar</span>
                    <span class="font-mono text-emerald-400">Rp {{ number_format($transaksi->totalTerbayar(), 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between border-t border-zinc-800 pt-2 text-base font-bold">
                    <span class="text-white">Sisa Tagihan</span>
                    <span class="font-mono {{ $transaksi->sisa_tagihan === 0 ? 'text-emerald-400' : 'text-yellow-400' }}">
                        Rp {{ number_format($transaksi->sisa_tagihan, 0, ',', '.') }}
                    </span>
                </div>
                @if ($transaksi->kelebihanBayar() > 0)
                    <div class="flex justify-between text-xs font-bold text-amber-300 pt-1">
                        <span>Kelebihan Bayar (Perlu Refund)</span>
                        <span class="font-mono">Rp {{ number_format($transaksi->kelebihanBayar(), 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- Detail Pakaian --}}
        <div class="mt-6">
            <h3 class="text-xs font-bold text-zinc-400 mb-3">Detail Pakaian (Composition)</h3>
            <div class="overflow-x-auto rounded-md border border-zinc-800">
                <table class="w-full text-left text-sm">
                    <thead class="bg-zinc-900/70 text-xs text-zinc-400">
                        <tr>
                            <th class="px-4 py-2.5">Jenis Pakaian</th>
                            <th class="px-4 py-2.5">Deskripsi</th>
                            <th class="px-4 py-2.5">Jumlah</th>
                            <th class="px-4 py-2.5">Kondisi Awal</th>
                            <th class="px-4 py-2.5">Nilai Estimasi</th>
                            <th class="px-4 py-2.5">Status Item</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800/70">
                        @foreach ($transaksi->detailPakaians as $item)
                            <tr>
                                <td class="px-4 py-2.5 font-semibold text-white">{{ $item->jenis_pakaian }}</td>
                                <td class="px-4 py-2.5 text-zinc-400">{{ $item->deskripsi ?? '-' }}</td>
                                <td class="px-4 py-2.5">{{ $item->jumlah_potong }} pcs</td>
                                <td class="px-4 py-2.5 text-zinc-400">{{ $item->kondisi_awal }}</td>
                                <td class="px-4 py-2.5 font-mono">Rp {{ number_format($item->nilai_estimasi, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="rounded px-2 py-0.5 text-xs font-bold {{ $item->status_item === 'Normal' ? 'bg-zinc-800 text-zinc-300' : 'bg-red-500/20 text-red-300' }}">
                                        {{ $item->status_item }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Grid Riwayat Pembayaran, Kerusakan & Status Produksi --}}
    <div class="grid gap-6 lg:grid-cols-2 no-print">
        {{-- Riwayat Pembayaran & Laporan Kerusakan --}}
        <div class="space-y-6">
            <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-6">
                <h3 class="text-sm font-bold text-yellow-400 mb-4">Riwayat Pembayaran</h3>
                <div class="space-y-2.5">
                    @forelse ($transaksi->pembayarans as $pay)
                        <div class="rounded-md border {{ $pay->status === 'Menunggu Verifikasi' ? 'border-amber-400/40 bg-amber-400/5' : 'border-zinc-800 bg-zinc-950/60' }} p-3 text-xs space-y-2">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold {{ $pay->jenis === 'Pengembalian' ? 'text-red-300' : 'text-white' }}">{{ $pay->jenis }} ({{ $pay->metode }})</span>
                                        <span class="rounded px-1.5 py-0.5 text-xs font-bold
                                            {{ $pay->status === 'Terverifikasi' ? 'bg-emerald-500/20 text-emerald-300' :
                                               ($pay->status === 'Ditolak' ? 'bg-red-500/20 text-red-300' : 'bg-amber-400/20 text-amber-300') }}">
                                            {{ $pay->status ?? 'Terverifikasi' }}
                                        </span>
                                        @if (($pay->kanal ?? 'Kasir') === 'Online Web')
                                            <span class="rounded bg-yellow-400/15 px-1.5 py-0.5 text-xs font-bold text-yellow-300">Online Web</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-zinc-500">
                                        {{ $pay->tgl_bayar->format('d M Y H:i') }} •
                                        {{ $pay->petugas?->name ?? ($pay->nama_pengirim ? 'Pengirim: ' . $pay->nama_pengirim : 'Pelanggan (Online Web)') }}
                                    </p>
                                    @if ($pay->nama_pengirim && $pay->petugas)
                                        <p class="text-zinc-400 mt-0.5">Pengirim: {{ $pay->nama_pengirim }}</p>
                                    @endif
                                    @if ($pay->catatan)
                                        <p class="text-zinc-400 mt-0.5">{{ $pay->catatan }}</p>
                                    @endif
                                    @if ($pay->catatan_verifikasi)
                                        <p class="text-zinc-400 mt-0.5">Verifikasi: {{ $pay->catatan_verifikasi }}</p>
                                    @endif
                                    @if ($pay->bukti_bayar && auth()->user()->hasRole(['Admin', 'Kasir']))
                                        <a href="{{ route('pembayaran.bukti', $pay) }}" target="_blank"
                                           class="mt-1 inline-block font-bold text-yellow-400 hover:underline">
                                            Lihat Bukti Pembayaran
                                        </a>
                                    @endif
                                </div>
                                <span class="font-mono text-sm font-bold {{ $pay->jenis === 'Pengembalian' ? 'text-red-400' : ($pay->status === 'Terverifikasi' ? 'text-emerald-400' : 'text-amber-300') }}">
                                    {{ $pay->jenis === 'Pengembalian' ? '-' : '+' }} Rp {{ number_format($pay->jumlah, 0, ',', '.') }}
                                </span>
                            </div>

                            @if ($pay->status === 'Menunggu Verifikasi' && auth()->user()->hasRole('Kasir'))
                                <div class="flex flex-wrap items-center gap-2 border-t border-zinc-800/80 pt-2">
                                    <form action="{{ route('pembayaran.verifikasi', $pay) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="aksi" value="terima">
                                        <button type="submit"
                                                class="rounded-md bg-emerald-400 px-3 py-1.5 text-xs font-bold text-zinc-950 hover:bg-emerald-300 transition">
                                            ✓ Verifikasi &amp; Terima
                                        </button>
                                    </form>
                                    <form action="{{ route('pembayaran.verifikasi', $pay) }}" method="POST" class="flex items-center gap-1.5">
                                        @csrf
                                        <input type="hidden" name="aksi" value="tolak">
                                        <input type="text" name="catatan_verifikasi" placeholder="Alasan tolak (opsional)"
                                               class="rounded-md border border-zinc-800 bg-zinc-950 px-2.5 py-1 text-xs text-white">
                                        <button type="submit"
                                                class="rounded-md border border-red-500/40 bg-red-500/15 px-3 py-1.5 text-xs font-bold text-red-300 hover:bg-red-500/25 transition">
                                            ✕ Tolak
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-zinc-500">Belum ada pembayaran tercatat.</p>
                    @endforelse
                </div>
            </div>

            @if ($transaksi->detailPengantarans->isNotEmpty())
                <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-6">
                    <h3 class="text-sm font-bold text-yellow-400 mb-4">Riwayat Pengantaran & Kurir</h3>
                    <div class="space-y-2.5">
                        @foreach ($transaksi->detailPengantarans as $det)
                            <div class="flex items-center justify-between rounded-md border border-zinc-800 bg-zinc-950/60 p-3 text-xs">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold text-yellow-400">{{ $det->pengantaran->kode_pengantaran }}</span>
                                        <span class="rounded bg-zinc-800 px-2 py-0.5 text-xs font-bold text-zinc-200">{{ $det->pengantaran->jenis }}</span>
                                        <span class="text-zinc-400">Urutan #{{ $det->urutan_kunjungan }}</span>
                                    </div>
                                    <p class="mt-1 text-zinc-400">
                                        Kurir: <strong class="text-white">{{ $det->pengantaran->petugas->name }}</strong>,
                                        Jadwal: {{ $det->pengantaran->tgl_jadwal->format('d M Y H:i') }}
                                    </p>
                                    @if ($det->catatan)
                                        <p class="mt-0.5 text-zinc-400">Catatan: {{ $det->catatan }}</p>
                                    @endif
                                </div>
                                <span class="rounded-md px-2.5 py-1 text-xs font-bold
                                    {{ $det->status_item === 'Diterima' ? 'bg-emerald-500/20 text-emerald-300' :
                                       ($det->status_item === 'Gagal' ? 'bg-red-500/20 text-red-300' : 'bg-yellow-400/15 text-yellow-300') }}">
                                    {{ $det->status_item }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($transaksi->laporanKerusakans->isNotEmpty())
                <div class="rounded-lg border border-red-500/30 bg-red-500/5 p-6">
                    <h3 class="text-sm font-bold text-red-300 mb-4">Laporan Kerusakan / Kehilangan</h3>
                    <div class="space-y-3">
                        @foreach ($transaksi->laporanKerusakans as $lap)
                            <div class="rounded-md border border-red-500/20 bg-zinc-950/70 p-3.5 text-xs">
                                <div class="flex justify-between font-bold">
                                    <span class="font-mono text-red-300">{{ $lap->no_laporan }} ({{ $lap->jenis_kejadian }})</span>
                                    <span class="text-yellow-400">Kompensasi: Rp {{ number_format($lap->nilai_kompensasi, 0, ',', '.') }}</span>
                                </div>
                                <p class="mt-1 text-white">Item: {{ $lap->detailPakaian->jenis_pakaian }}</p>
                                <p class="text-zinc-400">{{ $lap->keterangan }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Riwayat Status (Audit Trail) --}}
        <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-sm font-bold text-yellow-400 mb-4">Jejak Riwayat Proses & Petugas</h3>
            <div class="space-y-4">
                @foreach ($transaksi->riwayatStatuses->reverse() as $riwayat)
                    <div class="flex gap-3 text-xs">
                        <div class="mt-1 flex h-2.5 w-2.5 shrink-0 rounded-full bg-yellow-400"></div>
                        <div class="flex-1 rounded-md border border-zinc-800 bg-zinc-950/60 p-3">
                            <div class="flex justify-between">
                                <span class="font-bold text-white">{{ $riwayat->status_nama }}</span>
                                <span class="text-zinc-500">{{ $riwayat->waktu->format('d M Y H:i') }}</span>
                            </div>
                            <p class="mt-1 text-zinc-400">{{ $riwayat->keterangan }}</p>
                            <p class="mt-1 text-xs text-zinc-500">Oleh: {{ $riwayat->petugas->name }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Modal Catat Pembayaran --}}
    <div x-show="modalBayar" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 no-print">
        <div @click.away="modalBayar = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Catat Pembayaran</h3>
            <p class="mt-1 text-xs text-zinc-400">Sisa tagihan saat ini: <strong class="text-yellow-400">Rp {{ number_format($transaksi->sisa_tagihan, 0, ',', '.') }}</strong></p>
            <form action="{{ route('transaksi.bayar', $transaksi) }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Jenis Pembayaran</label>
                    <select name="jenis" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 text-sm text-white">
                        <option value="Pelunasan">Pelunasan</option>
                        <option value="UangMuka">Uang Muka / Cicilan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Jumlah (Rp)</label>
                    <input type="number" name="jumlah" value="{{ $transaksi->sisa_tagihan }}" max="{{ $transaksi->sisa_tagihan }}" min="1" required
                           class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 font-mono text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Metode</label>
                    <select name="metode" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 text-sm text-white">
                        <option value="Tunai">Tunai</option>
                        <option value="QRIS">QRIS</option>
                        <option value="Transfer">Transfer</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalBayar = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan Pembayaran</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Pengembalian Kelebihan Bayar --}}
    @if ($transaksi->kelebihanBayar() > 0)
        <div x-show="modalRefund" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 no-print">
            <div @click.away="modalRefund = false" class="w-full max-w-md rounded-lg border border-amber-400/40 bg-zinc-900 p-6">
                <h3 class="text-lg font-bold text-amber-300">Kembalikan Kelebihan Bayar</h3>
                <p class="mt-1 text-xs text-zinc-400">Kelebihan pembayaran akibat penimbangan ulang / kompensasi: <strong class="text-yellow-400">Rp {{ number_format($transaksi->kelebihanBayar(), 0, ',', '.') }}</strong></p>
                <form action="{{ route('transaksi.refund', $transaksi) }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Nominal Pengembalian (Rp)</label>
                        <input type="number" name="jumlah" value="{{ $transaksi->kelebihanBayar() }}" max="{{ $transaksi->kelebihanBayar() }}" min="1" required
                               class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 font-mono text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Metode Pengembalian</label>
                        <select name="metode" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 text-sm text-white">
                            <option value="Tunai">Tunai</option>
                            <option value="Transfer">Transfer</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Catatan</label>
                        <input type="text" name="catatan" placeholder="Pengembalian selisih penimbangan ulang / kompensasi"
                               class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 text-sm text-white">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalRefund = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                        <button type="submit" class="rounded-md bg-amber-400 px-4 py-2 text-xs font-bold text-zinc-950">Catat Pengembalian</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Pengambilan --}}
    <div x-show="modalAmbil" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 no-print">
        <div @click.away="modalAmbil = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Konfirmasi Pengambilan Pakaian</h3>
            <form action="{{ route('transaksi.ambil', $transaksi) }}" method="POST" class="mt-4 space-y-4">
                @csrf
                @if ($transaksi->sisa_tagihan > 0)
                    @if ($transaksi->pelanggan->bolehBayarSetelahAmbil())
                        <div class="rounded-md border border-yellow-400/30 bg-yellow-400/10 p-3 text-xs text-yellow-200">
                            Pelanggan <strong>Tempo</strong> memiliki hak bayar setelah pengambilan. Anda dapat melunasi sekarang atau langsung serahkan pakaian dengan sisa tagihan Rp {{ number_format($transaksi->sisa_tagihan, 0, ',', '.') }}.
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Bayar Pelunasan Sekarang (Opsional)</label>
                            <input type="number" name="bayar_pelunasan" value="0" min="0" max="{{ $transaksi->sisa_tagihan }}"
                                   class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 font-mono text-sm text-white">
                        </div>
                    @else
                        <div class="rounded-md border border-emerald-500/30 bg-emerald-500/10 p-3 text-xs text-emerald-200">
                            Pelanggan <strong>{{ $transaksi->pelanggan->tipe_pelanggan }}</strong> wajib melunasi sisa tagihan sebelum pakaian diserahkan.
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Nominal Pelunasan (Rp)</label>
                            <input type="number" name="bayar_pelunasan" value="{{ $transaksi->sisa_tagihan }}" min="{{ $transaksi->sisa_tagihan }}" max="{{ $transaksi->sisa_tagihan }}" required
                                   class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 font-mono text-sm text-white">
                        </div>
                    @endif
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Metode Pembayaran</label>
                        <select name="metode" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 text-sm text-white">
                            <option value="Tunai">Tunai</option>
                            <option value="QRIS">QRIS</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </div>
                @else
                    <p class="text-sm text-emerald-400 font-semibold">Tagihan sudah Lunas. Siap diserahkan ke pelanggan!</p>
                @endif

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalAmbil = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-emerald-400 px-4 py-2 text-xs font-bold text-zinc-950">Konfirmasi Diambil</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Ubah Layanan --}}
    <div x-show="modalUbah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 no-print">
        <div @click.away="modalUbah = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Ubah Layanan Transaksi</h3>
            <form action="{{ route('transaksi.ubah-layanan', $transaksi) }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Layanan Baru</label>
                    <select name="harga_layanan_id" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 text-sm text-white">
                        @foreach ($hargaLayanans as $hl)
                            <option value="{{ $hl->id }}" @selected($hl->id === $transaksi->harga_layanan_id)>
                                {{ $hl->layanan->nama_layanan }} ({{ $hl->tingkat_kecepatan }}) - Rp {{ number_format($hl->harga_per_satuan, 0, ',', '.') }}/{{ $hl->layanan->unit_label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Catatan Perubahan</label>
                    <input type="text" name="catatan" placeholder="Permintaan pelanggan..." class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalUbah = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Batalkan Transaksi --}}
    <div x-show="modalBatal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 no-print">
        <div @click.away="modalBatal = false" class="w-full max-w-md rounded-lg border border-red-500/40 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-red-300">Batalkan Transaksi</h3>
            <p class="mt-1 text-xs text-zinc-400">Biaya pembatalan dihitung otomatis sesuai tahap pengerjaan saat ini; kelebihan DP akan dicatat sebagai pengembalian.</p>
            <form action="{{ route('transaksi.batalkan', $transaksi) }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Alasan Pembatalan</label>
                    <textarea name="alasan_batal" rows="3" required placeholder="Contoh: Pelanggan membatalkan sebelum dicuci..."
                              class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalBatal = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Tutup</button>
                    <button type="submit" class="rounded-md bg-red-500 px-4 py-2 text-xs font-bold text-white">Ya, Batalkan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
