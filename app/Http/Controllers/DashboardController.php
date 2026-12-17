<?php

namespace App\Http\Controllers;

use App\Models\LaporanKerusakan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengantaran;
use App\Models\TransaksiLaundry;
use App\Models\Voucher;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $stats = [
            'total_aktif' => TransaksiLaundry::whereNotIn('status_proses', ['Diambil', 'Dibatalkan'])->count(),
            'siap_ambil' => TransaksiLaundry::where('status_proses', 'Selesai')->count(),
            'pemasukan_hari_ini' => (int) Pembayaran::whereDate('tgl_bayar', today())
                ->where('status', 'Terverifikasi')
                ->whereIn('jenis', ['UangMuka', 'Pelunasan'])
                ->sum('jumlah'),
            'pembayaran_pending' => Pembayaran::where('status', 'Menunggu Verifikasi')->count(),
            'piutang_aktif' => (int) TransaksiLaundry::whereNotIn('status_proses', ['Dibatalkan'])->sum('sisa_tagihan'),
            'pengantaran_aktif' => Pengantaran::whereIn('status', ['Menunggu', 'Diambil', 'Dalam Perjalanan', 'Gagal'])->count(),
            'voucher_aktif' => Voucher::where('status_pakai', 'Belum')->whereDate('masa_berlaku', '>=', today())->count(),
            'total_pelanggan' => Pelanggan::count(),
            'total_kerusakan' => LaporanKerusakan::count(),
        ];

        $pendingOnlinePayments = Pembayaran::with(['transaksi.pelanggan'])
            ->where('status', 'Menunggu Verifikasi')
            ->orderByDesc('tgl_bayar')
            ->take(5)
            ->get();

        $recentTransaksis = TransaksiLaundry::with(['pelanggan', 'hargaLayanan.layanan'])
            ->latest('tgl_terima')
            ->take(8)
            ->get();

        $activeDeliveries = Pengantaran::with(['petugas', 'detailPengantarans.transaksi.pelanggan'])
            ->whereIn('status', ['Menunggu', 'Diambil', 'Dalam Perjalanan', 'Gagal'])
            ->orderBy('tgl_jadwal')
            ->take(5)
            ->get();

        return view('dashboard.index', compact('user', 'stats', 'pendingOnlinePayments', 'recentTransaksis', 'activeDeliveries'));
    }
}
