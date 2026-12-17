<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 50)->nullable()->after('name');
            $table->string('email')->nullable()->change();
        });

        $usedUsernames = [];
        $users = DB::table('users')->orderBy('id')->get(['id', 'email']);

        foreach ($users as $user) {
            $base = $user->email ? Str::before(strtolower($user->email), '@') : 'user' . $user->id;
            $base = preg_replace('/[^a-z0-9_-]/', '', $base) ?: 'user' . $user->id;
            $candidate = $base;
            $suffix = 1;

            while (in_array($candidate, $usedUsernames, true)) {
                $candidate = $base . $suffix;
                $suffix++;
            }

            $usedUsernames[] = $candidate;

            DB::table('users')
                ->where('id', $user->id)
                ->update(['username' => $candidate]);
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 50)->nullable(false)->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
