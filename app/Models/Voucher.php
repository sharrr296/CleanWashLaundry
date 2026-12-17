<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Voucher extends Model
{
    protected $fillable = [
        'no_voucher',
        'nama_promo',
        'nilai',
        'masa_berlaku',
        'status_pakai',
        'digunakan_pada',
    ];

    protected function casts(): array
    {
        return [
            'masa_berlaku' => 'date',
            'digunakan_pada' => 'datetime',
        ];
    }

    public function transaksi(): HasOne
    {
        return $this->hasOne(TransaksiLaundry::class);
    }

    public function isValid(): bool
    {
        return $this->status_pakai === 'Belum'
            && $this->masa_berlaku->endOfDay()->isFuture();
    }
}
