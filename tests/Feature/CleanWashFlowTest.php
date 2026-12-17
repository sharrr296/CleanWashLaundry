<?php

namespace Tests\Feature;

use App\Models\DetailPengantaran;
use App\Models\HargaLayanan;
use App\Models\JenisPelanggan;
use App\Models\KebijakanKompensasi;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Pengantaran;
use App\Models\TransaksiLaundry;
use App\Models\User;
use App\Models\Voucher;
use App\Services\CleanWashService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CleanWashFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_landing_renders_without_nota_tracking(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('CleanWash')
            ->assertSee('Pencatatan & pembayaran terintegrasi', false)
            ->assertDontSee('Lacak nota')
            ->assertDontSee('Cek status cucian Anda')
            ->assertDontSee('Data Dummy')
            ->assertDontSee('Midtrans')
            ->assertDontSee('Alur Proses');
    }

    public function test_jumlah_pcs_services_require_whole_integers(): void
    {
        $kasir = User::where('peran', 'Kasir')->first();
        $produksi = User::where('peran', 'Produksi')->first();
        $pelanggan = Pelanggan::where('tipe_pelanggan', 'Reguler')->first();
        $hargaKarpet = HargaLayanan::whereHas('layanan', fn ($q) => $q->where('kode_layanan', 'KP'))
            ->where('tingkat_kecepatan', 'Reguler')
            ->first();

        $this->actingAs($kasir)->post('/transaksi', [
            'pelanggan_id' => $pelanggan->id,
            'harga_layanan_id' => $hargaKarpet->id,
            'metode_serah' => 'Gerai',
            'kuantitas_awal' => 3.5,
            'details' => [
                ['jenis_pakaian' => 'Karpet', 'jumlah_potong' => 3, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 200000],
            ],
        ])->assertSessionHasErrors('kuantitas_awal');

        $service = app(CleanWashService::class);
        $trxKarpet = $service->buatTransaksi([
            'pelanggan_id' => $pelanggan->id,
            'harga_layanan_id' => $hargaKarpet->id,
            'metode_serah' => 'Gerai',
            'kuantitas_awal' => 3,
            'details' => [
                ['jenis_pakaian' => 'Karpet', 'jumlah_potong' => 3, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 200000],
            ],
        ], $kasir);
        $this->assertEquals(150000, $trxKarpet->total_harga);

        $this->actingAs($produksi)->post('/produksi/' . $trxKarpet->id . '/timbang-ulang', [
            'kuantitas_final' => 2.5,
        ])->assertSessionHasErrors('kuantitas_final');

        $this->actingAs($produksi)->post('/produksi/' . $trxKarpet->id . '/timbang-ulang', [
            'kuantitas_final' => 4,
        ])->assertSessionHas('success');
        $this->assertEquals(200000, $trxKarpet->fresh()->total_harga);
    }

    public function test_role_access_control_is_enforced(): void
    {
        $admin = User::where('peran', 'Admin')->first();
        $kasir = User::where('peran', 'Kasir')->first();
        $produksi = User::where('peran', 'Produksi')->first();
        $kurir = User::where('peran', 'Kurir')->first();

        $this->actingAs($admin)->get('/kompensasi')->assertStatus(200);
        $this->actingAs($admin)->get('/transaksi/buat')->assertStatus(403);
        $this->actingAs($admin)->get('/produksi')->assertStatus(403);
        $this->actingAs($admin)->get('/pengantaran')->assertStatus(403);

        $this->actingAs($kasir)->get('/transaksi/buat')->assertStatus(200);
        $this->actingAs($kasir)->get('/pengantaran')->assertStatus(200);
        $this->actingAs($kasir)->get('/kompensasi')->assertStatus(403);
        $this->actingAs($kasir)->get('/produksi')->assertStatus(403);

        $this->actingAs($produksi)->get('/produksi')->assertStatus(200);
        $this->actingAs($produksi)->get('/transaksi/buat')->assertStatus(403);
        $this->actingAs($produksi)->get('/pengantaran')->assertStatus(403);

        $this->actingAs($kurir)->get('/pengantaran')->assertStatus(200);
        $this->actingAs($kurir)->get('/produksi')->assertStatus(403);
        $this->actingAs($kurir)->get('/transaksi/buat')->assertStatus(403);
    }

    public function test_snapshot_price_voucher_single_use_and_dp(): void
    {
        $kasir = User::where('peran', 'Kasir')->first();
        $pelanggan = Pelanggan::where('tipe_pelanggan', 'Reguler')->first();
        $hargaCs = HargaLayanan::whereHas('layanan', fn ($q) => $q->where('kode_layanan', 'CS'))
            ->where('tingkat_kecepatan', 'Reguler')
            ->first();

        $service = app(CleanWashService::class);
        $transaksi = $service->buatTransaksi([
            'pelanggan_id' => $pelanggan->id,
            'harga_layanan_id' => $hargaCs->id,
            'metode_serah' => 'Gerai',
            'kuantitas_awal' => 4,
            'no_voucher' => 'CLEAN10K',
            'uang_muka' => 10000,
            'metode_pembayaran' => 'QRIS',
            'details' => [
                ['jenis_pakaian' => 'Kemeja', 'jumlah_potong' => 4, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 200000],
            ],
        ], $kasir);

        // 4 * 8000 = 32000 - 10000 (voucher) - 10000 (DP) = 12000
        $this->assertEquals(8000, $transaksi->harga_satuan);
        $this->assertEquals(32000, $transaksi->total_harga);
        $this->assertEquals(10000, $transaksi->diskon_voucher);
        $this->assertEquals(12000, $transaksi->sisa_tagihan);
        $this->assertEquals('DP', $transaksi->status_pembayaran);

        // Voucher marked Terpakai & cannot be reused
        $voucher = Voucher::where('no_voucher', 'CLEAN10K')->first();
        $this->assertEquals('Terpakai', $voucher->status_pakai);
        $this->assertFalse($voucher->isValid());

        // Changing master rate does not alter snapshot price on existing invoice
        $hargaCs->update(['harga_per_satuan' => 15000]);
        $transaksi->refresh();
        $this->assertEquals(8000, $transaksi->harga_satuan);
        $this->assertEquals(32000, $transaksi->total_harga);

        // Reusing voucher fails
        $this->expectException(ValidationException::class);
        $service->buatTransaksi([
            'pelanggan_id' => $pelanggan->id,
            'harga_layanan_id' => $hargaCs->id,
            'metode_serah' => 'Gerai',
            'kuantitas_awal' => 2,
            'no_voucher' => 'CLEAN10K',
            'details' => [
                ['jenis_pakaian' => 'Kaos', 'jumlah_potong' => 2, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 50000],
            ],
        ], $kasir);
    }

    public function test_reweigh_production_stages_and_damage_compensation(): void
    {
        $kasir = User::where('peran', 'Kasir')->first();
        $produksi = User::where('peran', 'Produksi')->first();
        $pelanggan = Pelanggan::where('tipe_pelanggan', 'Reguler')->first();
        $sepatu = Layanan::where('kode_layanan', 'SP')->with('tahapLayanans')->first();
        $hargaSepatu = $sepatu->hargaLayanans()->where('tingkat_kecepatan', 'Reguler')->first();

        $service = app(CleanWashService::class);
        $transaksi = $service->buatTransaksi([
            'pelanggan_id' => $pelanggan->id,
            'harga_layanan_id' => $hargaSepatu->id,
            'metode_serah' => 'Gerai',
            'kuantitas_awal' => 1,
            'details' => [
                ['jenis_pakaian' => 'Sepatu', 'jumlah_potong' => 1, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 300000],
            ],
        ], $kasir);

        // Timbang ulang / penyesuaian jumlah 1 -> 2 pcs (2 * 35000 = 70000)
        $transaksi = $service->catatPenimbanganUlang($transaksi, 2, $produksi, 'Tambah 1 pasang');
        $this->assertEquals(70000, $transaksi->total_harga);

        // Lapor rusak: Sepatu Rusak policy = 60% of 300000 = 180000
        $detail = $transaksi->detailPakaians()->first();
        $laporan = $service->laporKerusakan($transaksi, [
            'detail_pakaian_id' => $detail->id,
            'jenis_kejadian' => 'Rusak',
            'keterangan' => 'Sol terkelupas saat pencucian',
        ], $produksi);

        $this->assertEquals(180000, $laporan->nilai_kompensasi);
        $transaksi->refresh();
        $this->assertEquals(180000, $transaksi->total_kompensasi);
        $this->assertEquals(0, $transaksi->sisa_tagihan);

        // Sepatu skips Disetrika: Diterima -> Dicuci -> Dikeringkan -> Selesai
        $tahaps = $sepatu->tahapLayanans->where('urutan', '>', 1)->values();
        $this->assertFalse($tahaps->pluck('nama_tahap')->contains('Disetrika'));

        foreach ($tahaps as $tahap) {
            $transaksi = $service->perbaruiStatusProduksi($transaksi, $tahap->id, $produksi);
        }
        $this->assertEquals('Selesai', $transaksi->status_proses);
    }

    public function test_pickup_tempo_vs_reguler_and_cancellation_refund(): void
    {
        $kasir = User::where('peran', 'Kasir')->first();
        $service = app(CleanWashService::class);

        // Pelanggan Tempo (t3 from seeder: status Selesai, sisa_tagihan 75000)
        $tempoTrx = TransaksiLaundry::whereHas('pelanggan', fn ($q) => $q->where('tipe_pelanggan', 'Tempo'))->first();
        $tempoTrx = $service->konfirmasiPengambilan($tempoTrx, $kasir);
        $this->assertEquals('Diambil', $tempoTrx->status_proses);
        $this->assertEquals('Bayar Setelah Ambil', $tempoTrx->status_pembayaran);

        // Pelanggan Reguler/Member unpaid cannot pick up without paying
        $memberTrx = TransaksiLaundry::whereHas('pelanggan', fn ($q) => $q->where('tipe_pelanggan', 'Member'))->first();
        try {
            $service->konfirmasiPengambilan($memberTrx, $kasir);
            $this->fail('Expected ValidationException when unpaid Member picks up');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('pelunasan', $e->errors());
        }

        // Member pays remaining & picks up
        $memberTrx = $service->konfirmasiPengambilan($memberTrx, $kasir, $memberTrx->sisa_tagihan, 'Tunai');
        $this->assertEquals('Diambil', $memberTrx->status_proses);
        $this->assertEquals('Lunas', $memberTrx->status_pembayaran);

        // Cancellation with DP refund when status is Diterima (0% fee)
        $pelanggan = Pelanggan::where('tipe_pelanggan', 'Reguler')->first();
        $hargaCk = HargaLayanan::whereHas('layanan', fn ($q) => $q->where('kode_layanan', 'CK'))->first();
        $trxCancel = $service->buatTransaksi([
            'pelanggan_id' => $pelanggan->id,
            'harga_layanan_id' => $hargaCk->id,
            'metode_serah' => 'Gerai',
            'kuantitas_awal' => 5,
            'uang_muka' => 20000,
            'details' => [
                ['jenis_pakaian' => 'Kaos', 'jumlah_potong' => 5, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 50000],
            ],
        ], $kasir);

        $trxCancel = $service->batalkanTransaksi($trxCancel, 'Pelanggan berubah pikiran', $kasir);
        $this->assertEquals('Dibatalkan', $trxCancel->status_proses);
        $this->assertEquals(0, $trxCancel->biaya_pembatalan);
        $this->assertEquals(0, $trxCancel->totalTerbayar()); // 20000 DP refunded!
    }

    public function test_grouped_delivery_failure_and_reschedule(): void
    {
        $kurir = User::where('peran', 'Kurir')->first();
        $service = app(CleanWashService::class);
        $dlv = Pengantaran::first();

        $this->assertGreaterThanOrEqual(2, $dlv->detailPengantarans()->count());

        $dlv = $service->perbaruiStatusPengantaran($dlv, 'Gagal', 'Rumah kosong');
        $this->assertEquals('Gagal', $dlv->status);

        $dlv = $service->jadwalkanUlangPengantaran($dlv, now()->addDay()->format('Y-m-d H:i:s'), 'Janji ulang jam 10 pagi');
        $this->assertEquals('Menunggu', $dlv->status);
    }

    public function test_all_authenticated_pages_render_without_errors(): void
    {
        $admin = User::where('peran', 'Admin')->first();
        $kasir = User::where('peran', 'Kasir')->first();
        $produksi = User::where('peran', 'Produksi')->first();
        $kurir = User::where('peran', 'Kurir')->first();
        $nota = TransaksiLaundry::first();

        $this->actingAs($admin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/transaksi')->assertStatus(200);
        $this->actingAs($admin)->get('/transaksi/' . $nota->id)->assertStatus(200);
        $this->actingAs($admin)->get('/pelanggan')->assertStatus(200);
        $this->actingAs($admin)->get('/layanan')->assertStatus(200);
        $this->actingAs($admin)->get('/voucher')->assertStatus(200);
        $this->actingAs($admin)->get('/kompensasi')->assertStatus(200);
        $this->actingAs($admin)->get('/laporan')->assertStatus(200);

        $this->actingAs($kasir)->get('/transaksi/buat')->assertStatus(200);
        $this->actingAs($kasir)->get('/api/voucher/check?code=CLEAN10K')
            ->assertStatus(200)
            ->assertJson(['valid' => true, 'nilai' => 10000]);
        $this->actingAs($produksi)->get('/produksi')->assertStatus(200);
        $this->actingAs($kurir)->get('/pengantaran')->assertStatus(200);
    }

    public function test_master_data_crud_and_staff_activation_work(): void
    {
        $admin = User::where('peran', 'Admin')->first();
        $kasir = User::where('peran', 'Kasir')->first();

        // Pelanggan baru tanpa transaksi bisa dihapus; yang punya transaksi ditolak
        $pelangganTanpaTrx = Pelanggan::create([
            'nama' => 'Pelanggan Sementara',
            'no_telepon' => '081200009999',
            'alamat' => 'Jl. Test No. 1',
            'tipe_pelanggan' => 'Reguler',
        ]);
        $this->actingAs($admin)->delete('/pelanggan/' . $pelangganTanpaTrx->id)->assertSessionHas('success');
        $this->assertDatabaseMissing('pelanggans', ['id' => $pelangganTanpaTrx->id]);

        $pelangganDenganTrx = TransaksiLaundry::first()->pelanggan;
        $this->actingAs($admin)->delete('/pelanggan/' . $pelangganDenganTrx->id)->assertSessionHas('error');
        $this->assertDatabaseHas('pelanggans', ['id' => $pelangganDenganTrx->id]);

        // Layanan edit & toggle aktif
        $layanan = Layanan::where('kode_layanan', 'CK')->first();
        $this->actingAs($admin)->put('/layanan/' . $layanan->id, [
            'nama_layanan' => 'Cuci Kering Kilat',
            'satuan_hitung' => 'BERAT',
            'tahap_list' => 'Diterima, Dicuci, Dikeringkan, Selesai',
            'deskripsi' => 'Updated',
            'aktif' => '1',
        ])->assertSessionHas('success');
        $this->assertEquals('Cuci Kering Kilat', $layanan->fresh()->nama_layanan);

        // Voucher unused bisa diedit & dihapus; voucher terpakai tidak bisa
        $unusedVoucher = Voucher::where('no_voucher', 'CLEAN10K')->first();
        $this->actingAs($admin)->put('/voucher/' . $unusedVoucher->id, [
            'nama_promo' => 'Promo Revisi',
            'nilai' => 12000,
            'masa_berlaku' => now()->addMonths(3)->toDateString(),
        ])->assertSessionHas('success');
        $this->assertEquals(12000, $unusedVoucher->fresh()->nilai);
        $this->actingAs($admin)->delete('/voucher/' . $unusedVoucher->id)->assertSessionHas('success');
        $this->assertDatabaseMissing('vouchers', ['id' => $unusedVoucher->id]);

        $usedVoucher = Voucher::where('status_pakai', 'Terpakai')->first();
        $this->actingAs($admin)->delete('/voucher/' . $usedVoucher->id)->assertSessionHas('error');
        $this->assertDatabaseHas('vouchers', ['id' => $usedVoucher->id]);

        // Kebijakan Kompensasi edit & hapus
        $kebijakan = KebijakanKompensasi::first();
        $this->actingAs($admin)->put('/kompensasi/' . $kebijakan->id, [
            'jenis_pakaian' => $kebijakan->jenis_pakaian,
            'jenis_kejadian' => $kebijakan->jenis_kejadian,
            'persentase' => 75,
            'batas_maksimal' => 250000,
        ])->assertSessionHas('success');
        $this->assertEquals(75, $kebijakan->fresh()->persentase);

        // Nonaktifkan petugas & verifikasi akses ditolak
        $this->actingAs($admin)->put('/petugas/' . $kasir->id, [
            'name' => $kasir->name,
            'username' => $kasir->username,
            'peran' => 'Kasir',
            'no_telepon' => $kasir->no_telepon,
            'aktif' => '0',
        ])->assertSessionHas('success');
        $this->assertFalse($kasir->fresh()->aktif);
        $this->actingAs($kasir->fresh())->get('/dashboard')->assertRedirect('/login');
    }

    public function test_per_stop_delivery_syncs_transaction_and_refund_works(): void
    {
        $kurir = User::where('peran', 'Kurir')->first();
        $kasir = User::where('peran', 'Kasir')->first();
        $dlv = Pengantaran::with('detailPengantarans.transaksi.pelanggan')->first();

        $stopMember = $dlv->detailPengantarans->first(fn (DetailPengantaran $d) => $d->transaksi->pelanggan->tipe_pelanggan === 'Member');
        $stopTempo = $dlv->detailPengantarans->first(fn (DetailPengantaran $d) => $d->transaksi->pelanggan->tipe_pelanggan === 'Tempo');

        // Stop Member belum lunas -> butuh bayar COD
        $this->actingAs($kurir)->post('/pengantaran/item/' . $stopMember->id . '/status', [
            'status_item' => 'Diterima',
            'bayar_pelunasan' => $stopMember->transaksi->sisa_tagihan,
            'metode' => 'QRIS',
        ])->assertSessionHas('success');

        $this->assertEquals('Diterima', $stopMember->fresh()->status_item);
        $this->assertEquals('Diambil', $stopMember->transaksi->fresh()->status_proses);
        $this->assertEquals('Lunas', $stopMember->transaksi->fresh()->status_pembayaran);
        $this->assertEquals('Dalam Perjalanan', $dlv->fresh()->status);

        // Stop Tempo boleh diterima tanpa bayar -> Bayar Setelah Ambil, lalu parent pengantaran jadi Diterima
        $this->actingAs($kurir)->post('/pengantaran/item/' . $stopTempo->id . '/status', [
            'status_item' => 'Diterima',
        ])->assertSessionHas('success');

        $this->assertEquals('Diterima', $stopTempo->fresh()->status_item);
        $this->assertEquals('Diambil', $stopTempo->transaksi->fresh()->status_proses);
        $this->assertEquals('Bayar Setelah Ambil', $stopTempo->transaksi->fresh()->status_pembayaran);
        $this->assertEquals('Diterima', $dlv->fresh()->status);

        // Uji pengembalian kelebihan bayar (refund) setelah timbang ulang turun
        $pelanggan = Pelanggan::where('tipe_pelanggan', 'Reguler')->first();
        $hargaCk = HargaLayanan::whereHas('layanan', fn ($q) => $q->where('kode_layanan', 'CK'))->first();
        $service = app(CleanWashService::class);
        $trx = $service->buatTransaksi([
            'pelanggan_id' => $pelanggan->id,
            'harga_layanan_id' => $hargaCk->id,
            'metode_serah' => 'Gerai',
            'kuantitas_awal' => 5,
            'uang_muka' => 30000, // 5 * 6000 = 30000 (Lunas)
            'details' => [
                ['jenis_pakaian' => 'Kaos', 'jumlah_potong' => 5, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 50000],
            ],
        ], $kasir);

        $trx = $service->catatPenimbanganUlang($trx, 3, $kasir, 'Berat aktual lebih ringan');
        $this->assertEquals(12000, $trx->kelebihanBayar()); // 30000 - 18000

        $this->actingAs($kasir)->post('/transaksi/' . $trx->id . '/refund', [
            'jumlah' => 12000,
            'metode' => 'Tunai',
        ])->assertSessionHas('success');
        $this->assertEquals(0, $trx->fresh()->kelebihanBayar());
        $this->assertEquals(18000, $trx->fresh()->totalTerbayar());
    }

    public function test_public_visitors_can_only_track_nota_and_estimate_tariff(): void
    {
        $nota = TransaksiLaundry::first()->no_nota;

        // Halaman publik hanya untuk lacak nota dan estimasi tarif
        $this->get('/?no_nota=' . $nota)
            ->assertStatus(200)
            ->assertSee($nota)
            ->assertSee('Hitung estimasi tarif')
            ->assertDontSee('Pesan sekarang')
            ->assertDontSee('Kirim bukti pembayaran');

        // Pesan dan bayar online tidak tersedia untuk pelanggan
        $this->post('/pesan-bayar', [])->assertStatus(404);
        $this->post('/lacak/' . $nota . '/bayar-online', [])->assertStatus(404);
    }

    public function test_laporan_access_control_by_role(): void
    {
        $admin = User::where('peran', 'Admin')->first();
        $kasir = User::where('peran', 'Kasir')->first();
        $produksi = User::where('peran', 'Produksi')->first();
        $kurir = User::where('peran', 'Kurir')->first();

        $this->actingAs($admin)->get('/laporan')->assertStatus(200)->assertSee('Laporan Keuangan');
        $this->actingAs($kasir)->get('/laporan')->assertStatus(403);
        $this->actingAs($kasir)->get('/voucher')->assertStatus(403);
        $this->actingAs($produksi)->get('/laporan')->assertStatus(403);
        $this->actingAs($kurir)->get('/laporan')->assertStatus(403);
    }

    public function test_admin_can_login_with_username_and_password(): void
    {
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();

        $this->post('/login', [
            'username' => 'admin',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_admin_jenis_pelanggan_settings_and_auto_discount(): void
    {
        $admin = User::where('peran', 'Admin')->first();
        $kasir = User::where('peran', 'Kasir')->first();

        // Kasir tidak boleh mengelola pengaturan jenis pelanggan
        $this->actingAs($kasir)->post('/jenis-pelanggan', [
            'nama' => 'VIP',
            'diskon_persen' => 15,
        ])->assertStatus(403);

        // Admin menambah jenis pelanggan VIP (diskon 15%, boleh bayar setelah ambil)
        $this->actingAs($admin)->post('/jenis-pelanggan', [
            'nama' => 'VIP',
            'diskon_persen' => 15,
            'boleh_bayar_setelah_ambil' => '1',
            'keterangan' => 'Pelanggan prioritas',
        ])->assertSessionHas('success');

        $vip = JenisPelanggan::where('nama', 'VIP')->first();
        $this->assertNotNull($vip);

        $pelangganVip = Pelanggan::create([
            'nama' => 'Budi VIP',
            'no_telepon' => '081234000001',
            'alamat' => 'Jl. VIP No. 1',
            'tipe_pelanggan' => 'VIP',
        ]);

        $hargaCk = HargaLayanan::whereHas('layanan', fn ($q) => $q->where('kode_layanan', 'CK'))
            ->where('tingkat_kecepatan', 'Reguler')
            ->first();

        $trx = app(CleanWashService::class)->buatTransaksi([
            'pelanggan_id' => $pelangganVip->id,
            'harga_layanan_id' => $hargaCk->id,
            'metode_serah' => 'Gerai',
            'kuantitas_awal' => 10,
            'details' => [
                ['jenis_pakaian' => 'Kemeja', 'jumlah_potong' => 10, 'kondisi_awal' => 'Baik', 'nilai_estimasi' => 100000],
            ],
        ], $kasir);

        // 10 * 6000 = 60000, diskon 15% = 9000 -> sisa 51000
        $this->assertEquals(60000, $trx->total_harga);
        $this->assertEquals(15, $trx->diskon_tipe_persen);
        $this->assertEquals(9000, $trx->diskon_tipe);
        $this->assertEquals(51000, $trx->sisa_tagihan);
        $this->assertTrue($pelangganVip->bolehBayarSetelahAmbil());

        // Rename jenis pelanggan menyinkronkan pelanggan terkait; hapus saat masih dipakai ditolak
        $this->actingAs($admin)->delete('/jenis-pelanggan/' . $vip->id)->assertSessionHas('error');
        $this->actingAs($admin)->put('/jenis-pelanggan/' . $vip->id, [
            'nama' => 'VIP Gold',
            'diskon_persen' => 20,
            'boleh_bayar_setelah_ambil' => '1',
            'aktif' => '1',
        ])->assertSessionHas('success');
        $this->assertEquals('VIP Gold', $pelangganVip->fresh()->tipe_pelanggan);
    }
}
