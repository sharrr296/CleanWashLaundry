<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('peran')->default('Kasir')->after('email');
            $table->string('no_telepon', 30)->nullable()->after('peran');
            $table->boolean('aktif')->default(true)->after('no_telepon');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['peran', 'no_telepon', 'aktif']);
        });
    }
};
