@extends('layouts.app')

@section('title', 'Antrean Produksi — CleanWash')
@section('header', 'Workspace Petugas Produksi')

@section('content')
<div class="space-y-6" x-data="{
    timbangModal: false,
    timbangNota: '',
    timbangUrl: '',
    timbangQty: 0,
    timbangHarga: 0,
    timbangUnit: 'kg',
    timbangSatuanHitung: 'BERAT',
    timbangOldTotal: 0,

    rusakModal: false,
    rusakNota: '',
    rusakUrl: '',
    rusakItems: [],
    selectedItemId: '',
    jenisKejadian: 'Rusak',
    kebijakans: {{ Js::from($kebijakans->map(fn ($k) => [
        'jenis_pakaian' => $k->jenis_pakaian,
        'jenis_kejadian' => $k->jenis_kejadian,
        'persentase' => (int) $k->persentase,
        'batas_maksimal' => (int) $k->batas_maksimal,
    ])) }},

    get selectedRusakItem() {
        return this.rusakItems.find(i => String(i.id) === String(this.selectedItemId)) || null;
    },
    get estimasiKompensasi() {
        const item = this.selectedRusakItem;
        if (!item) return { nominal: 0, label: '-' };
        const exact = this.kebijakans.find(k => k.jenis_kejadian === this.jenisKejadian && k.jenis_pakaian.toLowerCase() === item.jenis.toLowerCase());
        const umum = this.kebijakans.find(k => k.jenis_kejadian === this.jenisKejadian && k.jenis_pakaian === 'Umum');
        const pol = exact || umum;
        if (!pol) {
            return { nominal: Math.min(item.estimasi, 100000), label: 'Default (Maks Rp 100.000)' };
        }
        const nominal = Math.min(Math.round((item.estimasi * pol.persentase) / 100), pol.batas_maksimal);
        return {
            nominal,
            label: pol.jenis_pakaian + ' (' + pol.persentase + '%, maks Rp ' + pol.batas_maksimal.toLocaleString('id-ID') + ')'
        };
    },

    openTimbang(nota, url, qty, harga, unit, satuanHitung, oldTotal) {
        this.timbangNota = nota;
        this.timbangUrl = url;
        this.timbangSatuanHitung = satuanHitung;
        this.timbangQty = satuanHitung === 'JUMLAH' ? Math.max(1, Math.round(qty || 1)) : qty;
        this.timbangHarga = harga;
        this.timbangUnit = unit;
        this.timbangOldTotal = oldTotal;
        this.timbangModal = true;
    },
    openRusak(nota, url, items) {
        this.rusakNota = nota;
        this.rusakUrl = url;
        this.rusakItems = items;
        this.selectedItemId = items.length ? items[0].id : '';
        this.rusakModal = true;
    }
}">
    {{-- Filter Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-800 bg-zinc-900 p-4">
        <div class="flex flex-wrap gap-2">
            @foreach (['aktif' => 'Antrean Aktif', 'Diterima' => 'Diterima', 'Dicuci' => 'Dicuci', 'Dikeringkan' => 'Dikeringkan', 'Disetrika' => 'Disetrika', 'Selesai' => 'Selesai', 'semua' => 'Semua'] as $key => $label)
                <a href="{{ route('produksi.index', ['status' => $key]) }}"
                   class="rounded-md px-3.5 py-2 text-xs font-bold transition {{ $filterStatus === $key ? 'bg-yellow-400 text-zinc-950' : 'bg-zinc-900 text-zinc-400 hover:text-white' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form action="{{ route('produksi.index') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $filterStatus }}">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari No. Nota..."
                   class="rounded-md border border-zinc-800 bg-zinc-950 px-3 py-1.5 text-xs text-white focus:border-yellow-400 focus:outline-none">
            <button type="submit" class="rounded-md bg-zinc-800 px-3 py-1.5 text-xs font-bold text-white">Cari</button>
        </form>
    </div>

    {{-- Production Queue Cards --}}
    <div class="grid gap-5 lg:grid-cols-2">
        @forelse ($transaksis as $t)
            @php
                $tahaps = $t->tahapanLayanan();
                $nextTahap = $t->tahapBerikutnya();
                $currentIdx = $tahaps->search(fn ($th) => $th->nama_tahap === $t->status_proses);
                $normalItems = $t->detailPakaians->where('status_item', 'Normal')->values();
            @endphp
            <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-6 flex flex-col justify-between gap-5">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <a href="{{ route('transaksi.show', $t) }}" class="font-mono text-lg font-bold text-yellow-400 hover:underline">{{ $t->no_nota }}</a>
                                <span class="rounded-md bg-yellow-400/15 border border-yellow-400/30 px-2 py-0.5 text-xs font-bold text-yellow-300">
                                    {{ $t->hargaLayanan->tingkat_kecepatan }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm font-semibold text-white">
                                {{ $t->pelanggan->nama }}, {{ $t->hargaLayanan->layanan->nama_layanan }}
                                (<span class="font-mono text-yellow-400">{{ (float) $t->kuantitas_final }} {{ $t->hargaLayanan->layanan->unit_label }}</span>)
                            </p>
                        </div>
                        <span class="rounded-md px-2.5 py-1 text-xs font-bold {{ $t->status_proses === 'Selesai' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-zinc-800 text-zinc-200' }}">
                            {{ $t->status_proses }}
                        </span>
                    </div>

                    @if ($t->catatan_khusus)
                        <div class="mt-3 rounded-md border border-yellow-400/20 bg-yellow-400/5 px-3 py-2 text-xs text-yellow-200">
                            Catatan: {{ $t->catatan_khusus }}
                        </div>
                    @endif

                    {{-- Exact Service Stage Stepper --}}
                    <div class="mt-4">
                        <span class="block text-xs font-bold text-zinc-500 mb-2">Tahapan Khusus {{ $t->hargaLayanan->layanan->nama_layanan }}</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($tahaps as $idx => $th)
                                @php $done = $currentIdx !== false && $idx <= $currentIdx; @endphp
                                <div class="flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold
                                    {{ $th->nama_tahap === $t->status_proses ? 'border-yellow-400 bg-yellow-400/20 text-yellow-300' : ($done ? 'border-zinc-700 bg-zinc-900 text-zinc-200' : 'border-zinc-800 bg-zinc-950 text-zinc-500') }}">
                                    <span>{{ $done ? '✓' : $th->urutan . '.' }}</span>
                                    <span>{{ $th->nama_tahap }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Pakaian Items --}}
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach ($t->detailPakaians as $dp)
                            <span class="rounded-md border px-2 py-0.5 text-xs {{ $dp->status_item === 'Normal' ? 'border-zinc-800 bg-zinc-900 text-zinc-300' : 'border-red-500/40 bg-red-500/10 text-red-300' }}">
                                {{ $dp->jenis_pakaian }} ({{ $dp->jumlah_potong }}) @if($dp->status_item !== 'Normal') [{{ $dp->status_item }}] @endif
                            </span>
                        @endforeach
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-800 pt-4">
                    <div class="flex flex-wrap gap-2">
                        @if (! in_array($t->status_proses, ['Selesai', 'Diambil', 'Dibatalkan'], true))
                            <button type="button"
                                    @click="openTimbang('{{ $t->no_nota }}', '{{ route('produksi.timbang-ulang', $t) }}', {{ (float) $t->kuantitas_final }}, {{ $t->harga_satuan }}, '{{ $t->hargaLayanan->layanan->unit_label }}', '{{ $t->hargaLayanan->layanan->satuan_hitung }}', {{ $t->total_harga }})"
                                    class="rounded-md border border-zinc-700 bg-zinc-900 px-3 py-2 text-xs font-bold text-zinc-200 hover:border-yellow-400 hover:text-yellow-400 transition">
                                Timbang Ulang
                            </button>

                            @if ($normalItems->isNotEmpty())
                                <button type="button"
                                        @click="openRusak('{{ $t->no_nota }}', '{{ route('produksi.kerusakan', $t) }}', {{ Js::from($normalItems->map(fn ($i) => ['id' => $i->id, 'jenis' => $i->jenis_pakaian, 'estimasi' => (int) $i->nilai_estimasi, 'label' => $i->jenis_pakaian . ' (' . $i->jumlah_potong . ' pcs) - Estimasi Rp ' . number_format($i->nilai_estimasi, 0, ',', '.')])) }})"
                                        class="rounded-md border border-red-500/40 bg-red-500/10 px-3 py-2 text-xs font-bold text-red-300 hover:bg-red-500/20 transition">
                                    Lapor Rusak/Hilang
                                </button>
                            @endif
                        @endif
                    </div>

                    @if ($nextTahap && ! in_array($t->status_proses, ['Selesai', 'Diambil', 'Dibatalkan'], true))
                        <form action="{{ route('produksi.status', $t) }}" method="POST">
                            @csrf
                            <input type="hidden" name="tahap_layanan_id" value="{{ $nextTahap->id }}">
                            <button type="submit"
                                    class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950 hover:bg-yellow-300 transition">
                                Lanjut {{ $nextTahap->nama_tahap }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="lg:col-span-2 rounded-lg border border-zinc-800 bg-zinc-900 p-12 text-center text-zinc-500">
                Tidak ada antrean produksi pada filter ini.
            </div>
        @endforelse
    </div>

    {{-- Modal Timbang Ulang --}}
    <div x-show="timbangModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="timbangModal = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Penimbangan Ulang — <span class="font-mono text-yellow-400" x-text="timbangNota"></span></h3>
            <p class="mt-1 text-xs text-zinc-400">Harga satuan snapshot tetap Rp <span x-text="timbangHarga.toLocaleString('id-ID')"></span>/<span x-text="timbangUnit"></span>.</p>
            <form :action="timbangUrl" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1" x-text="'Kuantitas Final (' + timbangUnit + ')'"></label>
                    <input type="number"
                           :step="timbangSatuanHitung === 'JUMLAH' ? 1 : 0.1"
                           :min="timbangSatuanHitung === 'JUMLAH' ? 1 : 0.1"
                           :inputmode="timbangSatuanHitung === 'JUMLAH' ? 'numeric' : 'decimal'"
                           name="kuantitas_final"
                           x-model="timbangQty"
                           @keydown="if (timbangSatuanHitung === 'JUMLAH' && ['.', ',', 'e', 'E', '+', '-'].includes($event.key)) { $event.preventDefault(); }"
                           @input="if (timbangSatuanHitung === 'JUMLAH') { const d = String(timbangQty ?? '').replace(/[^0-9]/g, ''); timbangQty = d === '' ? '' : Math.max(1, parseInt(d, 10)); }"
                           @blur="if (timbangSatuanHitung === 'JUMLAH') { timbangQty = Math.max(1, Math.round(parseFloat(timbangQty) || 1)); }"
                           required
                           class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 font-mono text-base font-bold text-white">
                    <span class="mt-1 block text-xs text-zinc-500"
                          x-text="timbangSatuanHitung === 'JUMLAH' ? 'Satuan pcs wajib angka bulat (1, 2, 3, 4, ...).' : 'Satuan kg dapat diisi desimal.'"></span>
                </div>
                <div class="rounded-md border border-yellow-400/30 bg-yellow-400/10 p-3 text-xs space-y-1">
                    <div class="flex justify-between text-zinc-300">
                        <span>Total Sebelumnya:</span>
                        <span class="font-mono" x-text="'Rp ' + timbangOldTotal.toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between font-bold text-yellow-300">
                        <span>Total Baru (Pratinjau):</span>
                        <span class="font-mono" x-text="'Rp ' + Math.round((parseFloat(timbangQty)||0) * timbangHarga).toLocaleString('id-ID')"></span>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Keterangan</label>
                    <input type="text" name="keterangan" placeholder="Contoh: Ditimbang ulang setelah disortir..."
                           class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="timbangModal = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan Berat & Harga</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Lapor Kerusakan / Kehilangan --}}
    <div x-show="rusakModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="rusakModal = false" class="w-full max-w-md rounded-lg border border-red-500/40 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-red-300">Lapor Kerusakan / Kehilangan — <span class="font-mono text-yellow-400" x-text="rusakNota"></span></h3>
            <p class="mt-1 text-xs text-zinc-400">Kompensasi dihitung otomatis berdasarkan Kebijakan Kompensasi dan memotong sisa tagihan.</p>
            <form :action="rusakUrl" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Pilih Item Pakaian</label>
                    <select name="detail_pakaian_id" x-model="selectedItemId" required
                            class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 text-xs text-white">
                        <template x-for="item in rusakItems" :key="item.id">
                            <option :value="item.id" x-text="item.label"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Jenis Kejadian</label>
                    <select name="jenis_kejadian" x-model="jenisKejadian" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2.5 text-sm text-white">
                        <option value="Rusak">Rusak</option>
                        <option value="Hilang">Hilang</option>
                    </select>
                </div>
                <div class="rounded-md border border-yellow-400/30 bg-yellow-400/10 p-3 text-xs space-y-1">
                    <div class="flex justify-between text-zinc-300">
                        <span>Kebijakan Berlaku:</span>
                        <span class="font-semibold text-white" x-text="estimasiKompensasi.label"></span>
                    </div>
                    <div class="flex justify-between font-bold text-yellow-300">
                        <span>Estimasi Kompensasi:</span>
                        <span class="font-mono" x-text="'Rp ' + estimasiKompensasi.nominal.toLocaleString('id-ID')"></span>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Keterangan Insiden</label>
                    <textarea name="keterangan" rows="3" required placeholder="Jelaskan kondisi kerusakan atau kehilangan..."
                              class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="rusakModal = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-red-500 px-4 py-2 text-xs font-bold text-white">Kirim Laporan & Hitung Kompensasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
