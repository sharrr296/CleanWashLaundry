@extends('layouts.app')

@section('title', 'Buat Transaksi Laundry — CleanWash POS')
@section('header', 'Kasir POS — Penerimaan Laundry Baru')

@section('content')
@php
    $ratesJson = [];
    foreach ($layanans as $l) {
        foreach ($l->hargaLayanans as $h) {
            $ratesJson[] = [
                'id' => $h->id,
                'layanan_id' => $l->id,
                'kode' => $l->kode_layanan,
                'nama' => $l->nama_layanan,
                'satuan_hitung' => $l->satuan_hitung,
                'unit' => $l->unit_label,
                'kecepatan' => $h->tingkat_kecepatan,
                'harga' => (int) $h->harga_per_satuan,
                'tahaps' => $l->tahapLayanans->pluck('nama_tahap')->values(),
            ];
        }
    }
@endphp

<div x-data="{
    pelanggans: {{ Js::from($pelanggans->map(fn ($p) => [
        'id' => $p->id,
        'nama' => $p->nama,
        'telp' => $p->no_telepon,
        'tipe' => $p->tipe_pelanggan,
        'diskon_persen' => $p->diskonPersen(),
        'boleh_bayar' => $p->bolehBayarSetelahAmbil(),
    ])) }},
    pelangganId: '{{ old('pelanggan_id', $pelanggans->first()?->id ?? '') }}',
    rates: {{ Js::from($ratesJson) }},
    selectedRateId: '{{ old('harga_layanan_id', $ratesJson[0]['id'] ?? '') }}',
    kuantitas: {{ old('kuantitas_awal', 3) }},
    metodeSerah: '{{ old('metode_serah', 'Gerai') }}',
    voucherCode: '{{ old('no_voucher', '') }}',
    voucherDiscount: 0,
    voucherStatus: null,
    voucherMessage: '',
    uangMuka: {{ old('uang_muka', 0) }},
    details: {{ Js::from(old('details', [['jenis_pakaian' => 'Kemeja', 'deskripsi' => '', 'jumlah_potong' => 3, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 150000]])) }},
    hasOldDetails: {{ old('details') ? 'true' : 'false' }},
    lastAutoItemType: 'Kemeja',
    showCustomerModal: false,
    newCust: { nama: '', no_telepon: '', alamat: '', tipe_pelanggan: '{{ $jenisPelanggans->first()?->nama ?? 'Reguler' }}' },
    custError: '',
    savingCust: false,

    get selectedRate() {
        return this.rates.find(r => String(r.id) === String(this.selectedRateId)) || this.rates[0] || null;
    },
    get isSatuanJumlah() {
        return this.selectedRate?.satuan_hitung === 'JUMLAH';
    },
    get defaultItemType() {
        const kode = this.selectedRate?.kode;
        if (kode === 'KP') return 'Karpet';
        if (kode === 'SP') return 'Sepatu';
        if (kode === 'BC') return 'Bed Cover';
        if (kode === 'CK' || kode === 'CS') return 'Kemeja';
        const nama = (this.selectedRate?.nama || '').replace(/^Cuci\s+/i, '').trim();
        return nama || 'Item';
    },
    get selectedCustomer() {
        return this.pelanggans.find(p => String(p.id) === String(this.pelangganId)) || null;
    },
    get normalizedKuantitas() {
        const val = parseFloat(this.kuantitas) || 0;
        if (this.isSatuanJumlah) {
            return Math.max(1, Math.round(val || 1));
        }
        return Math.max(0, val);
    },
    get subtotal() {
        if (!this.selectedRate) return 0;
        return Math.round(this.normalizedKuantitas * this.selectedRate.harga);
    },
    get typeDiscountPercent() {
        return this.selectedCustomer ? (parseInt(this.selectedCustomer.diskon_persen) || 0) : 0;
    },
    get typeDiscount() {
        return Math.round(this.subtotal * (this.typeDiscountPercent / 100));
    },
    get totalSetelahDiskon() {
        return Math.max(0, this.subtotal - this.typeDiscount - this.voucherDiscount);
    },
    get sisaTagihan() {
        return Math.max(0, this.totalSetelahDiskon - (parseInt(this.uangMuka) || 0));
    },
    blockDecimalForPcs(event) {
        if (this.isSatuanJumlah && ['.', ',', 'e', 'E', '+', '-'].includes(event.key)) {
            event.preventDefault();
        }
    },
    onKuantitasInput() {
        if (this.isSatuanJumlah) {
            const digits = String(this.kuantitas ?? '').replace(/[^0-9]/g, '');
            this.kuantitas = digits === '' ? '' : Math.max(1, parseInt(digits, 10));
        }
    },
    sanitizeKuantitas() {
        if (this.isSatuanJumlah) {
            this.kuantitas = Math.max(1, Math.round(parseFloat(this.kuantitas) || 1));
        } else {
            const val = parseFloat(this.kuantitas);
            this.kuantitas = (!val || val < 0.1) ? 0.1 : Math.round(val * 10) / 10;
        }
    },
    init() {
        this.sanitizeKuantitas();
        this.lastAutoItemType = this.defaultItemType;
        if (!this.hasOldDetails && this.details.length === 1) {
            this.details[0].jenis_pakaian = this.defaultItemType;
        }
        this.$watch('selectedRateId', () => {
            this.sanitizeKuantitas();
            const nextType = this.defaultItemType;
            if (this.details.length === 1 && (!this.details[0].jenis_pakaian || this.details[0].jenis_pakaian === this.lastAutoItemType)) {
                this.details[0].jenis_pakaian = nextType;
            }
            this.lastAutoItemType = nextType;
        });
        if (this.voucherCode && this.voucherCode.trim()) {
            this.checkVoucher();
        }
    },
    addDetail() {
        this.details.push({ jenis_pakaian: this.isSatuanJumlah ? this.defaultItemType : '', deskripsi: '', jumlah_potong: 1, kondisi_awal: 'Baik', nilai_estimasi: 100000 });
    },
    removeDetail(index) {
        if (this.details.length > 1) this.details.splice(index, 1);
    },
    async checkVoucher() {
        if (!this.voucherCode.trim()) {
            this.voucherDiscount = 0;
            this.voucherStatus = false;
            this.voucherMessage = 'Masukkan kode voucher terlebih dahulu.';
            return;
        }
        const res = await fetch('{{ route('api.voucher.check') }}?code=' + encodeURIComponent(this.voucherCode.trim()));
        const data = await res.json();
        this.voucherStatus = data.valid;
        this.voucherMessage = data.message;
        this.voucherDiscount = data.valid ? data.nilai : 0;
    },
    async saveQuickCustomer() {
        this.custError = '';
        this.savingCust = true;
        try {
            const res = await fetch('{{ route('master.pelanggan.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify(this.newCust)
            });
            const data = await res.json();
            if (!res.ok) {
                this.custError = data.errors
                    ? Object.values(data.errors).flat().join(' ')
                    : (data.message || 'Gagal menyimpan pelanggan.');
            } else {
                const p = data.pelanggan;
                this.pelanggans.unshift({
                    id: p.id,
                    nama: p.nama,
                    telp: p.no_telepon,
                    tipe: p.tipe_pelanggan,
                    diskon_persen: p.jenis_pelanggan ? (parseInt(p.jenis_pelanggan.diskon_persen) || 0) : 0,
                    boleh_bayar: p.jenis_pelanggan ? Boolean(p.jenis_pelanggan.boleh_bayar_setelah_ambil) : (p.tipe_pelanggan === 'Tempo')
                });
                this.pelangganId = String(p.id);
                this.newCust = { nama: '', no_telepon: '', alamat: '', tipe_pelanggan: '{{ $jenisPelanggans->first()?->nama ?? 'Reguler' }}' };
                this.showCustomerModal = false;
            }
        } catch (e) {
            this.custError = 'Terjadi kesalahan jaringan.';
        } finally {
            this.savingCust = false;
        }
    }
}">
    <form action="{{ route('transaksi.store') }}" method="POST" class="grid gap-6 lg:grid-cols-3 items-start">
        @csrf

        {{-- Left Column (2/3): Pelanggan, Layanan, Detail Pakaian --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- 1. Pelanggan & Metode Penyerahan --}}
            <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <span class="text-xs font-bold text-yellow-400">Langkah 1</span>
                        <h2 class="text-lg font-bold text-white">Data Pelanggan & Penyerahan</h2>
                    </div>
                    <button type="button" @click="showCustomerModal = true"
                            class="rounded-md border border-yellow-400/40 bg-yellow-400/10 px-3.5 py-1.5 text-xs font-bold text-yellow-400 hover:bg-yellow-400 hover:text-zinc-950 transition">
                        + Pelanggan Baru
                    </button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1.5">Pilih Pelanggan</label>
                        <select name="pelanggan_id" x-model="pelangganId" required
                                class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-yellow-400 focus:outline-none">
                            <template x-for="p in pelanggans" :key="p.id">
                                <option :value="p.id" x-text="p.nama + ' (' + p.tipe + ' - ' + p.telp + ')'"></option>
                            </template>
                        </select>
                        <template x-if="selectedCustomer && selectedCustomer.diskon_persen > 0">
                            <p class="mt-1.5 text-xs font-semibold text-emerald-400"
                               x-text="'★ Pelanggan ' + selectedCustomer.tipe + ': Diskon otomatis ' + selectedCustomer.diskon_persen + '%'"></p>
                        </template>
                        <template x-if="selectedCustomer && selectedCustomer.boleh_bayar">
                            <p class="mt-1 text-xs font-semibold text-yellow-400"
                               x-text="'★ Pelanggan ' + selectedCustomer.tipe + ': Diizinkan melunasi tagihan setelah pakaian diambil.'"></p>
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1.5">Metode Serah</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="metode_serah" value="Gerai" x-model="metodeSerah" class="sr-only">
                                <div :class="metodeSerah === 'Gerai' ? 'border-yellow-400 bg-yellow-400/15 text-yellow-300 font-bold' : 'border-zinc-800 bg-zinc-950 text-zinc-400'"
                                     class="rounded-md border px-3 py-2.5 text-center text-sm transition">
                                    Datang ke Gerai
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="metode_serah" value="Antar-Jemput" x-model="metodeSerah" class="sr-only">
                                <div :class="metodeSerah === 'Antar-Jemput' ? 'border-yellow-400 bg-yellow-400/15 text-yellow-300 font-bold' : 'border-zinc-800 bg-zinc-950 text-zinc-400'"
                                     class="rounded-md border px-3 py-2.5 text-center text-sm transition">
                                    Antar-Jemput
                                </div>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Layanan, Kecepatan & Kuantitas --}}
            <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-6">
                <span class="text-xs font-bold text-yellow-400">Langkah 2</span>
                <h2 class="text-lg font-bold text-white mb-4">Pilih Layanan & Kuantitas</h2>

                <input type="hidden" name="harga_layanan_id" :value="selectedRateId">

                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($layanans as $l)
                        @foreach ($l->hargaLayanans as $h)
                            <button type="button" @click="selectedRateId = '{{ $h->id }}'"
                                    :class="String(selectedRateId) === '{{ $h->id }}' ? 'border-yellow-400 bg-yellow-400/10 ring-1 ring-yellow-400/40' : 'border-zinc-800 bg-zinc-950/70 hover:border-zinc-700'"
                                    class="rounded-md border p-4 text-left transition">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-white">{{ $l->nama_layanan }}</span>
                                    <span class="rounded-md px-2 py-0.5 text-xs font-bold  {{ $h->tingkat_kecepatan === 'Express' ? 'bg-yellow-400 text-zinc-950' : 'bg-zinc-800 text-zinc-300' }}">
                                        {{ $h->tingkat_kecepatan }}
                                    </span>
                                </div>
                                <div class="mt-2 flex items-baseline justify-between">
                                    <span class="font-mono text-base font-bold text-yellow-400">Rp {{ number_format($h->harga_per_satuan, 0, ',', '.') }}</span>
                                    <span class="text-xs text-zinc-400">per {{ $l->unit_label }} ({{ $l->satuan_hitung }})</span>
                                </div>
                            </button>
                        @endforeach
                    @endforeach
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2 items-end">
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1.5"
                               x-text="'Kuantitas Awal (' + (selectedRate ? selectedRate.unit : 'kg') + ')'"></label>
                        <input type="number" name="kuantitas_awal" x-model="kuantitas"
                               :step="isSatuanJumlah ? 1 : 0.1"
                               :min="isSatuanJumlah ? 1 : 0.1"
                               :inputmode="isSatuanJumlah ? 'numeric' : 'decimal'"
                               @keydown="blockDecimalForPcs($event)"
                               @input="onKuantitasInput()"
                               @change="sanitizeKuantitas()"
                               @blur="sanitizeKuantitas()"
                               required
                               class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-4 py-2.5 text-base font-bold text-white focus:border-yellow-400 focus:outline-none">
                        <span class="mt-1 block text-xs text-zinc-500"
                              x-text="isSatuanJumlah ? 'Satuan pcs wajib angka bulat (1, 2, 3, 4, ...).' : 'Satuan kg dapat diisi desimal sesuai timbangan.'"></span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1.5">Catatan Khusus</label>
                        <input type="text" name="catatan_khusus" value="{{ old('catatan_khusus') }}"
                               :placeholder="isSatuanJumlah ? ('Contoh: noda atau bahan ' + defaultItemType.toLowerCase() + '...') : 'Contoh: pisahkan pakaian luntur...'"
                               class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-4 py-2.5 text-sm text-white placeholder-zinc-600 focus:border-yellow-400 focus:outline-none">
                    </div>
                </div>

                <template x-if="selectedRate">
                    <div class="mt-4 flex flex-wrap items-center gap-1.5 text-xs text-zinc-400">
                        <span class="font-semibold text-zinc-300">Alur Tahapan:</span>
                        <template x-for="(tahap, idx) in selectedRate.tahaps" :key="idx">
                            <span class="rounded bg-zinc-900 border border-zinc-800 px-2 py-0.5 text-zinc-300" x-text="(idx+1) + '. ' + tahap"></span>
                        </template>
                    </div>
                </template>
            </div>

            {{-- 3. Detail Item Cucian (Composition 1..*) --}}
            <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <span class="text-xs font-bold text-yellow-400">Langkah 3</span>
                        <h2 class="text-lg font-bold text-white" x-text="isSatuanJumlah ? ('Daftar Detail ' + defaultItemType) : 'Daftar Detail Item Cucian'"></h2>
                    </div>
                    <button type="button" @click="addDetail()"
                            class="rounded-md bg-zinc-800 px-3.5 py-1.5 text-xs font-bold text-yellow-400 hover:bg-zinc-700 transition">
                        + Tambah Item
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(row, index) in details" :key="index">
                        <div class="grid gap-3 rounded-md border border-zinc-800 bg-zinc-950/70 p-4 sm:grid-cols-12 items-end">
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-medium text-zinc-400 mb-1" x-text="isSatuanJumlah ? 'Jenis Item' : 'Jenis Pakaian / Item'"></label>
                                <input type="text" :name="'details['+index+'][jenis_pakaian]'" x-model="row.jenis_pakaian" required :placeholder="defaultItemType"
                                       class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-xs text-white focus:border-yellow-400 focus:outline-none">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-medium text-zinc-400 mb-1">Deskripsi</label>
                                <input type="text" :name="'details['+index+'][deskripsi]'" x-model="row.deskripsi"
                                       :placeholder="isSatuanJumlah ? 'Ukuran / warna / merk' : 'Warna / merk'"
                                       class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-xs text-white focus:border-yellow-400 focus:outline-none">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-medium text-zinc-400 mb-1" x-text="isSatuanJumlah ? 'Jml Item (pcs)' : 'Jml Potong'"></label>
                                <input type="number" :name="'details['+index+'][jumlah_potong]'" x-model="row.jumlah_potong" min="1" required
                                       class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-xs text-white focus:border-yellow-400 focus:outline-none">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-medium text-zinc-400 mb-1">Kondisi Awal</label>
                                <input type="text" :name="'details['+index+'][kondisi_awal]'" x-model="row.kondisi_awal" required
                                       class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2 text-xs text-white focus:border-yellow-400 focus:outline-none">
                            </div>
                            <div class="sm:col-span-2 flex items-end gap-2">
                                <div class="flex-1">
                                    <label class="block text-xs font-medium text-zinc-400 mb-1">Estimasi (Rp)</label>
                                    <input type="number" :name="'details['+index+'][nilai_estimasi]'" x-model="row.nilai_estimasi" min="0"
                                           class="w-full rounded-md border border-zinc-800 bg-zinc-900 px-2.5 py-2 text-xs text-white focus:border-yellow-400 focus:outline-none">
                                </div>
                                <button type="button" @click="removeDetail(index)" x-show="details.length > 1"
                                        class="rounded-md bg-red-500/15 p-2 text-red-400 hover:bg-red-500/30 transition" title="Hapus">
                                    ✕
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Right Column (1/3): Sticky Ringkasan Biaya, Voucher, DP --}}
        <div class="lg:sticky lg:top-24 rounded-lg border border-yellow-400/30 bg-zinc-900 p-6 space-y-5">
            <h2 class="text-lg font-bold text-white border-b border-zinc-800 pb-3">Ringkasan Tagihan & DP</h2>

            <div class="space-y-2.5 text-sm">
                <div class="flex justify-between text-zinc-400">
                    <span>Harga Snapshot</span>
                    <span class="font-mono text-white" x-text="selectedRate ? ('Rp ' + selectedRate.harga.toLocaleString('id-ID') + '/' + selectedRate.unit) : '-'"></span>
                </div>
                <div class="flex justify-between text-zinc-400">
                    <span>Subtotal (<span x-text="kuantitas"></span> <span x-text="selectedRate?.unit"></span>)</span>
                    <span class="font-mono font-bold text-white" x-text="'Rp ' + subtotal.toLocaleString('id-ID')"></span>
                </div>
            </div>

            {{-- Voucher Input --}}
            <div class="border-t border-zinc-800 pt-4">
                <label class="block text-xs font-bold text-zinc-400 mb-1.5">Kode Voucher (Opsional)</label>
                <div class="flex gap-2">
                    <input type="text" name="no_voucher" x-model="voucherCode" placeholder="Contoh: CLEAN10K"
                           class="flex-1 rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs font-mono text-white focus:border-yellow-400 focus:outline-none">
                    <button type="button" @click="checkVoucher()"
                            class="rounded-md bg-zinc-800 px-3.5 py-2 text-xs font-bold text-yellow-400 hover:bg-zinc-700 transition">
                        Cek
                    </button>
                </div>
                @if ($activeVouchers->isNotEmpty())
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($activeVouchers->take(3) as $v)
                            <button type="button" @click="voucherCode = '{{ $v->no_voucher }}'; checkVoucher()"
                                    class="rounded bg-zinc-900 border border-zinc-800 px-2 py-0.5 font-mono text-xs text-yellow-400 hover:border-yellow-400">
                                {{ $v->no_voucher }} (-{{ number_format($v->nilai/1000) }}rb)
                            </button>
                        @endforeach
                    </div>
                @endif
                <template x-if="voucherMessage">
                    <p class="mt-2 text-xs font-semibold" :class="voucherStatus ? 'text-emerald-400' : 'text-red-400'" x-text="voucherMessage"></p>
                </template>
            </div>

            {{-- Uang Muka / DP --}}
            <div class="border-t border-zinc-800 pt-4 space-y-3">
                <div>
                    <label class="block text-xs font-bold text-zinc-400 mb-1.5">Uang Muka / Pembayaran Awal (Rp)</label>
                    <input type="number" name="uang_muka" x-model="uangMuka" min="0"
                           class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3.5 py-2.5 font-mono text-sm font-bold text-white focus:border-yellow-400 focus:outline-none">
                    <div class="mt-2 grid grid-cols-3 gap-1.5">
                        <button type="button" @click="uangMuka = 0" class="rounded-md border border-zinc-800 bg-zinc-900 py-1 text-xs text-zinc-300 hover:border-yellow-400">Rp 0</button>
                        <button type="button" @click="uangMuka = Math.round(totalSetelahDiskon / 2)" class="rounded-md border border-zinc-800 bg-zinc-900 py-1 text-xs text-zinc-300 hover:border-yellow-400">DP 50%</button>
                        <button type="button" @click="uangMuka = totalSetelahDiskon" class="rounded-md border border-zinc-800 bg-zinc-900 py-1 text-xs text-yellow-400 font-bold hover:border-yellow-400">Lunas</button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-400 mb-1.5">Metode Pembayaran</label>
                    <select name="metode_pembayaran" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3.5 py-2 text-sm text-white focus:border-yellow-400 focus:outline-none">
                        <option value="Tunai" @selected(old('metode_pembayaran', 'Tunai') === 'Tunai')>Tunai</option>
                        <option value="QRIS" @selected(old('metode_pembayaran') === 'QRIS')>QRIS</option>
                        <option value="Transfer" @selected(old('metode_pembayaran') === 'Transfer')>Transfer Bank</option>
                    </select>
                </div>
            </div>

            {{-- Total Box --}}
            <div class="rounded-lg bg-yellow-400 p-4 text-zinc-950 space-y-1">
                <template x-if="typeDiscount > 0">
                    <div class="flex justify-between text-xs font-bold opacity-80">
                        <span x-text="'Diskon ' + (selectedCustomer?.tipe || 'Tipe') + ' (' + typeDiscountPercent + '%)'"></span>
                        <span x-text="'- Rp ' + typeDiscount.toLocaleString('id-ID')"></span>
                    </div>
                </template>
                <div class="flex justify-between text-xs font-bold opacity-80">
                    <span>Diskon Voucher</span>
                    <span x-text="'- Rp ' + voucherDiscount.toLocaleString('id-ID')"></span>
                </div>
                <div class="flex justify-between items-baseline pt-1">
                    <span class="text-xs font-bold">Sisa Tagihan</span>
                    <span class="text-2xl font-bold font-mono" x-text="'Rp ' + sisaTagihan.toLocaleString('id-ID')"></span>
                </div>
            </div>

            <button type="submit"
                    class="w-full rounded-md bg-white py-3.5 text-sm font-bold text-zinc-950 hover:bg-yellow-300 transition">
                Terbitkan Nomor Nota & Simpan
            </button>
        </div>
    </form>

    {{-- Modal Tambah Pelanggan Cepat --}}
    <div x-show="showCustomerModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="showCustomerModal = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Tambah Pelanggan Baru</h3>
            <p x-show="custError" class="mt-2 text-xs text-red-400" x-text="custError"></p>
            <div class="mt-4 space-y-3">
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Lengkap</label>
                    <input type="text" x-model="newCust.nama" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white focus:border-yellow-400 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">No. Telepon / WhatsApp</label>
                    <input type="text" x-model="newCust.no_telepon" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white focus:border-yellow-400 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Alamat</label>
                    <textarea x-model="newCust.alamat" rows="2" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white focus:border-yellow-400 focus:outline-none"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Tipe Pelanggan</label>
                    <select x-model="newCust.tipe_pelanggan" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white focus:border-yellow-400 focus:outline-none">
                        @foreach ($jenisPelanggans as $jp)
                            <option value="{{ $jp->nama }}">
                                {{ $jp->nama }}@if ($jp->diskon_persen > 0) (Diskon {{ $jp->diskon_persen }}%)@endif @if ($jp->boleh_bayar_setelah_ambil) (Boleh bayar setelah ambil)@endif
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" @click="showCustomerModal = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                <button type="button" @click="saveQuickCustomer()" :disabled="savingCust"
                        class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950 hover:bg-yellow-300">
                    <span x-text="savingCust ? 'Menyimpan...' : 'Simpan Pelanggan'"></span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
