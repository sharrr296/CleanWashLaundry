<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengantaran extends Model
{
    protected $fillable = [
        'kode_pengantaran',
        'petugas_id',
        'tgl_jadwal',
        'jenis',
        'status',
        'alasan_gagal',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tgl_jadwal' => 'datetime',
        ];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function detailPengantarans(): HasMany
    {
        return $this->hasMany(DetailPengantaran::class)->orderBy('urutan_kunjungan');
    }
}
