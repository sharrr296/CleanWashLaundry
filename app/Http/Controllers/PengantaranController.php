<?php

namespace App\Http\Controllers;

use App\Models\DetailPengantaran;
use App\Models\Pengantaran;
use App\Models\TransaksiLaundry;
use App\Models\User;
use App\Services\CleanWashService;
use Illuminate\Http\Request;

class PengantaranController extends Controller
{
    public function __construct(private CleanWashService $service) {}

    public function index(Request $request)
    {
        $statusFilter = $request->query('status', 'semua');

        $query = Pengantaran::with([
            'petugas',
            'detailPengantarans.transaksi.pelanggan',
            'detailPengantarans.transaksi.hargaLayanan.layanan',
        ]);

        if ($statusFilter !== 'semua') {
            $query->where('status', $statusFilter);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_pengantaran', 'like', "%{$search}%")
                    ->orWhereHas('petugas', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('detailPengantarans.transaksi', fn ($t) => $t->where('no_nota', 'like', "%{$search}%")
                        ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$search}%")));
            });
        }

        $pengantarans = $query->orderByRaw("CASE WHEN status = 'Gagal' THEN 0 WHEN status = 'Dalam Perjalanan' THEN 1 WHEN status = 'Diambil' THEN 2 WHEN status = 'Menunggu' THEN 3 ELSE 4 END")
            ->orderBy('tgl_jadwal')
            ->get();

        // Transaksi yang siap diantar / dijemput (bisa digabung 1..*) dan belum terjadwal aktif
        $eligibleTransaksis = TransaksiLaundry::with(['pelanggan', 'hargaLayanan.layanan'])
            ->whereNotIn('status_proses', ['Diambil', 'Dibatalkan'])
            ->whereDoesntHave('detailPengantarans', fn ($q) => $q->whereIn('status_item', ['Menunggu', 'Dalam Perjalanan'])
                ->whereHas('pengantaran', fn ($p) => $p->whereIn('status', ['Menunggu', 'Diambil', 'Dalam Perjalanan'])))
            ->latest('tgl_terima')
            ->get();

        $kurirs = User::where('aktif', true)->where('peran', 'Kurir')->get();

        return view('pengantaran.index', compact('pengantarans', 'eligibleTransaksis', 'kurirs', 'statusFilter'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'petugas_id' => ['required', 'exists:users,id'],
            'tgl_jadwal' => ['required', 'date'],
            'jenis' => ['required', 'in:Antar,Jemput'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'transaksi_ids' => ['required', 'array', 'min:1'],
            'transaksi_ids.*' => ['exists:transaksi_laundries,id'],
        ], [
            'transaksi_ids.required' => 'Pilih minimal 1 transaksi untuk dijadwalkan dalam perjalanan kurir.',
        ]);

        $pengantaran = $this->service->buatPengantaran($validated, $request->user());

        return back()->with('success', "Jadwal pengantaran {$pengantaran->kode_pengantaran} (" . count($validated['transaksi_ids']) . ' nota) berhasil dibuat.');
    }

    public function updateStatus(Request $request, Pengantaran $pengantaran)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Menunggu,Diambil,Dalam Perjalanan,Diterima,Gagal'],
            'alasan_gagal' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->perbaruiStatusPengantaran(
            $pengantaran,
            $validated['status'],
            $validated['alasan_gagal'] ?? null,
            $request->user()
        );

        return back()->with('success', "Status pengantaran {$pengantaran->kode_pengantaran} diubah menjadi {$validated['status']}.");
    }

    public function updateItemStatus(Request $request, DetailPengantaran $detail)
    {
        $validated = $request->validate([
            'status_item' => ['required', 'in:Menunggu,Dalam Perjalanan,Diterima,Gagal'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'bayar_pelunasan' => ['nullable', 'integer', 'min:0'],
            'metode' => ['nullable', 'in:Tunai,QRIS,Transfer'],
        ]);

        $this->service->perbaruiStatusDetailPengantaran(
            $detail,
            $validated['status_item'],
            $request->user(),
            $validated['catatan'] ?? null,
            isset($validated['bayar_pelunasan']) ? (int) $validated['bayar_pelunasan'] : null,
            $validated['metode'] ?? 'Tunai'
        );

        return back()->with('success', "Status kunjungan nota {$detail->transaksi->no_nota} diperbarui menjadi {$validated['status_item']}.");
    }

    public function jadwalkanUlang(Request $request, Pengantaran $pengantaran)
    {
        $validated = $request->validate([
            'tgl_jadwal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->jadwalkanUlangPengantaran(
            $pengantaran,
            $validated['tgl_jadwal'],
            $validated['catatan'] ?? null
        );

        return back()->with('success', "Pengantaran {$pengantaran->kode_pengantaran} berhasil dijadwalkan ulang!");
    }
}
