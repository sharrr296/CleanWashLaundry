<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_laundries', function (Blueprint $table) {
            $table->id();
            $table->string('no_nota', 40)->unique();
            $table->foreignId('pelanggan_id')->constrained('pelanggans')->restrictOnDelete();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('harga_layanan_id')->constrained('harga_layanans')->restrictOnDelete();
            $table->foreignId('voucher_id')->nullable()->unique()->constrained('vouchers')->nullOnDelete();
            $table->dateTime('tgl_terima');
            $table->string('metode_serah', 30)->default('Gerai'); // Gerai, Antar-Jemput
            $table->decimal('kuantitas_awal', 8, 2);
            $table->decimal('kuantitas_final', 8, 2);
            $table->unsignedBigInteger('harga_satuan'); // Snapshot harga saat transaksi
            $table->text('catatan_khusus')->nullable();
            $table->string('status_proses', 40)->default('Diterima');
            $table->unsignedBigInteger('total_harga')->default(0);
            $table->unsignedBigInteger('diskon_voucher')->default(0);
            $table->unsignedBigInteger('total_kompensasi')->default(0);
            $table->unsignedBigInteger('biaya_pembatalan')->default(0);
            $table->unsignedBigInteger('sisa_tagihan')->default(0);
            $table->string('status_pembayaran', 30)->default('Belum Lunas'); // Belum Lunas, DP, Lunas, Bayar Setelah Ambil
            $table->timestamp('waktu_diambil')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->timestamps();
        });

        Schema::create('detail_pakaians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_laundry_id')->constrained('transaksi_laundries')->cascadeOnDelete();
            $table->string('jenis_pakaian');
            $table->string('deskripsi')->nullable();
            $table->unsignedInteger('jumlah_potong')->default(1);
            $table->string('kondisi_awal')->default('Baik');
            $table->unsignedBigInteger('nilai_estimasi')->default(0);
            $table->string('status_item', 20)->default('Normal'); // Normal, Rusak, Hilang
            $table->timestamps();
        });

        Schema::create('riwayat_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_laundry_id')->constrained('transaksi_laundries')->cascadeOnDelete();
            $table->foreignId('tahap_layanan_id')->nullable()->constrained('tahap_layanans')->nullOnDelete();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $table->string('status_nama');
            $table->timestamp('waktu');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_laundry_id')->constrained('transaksi_laundries')->cascadeOnDelete();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('tgl_bayar');
            $table->string('jenis', 30); // UangMuka, Pelunasan, Pengembalian
            $table->unsignedBigInteger('jumlah');
            $table->string('metode', 30)->default('Tunai'); // Tunai, QRIS, Transfer
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('laporan_kerusakans', function (Blueprint $table) {
            $table->id();
            $table->string('no_laporan', 40)->unique();
            $table->foreignId('transaksi_laundry_id')->constrained('transaksi_laundries')->cascadeOnDelete();
            $table->foreignId('detail_pakaian_id')->constrained('detail_pakaians')->cascadeOnDelete();
            $table->foreignId('kebijakan_kompensasi_id')->nullable()->constrained('kebijakan_kompensasis')->nullOnDelete();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('tgl_laporan');
            $table->string('jenis_kejadian', 20); // Rusak, Hilang
            $table->text('keterangan');
            $table->unsignedBigInteger('nilai_kompensasi')->default(0);
            $table->timestamps();
        });

        Schema::create('pengantarans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pengantaran', 40)->unique();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('tgl_jadwal');
            $table->string('jenis', 20)->default('Antar'); // Antar, Jemput
            $table->string('status', 30)->default('Menunggu'); // Menunggu, Diambil, Dalam Perjalanan, Diterima, Gagal
            $table->text('alasan_gagal')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('detail_pengantarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengantaran_id')->constrained('pengantarans')->cascadeOnDelete();
            $table->foreignId('transaksi_laundry_id')->constrained('transaksi_laundries')->cascadeOnDelete();
            $table->unsignedInteger('urutan_kunjungan')->default(1);
            $table->string('status_item', 30)->default('Menunggu');
            $table->string('catatan')->nullable();
            $table->timestamp('waktu_selesai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pengantarans');
        Schema::dropIfExists('pengantarans');
        Schema::dropIfExists('laporan_kerusakans');
        Schema::dropIfExists('pembayarans');
        Schema::dropIfExists('riwayat_statuses');
        Schema::dropIfExists('detail_pakaians');
        Schema::dropIfExists('transaksi_laundries');
    }
};
