<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransaksiLaundry extends Model
{
    protected $fillable = [
        'no_nota',
        'pelanggan_id',
        'petugas_id',
        'harga_layanan_id',
        'voucher_id',
        'tgl_terima',
        'metode_serah',
        'kuantitas_awal',
        'kuantitas_final',
        'harga_satuan',
        'catatan_khusus',
        'status_proses',
        'total_harga',
        'diskon_voucher',
        'diskon_tipe_persen',
        'diskon_tipe',
        'total_kompensasi',
        'biaya_pembatalan',
        'sisa_tagihan',
        'status_pembayaran',
        'waktu_diambil',
        'alasan_batal',
    ];

    protected function casts(): array
    {
        return [
            'tgl_terima' => 'datetime',
            'waktu_diambil' => 'datetime',
            'kuantitas_awal' => 'decimal:2',
            'kuantitas_final' => 'decimal:2',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function hargaLayanan(): BelongsTo
    {
        return $this->belongsTo(HargaLayanan::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function detailPakaians(): HasMany
    {
        return $this->hasMany(DetailPakaian::class);
    }

    public function riwayatStatuses(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class)->orderBy('waktu');
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class)->orderBy('tgl_bayar');
    }

    public function laporanKerusakans(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class)->orderBy('tgl_laporan', 'desc');
    }

    public function detailPengantarans(): HasMany
    {
        return $this->hasMany(DetailPengantaran::class);
    }

    /**
     * Hitung total pembayaran bersih (masuk dikurangi pengembalian) yang sudah terverifikasi.
     */
    public function totalTerbayar(): int
    {
        $masuk = (int) $this->pembayarans()
            ->where('status', 'Terverifikasi')
            ->whereIn('jenis', ['UangMuka', 'Pelunasan'])
            ->sum('jumlah');

        $kembali = (int) $this->pembayarans()
            ->where('status', 'Terverifikasi')
            ->where('jenis', 'Pengembalian')
            ->sum('jumlah');

        return max(0, $masuk - $kembali);
    }

    /**
     * Hitung total pembayaran online yang masih menunggu verifikasi kasir.
     */
    public function totalMenungguVerifikasi(): int
    {
        return (int) $this->pembayarans()
            ->where('status', 'Menunggu Verifikasi')
            ->whereIn('jenis', ['UangMuka', 'Pelunasan'])
            ->sum('jumlah');
    }

    /**
     * Hitung tagihan bersih setelah voucher, kompensasi, atau biaya pembatalan.
     */
    public function tagihanBersih(): int
    {
        if ($this->status_proses === 'Dibatalkan') {
            return (int) $this->biaya_pembatalan;
        }

        return max(
            0,
            (int) $this->total_harga - (int) $this->diskon_tipe - (int) $this->diskon_voucher - (int) $this->total_kompensasi
        );
    }

    /**
     * Hitung kelebihan bayar yang perlu dikembalikan ke pelanggan (jika ada).
     */
    public function kelebihanBayar(): int
    {
        return max(0, $this->totalTerbayar() - $this->tagihanBersih());
    }

    /**
     * Hitung ulang total harga dan sisa tagihan sesuai aturan bisnis CleanWash.
     */
    public function hitungTotal(): void
    {
        if ($this->status_proses !== 'Dibatalkan') {
            $this->total_harga = (int) round((float) $this->kuantitas_final * (int) $this->harga_satuan);
            $this->diskon_tipe = (int) round($this->total_harga * ((int) $this->diskon_tipe_persen / 100));
        }

        $tagihanBersih = $this->tagihanBersih();
        $terbayar = $this->totalTerbayar();
        $this->sisa_tagihan = max(0, $tagihanBersih - $terbayar);

        if ($this->sisa_tagihan === 0) {
            $this->status_pembayaran = 'Lunas';
        } elseif ($this->status_proses === 'Diambil' && $this->pelanggan?->bolehBayarSetelahAmbil()) {
            $this->status_pembayaran = 'Bayar Setelah Ambil';
        } elseif ($terbayar > 0) {
            $this->status_pembayaran = 'DP';
        } else {
            $this->status_pembayaran = 'Belum Lunas';
        }

        $this->save();
    }

    public function tahapanLayanan()
    {
        return $this->hargaLayanan?->layanan?->tahapLayanans()->orderBy('urutan')->get() ?? collect();
    }

    public function tahapBerikutnya(): ?TahapLayanan
    {
        $tahaps = $this->tahapanLayanan();
        if ($tahaps->isEmpty()) {
            return null;
        }

        $currentIndex = $tahaps->search(fn (TahapLayanan $t) => $t->nama_tahap === $this->status_proses);
        if ($currentIndex === false) {
            return $tahaps->first();
        }

        return $tahaps->get($currentIndex + 1);
    }

    public function bisaDiubahAtauDibatalkan(): bool
    {
        return ! in_array($this->status_proses, ['Selesai', 'Diambil', 'Dibatalkan'], true);
    }
}
