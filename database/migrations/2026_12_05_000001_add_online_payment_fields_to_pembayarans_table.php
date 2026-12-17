<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->unsignedBigInteger('petugas_id')->nullable()->change();
            $table->string('status', 30)->default('Terverifikasi')->after('metode');
            $table->string('kanal', 30)->default('Kasir')->after('status');
            $table->string('nama_pengirim', 120)->nullable()->after('kanal');
            $table->string('bukti_bayar')->nullable()->after('nama_pengirim');
            $table->string('catatan_verifikasi')->nullable()->after('catatan');
        });
    }

    public function down(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropColumn([
                'status',
                'kanal',
                'nama_pengirim',
                'bukti_bayar',
                'catatan_verifikasi',
            ]);
            $table->unsignedBigInteger('petugas_id')->nullable(false)->change();
        });
    }
};
