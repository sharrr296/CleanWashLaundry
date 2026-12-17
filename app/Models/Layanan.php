<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Layanan extends Model
{
    protected $fillable = [
        'kode_layanan',
        'nama_layanan',
        'satuan_hitung',
        'deskripsi',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function hargaLayanans(): HasMany
    {
        return $this->hasMany(HargaLayanan::class);
    }

    public function tahapLayanans(): HasMany
    {
        return $this->hasMany(TahapLayanan::class)->orderBy('urutan');
    }

    public function getUnitLabelAttribute(): string
    {
        return $this->satuan_hitung === 'BERAT' ? 'kg' : 'pcs';
    }
}
