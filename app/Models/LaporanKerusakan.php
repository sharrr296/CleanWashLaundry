<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanKerusakan extends Model
{
    protected $fillable = [
        'no_laporan',
        'transaksi_laundry_id',
        'detail_pakaian_id',
        'kebijakan_kompensasi_id',
        'petugas_id',
        'tgl_laporan',
        'jenis_kejadian',
        'keterangan',
        'nilai_kompensasi',
    ];

    protected function casts(): array
    {
        return [
            'tgl_laporan' => 'datetime',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiLaundry::class, 'transaksi_laundry_id');
    }

    public function detailPakaian(): BelongsTo
    {
        return $this->belongsTo(DetailPakaian::class);
    }

    public function kebijakanKompensasi(): BelongsTo
    {
        return $this->belongsTo(KebijakanKompensasi::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
