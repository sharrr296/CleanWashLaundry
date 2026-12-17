<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_pelanggans', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 50)->unique();
            $table->unsignedInteger('diskon_persen')->default(0);
            $table->boolean('boleh_bayar_setelah_ambil')->default(false);
            $table->string('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('transaksi_laundries', function (Blueprint $table): void {
            $table->unsignedInteger('diskon_tipe_persen')->default(0)->after('diskon_voucher');
            $table->unsignedBigInteger('diskon_tipe')->default(0)->after('diskon_tipe_persen');
        });

        $now = now();
        DB::table('jenis_pelanggans')->insert([
            [
                'nama' => 'Reguler',
                'diskon_persen' => 0,
                'boleh_bayar_setelah_ambil' => false,
                'keterangan' => 'Pelanggan umum, wajib melunasi tagihan sebelum pakaian diambil.',
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nama' => 'Member',
                'diskon_persen' => 10,
                'boleh_bayar_setelah_ambil' => false,
                'keterangan' => 'Pelanggan terdaftar dengan diskon otomatis per transaksi.',
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nama' => 'Tempo',
                'diskon_persen' => 0,
                'boleh_bayar_setelah_ambil' => true,
                'keterangan' => 'Mitra atau kontrak; boleh melunasi tagihan setelah pakaian diambil.',
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::table('transaksi_laundries', function (Blueprint $table): void {
            $table->dropColumn(['diskon_tipe_persen', 'diskon_tipe']);
        });

        Schema::dropIfExists('jenis_pelanggans');
    }
};
