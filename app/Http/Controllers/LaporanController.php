<?php

namespace App\Http\Controllers;

use App\Models\LaporanKerusakan;
use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $dari = $request->query('dari', now()->startOfMonth()->toDateString());
        $sampai = $request->query('sampai', now()->toDateString());

        $pembayarans = Pembayaran::with(['transaksi.pelanggan', 'petugas'])
            ->where('status', 'Terverifikasi')
            ->whereDate('tgl_bayar', '>=', $dari)
            ->whereDate('tgl_bayar', '<=', $sampai)
            ->orderByDesc('tgl_bayar')
            ->get();

        $totalMasuk = (int) $pembayarans->whereIn('jenis', ['UangMuka', 'Pelunasan'])->sum('jumlah');
        $totalRefund = (int) $pembayarans->where('jenis', 'Pengembalian')->sum('jumlah');
        $pemasukanBersih = $totalMasuk - $totalRefund;

        $perMetode = [];
        foreach (['Tunai', 'QRIS', 'Transfer'] as $metode) {
            $masuk = (int) $pembayarans->where('metode', $metode)->whereIn('jenis', ['UangMuka', 'Pelunasan'])->sum('jumlah');
            $kembali = (int) $pembayarans->where('metode', $metode)->where('jenis', 'Pengembalian')->sum('jumlah');
            $perMetode[$metode] = [
                'masuk' => $masuk,
                'keluar' => $kembali,
                'bersih' => $masuk - $kembali,
            ];
        }

        $transaksisPeriode = TransaksiLaundry::with(['hargaLayanan.layanan'])
            ->whereDate('tgl_terima', '>=', $dari)
            ->whereDate('tgl_terima', '<=', $sampai)
            ->get();

        $rekapLayanan = $transaksisPeriode
            ->where('status_proses', '!=', 'Dibatalkan')
            ->groupBy(fn (TransaksiLaundry $t) => $t->hargaLayanan->layanan->nama_layanan)
            ->map(function ($group, string $namaLayanan) {
                $first = $group->first();

                return [
                    'nama' => $namaLayanan,
                    'unit' => $first->hargaLayanan->layanan->unit_label,
                    'jumlah_nota' => $group->count(),
                    'total_kuantitas' => (float) $group->sum('kuantitas_final'),
                    'total_omzet' => (int) $group->sum('total_harga'),
                ];
            })
            ->sortByDesc('total_omzet')
            ->values();

        $piutangAktif = TransaksiLaundry::with(['pelanggan', 'hargaLayanan.layanan'])
            ->where('status_proses', '!=', 'Dibatalkan')
            ->where('sisa_tagihan', '>', 0)
            ->orderByDesc('tgl_terima')
            ->get();

        $laporanKerusakans = LaporanKerusakan::with(['transaksi', 'detailPakaian', 'petugas'])
            ->whereDate('tgl_laporan', '>=', $dari)
            ->whereDate('tgl_laporan', '<=', $sampai)
            ->orderByDesc('tgl_laporan')
            ->get();

        $ringkasan = [
            'total_masuk' => $totalMasuk,
            'total_refund' => $totalRefund,
            'pemasukan_bersih' => $pemasukanBersih,
            'jumlah_transaksi' => $transaksisPeriode->count(),
            'transaksi_batal' => $transaksisPeriode->where('status_proses', 'Dibatalkan')->count(),
            'total_piutang' => (int) $piutangAktif->sum('sisa_tagihan'),
            'total_kompensasi' => (int) $laporanKerusakans->sum('nilai_kompensasi'),
            'jumlah_kerusakan' => $laporanKerusakans->count(),
        ];

        return view('laporan.index', compact(
            'dari',
            'sampai',
            'ringkasan',
            'perMetode',
            'rekapLayanan',
            'piutangAktif',
            'laporanKerusakans',
            'pembayarans'
        ));
    }
}
