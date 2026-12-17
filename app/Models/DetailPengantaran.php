<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPengantaran extends Model
{
    protected $fillable = [
        'pengantaran_id',
        'transaksi_laundry_id',
        'urutan_kunjungan',
        'status_item',
        'catatan',
        'waktu_selesai',
    ];

    protected function casts(): array
    {
        return [
            'waktu_selesai' => 'datetime',
        ];
    }

    public function pengantaran(): BelongsTo
    {
        return $this->belongsTo(Pengantaran::class);
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiLaundry::class, 'transaksi_laundry_id');
    }
}
