@extends('layouts.app')

@section('title', 'Voucher Promo — CleanWash')
@section('header', 'Manajemen Voucher Diskon')

@section('content')
<div class="space-y-6" x-data="{
    modalVoucher: false,
    modalEditVoucher: false,
    editVoucherUrl: '',
    editVoucher: { no_voucher: '', nama_promo: '', nilai: 10000, masa_berlaku: '' },
    openEditVoucher(v, url) {
        this.editVoucherUrl = url;
        this.editVoucher = {
            no_voucher: v.no_voucher,
            nama_promo: v.nama_promo || '',
            nilai: v.nilai,
            masa_berlaku: String(v.masa_berlaku).slice(0, 10)
        };
        this.modalEditVoucher = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-zinc-800 bg-zinc-900 p-4">
        <div class="flex flex-wrap items-center gap-2">
            @foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'terpakai' => 'Terpakai', 'kedaluwarsa' => 'Kedaluwarsa'] as $k => $label)
                <a href="{{ route('master.voucher', ['status' => $k, 'search' => $search]) }}"
                   class="rounded-md px-3 py-1.5 text-xs font-bold transition {{ $statusFilter === $k ? 'bg-yellow-400 text-zinc-950' : 'bg-zinc-900 text-zinc-400 hover:text-white' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('master.voucher') }}" method="GET" class="flex items-center gap-2">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode / promo..."
                       class="rounded-md border border-zinc-800 bg-zinc-950 px-3 py-1.5 text-xs text-white focus:border-yellow-400 focus:outline-none">
                <button type="submit" class="rounded-md bg-zinc-800 px-3 py-1.5 text-xs font-bold text-white">Cari</button>
            </form>
            <button type="button" @click="modalVoucher = true"
                    class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950 hover:bg-yellow-300 transition">
                + Terbitkan Voucher
            </button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($vouchers as $v)
            @php $valid = $v->isValid(); @endphp
            <div class="rounded-lg border {{ $valid ? 'border-yellow-400/40 bg-zinc-900' : 'border-zinc-800 bg-zinc-950/60 opacity-75' }} p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="rounded-md bg-yellow-400/15 px-3 py-1 font-mono text-sm font-bold text-yellow-400 border border-yellow-400/30">
                        {{ $v->no_voucher }}
                    </span>
                    <span class="rounded-md px-2 py-0.5 text-xs font-bold
                        {{ $v->status_pakai === 'Terpakai' ? 'bg-zinc-800 text-zinc-400' :
                           ($valid ? 'bg-emerald-500/20 text-emerald-300' : 'bg-red-500/20 text-red-300') }}">
                        {{ $v->status_pakai === 'Terpakai' ? 'Terpakai' : ($valid ? 'Aktif' : 'Kedaluwarsa') }}
                    </span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-white">Rp {{ number_format($v->nilai, 0, ',', '.') }}</p>
                    <p class="text-xs text-zinc-400">{{ $v->nama_promo ?? 'Voucher Potongan CleanWash' }}</p>
                </div>
                <div class="border-t border-zinc-800 pt-3 text-xs text-zinc-500 flex items-center justify-between gap-2">
                    <span>Berlaku s/d: {{ $v->masa_berlaku->format('d M Y') }}</span>
                    @if ($v->transaksi)
                        <a href="{{ route('transaksi.show', $v->transaksi) }}" class="font-mono text-yellow-400 hover:underline">{{ $v->transaksi->no_nota }}</a>
                    @elseif ($v->status_pakai === 'Belum')
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="openEditVoucher({{ Js::from($v) }}, '{{ route('master.voucher.update', $v) }}')"
                                    class="rounded border border-zinc-700 px-2 py-0.5 text-xs font-bold text-zinc-200 hover:border-yellow-400 hover:text-yellow-400">
                                Edit
                            </button>
                            <form action="{{ route('master.voucher.destroy', $v) }}" method="POST" onsubmit="return confirm('Hapus voucher {{ $v->no_voucher }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded border border-red-500/40 bg-red-500/10 px-2 py-0.5 text-xs font-bold text-red-300 hover:bg-red-500/20">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="sm:col-span-2 lg:col-span-3 rounded-lg border border-zinc-800 bg-zinc-900 p-10 text-center text-sm text-zinc-500">
                Tidak ada voucher yang sesuai filter.
            </div>
        @endforelse
    </div>

    {{-- Modal Edit Voucher --}}
    <div x-show="modalEditVoucher" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalEditVoucher = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Edit Voucher <span class="font-mono text-yellow-400" x-text="editVoucher.no_voucher"></span></h3>
            <form :action="editVoucherUrl" method="POST" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Promo</label>
                    <input type="text" name="nama_promo" x-model="editVoucher.nama_promo" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nilai Potongan (Rp)</label>
                    <input type="number" name="nilai" x-model="editVoucher.nilai" required min="1000" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 font-mono text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Masa Berlaku Sampai</label>
                    <input type="date" name="masa_berlaku" x-model="editVoucher.masa_berlaku" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalEditVoucher = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Perbarui Voucher</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Terbitkan Voucher --}}
    <div x-show="modalVoucher" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
        <div @click.away="modalVoucher = false" class="w-full max-w-md rounded-lg border border-zinc-800 bg-zinc-900 p-6">
            <h3 class="text-lg font-bold text-white">Terbitkan Voucher Baru</h3>
            <form action="{{ route('master.voucher.store') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nomor / Kode Voucher</label>
                    <input type="text" name="no_voucher" required placeholder="PROMO25K" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 font-mono text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Promo</label>
                    <input type="text" name="nama_promo" placeholder="Diskon Akhir Pekan" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nilai Potongan (Rp)</label>
                    <input type="number" name="nilai" required min="1000" class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 font-mono text-sm text-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Masa Berlaku Sampai</label>
                    <input type="date" name="masa_berlaku" value="{{ now()->addMonth()->toDateString() }}" required class="w-full rounded-md border border-zinc-800 bg-zinc-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalVoucher = false" class="rounded-md border border-zinc-700 px-4 py-2 text-xs font-bold text-zinc-300">Batal</button>
                    <button type="submit" class="rounded-md bg-yellow-400 px-4 py-2 text-xs font-bold text-zinc-950">Simpan Voucher</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
