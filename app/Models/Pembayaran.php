<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $fillable = [
        'transaksi_laundry_id',
        'petugas_id',
        'tgl_bayar',
        'jenis',
        'jumlah',
        'metode',
        'status',
        'kanal',
        'nama_pengirim',
        'bukti_bayar',
        'catatan',
        'catatan_verifikasi',
    ];

    public function scopeTerverifikasi($query)
    {
        return $query->where('status', 'Terverifikasi');
    }

    protected function casts(): array
    {
        return [
            'tgl_bayar' => 'datetime',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiLaundry::class, 'transaksi_laundry_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
