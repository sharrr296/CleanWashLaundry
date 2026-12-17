<?php

namespace App\Services;

use App\Models\DetailPakaian;
use App\Models\DetailPengantaran;
use App\Models\HargaLayanan;
use App\Models\KebijakanKompensasi;
use App\Models\LaporanKerusakan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengantaran;
use App\Models\RiwayatStatus;
use App\Models\TahapLayanan;
use App\Models\TransaksiLaundry;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CleanWashService
{
    public function generateNoNota(): string
    {
        $prefix = 'CW-' . now()->format('Ymd') . '-';
        $latest = TransaksiLaundry::where('no_nota', 'like', $prefix . '%')
            ->orderByDesc('no_nota')
            ->value('no_nota');

        $next = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function generateNoLaporan(): string
    {
        $prefix = 'LPR-' . now()->format('Ymd') . '-';
        $latest = LaporanKerusakan::where('no_laporan', 'like', $prefix . '%')
            ->orderByDesc('no_laporan')
            ->value('no_laporan');

        $next = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function generateKodePengantaran(): string
    {
        $prefix = 'DLV-' . now()->format('Ymd') . '-';
        $latest = Pengantaran::where('kode_pengantaran', 'like', $prefix . '%')
            ->orderByDesc('kode_pengantaran')
            ->value('kode_pengantaran');

        $next = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Use Case 6, 7, 8, 9 + DP: Buat Transaksi Laundry Baru.
     */
    public function buatTransaksi(array $data, User $petugas): TransaksiLaundry
    {
        return DB::transaction(function () use ($data, $petugas) {
            $hargaLayanan = HargaLayanan::with('layanan.tahapLayanans')->findOrFail($data['harga_layanan_id']);
            $pelanggan = Pelanggan::with('jenisPelanggan')->findOrFail($data['pelanggan_id']);

            $voucher = null;
            $diskonVoucher = 0;
            if (! empty($data['no_voucher'])) {
                $voucher = Voucher::where('no_voucher', strtoupper(trim($data['no_voucher'])))->lockForUpdate()->first();
                if (! $voucher || ! $voucher->isValid()) {
                    throw ValidationException::withMessages([
                        'no_voucher' => 'Voucher tidak ditemukan, sudah terpakai, atau telah kedaluwarsa.',
                    ]);
                }
                $diskonVoucher = (int) $voucher->nilai;
            }

            $kuantitas = (float) $data['kuantitas_awal'];
            if ($hargaLayanan->layanan->satuan_hitung === 'JUMLAH' && ($kuantitas < 1 || fmod($kuantitas, 1.0) !== 0.0)) {
                throw ValidationException::withMessages([
                    'kuantitas_awal' => 'Kuantitas layanan satuan pcs harus berupa angka bulat minimal 1 (contoh: 1, 2, 3, 4).',
                ]);
            }
            $hargaSatuan = (int) $hargaLayanan->harga_per_satuan; // Snapshot harga
            $totalHarga = (int) round($kuantitas * $hargaSatuan);
            $diskonTipePersen = $pelanggan->diskonPersen();
            $diskonTipe = (int) round($totalHarga * ($diskonTipePersen / 100));

            $tahapAwal = $hargaLayanan->layanan->tahapLayanans->first();
            $statusAwal = $tahapAwal?->nama_tahap ?? 'Diterima';

            $transaksi = TransaksiLaundry::create([
                'no_nota' => $this->generateNoNota(),
                'pelanggan_id' => $pelanggan->id,
                'petugas_id' => $petugas->id,
                'harga_layanan_id' => $hargaLayanan->id,
                'voucher_id' => $voucher?->id,
                'tgl_terima' => now(),
                'metode_serah' => $data['metode_serah'] ?? 'Gerai',
                'kuantitas_awal' => $kuantitas,
                'kuantitas_final' => $kuantitas,
                'harga_satuan' => $hargaSatuan,
                'catatan_khusus' => $data['catatan_khusus'] ?? null,
                'status_proses' => $statusAwal,
                'total_harga' => $totalHarga,
                'diskon_voucher' => $diskonVoucher,
                'diskon_tipe_persen' => $diskonTipePersen,
                'diskon_tipe' => $diskonTipe,
                'total_kompensasi' => 0,
                'biaya_pembatalan' => 0,
                'sisa_tagihan' => max(0, $totalHarga - $diskonTipe - $diskonVoucher),
                'status_pembayaran' => 'Belum Lunas',
            ]);

            foreach ($data['details'] as $detail) {
                $transaksi->detailPakaians()->create([
                    'jenis_pakaian' => $detail['jenis_pakaian'],
                    'deskripsi' => $detail['deskripsi'] ?? null,
                    'jumlah_potong' => (int) ($detail['jumlah_potong'] ?? 1),
                    'kondisi_awal' => $detail['kondisi_awal'] ?? 'Baik',
                    'nilai_estimasi' => (int) ($detail['nilai_estimasi'] ?? 0),
                    'status_item' => 'Normal',
                ]);
            }

            if ($voucher) {
                $voucher->update([
                    'status_pakai' => 'Terpakai',
                    'digunakan_pada' => now(),
                ]);
            }

            RiwayatStatus::create([
                'transaksi_laundry_id' => $transaksi->id,
                'tahap_layanan_id' => $tahapAwal?->id,
                'petugas_id' => $petugas->id,
                'status_nama' => $statusAwal,
                'waktu' => now(),
                'keterangan' => 'Penerimaan laundry baru (' . ($data['metode_serah'] ?? 'Gerai') . ').',
            ]);

            $uangMuka = (int) ($data['uang_muka'] ?? 0);
            if ($uangMuka > 0) {
                $tagihanMaksimal = max(0, $totalHarga - $diskonTipe - $diskonVoucher);
                if ($uangMuka > $tagihanMaksimal) {
                    throw ValidationException::withMessages([
                        'uang_muka' => 'Nominal uang muka melebihi total tagihan setelah diskon dan voucher.',
                    ]);
                }

                Pembayaran::create([
                    'transaksi_laundry_id' => $transaksi->id,
                    'petugas_id' => $petugas->id,
                    'tgl_bayar' => now(),
                    'jenis' => $uangMuka === $tagihanMaksimal ? 'Pelunasan' : 'UangMuka',
                    'jumlah' => $uangMuka,
                    'metode' => $data['metode_pembayaran'] ?? 'Tunai',
                    'status' => 'Terverifikasi',
                    'kanal' => 'Kasir',
                    'catatan' => 'Pembayaran saat penerimaan nota.',
                ]);
            }

            $transaksi->hitungTotal();

            return $transaksi->fresh([
                'pelanggan',
                'hargaLayanan.layanan',
                'detailPakaians',
                'voucher',
                'pembayarans',
                'riwayatStatuses',
            ]);
        });
    }

    /**
     * Use Case 1: Catat Pembayaran (UangMuka / Pelunasan).
     */
    public function catatPembayaran(TransaksiLaundry $transaksi, array $data, User $petugas): Pembayaran
    {
        return DB::transaction(function () use ($transaksi, $data, $petugas) {
            $transaksi->refresh();
            if ($transaksi->status_proses === 'Dibatalkan') {
                throw ValidationException::withMessages([
                    'jumlah' => 'Pembayaran baru tidak dapat dicatat untuk transaksi yang dibatalkan.',
                ]);
            }
            if ($transaksi->sisa_tagihan <= 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Transaksi ini sudah lunas.',
                ]);
            }

            $jumlah = (int) $data['jumlah'];
            if ($jumlah <= 0 || $jumlah > $transaksi->sisa_tagihan) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah pembayaran harus antara Rp 1 dan sisa tagihan (Rp ' . number_format($transaksi->sisa_tagihan, 0, ',', '.') . ').',
                ]);
            }

            $pembayaran = Pembayaran::create([
                'transaksi_laundry_id' => $transaksi->id,
                'petugas_id' => $petugas->id,
                'tgl_bayar' => now(),
                'jenis' => $data['jenis'] ?? ($jumlah === $transaksi->sisa_tagihan ? 'Pelunasan' : 'UangMuka'),
                'jumlah' => $jumlah,
                'metode' => $data['metode'] ?? 'Tunai',
                'status' => 'Terverifikasi',
                'kanal' => 'Kasir',
                'catatan' => $data['catatan'] ?? null,
            ]);

            $transaksi->hitungTotal();

            return $pembayaran;
        });
    }

    /**
     * Verifikasi atau tolak pembayaran online pelanggan oleh Kasir/Admin.
     */
    public function verifikasiPembayaranOnline(Pembayaran $pembayaran, bool $disetujui, User $petugas, ?string $catatanVerifikasi = null): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $disetujui, $petugas, $catatanVerifikasi): Pembayaran {
            $pembayaran->refresh();
            $transaksi = $pembayaran->transaksi()->lockForUpdate()->firstOrFail();

            if ($pembayaran->status !== 'Menunggu Verifikasi') {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran ini sudah diproses sebelumnya (' . $pembayaran->status . ').',
                ]);
            }

            if ($disetujui && $pembayaran->jumlah > $transaksi->sisa_tagihan) {
                throw ValidationException::withMessages([
                    'status' => 'Nominal pembayaran melebihi sisa tagihan saat ini (Rp ' . number_format($transaksi->sisa_tagihan, 0, ',', '.') . ').',
                ]);
            }

            $pembayaran->update([
                'status' => $disetujui ? 'Terverifikasi' : 'Ditolak',
                'petugas_id' => $petugas->id,
                'catatan_verifikasi' => $catatanVerifikasi ?: ($disetujui ? 'Pembayaran online dikonfirmasi kasir.' : 'Bukti pembayaran ditolak kasir.'),
            ]);

            if ($disetujui) {
                $transaksi->hitungTotal();
                RiwayatStatus::create([
                    'transaksi_laundry_id' => $transaksi->id,
                    'tahap_layanan_id' => null,
                    'petugas_id' => $petugas->id,
                    'status_nama' => 'Pembayaran Online',
                    'waktu' => now(),
                    'keterangan' => sprintf(
                        'Pembayaran %s online (%s) sebesar Rp %s diverifikasi.',
                        $pembayaran->jenis,
                        $pembayaran->metode,
                        number_format($pembayaran->jumlah, 0, ',', '.')
                    ),
                ]);
            }

            return $pembayaran->fresh();
        });
    }

    /**
     * Catat pengembalian kelebihan bayar akibat penimbangan ulang atau kompensasi.
     */
    public function catatPengembalian(TransaksiLaundry $transaksi, int $jumlah, string $metode, User $petugas, ?string $catatan = null): Pembayaran
    {
        return DB::transaction(function () use ($transaksi, $jumlah, $metode, $petugas, $catatan) {
            $transaksi->refresh();
            $kelebihan = $transaksi->kelebihanBayar();
            if ($kelebihan <= 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Tidak ada kelebihan pembayaran yang perlu dikembalikan.',
                ]);
            }
            if ($jumlah <= 0 || $jumlah > $kelebihan) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Nominal pengembalian harus antara Rp 1 dan Rp ' . number_format($kelebihan, 0, ',', '.') . '.',
                ]);
            }

            $pembayaran = Pembayaran::create([
                'transaksi_laundry_id' => $transaksi->id,
                'petugas_id' => $petugas->id,
                'tgl_bayar' => now(),
                'jenis' => 'Pengembalian',
                'jumlah' => $jumlah,
                'metode' => $metode,
                'catatan' => $catatan ?: 'Pengembalian kelebihan pembayaran pelanggan.',
            ]);

            $transaksi->hitungTotal();

            return $pembayaran;
        });
    }

    /**
     * Use Case 11: Perbarui Status Produksi sesuai urutan TahapLayanan.
     */
    public function perbaruiStatusProduksi(TransaksiLaundry $transaksi, int $tahapLayananId, User $petugas, ?string $keterangan = null): TransaksiLaundry
    {
        return DB::transaction(function () use ($transaksi, $tahapLayananId, $petugas, $keterangan) {
            if (in_array($transaksi->status_proses, ['Selesai', 'Diambil', 'Dibatalkan'], true)) {
                throw ValidationException::withMessages([
                    'tahap_layanan_id' => 'Status produksi tidak dapat diubah karena transaksi sudah ' . $transaksi->status_proses . '.',
                ]);
            }

            $tahapBaru = TahapLayanan::findOrFail($tahapLayananId);
            $tahapBerikutnya = $transaksi->tahapBerikutnya();

            if (! $tahapBerikutnya || $tahapBaru->id !== $tahapBerikutnya->id) {
                throw ValidationException::withMessages([
                    'tahap_layanan_id' => 'Tahap produksi harus mengikuti urutan layanan. Tahap berikutnya seharusnya: ' . ($tahapBerikutnya?->nama_tahap ?? '-'),
                ]);
            }

            $transaksi->update([
                'status_proses' => $tahapBaru->nama_tahap,
            ]);

            RiwayatStatus::create([
                'transaksi_laundry_id' => $transaksi->id,
                'tahap_layanan_id' => $tahapBaru->id,
                'petugas_id' => $petugas->id,
                'status_nama' => $tahapBaru->nama_tahap,
                'waktu' => now(),
                'keterangan' => $keterangan ?: ('Tahap produksi diperbarui ke ' . $tahapBaru->nama_tahap),
            ]);

            return $transaksi->fresh();
        });
    }

    /**
     * Use Case 12: Catat Penimbangan Ulang.
     */
    public function catatPenimbanganUlang(TransaksiLaundry $transaksi, float $kuantitasFinal, User $petugas, ?string $keterangan = null): TransaksiLaundry
    {
        return DB::transaction(function () use ($transaksi, $kuantitasFinal, $petugas, $keterangan) {
            if (in_array($transaksi->status_proses, ['Selesai', 'Diambil', 'Dibatalkan'], true)) {
                throw ValidationException::withMessages([
                    'kuantitas_final' => 'Penimbangan ulang tidak diizinkan setelah transaksi selesai atau dibatalkan.',
                ]);
            }

            $transaksi->loadMissing('hargaLayanan.layanan');
            if ($transaksi->hargaLayanan->layanan->satuan_hitung === 'JUMLAH' && ($kuantitasFinal < 1 || fmod($kuantitasFinal, 1.0) !== 0.0)) {
                throw ValidationException::withMessages([
                    'kuantitas_final' => 'Kuantitas layanan satuan pcs harus berupa angka bulat minimal 1 (contoh: 1, 2, 3, 4).',
                ]);
            }

            $kuantitasLama = (float) $transaksi->kuantitas_final;
            $transaksi->kuantitas_final = $kuantitasFinal;
            $transaksi->save();
            $transaksi->hitungTotal();

            $unit = $transaksi->hargaLayanan->layanan->unit_label;
            RiwayatStatus::create([
                'transaksi_laundry_id' => $transaksi->id,
                'tahap_layanan_id' => null,
                'petugas_id' => $petugas->id,
                'status_nama' => 'Timbang Ulang',
                'waktu' => now(),
                'keterangan' => trim(sprintf(
                    'Kuantitas diperbarui dari %s %s menjadi %s %s. %s',
                    $kuantitasLama,
                    $unit,
                    $kuantitasFinal,
                    $unit,
                    $keterangan ?? ''
                )),
            ]);

            return $transaksi->fresh();
        });
    }

    /**
     * Use Case 13: Buat Laporan Kerusakan / Kehilangan & Hitung Kompensasi.
     */
    public function laporKerusakan(TransaksiLaundry $transaksi, array $data, User $petugas): LaporanKerusakan
    {
        return DB::transaction(function () use ($transaksi, $data, $petugas) {
            if (in_array($transaksi->status_proses, ['Diambil', 'Dibatalkan'], true)) {
                throw ValidationException::withMessages([
                    'detail_pakaian_id' => 'Laporan kerusakan tidak dapat dibuat karena transaksi sudah ' . $transaksi->status_proses . '.',
                ]);
            }

            $detail = DetailPakaian::where('transaksi_laundry_id', $transaksi->id)
                ->findOrFail($data['detail_pakaian_id']);

            if ($detail->status_item !== 'Normal') {
                throw ValidationException::withMessages([
                    'detail_pakaian_id' => 'Item pakaian ini sudah dilaporkan ' . $detail->status_item . '.',
                ]);
            }

            $jenisKejadian = $data['jenis_kejadian']; // Rusak / Hilang
            $kebijakan = KebijakanKompensasi::where('jenis_kejadian', $jenisKejadian)
                ->where(function ($q) use ($detail) {
                    $q->where('jenis_pakaian', $detail->jenis_pakaian)
                        ->orWhere('jenis_pakaian', 'Umum');
                })
                ->orderByRaw("CASE WHEN jenis_pakaian = 'Umum' THEN 1 ELSE 0 END")
                ->first();

            $nilaiKompensasi = $kebijakan
                ? $kebijakan->hitungNilai((int) $detail->nilai_estimasi)
                : min((int) $detail->nilai_estimasi, 100000);

            $laporan = LaporanKerusakan::create([
                'no_laporan' => $this->generateNoLaporan(),
                'transaksi_laundry_id' => $transaksi->id,
                'detail_pakaian_id' => $detail->id,
                'kebijakan_kompensasi_id' => $kebijakan?->id,
                'petugas_id' => $petugas->id,
                'tgl_laporan' => now(),
                'jenis_kejadian' => $jenisKejadian,
                'keterangan' => $data['keterangan'],
                'nilai_kompensasi' => $nilaiKompensasi,
            ]);

            $detail->update([
                'status_item' => $jenisKejadian,
            ]);

            $transaksi->total_kompensasi = (int) $transaksi->laporanKerusakans()->sum('nilai_kompensasi');
            $transaksi->save();
            $transaksi->hitungTotal();

            RiwayatStatus::create([
                'transaksi_laundry_id' => $transaksi->id,
                'tahap_layanan_id' => null,
                'petugas_id' => $petugas->id,
                'status_nama' => 'Laporan ' . $jenisKejadian,
                'waktu' => now(),
                'keterangan' => "{$detail->jenis_pakaian} ({$jenisKejadian}): kompensasi Rp " . number_format($nilaiKompensasi, 0, ',', '.'),
            ]);

            return $laporan;
        });
    }

    /**
     * Use Case 10: Ubah Layanan atau Batalkan Transaksi.
     */
    public function ubahLayanan(TransaksiLaundry $transaksi, int $hargaLayananId, User $petugas, ?string $catatan = null): TransaksiLaundry
    {
        return DB::transaction(function () use ($transaksi, $hargaLayananId, $petugas, $catatan) {
            if (! $transaksi->bisaDiubahAtauDibatalkan()) {
                throw ValidationException::withMessages([
                    'harga_layanan_id' => 'Layanan tidak dapat diubah karena transaksi sudah ' . $transaksi->status_proses . '.',
                ]);
            }

            $hargaBaru = HargaLayanan::with('layanan.tahapLayanans')->findOrFail($hargaLayananId);
            $tahapValid = $hargaBaru->layanan->tahapLayanans->pluck('nama_tahap')->contains($transaksi->status_proses);
            $statusBaru = $tahapValid ? $transaksi->status_proses : ($hargaBaru->layanan->tahapLayanans->first()?->nama_tahap ?? 'Diterima');

            $transaksi->update([
                'harga_layanan_id' => $hargaBaru->id,
                'harga_satuan' => (int) $hargaBaru->harga_per_satuan,
                'status_proses' => $statusBaru,
            ]);

            $transaksi->hitungTotal();

            RiwayatStatus::create([
                'transaksi_laundry_id' => $transaksi->id,
                'tahap_layanan_id' => null,
                'petugas_id' => $petugas->id,
                'status_nama' => 'Ganti Layanan',
                'waktu' => now(),
                'keterangan' => 'Layanan diubah ke ' . $hargaBaru->layanan->nama_layanan . ' (' . $hargaBaru->tingkat_kecepatan . '). ' . ($catatan ?? ''),
            ]);

            return $transaksi->fresh();
        });
    }

    public function batalkanTransaksi(TransaksiLaundry $transaksi, string $alasan, User $petugas): TransaksiLaundry
    {
        return DB::transaction(function () use ($transaksi, $alasan, $petugas) {
            if (! $transaksi->bisaDiubahAtauDibatalkan()) {
                throw ValidationException::withMessages([
                    'alasan_batal' => 'Transaksi tidak dapat dibatalkan karena statusnya sudah ' . $transaksi->status_proses . '.',
                ]);
            }

            // Biaya pembatalan mengikuti tahap yang sudah dikerjakan
            $tahaps = $transaksi->tahapanLayanan();
            $idx = $tahaps->search(fn (TahapLayanan $t) => $t->nama_tahap === $transaksi->status_proses);
            $rasioBiaya = match (true) {
                $idx === false || $idx === 0 => 0.0,   // Baru Diterima -> gratis batal
                $idx === 1 => 0.30,                    // Dicuci -> 30%
                default => 0.50,                       // Dikeringkan / Disetrika -> 50%
            };

            $biayaBatal = (int) round($transaksi->total_harga * $rasioBiaya);
            $terbayar = $transaksi->totalTerbayar();

            $transaksi->update([
                'status_proses' => 'Dibatalkan',
                'biaya_pembatalan' => $biayaBatal,
                'alasan_batal' => $alasan,
            ]);

            if ($terbayar > $biayaBatal) {
                Pembayaran::create([
                    'transaksi_laundry_id' => $transaksi->id,
                    'petugas_id' => $petugas->id,
                    'tgl_bayar' => now(),
                    'jenis' => 'Pengembalian',
                    'jumlah' => $terbayar - $biayaBatal,
                    'metode' => 'Tunai',
                    'catatan' => 'Pengembalian selisih uang muka akibat pembatalan.',
                ]);
            }

            $transaksi->hitungTotal();

            RiwayatStatus::create([
                'transaksi_laundry_id' => $transaksi->id,
                'tahap_layanan_id' => null,
                'petugas_id' => $petugas->id,
                'status_nama' => 'Dibatalkan',
                'waktu' => now(),
                'keterangan' => 'Dibatalkan: ' . $alasan . ' (Biaya proses: Rp ' . number_format($biayaBatal, 0, ',', '.') . ')',
            ]);

            return $transaksi->fresh();
        });
    }

    /**
     * Use Case 2: Pengambilan Pakaian (memeriksa hak bayar setelah ambil / pelunasan).
     */
    public function konfirmasiPengambilan(TransaksiLaundry $transaksi, User $petugas, ?int $bayarPelunasan = null, string $metode = 'Tunai'): TransaksiLaundry
    {
        return DB::transaction(function () use ($transaksi, $petugas, $bayarPelunasan, $metode) {
            if ($transaksi->status_proses !== 'Selesai') {
                throw ValidationException::withMessages([
                    'status_proses' => 'Pakaian hanya dapat diambil apabila statusnya sudah Selesai.',
                ]);
            }

            $transaksi->loadMissing('pelanggan');

            if ($bayarPelunasan && $bayarPelunasan > 0) {
                $this->catatPembayaran($transaksi, [
                    'jumlah' => $bayarPelunasan,
                    'jenis' => 'Pelunasan',
                    'metode' => $metode,
                    'catatan' => 'Pelunasan saat pengambilan pakaian.',
                ], $petugas);
                $transaksi->refresh();
            }

            if ($transaksi->sisa_tagihan > 0 && ! $transaksi->pelanggan->bolehBayarSetelahAmbil()) {
                throw ValidationException::withMessages([
                    'pelunasan' => 'Pelanggan tipe ' . $transaksi->pelanggan->tipe_pelanggan . ' wajib melunasi sisa tagihan Rp ' . number_format($transaksi->sisa_tagihan, 0, ',', '.') . ' sebelum pakaian diambil.',
                ]);
            }

            $transaksi->update([
                'status_proses' => 'Diambil',
                'waktu_diambil' => now(),
            ]);

            $transaksi->hitungTotal();

            RiwayatStatus::create([
                'transaksi_laundry_id' => $transaksi->id,
                'tahap_layanan_id' => null,
                'petugas_id' => $petugas->id,
                'status_nama' => 'Diambil',
                'waktu' => now(),
                'keterangan' => $transaksi->sisa_tagihan > 0
                    ? 'Pakaian diambil pelanggan Tempo (sisa tagihan dibayar setelah ambil).'
                    : 'Pakaian diambil pelanggan (Lunas).',
            ]);

            return $transaksi->fresh();
        });
    }

    /**
     * Use Case 14 & 15: Pengantaran Gabungan (1..*) & Penjadwalan Ulang.
     */
    public function buatPengantaran(array $data, User $kurir): Pengantaran
    {
        return DB::transaction(function () use ($data, $kurir) {
            $transaksiIds = array_values(array_unique($data['transaksi_ids']));
            $validCount = TransaksiLaundry::whereIn('id', $transaksiIds)
                ->whereNotIn('status_proses', ['Diambil', 'Dibatalkan'])
                ->count();

            if ($validCount !== count($transaksiIds)) {
                throw ValidationException::withMessages([
                    'transaksi_ids' => 'Terdapat transaksi yang sudah diambil atau dibatalkan sehingga tidak dapat dijadwalkan.',
                ]);
            }

            $alreadyScheduled = DetailPengantaran::whereIn('transaksi_laundry_id', $transaksiIds)
                ->whereIn('status_item', ['Menunggu', 'Dalam Perjalanan'])
                ->whereHas('pengantaran', fn ($q) => $q->whereIn('status', ['Menunggu', 'Diambil', 'Dalam Perjalanan']))
                ->exists();

            if ($alreadyScheduled) {
                throw ValidationException::withMessages([
                    'transaksi_ids' => 'Sebagian transaksi sudah terjadwal dalam pengantaran aktif.',
                ]);
            }

            $pengantaran = Pengantaran::create([
                'kode_pengantaran' => $this->generateKodePengantaran(),
                'petugas_id' => $data['petugas_id'] ?? $kurir->id,
                'tgl_jadwal' => $data['tgl_jadwal'],
                'jenis' => $data['jenis'],
                'status' => 'Menunggu',
                'catatan' => $data['catatan'] ?? null,
            ]);

            foreach ($transaksiIds as $index => $transaksiId) {
                DetailPengantaran::create([
                    'pengantaran_id' => $pengantaran->id,
                    'transaksi_laundry_id' => $transaksiId,
                    'urutan_kunjungan' => $index + 1,
                    'status_item' => 'Menunggu',
                ]);
            }

            return $pengantaran->load('detailPengantarans.transaksi.pelanggan');
        });
    }

    public function perbaruiStatusPengantaran(Pengantaran $pengantaran, string $status, ?string $alasanGagal = null, ?User $petugas = null): Pengantaran
    {
        return DB::transaction(function () use ($pengantaran, $status, $alasanGagal, $petugas) {
            if ($status === 'Gagal' && blank($alasanGagal)) {
                throw ValidationException::withMessages([
                    'alasan_gagal' => 'Alasan kegagalan wajib diisi jika status pengantaran Gagal.',
                ]);
            }

            $pengantaran->load('detailPengantarans.transaksi.pelanggan');

            if ($status === 'Diterima' && $pengantaran->jenis === 'Antar' && $petugas) {
                foreach ($pengantaran->detailPengantarans as $detail) {
                    $trx = $detail->transaksi;
                    if ($trx && $trx->status_proses === 'Selesai') {
                        if ($trx->sisa_tagihan > 0 && ! $trx->pelanggan->bolehBayarSetelahAmbil()) {
                            throw ValidationException::withMessages([
                                'status' => "Nota {$trx->no_nota} ({$trx->pelanggan->nama}) masih memiliki sisa tagihan Rp " . number_format($trx->sisa_tagihan, 0, ',', '.') . '. Konfirmasi penerimaan per-nota sambil mencatat pelunasan COD.',
                            ]);
                        }
                        $this->konfirmasiPengambilan($trx, $petugas);
                    }
                }
            }

            $pengantaran->update([
                'status' => $status,
                'alasan_gagal' => $status === 'Gagal' ? $alasanGagal : $pengantaran->alasan_gagal,
            ]);

            foreach ($pengantaran->detailPengantarans as $detail) {
                $detail->update([
                    'status_item' => $status,
                    'waktu_selesai' => in_array($status, ['Diterima', 'Gagal'], true) ? now() : null,
                ]);
            }

            return $pengantaran->fresh('detailPengantarans.transaksi');
        });
    }

    /**
     * Perbarui status satu nota (stop kunjungan) pada pengantaran gabungan (1..*).
     */
    public function perbaruiStatusDetailPengantaran(
        DetailPengantaran $detail,
        string $statusItem,
        User $petugas,
        ?string $catatan = null,
        ?int $bayarPelunasan = null,
        string $metode = 'Tunai'
    ): DetailPengantaran {
        return DB::transaction(function () use ($detail, $statusItem, $petugas, $catatan, $bayarPelunasan, $metode) {
            if ($statusItem === 'Gagal' && blank($catatan)) {
                throw ValidationException::withMessages([
                    'catatan' => 'Alasan kegagalan kunjungan wajib diisi.',
                ]);
            }

            $detail->load('pengantaran', 'transaksi.pelanggan');
            $pengantaran = $detail->pengantaran;

            if ($statusItem === 'Diterima' && $pengantaran->jenis === 'Antar') {
                $trx = $detail->transaksi;
                if ($trx && $trx->status_proses === 'Selesai') {
                    $this->konfirmasiPengambilan($trx, $petugas, $bayarPelunasan, $metode);
                }
            }

            $detail->update([
                'status_item' => $statusItem,
                'catatan' => $catatan ?: $detail->catatan,
                'waktu_selesai' => in_array($statusItem, ['Diterima', 'Gagal'], true) ? now() : null,
            ]);

            $allItems = $pengantaran->detailPengantarans()->get();
            if ($allItems->every(fn (DetailPengantaran $item) => $item->status_item === 'Diterima')) {
                $pengantaran->update(['status' => 'Diterima']);
            } elseif ($allItems->every(fn (DetailPengantaran $item) => $item->status_item === 'Gagal')) {
                $pengantaran->update([
                    'status' => 'Gagal',
                    'alasan_gagal' => $catatan ?: $pengantaran->alasan_gagal,
                ]);
            } elseif ($allItems->contains(fn (DetailPengantaran $item) => in_array($item->status_item, ['Dalam Perjalanan', 'Diterima', 'Gagal'], true))) {
                $pengantaran->update(['status' => 'Dalam Perjalanan']);
            }

            return $detail->fresh(['pengantaran', 'transaksi']);
        });
    }

    public function jadwalkanUlangPengantaran(Pengantaran $pengantaran, string $tglJadwalBaru, ?string $catatan = null): Pengantaran
    {
        return DB::transaction(function () use ($pengantaran, $tglJadwalBaru, $catatan) {
            if ($pengantaran->status !== 'Gagal') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengantaran berstatus Gagal yang dapat dijadwalkan ulang.',
                ]);
            }

            $riwayatCatatan = trim(($pengantaran->catatan ? $pengantaran->catatan . "\n" : '') .
                '[Jadwal Ulang ' . now()->format('d/m H:i') . '] Alasan gagal sebelumnya: ' . ($pengantaran->alasan_gagal ?? '-') . ($catatan ? ' | ' . $catatan : ''));

            $pengantaran->update([
                'tgl_jadwal' => $tglJadwalBaru,
                'status' => 'Menunggu',
                'catatan' => $riwayatCatatan,
            ]);

            $pengantaran->detailPengantarans()->update([
                'status_item' => 'Menunggu',
                'waktu_selesai' => null,
            ]);

            return $pengantaran->fresh();
        });
    }
}
