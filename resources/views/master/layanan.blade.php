@extends('layouts.app')

@section('title', 'Layanan, Tarif & Tahap — CleanWash')
@section('header', 'Manajemen Jenis Layanan, Tarif & Tahapan')

@section('content')
<div class="space-y-6" x-data="{
    modalLayanan: false,
    modalEditLayanan: false,
    editLayananUrl: '',
    editLayanan: { nama_layanan: '', satuan_hitung: 'BERAT', deskripsi: '', tahap_list: '', aktif: true },
    modalHarga: false,
    hargaUrl: '',
    hargaNama: '',
    openEditLayanan(l, tahaps, url) {
        this.editLayananUrl = url;
        this.editLayanan = {
            nama_layanan: l.nama_layanan,
            satuan_hitung: l.satuan_hitung,
            deskripsi: l.deskripsi || '',
            tahap_list: tahaps,
            aktif: Boolean(l.aktif)
        };
        this.modalEditLayanan = true;
    },
    openHarga(nama, url) {
        this.hargaNama = nama;
        this.hargaUrl = url;
        this.modalHarga = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-zinc-800 bg-zinc-900 p-4">
        <p class="text-xs text-zinc-400">
            Perubahan tarif baru memiliki periode berlaku dan <strong class="text-yellow-400">tidak akan mengubah harga pada nota transaksi lama</strong> (snapshot harga).
        </p>
        @if (auth()->user()->hasRole('Admin'))
            <button type="button" @click="modalLayanan = true"
                    class="rounded-md bg-yellow-400 px-4 py-2.5 text-xs font-bold text-zinc-950 hover:bg-yellow-300 transition">
                + Tambah Layanan Baru
            </button>
        @endif
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        @foreach ($layanans as $l)
            <div class="rounded-lg border {{ $l->aktif ? 'border-zinc-800 bg-zinc-900' : 'border-zinc-800/60 bg-zinc-950/60 opacity-75' }} p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded bg-yellow-400/15 border border-yellow-400/30 px-2 py-0.5 font-mono text-xs font-bold text-yellow-400">{{ $l->kode_layanan }}</span>
                            <h3 class="text-lg font-bold text-white">{{ $l->nama_layanan }}</h3>
                            <span class="rounded px-2 py-0.5 text-xs font-bold  {{ $l->aktif ? 'bg-emerald-500/15 text-emerald-300' : 'bg-red-500/15 text-red-300' }}">
                                {{ $l->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-zinc-400">Satuan Hitung: <strong class="text-white">{{ $l->satuan_hitung }}</strong> (per {{ $l->unit_label }})</p>
                    </div>
                    @if (auth()->user()->hasRole('Admin'))
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button"
                                    @click="openEditLayanan({{ Js::from($l) }}, {{ Js::from($l->tahapLayanans->pluck('nama_tahap')->implode(', ')) }}, '{{ route('master.layanan.update', $l) }}')"
                                    class="rounded-md border border-zinc-700 px-3 py-1.5 text-xs font-bold text-zinc-200 hover:border-yellow-400 hover:text-yellow-400 transition">
                                Edit
                            </button>
                            <button type="button" @click="openHarga('{{ $l->nama_layanan }}', '{{ route('master.layanan.harga', $l) }}')"
                                    class="rounded-md border border-yellow-400/40 bg-yellow-400/10 px-3 py-1.5 text-xs font-bold text-yellow-400 hover:bg-yellow-400 hover:text-zinc-950 transition">
                                + Perbarui Tarif
                            </button>
                        </div>
                    @endif
                </div>

                {{-- TahapLayanan --}}
                <div>
                    <span class="block text-xs font-bold text-zinc-500 mb-1.5">Urutan Tahap Layanan</span>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($l->tahapLayanans as $t)
                            <span class="rounded-md border border-zinc-800 bg-zinc-950 px-2.5 py-1 text-xs text-zinc-300">
                                {{ $t->urutan }}. {{ $t->nama_tahap }}
                            </span>
                        @endforeach
                    </div>
                </div>

                {{-- HargaLayanan History --}}
                <div>
                    <span class="block text-xs font-bold text-zinc-500 mb-2">Daftar Tarif & Periode Berlaku</span>
                    <div class="space-y-2">
                        @foreach ($l->hargaLayanans as $h)
                            @php
                                $aktif = $h->berlaku_mulai->lte(today()) && (is_null($h->berlaku_sampai) || $h->berlaku_sampai->gte(today()));
                            @endphp
                            <div class="flex items-center justify-between rounded-md border {{ $aktif ? 'border-yellow-400/30 bg-yellow-400/5' : 'border-zinc-800 bg-zinc-950/60 opacity-60' }} px-3.5 py-2.5 text-xs">
                                <div>
                                    <span class="font-bold text-white">{{ $h->tingkat_kecepatan }}</span>
                                    <span class="ml-2 text-zinc-400">{{ $h->berlaku_mulai->format('d M Y') }} – {{ $h->berlaku_sampai ? $h->berlaku_sampai->format('d M Y') : 'Seterusnya' }}</span>
                                </div>
                                <span class="font-mono font-bold text-yellow-400">Rp {{ number_format($h->harga_per_satuan, 0, ',', '.') }}/{{ $l->unit_label }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Modal Tambah Layanan --}}
    <div x-show="modalLayanan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalLayanan = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Tambah Jenis Layanan</h3>
            <form action="{{ route('master.layanan.store') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Kode Layanan</label>
                        <input type="text" name="kode_layanan" required placeholder="JL" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Satuan Hitung</label>
                        <select name="satuan_hitung" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                            <option value="BERAT">BERAT (kg)</option>
                            <option value="JUMLAH">JUMLAH (pcs)</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Layanan</label>
                    <input type="text" name="nama_layanan" required placeholder="Cuci Jas / Kebaya" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Urutan Tahapan (pisahkan koma)</label>
                    <input type="text" name="tahap_list" value="Diterima, Dicuci, Dikeringkan, Disetrika, Selesai" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-white">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Tarif Reguler (Rp)</label>
                        <input type="number" name="harga_reguler" required min="500" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Tarif Express (Rp)</label>
                        <input type="number" name="harga_express" min="500" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Deskripsi</label>
                    <input type="text" name="deskripsi" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalLayanan = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Layanan --}}
    <div x-show="modalEditLayanan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalEditLayanan = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Edit Jenis Layanan</h3>
            <form :action="editLayananUrl" method="POST" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Layanan</label>
                    <input type="text" name="nama_layanan" x-model="editLayanan.nama_layanan" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Satuan Hitung</label>
                    <select name="satuan_hitung" x-model="editLayanan.satuan_hitung" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                        <option value="BERAT">BERAT (kg)</option>
                        <option value="JUMLAH">JUMLAH (pcs)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Urutan Tahapan (pisahkan koma)</label>
                    <input type="text" name="tahap_list" x-model="editLayanan.tahap_list" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Deskripsi</label>
                    <input type="text" name="deskripsi" x-model="editLayanan.deskripsi" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-300 cursor-pointer pt-1">
                    <input type="checkbox" name="aktif" value="1" x-model="editLayanan.aktif" class="rounded border-zinc-700 bg-zinc-900 text-yellow-400">
                    <span>Layanan Aktif (ditampilkan di kasir & halaman publik)</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalEditLayanan = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Perbarui Tarif --}}
    <div x-show="modalHarga" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalHarga = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Tarif Baru — <span class="text-yellow-400" x-text="hargaNama"></span></h3>
            <form :action="hargaUrl" method="POST" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Tingkat Kecepatan</label>
                    <select name="tingkat_kecepatan" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                        <option value="Reguler">Reguler</option>
                        <option value="Express">Express</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Harga per Satuan (Rp)</label>
                    <input type="number" name="harga_per_satuan" required min="500" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 font-mono text-sm text-white">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Berlaku Mulai</label>
                        <input type="date" name="berlaku_mulai" value="{{ today()->toDateString() }}" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Berlaku Sampai</label>
                        <input type="date" name="berlaku_sampai" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-white">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalHarga = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan Tarif</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
