<?php

namespace Database\Seeders;

use App\Models\DetailPakaian;
use App\Models\DetailPengantaran;
use App\Models\HargaLayanan;
use App\Models\JenisPelanggan;
use App\Models\KebijakanKompensasi;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengantaran;
use App\Models\RiwayatStatus;
use App\Models\TahapLayanan;
use App\Models\TransaksiLaundry;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Talitha Quds (Admin)',
            'username' => 'admin',
            'email' => 'admin@cleanwash.id',
            'password' => Hash::make('password'),
            'peran' => 'Admin',
            'no_telepon' => '081234560001',
        ]);

        $kasir = User::create([
            'name' => 'Rina Maharani (Kasir)',
            'username' => 'kasir',
            'email' => 'kasir@cleanwash.id',
            'password' => Hash::make('password'),
            'peran' => 'Kasir',
            'no_telepon' => '081234560002',
        ]);

        $produksi = User::create([
            'name' => 'Budi Santoso (Produksi)',
            'username' => 'produksi',
            'email' => 'produksi@cleanwash.id',
            'password' => Hash::make('password'),
            'peran' => 'Produksi',
            'no_telepon' => '081234560003',
        ]);

        $kurir = User::create([
            'name' => 'Dimas Pratama (Kurir)',
            'username' => 'kurir',
            'email' => 'kurir@cleanwash.id',
            'password' => Hash::make('password'),
            'peran' => 'Kurir',
            'no_telepon' => '081234560004',
        ]);

        // Layanan + TahapLayanan + HargaLayanan
        $layananData = [
            [
                'kode' => 'CK',
                'nama' => 'Cuci Kering',
                'satuan' => 'BERAT',
                'deskripsi' => 'Cuci bersih dan kering lipat rapi tanpa setrika.',
                'tahap' => ['Diterima', 'Dicuci', 'Dikeringkan', 'Selesai'],
                'harga' => ['Reguler' => 6000, 'Express' => 10000],
            ],
            [
                'kode' => 'CS',
                'nama' => 'Cuci Setrika',
                'satuan' => 'BERAT',
                'deskripsi' => 'Cuci wangi, kering sempurna, dan setrika uap rapi.',
                'tahap' => ['Diterima', 'Dicuci', 'Dikeringkan', 'Disetrika', 'Selesai'],
                'harga' => ['Reguler' => 8000, 'Express' => 14000],
            ],
            [
                'kode' => 'BC',
                'nama' => 'Bed Cover',
                'satuan' => 'JUMLAH',
                'deskripsi' => 'Pencucian khusus bed cover & selimut tebal.',
                'tahap' => ['Diterima', 'Dicuci', 'Dikeringkan', 'Disetrika', 'Selesai'],
                'harga' => ['Reguler' => 25000, 'Express' => 40000],
            ],
            [
                'kode' => 'SP',
                'nama' => 'Cuci Sepatu',
                'satuan' => 'JUMLAH',
                'deskripsi' => 'Deep clean sepatu tanpa proses penyetrikaan.',
                'tahap' => ['Diterima', 'Dicuci', 'Dikeringkan', 'Selesai'],
                'harga' => ['Reguler' => 35000, 'Express' => 55000],
            ],
            [
                'kode' => 'KP',
                'nama' => 'Cuci Karpet',
                'satuan' => 'JUMLAH',
                'deskripsi' => 'Pembersihan karpet anti tungau dan pengeringan optimal.',
                'tahap' => ['Diterima', 'Dicuci', 'Dikeringkan', 'Selesai'],
                'harga' => ['Reguler' => 50000, 'Express' => 80000],
            ],
        ];

        $hargaMap = [];
        foreach ($layananData as $item) {
            $layanan = Layanan::create([
                'kode_layanan' => $item['kode'],
                'nama_layanan' => $item['nama'],
                'satuan_hitung' => $item['satuan'],
                'deskripsi' => $item['deskripsi'],
                'aktif' => true,
            ]);

            foreach ($item['tahap'] as $idx => $namaTahap) {
                TahapLayanan::create([
                    'layanan_id' => $layanan->id,
                    'urutan' => $idx + 1,
                    'nama_tahap' => $namaTahap,
                ]);
            }

            foreach ($item['harga'] as $kecepatan => $nominal) {
                $hargaMap[$item['kode'] . '_' . $kecepatan] = HargaLayanan::create([
                    'layanan_id' => $layanan->id,
                    'tingkat_kecepatan' => $kecepatan,
                    'harga_per_satuan' => $nominal,
                    'berlaku_mulai' => now()->subMonth()->toDateString(),
                    'berlaku_sampai' => now()->addYear()->toDateString(),
                ]);
            }
        }

        // Jenis Pelanggan
        foreach ([
            ['nama' => 'Reguler', 'diskon_persen' => 0, 'boleh_bayar_setelah_ambil' => false, 'keterangan' => 'Pelanggan umum, wajib melunasi tagihan sebelum pakaian diambil.'],
            ['nama' => 'Member', 'diskon_persen' => 10, 'boleh_bayar_setelah_ambil' => false, 'keterangan' => 'Pelanggan terdaftar dengan diskon otomatis per transaksi.'],
            ['nama' => 'Tempo', 'diskon_persen' => 0, 'boleh_bayar_setelah_ambil' => true, 'keterangan' => 'Mitra atau kontrak; boleh melunasi tagihan setelah pakaian diambil.'],
        ] as $jp) {
            JenisPelanggan::firstOrCreate(['nama' => $jp['nama']], $jp);
        }

        // Pelanggan
        $p1 = Pelanggan::create([
            'nama' => 'Andi Wijaya',
            'no_telepon' => '081333444555',
            'alamat' => 'Jl. Dhoho No. 45, Kota Kediri',
            'tipe_pelanggan' => 'Reguler',
            'catatan' => 'Pewangi lavender favorit.',
        ]);

        $p2 = Pelanggan::create([
            'nama' => 'Siti Rahmawati',
            'no_telepon' => '085666777888',
            'alamat' => 'Perum Mojoroto Indah Blok B-12, Kediri',
            'tipe_pelanggan' => 'Member',
            'catatan' => 'Member aktif sejak 2025.',
        ]);

        $p3 = Pelanggan::create([
            'nama' => 'Kos & Guest House Melati',
            'no_telepon' => '082111222333',
            'alamat' => 'Jl. Ahmad Yani No. 18, Kediri',
            'tipe_pelanggan' => 'Tempo',
            'catatan' => 'Mitra kontrak; boleh melunasi setelah pakaian diambil.',
        ]);

        $p4 = Pelanggan::create([
            'nama' => 'Nadia Kusuma',
            'no_telepon' => '087999888777',
            'alamat' => 'Jl. Brawijaya No. 89, Kota Kediri',
            'tipe_pelanggan' => 'Reguler',
        ]);

        // Vouchers
        Voucher::create([
            'no_voucher' => 'CLEAN10K',
            'nama_promo' => 'Diskon Pelanggan Baru',
            'nilai' => 10000,
            'masa_berlaku' => now()->addMonths(2)->toDateString(),
            'status_pakai' => 'Belum',
        ]);

        Voucher::create([
            'no_voucher' => 'HEMAT20K',
            'nama_promo' => 'Promo Weekend CleanWash',
            'nilai' => 20000,
            'masa_berlaku' => now()->addMonth()->toDateString(),
            'status_pakai' => 'Belum',
        ]);

        Voucher::create([
            'no_voucher' => 'EXPIRED5K',
            'nama_promo' => 'Promo Bulan Lalu (Kedaluwarsa)',
            'nilai' => 5000,
            'masa_berlaku' => now()->subDays(3)->toDateString(),
            'status_pakai' => 'Belum',
        ]);

        $usedVoucher = Voucher::create([
            'no_voucher' => 'USED15K',
            'nama_promo' => 'Voucher Member Spesial',
            'nilai' => 15000,
            'masa_berlaku' => now()->addMonth()->toDateString(),
            'status_pakai' => 'Terpakai',
            'digunakan_pada' => now()->subHours(5),
        ]);

        // Kebijakan Kompensasi
        $kebijakans = [
            ['jenis_pakaian' => 'Kemeja', 'jenis_kejadian' => 'Rusak', 'persentase' => 50, 'batas_maksimal' => 150000],
            ['jenis_pakaian' => 'Kemeja', 'jenis_kejadian' => 'Hilang', 'persentase' => 100, 'batas_maksimal' => 300000],
            ['jenis_pakaian' => 'Sepatu', 'jenis_kejadian' => 'Rusak', 'persentase' => 60, 'batas_maksimal' => 250000],
            ['jenis_pakaian' => 'Sepatu', 'jenis_kejadian' => 'Hilang', 'persentase' => 100, 'batas_maksimal' => 500000],
            ['jenis_pakaian' => 'Bed Cover', 'jenis_kejadian' => 'Rusak', 'persentase' => 50, 'batas_maksimal' => 200000],
            ['jenis_pakaian' => 'Umum', 'jenis_kejadian' => 'Rusak', 'persentase' => 50, 'batas_maksimal' => 100000],
            ['jenis_pakaian' => 'Umum', 'jenis_kejadian' => 'Hilang', 'persentase' => 100, 'batas_maksimal' => 250000],
        ];
        foreach ($kebijakans as $k) {
            KebijakanKompensasi::create($k);
        }

        // Sample Transaksi 1: Cuci Setrika Reguler (sedang Dicuci, pakai voucher + DP)
        $t1 = TransaksiLaundry::create([
            'no_nota' => 'CW-' . now()->format('Ymd') . '-0001',
            'pelanggan_id' => $p1->id,
            'petugas_id' => $kasir->id,
            'harga_layanan_id' => $hargaMap['CS_Reguler']->id,
            'voucher_id' => $usedVoucher->id,
            'tgl_terima' => now()->subHours(5),
            'metode_serah' => 'Gerai',
            'kuantitas_awal' => 5.00,
            'kuantitas_final' => 5.00,
            'harga_satuan' => 8000,
            'catatan_khusus' => 'Pisahkan kemeja putih.',
            'status_proses' => 'Dicuci',
            'total_harga' => 40000,
            'diskon_voucher' => 15000,
            'total_kompensasi' => 0,
            'sisa_tagihan' => 15000,
            'status_pembayaran' => 'DP',
        ]);
        DetailPakaian::create(['transaksi_laundry_id' => $t1->id, 'jenis_pakaian' => 'Kemeja', 'deskripsi' => 'Kemeja Putih Lengan Panjang', 'jumlah_potong' => 4, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 200000]);
        DetailPakaian::create(['transaksi_laundry_id' => $t1->id, 'jenis_pakaian' => 'Celana', 'deskripsi' => 'Celana Chino', 'jumlah_potong' => 3, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 180000]);
        Pembayaran::create(['transaksi_laundry_id' => $t1->id, 'petugas_id' => $kasir->id, 'tgl_bayar' => now()->subHours(5), 'jenis' => 'UangMuka', 'jumlah' => 10000, 'metode' => 'QRIS', 'catatan' => 'DP awal di kasir']);
        $tahapCs = $hargaMap['CS_Reguler']->layanan->tahapLayanans;
        RiwayatStatus::create(['transaksi_laundry_id' => $t1->id, 'tahap_layanan_id' => $tahapCs[0]->id, 'petugas_id' => $kasir->id, 'status_nama' => 'Diterima', 'waktu' => now()->subHours(5), 'keterangan' => 'Diterima di gerai']);
        RiwayatStatus::create(['transaksi_laundry_id' => $t1->id, 'tahap_layanan_id' => $tahapCs[1]->id, 'petugas_id' => $produksi->id, 'status_nama' => 'Dicuci', 'waktu' => now()->subHours(3), 'keterangan' => 'Masuk mesin cuci #2']);

        // Sample Transaksi 2: Sepatu Express (Selesai, siap diambil/diantar!)
        $t2 = TransaksiLaundry::create([
            'no_nota' => 'CW-' . now()->format('Ymd') . '-0002',
            'pelanggan_id' => $p2->id,
            'petugas_id' => $kasir->id,
            'harga_layanan_id' => $hargaMap['SP_Express']->id,
            'tgl_terima' => now()->subDay(),
            'metode_serah' => 'Antar-Jemput',
            'kuantitas_awal' => 2.00,
            'kuantitas_final' => 2.00,
            'harga_satuan' => 55000,
            'catatan_khusus' => 'Sepatu putih jangan disikat terlalu keras.',
            'status_proses' => 'Selesai',
            'total_harga' => 110000,
            'diskon_voucher' => 0,
            'total_kompensasi' => 0,
            'sisa_tagihan' => 60000,
            'status_pembayaran' => 'DP',
        ]);
        DetailPakaian::create(['transaksi_laundry_id' => $t2->id, 'jenis_pakaian' => 'Sepatu', 'deskripsi' => 'Sneakers Putih & Running Shoes', 'jumlah_potong' => 2, 'kondisi_awal' => 'Kotor bagian sol', 'nilai_estimasi' => 450000]);
        Pembayaran::create(['transaksi_laundry_id' => $t2->id, 'petugas_id' => $kasir->id, 'tgl_bayar' => now()->subDay(), 'jenis' => 'UangMuka', 'jumlah' => 50000, 'metode' => 'Transfer']);
        foreach ($hargaMap['SP_Express']->layanan->tahapLayanans as $idx => $tahap) {
            RiwayatStatus::create([
                'transaksi_laundry_id' => $t2->id,
                'tahap_layanan_id' => $tahap->id,
                'petugas_id' => $idx === 0 ? $kasir->id : $produksi->id,
                'status_nama' => $tahap->nama_tahap,
                'waktu' => now()->subHours(20 - ($idx * 4)),
                'keterangan' => 'Tahap ' . $tahap->nama_tahap,
            ]);
        }

        // Sample Transaksi 3: Pelanggan Tempo - Bed Cover (Selesai, siap diambil dengan hak bayar akhir)
        $t3 = TransaksiLaundry::create([
            'no_nota' => 'CW-' . now()->format('Ymd') . '-0003',
            'pelanggan_id' => $p3->id,
            'petugas_id' => $kasir->id,
            'harga_layanan_id' => $hargaMap['BC_Reguler']->id,
            'tgl_terima' => now()->subHours(10),
            'metode_serah' => 'Antar-Jemput',
            'kuantitas_awal' => 3.00,
            'kuantitas_final' => 3.00,
            'harga_satuan' => 25000,
            'catatan_khusus' => 'Tagihan digabung bulanan sesuai kontrak Tempo.',
            'status_proses' => 'Selesai',
            'total_harga' => 75000,
            'sisa_tagihan' => 75000,
            'status_pembayaran' => 'Belum Lunas',
        ]);
        DetailPakaian::create(['transaksi_laundry_id' => $t3->id, 'jenis_pakaian' => 'Bed Cover', 'deskripsi' => 'Bed Cover King Size', 'jumlah_potong' => 3, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 350000]);
        foreach ($hargaMap['BC_Reguler']->layanan->tahapLayanans as $idx => $tahap) {
            RiwayatStatus::create([
                'transaksi_laundry_id' => $t3->id,
                'tahap_layanan_id' => $tahap->id,
                'petugas_id' => $idx === 0 ? $kasir->id : $produksi->id,
                'status_nama' => $tahap->nama_tahap,
                'waktu' => now()->subHours(10 - ($idx * 2)),
                'keterangan' => 'Tahap ' . $tahap->nama_tahap,
            ]);
        }

        // Sample Transaksi 4: Cuci Kering (Diterima, siap ditimbang ulang / diproses)
        $t4 = TransaksiLaundry::create([
            'no_nota' => 'CW-' . now()->format('Ymd') . '-0004',
            'pelanggan_id' => $p4->id,
            'petugas_id' => $kasir->id,
            'harga_layanan_id' => $hargaMap['CK_Reguler']->id,
            'tgl_terima' => now()->subHour(),
            'metode_serah' => 'Gerai',
            'kuantitas_awal' => 3.50,
            'kuantitas_final' => 3.50,
            'harga_satuan' => 6000,
            'status_proses' => 'Diterima',
            'total_harga' => 21000,
            'sisa_tagihan' => 21000,
            'status_pembayaran' => 'Belum Lunas',
        ]);
        DetailPakaian::create(['transaksi_laundry_id' => $t4->id, 'jenis_pakaian' => 'Kaos', 'deskripsi' => 'Kaos Harian & Celana Rumah', 'jumlah_potong' => 11, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 120000]);
        RiwayatStatus::create(['transaksi_laundry_id' => $t4->id, 'tahap_layanan_id' => $hargaMap['CK_Reguler']->layanan->tahapLayanans->first()->id, 'petugas_id' => $kasir->id, 'status_nama' => 'Diterima', 'waktu' => now()->subHour(), 'keterangan' => 'Baru diterima di kasir']);

        // Sample Pengantaran Gabungan (1 perjalanan membawa 2 transaksi!)
        $dlv1 = Pengantaran::create([
            'kode_pengantaran' => 'DLV-' . now()->format('Ymd') . '-0001',
            'petugas_id' => $kurir->id,
            'tgl_jadwal' => now()->addHours(2),
            'jenis' => 'Antar',
            'status' => 'Menunggu',
            'catatan' => 'Rute Kediri Kota - Mojoroto & Ahmad Yani.',
        ]);
        DetailPengantaran::create(['pengantaran_id' => $dlv1->id, 'transaksi_laundry_id' => $t2->id, 'urutan_kunjungan' => 1, 'status_item' => 'Menunggu']);
        DetailPengantaran::create(['pengantaran_id' => $dlv1->id, 'transaksi_laundry_id' => $t3->id, 'urutan_kunjungan' => 2, 'status_item' => 'Menunggu']);
    }
}
