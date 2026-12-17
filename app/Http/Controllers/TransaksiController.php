<?php

namespace App\Http\Controllers;

use App\Models\HargaLayanan;
use App\Models\JenisPelanggan;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use App\Models\Voucher;
use App\Services\CleanWashService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TransaksiController extends Controller
{
    public function __construct(private CleanWashService $service) {}

    public function index(Request $request)
    {
        $query = TransaksiLaundry::with(['pelanggan.jenisPelanggan', 'hargaLayanan.layanan', 'petugas']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('no_nota', 'like', "%{$search}%")
                    ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$search}%")
                        ->orWhere('no_telepon', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status_proses', $status);
        }

        if ($pembayaran = $request->query('pembayaran')) {
            $query->where('status_pembayaran', $pembayaran);
        }

        $transaksis = $query->latest('tgl_terima')->paginate(12)->withQueryString();

        return view('transaksi.index', compact('transaksis'));
    }

    public function create()
    {
        $pelanggans = Pelanggan::with('jenisPelanggan')->orderBy('nama')->get();
        $jenisPelanggans = JenisPelanggan::where('aktif', true)->orderBy('id')->get();
        $layanans = Layanan::with([
            'hargaLayanans' => fn ($q) => $q->aktifPada()->orderBy('tingkat_kecepatan'),
            'tahapLayanans',
        ])->where('aktif', true)->get();

        $activeVouchers = Voucher::where('status_pakai', 'Belum')
            ->whereDate('masa_berlaku', '>=', today())
            ->orderBy('nilai')
            ->get();

        return view('transaksi.create', compact('pelanggans', 'jenisPelanggans', 'layanans', 'activeVouchers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pelanggan_id' => ['required', 'exists:pelanggans,id'],
            'harga_layanan_id' => ['required', 'exists:harga_layanans,id'],
            'metode_serah' => ['required', 'in:Gerai,Antar-Jemput'],
            'kuantitas_awal' => ['required', 'numeric', 'min:0.1'],
            'no_voucher' => ['nullable', 'string', 'max:50'],
            'catatan_khusus' => ['nullable', 'string', 'max:1000'],
            'uang_muka' => ['nullable', 'integer', 'min:0'],
            'metode_pembayaran' => ['nullable', 'in:Tunai,QRIS,Transfer'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.jenis_pakaian' => ['required', 'string', 'max:100'],
            'details.*.deskripsi' => ['nullable', 'string', 'max:255'],
            'details.*.jumlah_potong' => ['required', 'integer', 'min:1'],
            'details.*.kondisi_awal' => ['required', 'string', 'max:100'],
            'details.*.nilai_estimasi' => ['nullable', 'integer', 'min:0'],
        ], [
            'details.required' => 'Minimal satu detail pakaian wajib diisi.',
            'details.*.jenis_pakaian.required' => 'Jenis pakaian pada setiap baris wajib diisi.',
        ]);

        $transaksi = $this->service->buatTransaksi($validated, $request->user());

        return redirect()
            ->route('transaksi.show', $transaksi)
            ->with('success', "Transaksi {$transaksi->no_nota} berhasil dibuat dan diteruskan ke produksi!");
    }

    public function show(TransaksiLaundry $transaksi)
    {
        $transaksi->load([
            'pelanggan',
            'petugas',
            'hargaLayanan.layanan.tahapLayanans',
            'voucher',
            'detailPakaians',
            'riwayatStatuses.petugas',
            'riwayatStatuses.tahapLayanan',
            'pembayarans.petugas',
            'laporanKerusakans.detailPakaian',
            'laporanKerusakans.kebijakanKompensasi',
            'detailPengantarans.pengantaran.petugas',
        ]);

        $hargaLayanans = HargaLayanan::with('layanan')
            ->aktifPada()
            ->get()
            ->sortBy('layanan.nama_layanan');

        return view('transaksi.show', compact('transaksi', 'hargaLayanans'));
    }

    public function bayar(Request $request, TransaksiLaundry $transaksi)
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
            'jenis' => ['required', 'in:UangMuka,Pelunasan'],
            'metode' => ['required', 'in:Tunai,QRIS,Transfer'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $this->service->catatPembayaran($transaksi, $validated, $request->user());

        return back()->with('success', 'Pembayaran sebesar Rp ' . number_format($validated['jumlah'], 0, ',', '.') . ' berhasil dicatat.');
    }

    public function verifikasiPembayaran(Request $request, Pembayaran $pembayaran)
    {
        $validated = $request->validate([
            'aksi' => ['required', 'in:terima,tolak'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:255'],
        ]);

        $disetujui = $validated['aksi'] === 'terima';
        $this->service->verifikasiPembayaranOnline(
            $pembayaran,
            $disetujui,
            $request->user(),
            $validated['catatan_verifikasi'] ?? null
        );

        return back()->with(
            'success',
            $disetujui
                ? 'Pembayaran online sebesar Rp ' . number_format($pembayaran->jumlah, 0, ',', '.') . ' telah diverifikasi dan masuk ke tagihan nota.'
                : 'Konfirmasi pembayaran online ditolak.'
        );
    }

    public function lihatBuktiPembayaran(Pembayaran $pembayaran)
    {
        if (! $pembayaran->bukti_bayar || ! Storage::disk('local')->exists($pembayaran->bukti_bayar)) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        return Storage::disk('local')->response($pembayaran->bukti_bayar);
    }

    public function refund(Request $request, TransaksiLaundry $transaksi)
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
            'metode' => ['required', 'in:Tunai,QRIS,Transfer'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $this->service->catatPengembalian(
            $transaksi,
            (int) $validated['jumlah'],
            $validated['metode'],
            $request->user(),
            $validated['catatan'] ?? null
        );

        return back()->with('success', 'Pengembalian kelebihan bayar sebesar Rp ' . number_format($validated['jumlah'], 0, ',', '.') . ' berhasil dicatat.');
    }

    public function ambil(Request $request, TransaksiLaundry $transaksi)
    {
        $validated = $request->validate([
            'bayar_pelunasan' => ['nullable', 'integer', 'min:0'],
            'metode' => ['nullable', 'in:Tunai,QRIS,Transfer'],
        ]);

        $this->service->konfirmasiPengambilan(
            $transaksi,
            $request->user(),
            $validated['bayar_pelunasan'] ?? null,
            $validated['metode'] ?? 'Tunai'
        );

        return back()->with('success', 'Pengambilan pakaian berhasil dikonfirmasi!');
    }

    public function ubahLayanan(Request $request, TransaksiLaundry $transaksi)
    {
        $validated = $request->validate([
            'harga_layanan_id' => ['required', 'exists:harga_layanans,id'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $this->service->ubahLayanan(
            $transaksi,
            (int) $validated['harga_layanan_id'],
            $request->user(),
            $validated['catatan'] ?? null
        );

        return back()->with('success', 'Layanan transaksi berhasil diperbarui beserta penyesuaian tarif.');
    }

    public function batalkan(Request $request, TransaksiLaundry $transaksi)
    {
        $validated = $request->validate([
            'alasan_batal' => ['required', 'string', 'max:500'],
        ]);

        $this->service->batalkanTransaksi($transaksi, $validated['alasan_batal'], $request->user());

        return back()->with('success', 'Transaksi berhasil dibatalkan sesuai kebijakan tahap proses.');
    }

    public function checkVoucher(Request $request)
    {
        $code = strtoupper(trim((string) $request->query('code', '')));
        if ($code === '') {
            return response()->json(['valid' => false, 'message' => 'Masukkan kode voucher.']);
        }

        $voucher = Voucher::where('no_voucher', $code)->first();
        if (! $voucher) {
            return response()->json(['valid' => false, 'message' => 'Kode voucher tidak ditemukan.']);
        }

        if ($voucher->status_pakai === 'Terpakai') {
            return response()->json(['valid' => false, 'message' => 'Voucher sudah pernah digunakan.']);
        }

        if ($voucher->masa_berlaku->endOfDay()->isPast()) {
            return response()->json(['valid' => false, 'message' => 'Voucher telah kedaluwarsa per ' . $voucher->masa_berlaku->format('d M Y') . '.']);
        }

        return response()->json([
            'valid' => true,
            'no_voucher' => $voucher->no_voucher,
            'nama_promo' => $voucher->nama_promo,
            'nilai' => (int) $voucher->nilai,
            'message' => 'Voucher valid! Potongan Rp ' . number_format($voucher->nilai, 0, ',', '.'),
        ]);
    }
}
