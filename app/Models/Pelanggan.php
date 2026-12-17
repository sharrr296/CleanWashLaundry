<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelanggan extends Model
{
    protected $fillable = [
        'nama',
        'no_telepon',
        'alamat',
        'tipe_pelanggan',
        'catatan',
    ];

    public function jenisPelanggan(): BelongsTo
    {
        return $this->belongsTo(JenisPelanggan::class, 'tipe_pelanggan', 'nama');
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(TransaksiLaundry::class);
    }

    /**
     * Cek apakah tipe pelanggan diizinkan membayar setelah pakaian diambil.
     */
    public function bolehBayarSetelahAmbil(): bool
    {
        if ($this->jenisPelanggan) {
            return (bool) $this->jenisPelanggan->boleh_bayar_setelah_ambil;
        }

        return $this->tipe_pelanggan === 'Tempo';
    }

    /**
     * Persentase diskon otomatis berdasarkan jenis pelanggan (0-100).
     */
    public function diskonPersen(): int
    {
        return (int) ($this->jenisPelanggan?->diskon_persen ?? 0);
    }
}
