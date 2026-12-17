<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisPelanggan extends Model
{
    protected $fillable = [
        'nama',
        'diskon_persen',
        'boleh_bayar_setelah_ambil',
        'keterangan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'diskon_persen' => 'integer',
            'boleh_bayar_setelah_ambil' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function pelanggans(): HasMany
    {
        return $this->hasMany(Pelanggan::class, 'tipe_pelanggan', 'nama');
    }
}
