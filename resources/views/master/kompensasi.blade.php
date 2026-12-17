@extends('layouts.app')

@section('title', 'Kompensasi & Petugas — CleanWash')
@section('header', 'Kebijakan Kompensasi & Akun Petugas')

@section('content')
<div class="grid gap-8 lg:grid-cols-2 items-start" x-data="{
    modalKebijakan: false,
    modalEditKebijakan: false,
    editKebijakanUrl: '',
    editKebijakan: { jenis_pakaian: '', jenis_kejadian: 'Rusak', persentase: 50, batas_maksimal: 100000 },
    modalPetugas: false,
    modalEditPetugas: false,
    editPetugasUrl: '',
    editPetugas: { name: '', username: '', peran: 'Kasir', no_telepon: '', aktif: true },
    openEditKebijakan(k, url) {
        this.editKebijakanUrl = url;
        this.editKebijakan = {
            jenis_pakaian: k.jenis_pakaian,
            jenis_kejadian: k.jenis_kejadian,
            persentase: k.persentase,
            batas_maksimal: k.batas_maksimal
        };
        this.modalEditKebijakan = true;
    },
    openEditPetugas(u, url) {
        this.editPetugasUrl = url;
        this.editPetugas = {
            name: u.name,
            username: u.username,
            peran: u.peran,
            no_telepon: u.no_telepon || '',
            aktif: Boolean(u.aktif)
        };
        this.modalEditPetugas = true;
    }
}">
    {{-- Kebijakan Kompensasi --}}
    <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-white">Kebijakan Kompensasi</h2>
                <p class="text-xs text-zinc-400">Dasar perhitungan ganti rugi pakaian rusak atau hilang.</p>
            </div>
            <button type="button" @click="modalKebijakan = true"
                    class="rounded-md bg-yellow-400 px-3.5 py-2 text-xs font-bold text-zinc-950 hover:bg-yellow-300 transition">
                + Kebijakan
            </button>
        </div>

        <div class="space-y-2.5">
            @foreach ($kebijakans as $k)
                <div class="flex items-center justify-between gap-3 rounded-md border border-zinc-800 bg-zinc-950/70 px-4 py-3 text-sm">
                    <div>
                        <span class="font-bold text-white">{{ $k->jenis_pakaian }}</span>
                        <span class="ml-2 rounded px-2 py-0.5 text-xs font-bold {{ $k->jenis_kejadian === 'Hilang' ? 'bg-red-500/20 text-red-300' : 'bg-yellow-400/15 text-yellow-300' }}">
                            {{ $k->jenis_kejadian }}
                        </span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="text-right font-mono text-xs">
                            <span class="font-bold text-yellow-400">{{ $k->persentase }}%</span>
                            <span class="block text-zinc-400">Max Rp {{ number_format($k->batas_maksimal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex gap-1">
                            <button type="button" @click="openEditKebijakan({{ Js::from($k) }}, '{{ route('master.kompensasi.update', $k) }}')"
                                    class="rounded-md border border-zinc-700 px-2.5 py-1 text-xs font-bold text-zinc-200 hover:border-yellow-400 hover:text-yellow-400">
                                Edit
                            </button>
                            <form action="{{ route('master.kompensasi.destroy', $k) }}" method="POST" onsubmit="return confirm('Hapus kebijakan {{ $k->jenis_pakaian }} ({{ $k->jenis_kejadian }})?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-md border border-red-500/40 bg-red-500/10 px-2.5 py-1 text-xs font-bold text-red-300 hover:bg-red-500/20">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Daftar Petugas --}}
    <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-white">Akun Petugas Sistem</h2>
                <p class="text-xs text-zinc-400">Hak akses berbasis peran (Admin, Kasir, Produksi, Kurir).</p>
            </div>
            <button type="button" @click="modalPetugas = true"
                    class="rounded-md bg-zinc-800 px-3.5 py-2 text-xs font-bold text-yellow-400 hover:bg-zinc-700 transition">
                + Petugas Baru
            </button>
        </div>

        <div class="space-y-2.5">
            @foreach ($petugases as $u)
                <div class="flex items-center justify-between gap-3 rounded-md border {{ $u->aktif ? 'border-zinc-800 bg-zinc-950/70' : 'border-red-500/30 bg-red-500/5 opacity-75' }} px-4 py-3 text-sm">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-bold text-white truncate">{{ $u->name }}</p>
                            <span class="rounded px-1.5 py-0.5 text-xs font-bold {{ $u->aktif ? 'bg-emerald-500/15 text-emerald-300' : 'bg-red-500/20 text-red-300' }}">
                                {{ $u->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <p class="font-mono text-xs text-zinc-400 truncate">{{ '@' . $u->username }}, {{ $u->no_telepon ?? '-' }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="rounded-md bg-yellow-400/15 border border-yellow-400/30 px-2.5 py-1 text-xs font-bold text-yellow-400">
                            {{ $u->peran }}
                        </span>
                        <button type="button" @click="openEditPetugas({{ Js::from($u) }}, '{{ route('master.petugas.update', $u) }}')"
                                class="rounded-md border border-zinc-700 px-2.5 py-1 text-xs font-bold text-zinc-200 hover:border-yellow-400 hover:text-yellow-400">
                            Edit
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Modal Kebijakan --}}
    <div x-show="modalKebijakan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalKebijakan = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Tambah Kebijakan Kompensasi</h3>
            <form action="{{ route('master.kompensasi.store') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Jenis Pakaian</label>
                    <input type="text" name="jenis_pakaian" required placeholder="Jas / Gaun / Umum" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Jenis Kejadian</label>
                    <select name="jenis_kejadian" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                        <option value="Rusak">Rusak</option>
                        <option value="Hilang">Hilang</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Persentase (%)</label>
                        <input type="number" name="persentase" min="1" max="100" value="50" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Batas Maksimal (Rp)</label>
                        <input type="number" name="batas_maksimal" min="1000" value="200000" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalKebijakan = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Kebijakan --}}
    <div x-show="modalEditKebijakan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalEditKebijakan = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Edit Kebijakan Kompensasi</h3>
            <form :action="editKebijakanUrl" method="POST" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Jenis Pakaian</label>
                    <input type="text" name="jenis_pakaian" x-model="editKebijakan.jenis_pakaian" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Jenis Kejadian</label>
                    <select name="jenis_kejadian" x-model="editKebijakan.jenis_kejadian" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                        <option value="Rusak">Rusak</option>
                        <option value="Hilang">Hilang</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Persentase (%)</label>
                        <input type="number" name="persentase" x-model="editKebijakan.persentase" min="1" max="100" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Batas Maksimal (Rp)</label>
                        <input type="number" name="batas_maksimal" x-model="editKebijakan.batas_maksimal" min="1000" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalEditKebijakan = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Petugas --}}
    <div x-show="modalEditPetugas" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalEditPetugas = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Edit Akun Petugas</h3>
            <form :action="editPetugasUrl" method="POST" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" x-model="editPetugas.name" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Username</label>
                    <input type="text" name="username" x-model="editPetugas.username" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Peran</label>
                        <select name="peran" x-model="editPetugas.peran" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                            <option value="Kasir">Kasir</option>
                            <option value="Produksi">Produksi</option>
                            <option value="Kurir">Kurir</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">No. Telepon</label>
                        <input type="text" name="no_telepon" x-model="editPetugas.no_telepon" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Kata Sandi Baru (Opsional)</label>
                    <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak diubah" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-300 cursor-pointer pt-1">
                    <input type="checkbox" name="aktif" value="1" x-model="editPetugas.aktif" class="rounded border-zinc-700 bg-zinc-900 text-yellow-400">
                    <span>Akun Aktif (diizinkan login)</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalEditPetugas = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Petugas --}}
    <div x-show="modalPetugas" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalPetugas = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Tambah Akun Petugas</h3>
            <form action="{{ route('master.petugas.store') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Username</label>
                    <input type="text" name="username" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Peran</label>
                        <select name="peran" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                            <option value="Kasir">Kasir</option>
                            <option value="Produksi">Produksi</option>
                            <option value="Kurir">Kurir</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">No. Telepon</label>
                        <input type="text" name="no_telepon" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Kata Sandi</label>
                    <input type="password" name="password" required minlength="6" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalPetugas = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan Petugas</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
