@extends('layouts.guest')

@section('title', 'CleanWash Laundry — Sistem Manajemen Operasional Laundry')

@section('content')
{{-- Hero Landing Page --}}
<section id="beranda" class="border-b border-zinc-800 pb-16 pt-12 sm:pb-24 sm:pt-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid items-center gap-14 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <p class="text-sm font-medium text-yellow-400">CleanWash Laundry, Kota Kediri</p>
                <h1 class="mt-4 max-w-2xl text-5xl font-bold leading-[1.02] tracking-tight text-white sm:text-6xl lg:text-7xl">
                    Cucian bersih, tercatat rapi dari terima sampai antar.
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-zinc-300">
                    Sistem manajemen operasional untuk kasir, produksi, kurir, dan admin. Tarif jelas per layanan, tahapan cucian terpantau, dan pembayaran tercatat lengkap.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="inline-flex items-center rounded-md bg-yellow-400 px-6 py-3.5 text-base font-bold text-black transition-colors hover:bg-yellow-300">
                            Buka dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center rounded-md bg-yellow-400 px-6 py-3.5 text-base font-bold text-black transition-colors hover:bg-yellow-300">
                            Masuk petugas
                        </a>
                    @endauth
                    <a href="#layanan"
                       class="inline-flex items-center rounded-md border border-zinc-600 px-6 py-3.5 text-base font-semibold text-white transition-colors hover:border-yellow-400 hover:text-yellow-400">
                        Hitung estimasi tarif
                    </a>
                </div>

                <dl class="mt-12 max-w-xl divide-y divide-zinc-800 border-y border-zinc-800 text-sm">
                    <div class="flex items-baseline justify-between gap-6 py-3">
                        <dt class="font-semibold text-white">Reguler atau express</dt>
                        <dd class="text-right text-zinc-400">Pilih kecepatan pengerjaan</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-6 py-3">
                        <dt class="font-semibold text-white">Antar-jemput</dt>
                        <dd class="text-right text-zinc-400">Kurir siap jemput dan antar</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-6 py-3">
                        <dt class="font-semibold text-white">Tunai, QRIS, atau transfer</dt>
                        <dd class="text-right text-zinc-400">Bisa DP, lunas, atau COD</dd>
                    </div>
                </dl>
            </div>

            <div class="lg:col-span-5">
                {{-- Label gantung cucian --}}
                <div class="cw-tag mx-auto max-w-md lg:rotate-[1.5deg]">
                    <h2 class="font-display text-3xl font-bold leading-tight">Janji kami di setiap cucian</h2>
                    <p class="mt-1 text-sm font-medium text-black/70">Buka tiap hari, 07.00 sampai 21.00</p>

                    <div class="cw-tear mt-5"></div>
                    <div class="py-4">
                        <p class="font-bold">Satu mesin untuk satu pelanggan</p>
                        <p class="mt-0.5 text-sm text-black/70">Pakaian dipisahkan sesuai catatan khusus agar tidak tercampur atau luntur.</p>
                    </div>
                    <div class="cw-tear"></div>
                    <div class="py-4">
                        <p class="font-bold">Nota digital &amp; riwayat proses</p>
                        <p class="mt-0.5 text-sm text-black/70">Seluruh tahapan produksi, pembayaran, dan pengantaran tercatat rapi per nota.</p>
                    </div>
                    <div class="cw-tear"></div>
                    <div class="pt-4">
                        <p class="font-bold">Kompensasi yang jelas</p>
                        <p class="mt-0.5 text-sm text-black/70">Ada garansi kalau terjadi kerusakan atau kehilangan item.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Layanan & Kalkulator Tarif Interaktif --}}
<section id="layanan" class="border-t border-zinc-800/80 bg-zinc-950 py-16" x-data="{
    kecepatan: 'Reguler',
    calcQty: 3,
    calcServiceIdx: 0,
    services: {{ Js::from($layanans->map(fn ($l) => [
        'nama' => $l->nama_layanan,
        'satuan_hitung' => $l->satuan_hitung,
        'satuan' => $l->unit_label,
        'reguler' => optional($l->hargaLayanans->firstWhere('tingkat_kecepatan', 'Reguler'))->harga_per_satuan ?? 0,
        'reguler_id' => optional($l->hargaLayanans->firstWhere('tingkat_kecepatan', 'Reguler'))->id,
        'express' => optional($l->hargaLayanans->firstWhere('tingkat_kecepatan', 'Express'))->harga_per_satuan ?? 0,
        'express_id' => optional($l->hargaLayanans->firstWhere('tingkat_kecepatan', 'Express'))->id,
    ])) }},
    get selectedService() {
        return this.services[this.calcServiceIdx] || {};
    },
    get isSatuanJumlah() {
        return this.selectedService.satuan_hitung === 'JUMLAH';
    },
    get isKiloan() {
        return ! this.isSatuanJumlah;
    },
    get normalizedQty() {
        const val = parseFloat(this.calcQty) || 0;
        if (this.isSatuanJumlah) {
            return Math.max(1, Math.round(val || 1));
        }
        return Math.max(0.5, val);
    },
    get currentRate() {
        const s = this.selectedService;
        return this.kecepatan === 'Reguler' ? (s.reguler || 0) : (s.express || 0);
    },
    get currentTotal() {
        return Math.round(this.normalizedQty * this.currentRate);
    },
    blockDecimalForPcs(event) {
        if (this.isSatuanJumlah && ['.', ',', 'e', 'E', '+', '-'].includes(event.key)) {
            event.preventDefault();
        }
    },
    onQtyInput() {
        if (this.isSatuanJumlah) {
            const digits = String(this.calcQty ?? '').replace(/[^0-9]/g, '');
            this.calcQty = digits === '' ? '' : Math.max(1, parseInt(digits, 10));
        }
    },
    stepQty(delta) {
        if (this.isSatuanJumlah) {
            const base = Math.max(1, Math.round(parseFloat(this.calcQty) || 1));
            this.calcQty = Math.max(1, base + delta);
        } else {
            const base = parseFloat(this.calcQty) || 0.5;
            this.calcQty = Math.max(0.5, Math.round((base + delta * 0.5) * 10) / 10);
        }
    },
    sanitizeQty() {
        if (this.isSatuanJumlah) {
            this.calcQty = Math.max(1, Math.round(parseFloat(this.calcQty) || 1));
        } else {
            const val = parseFloat(this.calcQty);
            this.calcQty = (!val || val < 0.5) ? 0.5 : Math.round(val * 10) / 10;
        }
    },
    selectService(idx) {
        this.calcServiceIdx = idx;
        this.sanitizeQty();
        document.getElementById('simulasi-box').scrollIntoView({ behavior: 'smooth' });
    }
}" x-init="$watch('calcServiceIdx', () => sanitizeQty())">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
            <div>
                <h2 class="mt-1 text-3xl font-bold text-white">Tarif jelas, per kilo atau per satuan</h2>
                <p class="mt-2 text-sm text-zinc-400">Setiap layanan punya tahapan sendiri. Cuci sepatu dan karpet, misalnya, tidak melewati setrika.</p>
            </div>
            <div class="inline-flex rounded-md border border-zinc-800 bg-zinc-900 p-1">
                <button type="button" @click="kecepatan = 'Reguler'"
                        :class="kecepatan === 'Reguler' ? 'bg-yellow-400 text-zinc-950 font-bold' : 'text-zinc-400 hover:text-white'"
                        class="rounded-md px-4 py-2 text-xs transition">Tarif Reguler</button>
                <button type="button" @click="kecepatan = 'Express'"
                        :class="kecepatan === 'Express' ? 'bg-yellow-400 text-zinc-950 font-bold' : 'text-zinc-400 hover:text-white'"
                        class="rounded-md px-4 py-2 text-xs transition">Tarif Express</button>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($layanans as $idx => $layanan)
                @php
                    $reg = $layanan->hargaLayanans->firstWhere('tingkat_kecepatan', 'Reguler');
                    $exp = $layanan->hargaLayanans->firstWhere('tingkat_kecepatan', 'Express');
                @endphp
                <div class="group rounded-lg border border-zinc-800 bg-zinc-900 p-6 hover:border-yellow-400/50 transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="rounded-md bg-yellow-400/15 px-2.5 py-1 font-mono text-xs font-bold text-yellow-400 border border-yellow-400/30">
                                {{ $layanan->kode_layanan }}, {{ $layanan->satuan_hitung }}
                            </span>
                            <span class="text-xs text-zinc-500">per {{ $layanan->unit_label }}</span>
                        </div>
                        <h3 class="mt-4 text-xl font-bold text-white">{{ $layanan->nama_layanan }}</h3>
                        <p class="mt-1.5 text-sm text-zinc-400">{{ $layanan->deskripsi }}</p>

                        <div class="mt-4 flex flex-wrap gap-1.5">
                            @foreach ($layanan->tahapLayanans as $tahap)
                                <span class="rounded-md border border-zinc-800 bg-zinc-900 px-2 py-0.5 text-xs text-zinc-300">
                                    {{ $tahap->urutan }}. {{ $tahap->nama_tahap }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-6 flex items-end justify-between border-t border-zinc-800 pt-4">
                        <div>
                            <span class="text-xs text-zinc-500" x-text="'Harga ' + kecepatan"></span>
                            <p class="text-2xl font-bold text-yellow-400">
                                <span x-show="kecepatan === 'Reguler'">Rp {{ number_format($reg?->harga_per_satuan ?? 0, 0, ',', '.') }}</span>
                                <span x-show="kecepatan === 'Express'" x-cloak>Rp {{ number_format($exp?->harga_per_satuan ?? 0, 0, ',', '.') }}</span>
                                <span class="text-xs font-medium text-zinc-400">/{{ $layanan->unit_label }}</span>
                            </p>
                        </div>
                        <button type="button" @click="selectService({{ $idx }})"
                                class="rounded-md border border-zinc-700 px-3 py-1.5 text-xs font-semibold text-zinc-200 hover:border-yellow-400 hover:text-yellow-400 transition">
                            Hitung Biaya
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Mini Kalkulator Simulasi Biaya --}}
        <div id="simulasi-box" class="mt-10 rounded-lg border border-yellow-400/30 bg-zinc-900 p-6 sm:p-8">
            <div class="grid gap-6 md:grid-cols-4 items-end">
                <div>
                    <label class="block text-xs font-bold text-zinc-400 mb-2">Pilih Layanan</label>
                    <select x-model.number="calcServiceIdx" class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-yellow-400 focus:outline-none">
                        <template x-for="(s, idx) in services" :key="idx">
                            <option :value="idx" x-text="s.nama"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-zinc-400 mb-2">Kecepatan</label>
                    <select x-model="kecepatan" class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3.5 py-2.5 text-sm text-white focus:border-yellow-400 focus:outline-none">
                        <option value="Reguler">Reguler</option>
                        <option value="Express">Express</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-zinc-400 mb-2"
                           x-text="'Perkiraan (' + (selectedService.satuan || 'kg') + ')'"></label>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="stepQty(-1)"
                                class="flex h-[42px] w-10 shrink-0 items-center justify-center rounded-md border border-zinc-700 bg-zinc-950 text-base font-bold text-zinc-200 hover:border-yellow-400 hover:text-yellow-400 transition"
                                aria-label="Kurangi jumlah">−</button>
                        <input type="number"
                               :step="isSatuanJumlah ? 1 : 0.5"
                               :min="isSatuanJumlah ? 1 : 0.5"
                               :inputmode="isSatuanJumlah ? 'numeric' : 'decimal'"
                               x-model="calcQty"
                               @keydown="blockDecimalForPcs($event)"
                               @input="onQtyInput()"
                               @change="sanitizeQty()"
                               @blur="sanitizeQty()"
                               class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2.5 text-center text-sm font-bold text-white focus:border-yellow-400 focus:outline-none">
                        <button type="button" @click="stepQty(1)"
                                class="flex h-[42px] w-10 shrink-0 items-center justify-center rounded-md border border-zinc-700 bg-zinc-950 text-base font-bold text-zinc-200 hover:border-yellow-400 hover:text-yellow-400 transition"
                                aria-label="Tambah jumlah">+</button>
                    </div>
                    <span class="mt-1 block text-xs text-zinc-500"
                          x-text="isSatuanJumlah ? 'Satuan pcs dihitung angka bulat (1, 2, 3, 4, ...)' : 'Satuan kg dapat diisi kelipatan 0.5 kg'"></span>
                </div>
                <div class="rounded-lg bg-yellow-400 p-4 text-zinc-950">
                    <span class="block text-xs font-bold opacity-75">Estimasi Biaya Laundry</span>
                    <span class="text-2xl font-bold" x-text="'Rp ' + currentTotal.toLocaleString('id-ID')"></span>
                </div>
            </div>
            <p class="mt-5 border-t border-zinc-800 pt-5 text-sm text-zinc-400">
                Angka ini hanya perkiraan.
                <span x-show="isKiloan" x-cloak>Untuk layanan kiloan, total final dihitung setelah cucian ditimbang di gerai.</span>
                Penyerahan dan pembayaran dilakukan langsung di gerai atau lewat kurir.
            </p>
        </div>
    </div>
</section>

{{-- Cara Layanan & Pembayaran --}}
<section id="pembayaran" class="border-t border-zinc-800/80 py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 class="max-w-xl text-3xl font-bold text-white">Pencatatan &amp; pembayaran terintegrasi</h2>
        <p class="mt-2 max-w-xl text-sm text-zinc-400">
            Seluruh alur penerimaan kasir, proses produksi, hingga pengantaran kurir dikelola langsung oleh petugas CleanWash dalam satu sistem.
        </p>

        <div class="mt-10 grid gap-x-10 gap-y-8 md:grid-cols-3">
            <div class="border-t-2 border-yellow-400 pt-4">
                <h3 class="text-xl font-bold text-white">Kasir yang menimbang</h3>
                <p class="mt-2 text-zinc-400">
                    Cucian ditimbang dan dicatat kasir di gerai, jadi harga final selalu sesuai berat sebenarnya.
                </p>
            </div>
            <div class="border-t-2 border-zinc-700 pt-4">
                <h3 class="text-xl font-bold text-white">Bayar langsung ke kasir</h3>
                <p class="mt-2 text-zinc-400">
                    Tunai, QRIS, atau transfer bank, lunas atau <strong class="text-zinc-100">DP 50%</strong>. Antar-jemput bisa COD ke kurir, dan mitra punya fasilitas <strong class="text-zinc-100">tempo</strong>.
                </p>
            </div>
            <div class="border-t-2 border-zinc-700 pt-4">
                <h3 class="text-xl font-bold text-white">Riwayat tercatat per nota</h3>
                <p class="mt-2 text-zinc-400">
                    Setiap perubahan tahap produksi, pembayaran, dan status pengantaran tersimpan pada nomor nota untuk dipantau petugas.
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Lokasi & Kontak Gerai --}}
<section id="kontak" class="border-t border-zinc-800 bg-zinc-950 py-16">
    <div class="mx-auto flex max-w-7xl flex-col justify-between gap-8 px-4 sm:px-6 md:flex-row md:items-end lg:px-8">
        <div>
            <h2 class="text-3xl font-bold text-white">Datang ke gerai kami</h2>
            <p class="mt-3 text-lg text-zinc-200">Jl. Dhoho / area Kota Kediri</p>
            <p class="text-zinc-400">Buka setiap hari pukul 07.00 sampai 21.00 WIB.</p>
            <p class="mt-3 max-w-md text-sm text-zinc-500">Antar-jemput tersedia dalam kota, dan voucher promo bisa langsung dipakai di kasir.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-md bg-yellow-400 px-5 py-3 text-sm font-bold text-black transition-colors hover:bg-yellow-300">
                    Buka dashboard
                </a>
            @else
                <a href="{{ route('login') }}" class="rounded-md bg-yellow-400 px-5 py-3 text-sm font-bold text-black transition-colors hover:bg-yellow-300">
                    Masuk petugas
                </a>
            @endauth
            <a href="#layanan" class="rounded-md border border-zinc-600 px-5 py-3 text-sm font-semibold text-white transition-colors hover:border-yellow-400 hover:text-yellow-400">
                Hitung estimasi tarif
            </a>
        </div>
    </div>
</section>
@endsection
