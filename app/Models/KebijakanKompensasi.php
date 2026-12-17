<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KebijakanKompensasi extends Model
{
    protected $fillable = [
        'jenis_pakaian',
        'jenis_kejadian',
        'persentase',
        'batas_maksimal',
    ];

    public function laporanKerusakans(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class);
    }

    public function hitungNilai(int $nilaiEstimasi): int
    {
        $nominal = (int) round(($nilaiEstimasi * $this->persentase) / 100);

        return min($nominal, (int) $this->batas_maksimal);
    }
}
