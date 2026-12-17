@extends('layouts.app')

@section('title', 'Kurir & Pengantaran — CleanWash')
@section('header', 'Workspace Kurir & Pengantaran Gabungan')

@section('content')
<div class="space-y-6" x-data="{
    modalBaru: false,
    submittingBaru: false,
    modalGagal: false,
    gagalUrl: '',
    gagalKode: '',
    modalReschedule: false,
    rescheduleUrl: '',
    rescheduleKode: '',
    modalItemSelesai: false,
    itemSelesaiUrl: '',
    itemSelesaiNota: '',
    itemSelesaiSisa: 0,
    itemSelesaiTempo: false,
    modalItemGagal: false,
    itemGagalUrl: '',
    itemGagalNota: '',
    openGagal(kode, url) {
        this.gagalKode = kode;
        this.gagalUrl = url;
        this.modalGagal = true;
    },
    openReschedule(kode, url) {
        this.rescheduleKode = kode;
        this.rescheduleUrl = url;
        this.modalReschedule = true;
    },
    openItemSelesai(nota, url, sisa, isTempo) {
        this.itemSelesaiNota = nota;
        this.itemSelesaiUrl = url;
        this.itemSelesaiSisa = sisa;
        this.itemSelesaiTempo = isTempo;
        this.modalItemSelesai = true;
    },
    openItemGagal(nota, url) {
        this.itemGagalNota = nota;
        this.itemGagalUrl = url;
        this.modalItemGagal = true;
    }
}">
    {{-- Header Filter & New Delivery Button --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-800 bg-zinc-900 p-4">
        <div class="flex flex-wrap gap-2">
            @foreach (['semua' => 'Semua', 'Menunggu' => 'Menunggu', 'Diambil' => 'Diambil', 'Dalam Perjalanan' => 'Dalam Perjalanan', 'Diterima' => 'Diterima', 'Gagal' => 'Gagal'] as $k => $v)
                <a href="{{ route('pengantaran.index', ['status' => $k]) }}"
                   class="rounded-md px-3.5 py-2 text-xs font-bold transition {{ $statusFilter === $k ? 'bg-yellow-400 text-zinc-950' : 'bg-zinc-900 text-zinc-400 hover:text-white' }}">
                    {{ $v }}
                </a>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('pengantaran.index') }}" method="GET" class="flex items-center gap-2">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode / nota / kurir..."
                       class="rounded-md border border-zinc-800 bg-zinc-950 px-3 py-1.5 text-xs text-white focus:border-yellow-400 focus:outline-none">
                <button type="submit" class="rounded-md bg-zinc-800 px-3 py-1.5 text-xs font-bold text-white">Cari</button>
            </form>
            <button type="button" @click="modalBaru = true"
                    class="rounded-md bg-yellow-400 px-4 py-2.5 text-xs font-bold text-zinc-950 hover:bg-yellow-300 transition">
                + Buat Pengantaran Gabungan (1..*)
            </button>
        </div>
    </div>

    {{-- Delivery Cards --}}
    <div class="grid gap-5 lg:grid-cols-2">
        @forelse ($pengantarans as $dlv)
            <div class="rounded-lg border {{ $dlv->status === 'Gagal' ? 'border-red-500/50 bg-red-500/5' : 'border-zinc-800 bg-zinc-900' }} p-6 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <span class="font-mono text-lg font-bold text-yellow-400">{{ $dlv->kode_pengantaran }}</span>
                                <span class="rounded bg-zinc-800 px-2 py-0.5 text-xs font-bold text-zinc-200">{{ $dlv->jenis }}</span>
                            </div>
                            <p class="mt-1 text-xs text-zinc-400">
                                Kurir: <strong class="text-white">{{ $dlv->petugas->name }}</strong> •
                                Jadwal: <strong class="text-white">{{ $dlv->tgl_jadwal->format('d M Y H:i') }}</strong>
                            </p>
                        </div>
                        <span class="rounded-md px-2.5 py-1 text-xs font-bold
                            {{ $dlv->status === 'Diterima' ? 'bg-emerald-500/20 text-emerald-300' :
                               ($dlv->status === 'Gagal' ? 'bg-red-500/20 text-red-300' : 'bg-yellow-400/15 text-yellow-300') }}">
                            {{ $dlv->status }}
                        </span>
                    </div>

                    @if ($dlv->status === 'Gagal' && $dlv->alasan_gagal)
                        <div class="mt-3 rounded-md border border-red-500/30 bg-red-500/10 p-3 text-xs text-red-200">
                            <strong>Alasan Gagal:</strong> {{ $dlv->alasan_gagal }}
                        </div>
                    @endif

                    @if ($dlv->catatan)
                        <p class="mt-2 whitespace-pre-line text-xs text-zinc-400">{{ $dlv->catatan }}</p>
                    @endif

                    {{-- Multi-Transaksi List (1..*) --}}
                    <div class="mt-4 space-y-2">
                        <span class="block text-xs font-bold text-zinc-500">Daftar Nota dalam Perjalanan Ini ({{ $dlv->detailPengantarans->count() }})</span>
                        @foreach ($dlv->detailPengantarans as $det)
                            @php
                                $trx = $det->transaksi;
                                $isTempo = $trx->pelanggan->bolehBayarSetelahAmbil();
                            @endphp
                            <div class="rounded-md border border-zinc-800 bg-zinc-950/70 p-3 text-xs space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-yellow-400 text-xs font-bold text-zinc-950">#{{ $det->urutan_kunjungan }}</span>
                                            <a href="{{ route('transaksi.show', $trx) }}" class="font-mono font-bold text-yellow-400 hover:underline">{{ $trx->no_nota }}</a>
                                            <span class="font-semibold text-white">{{ $trx->pelanggan->nama }}</span>
                                            <span class="rounded px-1.5 py-0.5 text-xs font-bold
                                                {{ $det->status_item === 'Diterima' ? 'bg-emerald-500/20 text-emerald-300' :
                                                   ($det->status_item === 'Gagal' ? 'bg-red-500/20 text-red-300' : 'bg-zinc-800 text-zinc-300') }}">
                                                {{ $det->status_item }}
                                            </span>
                                        </div>
                                        <p class="mt-1 text-zinc-400">{{ $trx->pelanggan->alamat }} ({{ $trx->pelanggan->no_telepon }})</p>
                                        @if ($det->catatan)
                                            <p class="mt-0.5 text-zinc-400">Catatan stop: {{ $det->catatan }}</p>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="block font-mono font-bold {{ $trx->sisa_tagihan === 0 ? 'text-emerald-400' : 'text-yellow-300' }}">
                                            {{ $trx->sisa_tagihan === 0 ? 'Lunas' : 'Sisa Rp ' . number_format($trx->sisa_tagihan, 0, ',', '.') }}
                                        </span>
                                        <span class="text-xs text-zinc-500">{{ $trx->status_proses }}, {{ $trx->pelanggan->tipe_pelanggan }}</span>
                                    </div>
                                </div>

                                @if (! in_array($dlv->status, ['Diterima', 'Gagal'], true) && $det->status_item !== 'Diterima')
                                    <div class="flex flex-wrap justify-end gap-1.5 border-t border-zinc-800/70 pt-2">
                                        @if ($dlv->jenis === 'Antar' && $trx->status_proses === 'Selesai' && $trx->sisa_tagihan > 0 && ! $isTempo)
                                            <button type="button"
                                                    @click="openItemSelesai('{{ $trx->no_nota }}', '{{ route('pengantaran.item.status', $det) }}', {{ $trx->sisa_tagihan }}, false)"
                                                    class="rounded-md bg-emerald-400/20 border border-emerald-400/40 px-2.5 py-1 text-xs font-bold text-emerald-300 hover:bg-emerald-400 hover:text-zinc-950 transition">
                                                ✓ Terima &amp; Lunasi COD
                                            </button>
                                        @else
                                            <form action="{{ route('pengantaran.item.status', $det) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="status_item" value="Diterima">
                                                <button type="submit"
                                                        class="rounded-md bg-emerald-400/15 border border-emerald-400/30 px-2.5 py-1 text-xs font-bold text-emerald-300 hover:bg-emerald-400 hover:text-zinc-950 transition">
                                                    ✓ Selesai Stop #{{ $det->urutan_kunjungan }}
                                                </button>
                                            </form>
                                        @endif

                                        @if ($det->status_item !== 'Gagal')
                                            <button type="button"
                                                    @click="openItemGagal('{{ $trx->no_nota }}', '{{ route('pengantaran.item.status', $det) }}')"
                                                    class="rounded-md border border-red-500/40 bg-red-500/10 px-2.5 py-1 text-xs font-bold text-red-300 hover:bg-red-500/20 transition">
                                                ✕ Gagal Stop
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Status Actions --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-800 pt-4">
                    @if ($dlv->status === 'Gagal')
                        <button type="button" @click="openReschedule('{{ $dlv->kode_pengantaran }}', '{{ route('pengantaran.jadwalkan-ulang', $dlv) }}')"
                                class="w-full rounded-md bg-yellow-400 py-2.5 text-xs font-bold text-zinc-950 hover:bg-yellow-300 transition">
                            ↻ Jadwalkan Ulang Pengantaran
                        </button>
                    @elseif ($dlv->status !== 'Diterima')
                        <div class="flex flex-wrap gap-2">
                            @if ($dlv->status === 'Menunggu')
                                <form action="{{ route('pengantaran.status', $dlv) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="status" value="Diambil">
                                    <button type="submit" class="rounded-md bg-zinc-800 px-3.5 py-2 text-xs font-bold text-white hover:bg-yellow-400 hover:text-zinc-950 transition">
                                        1. Diambil Kurir
                                    </button>
                                </form>
                            @endif
                            @if (in_array($dlv->status, ['Menunggu', 'Diambil'], true))
                                <form action="{{ route('pengantaran.status', $dlv) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="status" value="Dalam Perjalanan">
                                    <button type="submit" class="rounded-md bg-yellow-400/20 border border-yellow-400/40 px-3.5 py-2 text-xs font-bold text-yellow-300 hover:bg-yellow-400 hover:text-zinc-950 transition">
                                        2. Dalam Perjalanan
                                    </button>
                                </form>
                            @endif
                            <form action="{{ route('pengantaran.status', $dlv) }}" method="POST">
                                @csrf
                                <input type="hidden" name="status" value="Diterima">
                                <button type="submit" class="rounded-md bg-emerald-400 px-3.5 py-2 text-xs font-bold text-zinc-950 hover:bg-emerald-300 transition">
                                    ✓ Diterima Pelanggan
                                </button>
                            </form>
                        </div>
                        <button type="button" @click="openGagal('{{ $dlv->kode_pengantaran }}', '{{ route('pengantaran.status', $dlv) }}')"
                                class="rounded-md border border-red-500/40 bg-red-500/10 px-3.5 py-2 text-xs font-bold text-red-300 hover:bg-red-500/20 transition">
                            ✕ Tandai Gagal
                        </button>
                    @else
                        <span class="text-xs font-bold text-emerald-400">✓ Pengantaran selesai diterima pelanggan.</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="lg:col-span-2 rounded-lg border border-zinc-800 bg-zinc-900 p-12 text-center text-zinc-500">
                Belum ada jadwal pengantaran pada filter ini.
            </div>
        @endforelse
    </div>

    {{-- Modal Buat Pengantaran Gabungan --}}
    <div x-show="modalBaru" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalBaru = false" class="w-full max-w-lg rounded-lg border border-zinc-800 bg-zinc-900 p-6 max-h-[90vh] overflow-y-auto">
            <h3 class="text-lg font-bold text-white">Jadwalkan Pengantaran / Penjemputan</h3>
            <p class="mt-1 text-xs text-zinc-400">Satu trip dapat membawa beberapa transaksi pelanggan sekaligus (relasi 1..*).</p>
            <form action="{{ route('pengantaran.store') }}" method="POST"
                  @submit="if (submittingBaru) { $event.preventDefault(); return; } submittingBaru = true;"
                  class="mt-4 space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Jenis Trip</label>
                        <select name="jenis" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                            <option value="Antar">Antar ke Pelanggan</option>
                            <option value="Jemput">Jemput dari Pelanggan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Kurir</label>
                        <select name="petugas_id" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                            @foreach ($kurirs as $k)
                                <option value="{{ $k->id }}">{{ $k->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Tanggal & Jam Jadwal</label>
                    <input type="datetime-local" name="tgl_jadwal" value="{{ now()->addHour()->format('Y-m-d\TH:i') }}" required
                           class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-2">Pilih Transaksi (Bisa lebih dari 1)</label>
                    <div class="max-h-48 overflow-y-auto space-y-2 rounded-md border border-zinc-800 bg-zinc-950 p-3">
                        @forelse ($eligibleTransaksis as $et)
                            <label class="flex items-start gap-2.5 text-xs cursor-pointer hover:bg-zinc-900 p-1.5 rounded-md">
                                <input type="checkbox" name="transaksi_ids[]" value="{{ $et->id }}" class="mt-0.5 rounded border-zinc-700 bg-zinc-900 text-yellow-400">
                                <div>
                                    <span class="font-mono font-bold text-yellow-400">{{ $et->no_nota }}</span>
                                    <span class="font-semibold text-white"> — {{ $et->pelanggan->nama }}</span>
                                    <span class="text-zinc-400">({{ $et->status_proses }})</span>
                                    <p class="text-xs text-zinc-500">{{ $et->pelanggan->alamat }}</p>
                                </div>
                            </label>
                        @empty
                            <p class="py-3 text-center text-xs text-zinc-500">Tidak ada transaksi aktif yang belum dijadwalkan.</p>
                        @endforelse
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Catatan Rute</label>
                    <input type="text" name="catatan" placeholder="Opsional..." class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalBaru = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" :disabled="submittingBaru"
                            class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950 disabled:opacity-60">
                        <span x-text="submittingBaru ? 'Menyimpan...' : 'Simpan Jadwal'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Tandai Gagal --}}
    <div x-show="modalGagal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalGagal = false" class="w-full max-w-md rounded-lg border border-red-500/40 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-red-300">Pengantaran Gagal — <span class="font-mono text-yellow-400" x-text="gagalKode"></span></h3>
            <form :action="gagalUrl" method="POST" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="status" value="Gagal">
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Alasan Kegagalan</label>
                    <textarea name="alasan_gagal" rows="3" required placeholder="Contoh: Pelanggan tidak berada di rumah / rumah terkunci..."
                              class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalGagal = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-red-500 px-4 py-2 text-xs font-bold text-white">Simpan Status Gagal</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Terima & Pelunasan COD Per Stop --}}
    <div x-show="modalItemSelesai" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalItemSelesai = false" class="w-full max-w-md rounded-lg border border-emerald-400/40 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Terima &amp; Lunasi COD — <span class="font-mono text-yellow-400" x-text="itemSelesaiNota"></span></h3>
            <p class="mt-1 text-xs text-zinc-400">Pelanggan non-Tempo wajib melunasi sisa tagihan saat serah terima pakaian.</p>
            <form :action="itemSelesaiUrl" method="POST" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="status_item" value="Diterima">
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nominal Pelunasan (Rp)</label>
                    <input type="number" name="bayar_pelunasan" :value="itemSelesaiSisa" :min="itemSelesaiSisa" :max="itemSelesaiSisa" required
                           class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 font-mono text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Metode Pembayaran</label>
                    <select name="metode" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 text-sm text-white">
                        <option value="Tunai">Tunai</option>
                        <option value="QRIS">QRIS</option>
                        <option value="Transfer">Transfer</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Catatan (Opsional)</label>
                    <input type="text" name="catatan" placeholder="Diterima langsung oleh pelanggan..." class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalItemSelesai = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-emerald-400 px-4 py-2 text-xs font-bold text-zinc-950">Konfirmasi Diterima</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Gagal Per Stop --}}
    <div x-show="modalItemGagal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalItemGagal = false" class="w-full max-w-md rounded-lg border border-red-500/40 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-red-300">Kunjungan Stop Gagal — <span class="font-mono text-yellow-400" x-text="itemGagalNota"></span></h3>
            <form :action="itemGagalUrl" method="POST" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="status_item" value="Gagal">
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Alasan Kegagalan</label>
                    <textarea name="catatan" rows="3" required placeholder="Contoh: Rumah kosong / penerima tidak ada di tempat..."
                              class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalItemGagal = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-red-500 px-4 py-2 text-xs font-bold text-white">Simpan Status Gagal</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Jadwalkan Ulang --}}
    <div x-show="modalReschedule" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalReschedule = false" class="w-full max-w-md rounded-lg border border-yellow-400/40 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Jadwalkan Ulang — <span class="font-mono text-yellow-400" x-text="rescheduleKode"></span></h3>
            <form :action="rescheduleUrl" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Tanggal & Jam Pengantaran Baru</label>
                    <input type="datetime-local" name="tgl_jadwal" value="{{ now()->addDay()->setTime(10, 0)->format('Y-m-d\TH:i') }}" required
                           class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Catatan Jadwal Ulang</label>
                    <input type="text" name="catatan" placeholder="Sudah konfirmasi ulang via WA..."
                           class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalReschedule = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan Jadwal Baru</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
