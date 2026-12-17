<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HargaLayanan extends Model
{
    protected $fillable = [
        'layanan_id',
        'tingkat_kecepatan',
        'harga_per_satuan',
        'berlaku_mulai',
        'berlaku_sampai',
    ];

    protected function casts(): array
    {
        return [
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
        ];
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class);
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(TransaksiLaundry::class);
    }

    public function scopeAktifPada(Builder $query, $tanggal = null): Builder
    {
        $date = ($tanggal ? now()->parse($tanggal) : now())->toDateString();

        return $query->whereDate('berlaku_mulai', '<=', $date)
            ->where(function (Builder $q) use ($date) {
                $q->whereNull('berlaku_sampai')
                    ->orWhereDate('berlaku_sampai', '>=', $date);
            });
    }
}
