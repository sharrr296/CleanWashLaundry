<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PengantaranController;
use App\Http\Controllers\ProduksiController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

// Halaman Publik & Pelacakan Status Nota Pelanggan
Route::get('/', [PublicController::class, 'index'])->name('landing');

// Autentikasi Petugas
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Area Sistem Terproteksi
Route::middleware(['auth', 'role'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Transaksi Laundry (Semua petugas bisa melihat; hanya Kasir yang membuat/mengelola transaksi, pembayaran & pengambilan)
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::get('/transaksi/buat', [TransaksiController::class, 'create'])
        ->middleware('role:Kasir')
        ->name('transaksi.create');
    Route::post('/transaksi', [TransaksiController::class, 'store'])
        ->middleware('role:Kasir')
        ->name('transaksi.store');
    Route::get('/transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
    Route::post('/transaksi/{transaksi}/bayar', [TransaksiController::class, 'bayar'])
        ->middleware('role:Kasir')
        ->name('transaksi.bayar');
    Route::post('/pembayaran/{pembayaran}/verifikasi', [TransaksiController::class, 'verifikasiPembayaran'])
        ->middleware('role:Kasir')
        ->name('pembayaran.verifikasi');
    Route::get('/pembayaran/{pembayaran}/bukti', [TransaksiController::class, 'lihatBuktiPembayaran'])
        ->middleware('role:Admin,Kasir')
        ->name('pembayaran.bukti');
    Route::post('/transaksi/{transaksi}/refund', [TransaksiController::class, 'refund'])
        ->middleware('role:Kasir')
        ->name('transaksi.refund');
    Route::post('/transaksi/{transaksi}/ambil', [TransaksiController::class, 'ambil'])
        ->middleware('role:Kasir')
        ->name('transaksi.ambil');
    Route::post('/transaksi/{transaksi}/ubah-layanan', [TransaksiController::class, 'ubahLayanan'])
        ->middleware('role:Kasir')
        ->name('transaksi.ubah-layanan');
    Route::post('/transaksi/{transaksi}/batalkan', [TransaksiController::class, 'batalkan'])
        ->middleware('role:Kasir')
        ->name('transaksi.batalkan');

    // API Check Voucher Live
    Route::get('/api/voucher/check', [TransaksiController::class, 'checkVoucher'])->name('api.voucher.check');

    // Produksi (khusus Petugas Produksi)
    Route::middleware('role:Produksi')->prefix('produksi')->name('produksi.')->group(function () {
        Route::get('/', [ProduksiController::class, 'index'])->name('index');
        Route::post('/{transaksi}/status', [ProduksiController::class, 'perbaruiStatus'])->name('status');
        Route::post('/{transaksi}/timbang-ulang', [ProduksiController::class, 'timbangUlang'])->name('timbang-ulang');
        Route::post('/{transaksi}/kerusakan', [ProduksiController::class, 'laporKerusakan'])->name('kerusakan');
    });

    // Pengantaran & Kurir (khusus Kurir & Kasir)
    Route::middleware('role:Kurir,Kasir')->prefix('pengantaran')->name('pengantaran.')->group(function () {
        Route::get('/', [PengantaranController::class, 'index'])->name('index');
        Route::post('/', [PengantaranController::class, 'store'])->name('store');
        Route::post('/{pengantaran}/status', [PengantaranController::class, 'updateStatus'])->name('status');
        Route::post('/item/{detail}/status', [PengantaranController::class, 'updateItemStatus'])->name('item.status');
        Route::post('/{pengantaran}/jadwalkan-ulang', [PengantaranController::class, 'jadwalkanUlang'])->name('jadwalkan-ulang');
    });

    // Laporan Keuangan & Operasional (khusus Admin)
    Route::get('/laporan', [LaporanController::class, 'index'])
        ->middleware('role:Admin')
        ->name('laporan.index');

    // Master Data
    Route::middleware('role:Admin,Kasir')->group(function () {
        Route::get('/pelanggan', [MasterDataController::class, 'pelanggans'])->name('master.pelanggan');
        Route::post('/pelanggan', [MasterDataController::class, 'storePelanggan'])->name('master.pelanggan.store');
        Route::put('/pelanggan/{pelanggan}', [MasterDataController::class, 'updatePelanggan'])->name('master.pelanggan.update');
        Route::delete('/pelanggan/{pelanggan}', [MasterDataController::class, 'destroyPelanggan'])->name('master.pelanggan.destroy');

        Route::get('/layanan', [MasterDataController::class, 'layanans'])->name('master.layanan');
    });

    Route::middleware('role:Admin')->group(function () {
        Route::get('/voucher', [MasterDataController::class, 'vouchers'])->name('master.voucher');
        Route::post('/voucher', [MasterDataController::class, 'storeVoucher'])->name('master.voucher.store');
        Route::put('/voucher/{voucher}', [MasterDataController::class, 'updateVoucher'])->name('master.voucher.update');
        Route::delete('/voucher/{voucher}', [MasterDataController::class, 'destroyVoucher'])->name('master.voucher.destroy');

        Route::post('/jenis-pelanggan', [MasterDataController::class, 'storeJenisPelanggan'])->name('master.jenis-pelanggan.store');
        Route::put('/jenis-pelanggan/{jenisPelanggan}', [MasterDataController::class, 'updateJenisPelanggan'])->name('master.jenis-pelanggan.update');
        Route::delete('/jenis-pelanggan/{jenisPelanggan}', [MasterDataController::class, 'destroyJenisPelanggan'])->name('master.jenis-pelanggan.destroy');

        Route::post('/layanan', [MasterDataController::class, 'storeLayanan'])->name('master.layanan.store');
        Route::put('/layanan/{layanan}', [MasterDataController::class, 'updateLayanan'])->name('master.layanan.update');
        Route::post('/layanan/{layanan}/harga', [MasterDataController::class, 'storeHargaLayanan'])->name('master.layanan.harga');
        Route::get('/kompensasi', [MasterDataController::class, 'kompensasi'])->name('master.kompensasi');
        Route::post('/kompensasi', [MasterDataController::class, 'storeKompensasi'])->name('master.kompensasi.store');
        Route::put('/kompensasi/{kebijakan}', [MasterDataController::class, 'updateKompensasi'])->name('master.kompensasi.update');
        Route::delete('/kompensasi/{kebijakan}', [MasterDataController::class, 'destroyKompensasi'])->name('master.kompensasi.destroy');
        Route::post('/petugas', [MasterDataController::class, 'storePetugas'])->name('master.petugas.store');
        Route::put('/petugas/{user}', [MasterDataController::class, 'updatePetugas'])->name('master.petugas.update');
    });
});
