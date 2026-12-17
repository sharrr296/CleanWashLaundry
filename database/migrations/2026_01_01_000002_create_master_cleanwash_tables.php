<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggans', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('no_telepon', 30);
            $table->text('alamat');
            $table->string('tipe_pelanggan')->default('Reguler'); // Reguler, Member, Tempo
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('layanans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_layanan', 30)->unique();
            $table->string('nama_layanan');
            $table->string('satuan_hitung', 20); // BERAT, JUMLAH
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('harga_layanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layanan_id')->constrained('layanans')->cascadeOnDelete();
            $table->string('tingkat_kecepatan', 30); // Reguler, Express
            $table->unsignedBigInteger('harga_per_satuan');
            $table->date('berlaku_mulai');
            $table->date('berlaku_sampai')->nullable();
            $table->timestamps();
        });

        Schema::create('tahap_layanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layanan_id')->constrained('layanans')->cascadeOnDelete();
            $table->unsignedInteger('urutan');
            $table->string('nama_tahap');
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('no_voucher', 50)->unique();
            $table->string('nama_promo')->nullable();
            $table->unsignedBigInteger('nilai');
            $table->date('masa_berlaku');
            $table->string('status_pakai', 20)->default('Belum'); // Belum, Terpakai
            $table->timestamp('digunakan_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('kebijakan_kompensasis', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_pakaian');
            $table->string('jenis_kejadian', 20); // Rusak, Hilang
            $table->unsignedInteger('persentase'); // 0-100
            $table->unsignedBigInteger('batas_maksimal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kebijakan_kompensasis');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('tahap_layanans');
        Schema::dropIfExists('harga_layanans');
        Schema::dropIfExists('layanans');
        Schema::dropIfExists('pelanggans');
    }
};
