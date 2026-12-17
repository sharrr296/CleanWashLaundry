<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPakaian extends Model
{
    protected $fillable = [
        'transaksi_laundry_id',
        'jenis_pakaian',
        'deskripsi',
        'jumlah_potong',
        'kondisi_awal',
        'nilai_estimasi',
        'status_item',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiLaundry::class, 'transaksi_laundry_id');
    }

    public function laporanKerusakans(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class);
    }
}
