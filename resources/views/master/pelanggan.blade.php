@extends('layouts.app')

@section('title', 'Data Pelanggan — CleanWash')
@section('header', 'Manajemen Data Pelanggan')

@section('content')
<div class="space-y-6" x-data="{
    modalTambah: false,
    modalEdit: false,
    editUrl: '',
    editData: { nama: '', no_telepon: '', alamat: '', tipe_pelanggan: '{{ $activeJenisPelanggans->first()?->nama ?? 'Reguler' }}', catatan: '' },
    modalTambahJenis: false,
    modalEditJenis: false,
    editJenisUrl: '',
    editJenisData: { nama: '', diskon_persen: 0, boleh_bayar_setelah_ambil: false, keterangan: '', aktif: true },
    openEdit(p, url) {
        this.editUrl = url;
        this.editData = {
            nama: p.nama,
            no_telepon: p.no_telepon,
            alamat: p.alamat,
            tipe_pelanggan: p.tipe_pelanggan,
            catatan: p.catatan || ''
        };
        this.modalEdit = true;
    },
    openEditJenis(jp, url) {
        this.editJenisUrl = url;
        this.editJenisData = {
            nama: jp.nama,
            diskon_persen: jp.diskon_persen,
            boleh_bayar_setelah_ambil: Boolean(jp.boleh_bayar_setelah_ambil),
            keterangan: jp.keterangan || '',
            aktif: Boolean(jp.aktif)
        };
        this.modalEditJenis = true;
    }
}">
    @if (auth()->user()->hasRole('Admin'))
        <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-white">Pengaturan Jenis Pelanggan</h2>
                    <p class="text-xs text-zinc-400">Atur daftar tipe pelanggan, diskon otomatis per transaksi, dan hak bayar setelah ambil (Tempo).</p>
                </div>
                <button type="button" @click="modalTambahJenis = true"
                        class="rounded-md bg-zinc-800 px-3.5 py-2 text-xs font-bold text-yellow-400 hover:bg-zinc-700 transition">
                    + Jenis Pelanggan
                </button>
            </div>

            <div class="grid gap-3 md:grid-cols-3">
                @foreach ($jenisPelanggans as $jp)
                    <div class="flex flex-col justify-between rounded-md border {{ $jp->aktif ? 'border-zinc-800 bg-zinc-950/70' : 'border-red-500/30 bg-red-500/5 opacity-75' }} p-4">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-white">{{ $jp->nama }}</span>
                                    <span class="rounded px-1.5 py-0.5 text-xs font-bold {{ $jp->aktif ? 'bg-emerald-500/15 text-emerald-300' : 'bg-red-500/20 text-red-300' }}">
                                        {{ $jp->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <span class="font-mono text-xs text-zinc-400">{{ $jp->pelanggans_count }} pelanggan</span>
                            </div>

                            <div class="mt-2.5 flex flex-wrap gap-1.5 text-xs">
                                <span class="rounded px-2 py-0.5 font-semibold {{ $jp->diskon_persen > 0 ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-zinc-800 text-zinc-400' }}">
                                    Diskon {{ $jp->diskon_persen }}%
                                </span>
                                <span class="rounded px-2 py-0.5 font-semibold {{ $jp->boleh_bayar_setelah_ambil ? 'bg-yellow-400/15 text-yellow-300 border border-yellow-400/30' : 'bg-zinc-800 text-zinc-400' }}">
                                    {{ $jp->boleh_bayar_setelah_ambil ? 'Boleh bayar setelah ambil' : 'Wajib lunas saat ambil' }}
                                </span>
                            </div>

                            @if ($jp->keterangan)
                                <p class="mt-2 text-xs text-zinc-400">{{ $jp->keterangan }}</p>
                            @endif
                        </div>

                        <div class="mt-4 flex items-center justify-end gap-1.5 border-t border-zinc-800/80 pt-3">
                            <button type="button" @click="openEditJenis({{ Js::from($jp) }}, '{{ route('master.jenis-pelanggan.update', $jp) }}')"
                                    class="rounded-md border border-zinc-700 px-3 py-1 text-xs font-bold text-zinc-200 hover:border-yellow-400 hover:text-yellow-400">
                                Edit
                            </button>
                            @if ($jp->pelanggans_count === 0 && $jenisPelanggans->count() > 1)
                                <form action="{{ route('master.jenis-pelanggan.destroy', $jp) }}" method="POST" onsubmit="return confirm('Hapus jenis pelanggan {{ $jp->nama }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md border border-red-500/40 bg-red-500/10 px-2.5 py-1 text-xs font-bold text-red-300 hover:bg-red-500/20">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-zinc-800 bg-zinc-900 p-4">
        <form action="{{ route('master.pelanggan') }}" method="GET" class="flex items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau no. telepon..."
                   class="w-64 rounded-md border border-zinc-800 bg-zinc-950 px-3.5 py-2 text-sm text-white focus:border-yellow-400 focus:outline-none">
            <button type="submit" class="rounded-md bg-zinc-800 px-4 py-2 text-sm font-bold text-white">Cari</button>
        </form>

        <button type="button" @click="modalTambah = true"
                class="rounded-md bg-yellow-400 px-4 py-2.5 text-xs font-bold text-zinc-950 hover:bg-yellow-300 transition">
            + Tambah Pelanggan
        </button>
    </div>

    <div class="overflow-hidden rounded-lg border border-zinc-800 bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-800 bg-zinc-900/80 text-xs text-zinc-400">
                    <tr>
                        <th class="px-5 py-3.5">Nama</th>
                        <th class="px-5 py-3.5">No. Telepon</th>
                        <th class="px-5 py-3.5">Alamat</th>
                        <th class="px-5 py-3.5">Tipe & Hak Bayar</th>
                        <th class="px-5 py-3.5">Transaksi</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/70">
                    @foreach ($pelanggans as $p)
                        <tr class="hover:bg-zinc-900/50 transition">
                            <td class="px-5 py-4 font-bold text-white">{{ $p->nama }}</td>
                            <td class="px-5 py-4 font-mono text-xs text-zinc-300">{{ $p->no_telepon }}</td>
                            <td class="px-5 py-4 text-xs text-zinc-400 max-w-xs">{{ $p->alamat }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-bold
                                    {{ $p->bolehBayarSetelahAmbil() ? 'bg-yellow-400/15 text-yellow-300 border border-yellow-400/30' :
                                       ($p->diskonPersen() > 0 ? 'bg-emerald-500/15 text-emerald-300' : 'bg-zinc-800 text-zinc-300') }}">
                                    {{ $p->tipe_pelanggan }}
                                </span>
                                @if ($p->diskonPersen() > 0)
                                    <span class="block mt-1 text-xs text-emerald-400">Diskon otomatis {{ $p->diskonPersen() }}%</span>
                                @endif
                                @if ($p->bolehBayarSetelahAmbil())
                                    <span class="block mt-1 text-xs text-yellow-400">Boleh bayar setelah ambil</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-zinc-300">{{ $p->transaksis_count }} nota</td>
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('transaksi.index', ['search' => $p->no_telepon]) }}"
                                       class="rounded-md border border-zinc-800 px-2.5 py-1.5 text-xs font-semibold text-zinc-300 hover:border-yellow-400 hover:text-yellow-400">
                                        Nota
                                    </a>
                                    <button type="button" @click="openEdit({{ Js::from($p) }}, '{{ route('master.pelanggan.update', $p) }}')"
                                            class="rounded-md border border-zinc-700 px-3 py-1.5 text-xs font-bold text-zinc-200 hover:border-yellow-400 hover:text-yellow-400">
                                        Edit
                                    </button>
                                    @if ($p->transaksis_count === 0)
                                        <form action="{{ route('master.pelanggan.destroy', $p) }}" method="POST" onsubmit="return confirm('Hapus pelanggan {{ $p->nama }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-md border border-red-500/40 bg-red-500/10 px-2.5 py-1.5 text-xs font-bold text-red-300 hover:bg-red-500/20">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $pelanggans->links() }}</div>

    {{-- Modal Tambah --}}
    <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalTambah = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Tambah Pelanggan</h3>
            <form action="{{ route('master.pelanggan.store') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Pelanggan</label>
                    <input type="text" name="nama" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">No. Telepon</label>
                    <input type="text" name="no_telepon" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Alamat</label>
                    <textarea name="alamat" rows="2" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Tipe Pelanggan</label>
                    <select name="tipe_pelanggan" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                        @foreach ($activeJenisPelanggans as $jp)
                            <option value="{{ $jp->nama }}">
                                {{ $jp->nama }}@if ($jp->diskon_persen > 0) (Diskon {{ $jp->diskon_persen }}%)@endif @if ($jp->boleh_bayar_setelah_ambil) (Boleh bayar setelah ambil)@endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Catatan</label>
                    <input type="text" name="catatan" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalTambah = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit --}}
    <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalEdit = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Edit Pelanggan</h3>
            <form :action="editUrl" method="POST" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Pelanggan</label>
                    <input type="text" name="nama" x-model="editData.nama" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">No. Telepon</label>
                    <input type="text" name="no_telepon" x-model="editData.no_telepon" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Alamat</label>
                    <textarea name="alamat" x-model="editData.alamat" rows="2" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Tipe Pelanggan</label>
                    <select name="tipe_pelanggan" x-model="editData.tipe_pelanggan" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                        @foreach ($jenisPelanggans as $jp)
                            <option value="{{ $jp->nama }}">
                                {{ $jp->nama }}@if ($jp->diskon_persen > 0) (Diskon {{ $jp->diskon_persen }}%)@endif @if ($jp->boleh_bayar_setelah_ambil) (Boleh bayar setelah ambil)@endif @if (! $jp->aktif) [Nonaktif]@endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Catatan</label>
                    <input type="text" name="catatan" x-model="editData.catatan" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalEdit = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    @if (auth()->user()->hasRole('Admin'))
        {{-- Modal Tambah Jenis Pelanggan --}}
        <div x-show="modalTambahJenis" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
            <div @click.away="modalTambahJenis = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
                <h3 class="text-lg font-bold text-white">Tambah Jenis Pelanggan</h3>
                <form action="{{ route('master.jenis-pelanggan.store') }}" method="POST" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Jenis Pelanggan</label>
                        <input type="text" name="nama" required placeholder="Contoh: VIP / Korporat" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Diskon Otomatis (%)</label>
                        <input type="number" name="diskon_persen" value="0" min="0" max="100" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Keterangan (Opsional)</label>
                        <input type="text" name="keterangan" placeholder="Catatan singkat aturan tipe ini" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-300 cursor-pointer pt-1">
                        <input type="checkbox" name="boleh_bayar_setelah_ambil" value="1" class="rounded border-zinc-700 bg-zinc-900 text-yellow-400">
                        <span>Boleh bayar setelah ambil (Tempo)</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalTambahJenis = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                        <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan Jenis</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Jenis Pelanggan --}}
        <div x-show="modalEditJenis" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
            <div @click.away="modalEditJenis = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
                <h3 class="text-lg font-bold text-white">Edit Jenis Pelanggan</h3>
                <form :action="editJenisUrl" method="POST" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Jenis Pelanggan</label>
                        <input type="text" name="nama" x-model="editJenisData.nama" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Diskon Otomatis (%)</label>
                        <input type="number" name="diskon_persen" x-model="editJenisData.diskon_persen" min="0" max="100" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Keterangan (Opsional)</label>
                        <input type="text" name="keterangan" x-model="editJenisData.keterangan" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div class="space-y-2 pt-1">
                        <label class="flex items-center gap-2 text-xs font-semibold text-zinc-300 cursor-pointer">
                            <input type="checkbox" name="boleh_bayar_setelah_ambil" value="1" x-model="editJenisData.boleh_bayar_setelah_ambil" class="rounded border-zinc-700 bg-zinc-900 text-yellow-400">
                            <span>Boleh bayar setelah ambil (Tempo)</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs font-semibold text-zinc-300 cursor-pointer">
                            <input type="checkbox" name="aktif" value="1" x-model="editJenisData.aktif" class="rounded border-zinc-700 bg-zinc-900 text-yellow-400">
                            <span>Aktif (bisa dipilih untuk pelanggan baru)</span>
                        </label>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEditJenis = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                        <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan Pengaturan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
