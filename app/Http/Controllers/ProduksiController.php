<?php

namespace App\Http\Controllers;

use App\Models\KebijakanKompensasi;
use App\Models\TransaksiLaundry;
use App\Services\CleanWashService;
use Illuminate\Http\Request;

class ProduksiController extends Controller
{
    public function __construct(private CleanWashService $service) {}

    public function index(Request $request)
    {
        $filterStatus = $request->query('status', 'aktif');

        $query = TransaksiLaundry::with([
            'pelanggan',
            'hargaLayanan.layanan.tahapLayanans',
            'detailPakaians',
            'riwayatStatuses',
            'laporanKerusakans',
        ]);

        if ($filterStatus === 'aktif') {
            $query->whereNotIn('status_proses', ['Selesai', 'Diambil', 'Dibatalkan']);
        } elseif ($filterStatus !== 'semua') {
            $query->where('status_proses', $filterStatus);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('no_nota', 'like', "%{$search}%")
                    ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$search}%"));
            });
        }

        $transaksis = $query->orderBy('tgl_terima')->get();
        $kebijakans = KebijakanKompensasi::all();

        return view('produksi.index', compact('transaksis', 'filterStatus', 'kebijakans'));
    }

    public function perbaruiStatus(Request $request, TransaksiLaundry $transaksi)
    {
        $validated = $request->validate([
            'tahap_layanan_id' => ['required', 'exists:tahap_layanans,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $this->service->perbaruiStatusProduksi(
            $transaksi,
            (int) $validated['tahap_layanan_id'],
            $request->user(),
            $validated['keterangan'] ?? null
        );

        return back()->with('success', "Status produksi {$transaksi->no_nota} berhasil diperbarui!");
    }

    public function timbangUlang(Request $request, TransaksiLaundry $transaksi)
    {
        $validated = $request->validate([
            'kuantitas_final' => ['required', 'numeric', 'min:0.1'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $this->service->catatPenimbanganUlang(
            $transaksi,
            (float) $validated['kuantitas_final'],
            $request->user(),
            $validated['keterangan'] ?? null
        );

        return back()->with('success', "Penimbangan ulang {$transaksi->no_nota} disimpan & tagihan disesuaikan.");
    }

    public function laporKerusakan(Request $request, TransaksiLaundry $transaksi)
    {
        $validated = $request->validate([
            'detail_pakaian_id' => ['required', 'exists:detail_pakaians,id'],
            'jenis_kejadian' => ['required', 'in:Rusak,Hilang'],
            'keterangan' => ['required', 'string', 'max:500'],
        ]);

        $laporan = $this->service->laporKerusakan($transaksi, $validated, $request->user());

        return back()->with('success', "Laporan {$laporan->no_laporan} tersimpan. Kompensasi Rp " . number_format($laporan->nilai_kompensasi, 0, ',', '.') . ' otomatis memotong tagihan.');
    }
}
