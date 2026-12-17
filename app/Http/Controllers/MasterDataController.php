<?php

namespace App\Http\Controllers;

use App\Models\HargaLayanan;
use App\Models\JenisPelanggan;
use App\Models\KebijakanKompensasi;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\TahapLayanan;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class MasterDataController extends Controller
{
    // === PELANGGAN ===
    public function pelanggans(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $pelanggans = Pelanggan::with('jenisPelanggan')
            ->withCount('transaksis')
            ->when($search, fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $jenisPelanggans = JenisPelanggan::withCount('pelanggans')->orderBy('id')->get();
        $activeJenisPelanggans = $jenisPelanggans->where('aktif', true)->values();

        return view('master.pelanggan', compact('pelanggans', 'search', 'jenisPelanggans', 'activeJenisPelanggans'));
    }

    public function storePelanggan(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'no_telepon' => ['required', 'string', 'max:30'],
            'alamat' => ['required', 'string', 'max:500'],
            'tipe_pelanggan' => ['required', 'string', Rule::exists('jenis_pelanggans', 'nama')->where('aktif', true)],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $pelanggan = Pelanggan::create($validated)->load('jenisPelanggan');

        if ($request->expectsJson()) {
            return response()->json(['pelanggan' => $pelanggan, 'message' => 'Pelanggan berhasil ditambahkan.']);
        }

        return back()->with('success', "Pelanggan {$pelanggan->nama} berhasil ditambahkan.");
    }

    public function updatePelanggan(Request $request, Pelanggan $pelanggan)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'no_telepon' => ['required', 'string', 'max:30'],
            'alamat' => ['required', 'string', 'max:500'],
            'tipe_pelanggan' => ['required', 'string', Rule::exists('jenis_pelanggans', 'nama')],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $pelanggan->update($validated);

        return back()->with('success', "Data pelanggan {$pelanggan->nama} diperbarui.");
    }

    public function destroyPelanggan(Pelanggan $pelanggan)
    {
        if ($pelanggan->transaksis()->exists()) {
            return back()->with('error', "Pelanggan {$pelanggan->nama} tidak dapat dihapus karena sudah memiliki riwayat transaksi.");
        }

        $nama = $pelanggan->nama;
        $pelanggan->delete();

        return back()->with('success', "Pelanggan {$nama} berhasil dihapus.");
    }

    // === PENGATURAN JENIS PELANGGAN (ADMIN) ===
    public function storeJenisPelanggan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50', 'unique:jenis_pelanggans,nama'],
            'diskon_persen' => ['required', 'integer', 'min:0', 'max:100'],
            'boleh_bayar_setelah_ambil' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $jenis = JenisPelanggan::create([
            'nama' => trim($validated['nama']),
            'diskon_persen' => $validated['diskon_persen'],
            'boleh_bayar_setelah_ambil' => $request->boolean('boleh_bayar_setelah_ambil'),
            'keterangan' => $validated['keterangan'] ?? null,
            'aktif' => true,
        ]);

        return back()->with('success', "Jenis pelanggan {$jenis->nama} berhasil ditambahkan.");
    }

    public function updateJenisPelanggan(Request $request, JenisPelanggan $jenisPelanggan): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50', Rule::unique('jenis_pelanggans', 'nama')->ignore($jenisPelanggan->id)],
            'diskon_persen' => ['required', 'integer', 'min:0', 'max:100'],
            'boleh_bayar_setelah_ambil' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $aktif = $request->boolean('aktif');
        if (! $aktif && JenisPelanggan::where('aktif', true)->where('id', '!=', $jenisPelanggan->id)->count() === 0) {
            return back()->with('error', 'Minimal harus ada satu jenis pelanggan yang aktif.');
        }

        $namaBaru = trim($validated['nama']);
        $namaLama = $jenisPelanggan->nama;

        DB::transaction(function () use ($jenisPelanggan, $validated, $namaBaru, $namaLama, $aktif, $request): void {
            $jenisPelanggan->update([
                'nama' => $namaBaru,
                'diskon_persen' => $validated['diskon_persen'],
                'boleh_bayar_setelah_ambil' => $request->boolean('boleh_bayar_setelah_ambil'),
                'keterangan' => $validated['keterangan'] ?? null,
                'aktif' => $aktif,
            ]);

            if ($namaLama !== $namaBaru) {
                Pelanggan::where('tipe_pelanggan', $namaLama)->update(['tipe_pelanggan' => $namaBaru]);
            }
        });

        return back()->with('success', "Pengaturan jenis pelanggan {$namaBaru} berhasil diperbarui.");
    }

    public function destroyJenisPelanggan(JenisPelanggan $jenisPelanggan): RedirectResponse
    {
        if ($jenisPelanggan->pelanggans()->exists()) {
            return back()->with('error', "Jenis pelanggan {$jenisPelanggan->nama} masih digunakan oleh data pelanggan dan tidak dapat dihapus.");
        }

        if (JenisPelanggan::count() <= 1) {
            return back()->with('error', 'Minimal harus tersisa satu jenis pelanggan di sistem.');
        }

        $nama = $jenisPelanggan->nama;
        $jenisPelanggan->delete();

        return back()->with('success', "Jenis pelanggan {$nama} berhasil dihapus.");
    }

    // === LAYANAN & HARGA ===
    public function layanans()
    {
        $layanans = Layanan::with([
            'hargaLayanans' => fn ($q) => $q->orderByDesc('berlaku_mulai'),
            'tahapLayanans',
        ])->orderBy('kode_layanan')->get();

        return view('master.layanan', compact('layanans'));
    }

    public function storeLayanan(Request $request)
    {
        $validated = $request->validate([
            'kode_layanan' => ['required', 'string', 'max:20', 'unique:layanans,kode_layanan'],
            'nama_layanan' => ['required', 'string', 'max:100'],
            'satuan_hitung' => ['required', 'in:BERAT,JUMLAH'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'tahap_list' => ['required', 'string'], // comma-separated stages
            'harga_reguler' => ['required', 'integer', 'min:500'],
            'harga_express' => ['nullable', 'integer', 'min:500'],
        ]);

        $layanan = Layanan::create([
            'kode_layanan' => strtoupper(trim($validated['kode_layanan'])),
            'nama_layanan' => $validated['nama_layanan'],
            'satuan_hitung' => $validated['satuan_hitung'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'aktif' => true,
        ]);

        $tahaps = array_values(array_filter(array_map('trim', explode(',', $validated['tahap_list']))));
        foreach ($tahaps as $idx => $namaTahap) {
            TahapLayanan::create([
                'layanan_id' => $layanan->id,
                'urutan' => $idx + 1,
                'nama_tahap' => $namaTahap,
            ]);
        }

        HargaLayanan::create([
            'layanan_id' => $layanan->id,
            'tingkat_kecepatan' => 'Reguler',
            'harga_per_satuan' => $validated['harga_reguler'],
            'berlaku_mulai' => today()->toDateString(),
            'berlaku_sampai' => now()->addYear()->toDateString(),
        ]);

        if (! empty($validated['harga_express'])) {
            HargaLayanan::create([
                'layanan_id' => $layanan->id,
                'tingkat_kecepatan' => 'Express',
                'harga_per_satuan' => $validated['harga_express'],
                'berlaku_mulai' => today()->toDateString(),
                'berlaku_sampai' => now()->addYear()->toDateString(),
            ]);
        }

        return back()->with('success', "Layanan {$layanan->nama_layanan} beserta tarif dan tahapan berhasil ditambahkan.");
    }

    public function updateLayanan(Request $request, Layanan $layanan)
    {
        $validated = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:100'],
            'satuan_hitung' => ['required', 'in:BERAT,JUMLAH'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'tahap_list' => ['required', 'string'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $layanan->update([
            'nama_layanan' => $validated['nama_layanan'],
            'satuan_hitung' => $validated['satuan_hitung'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'aktif' => $request->boolean('aktif'),
        ]);

        $tahaps = array_values(array_filter(array_map('trim', explode(',', $validated['tahap_list']))));
        if (! empty($tahaps)) {
            $existing = $layanan->tahapLayanans()->orderBy('urutan')->get()->values();
            foreach ($tahaps as $idx => $namaTahap) {
                $row = $existing->get($idx);
                if ($row) {
                    $row->update(['urutan' => $idx + 1, 'nama_tahap' => $namaTahap]);
                } else {
                    TahapLayanan::create([
                        'layanan_id' => $layanan->id,
                        'urutan' => $idx + 1,
                        'nama_tahap' => $namaTahap,
                    ]);
                }
            }
            if ($existing->count() > count($tahaps)) {
                $existing->slice(count($tahaps))->each->delete();
            }
        }

        return back()->with('success', "Layanan {$layanan->nama_layanan} berhasil diperbarui.");
    }

    public function storeHargaLayanan(Request $request, Layanan $layanan)
    {
        $validated = $request->validate([
            'tingkat_kecepatan' => ['required', 'in:Reguler,Express'],
            'harga_per_satuan' => ['required', 'integer', 'min:500'],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
        ]);

        // Tutup periode tarif lama jika masih terbuka agar tidak tumpang tindih
        HargaLayanan::where('layanan_id', $layanan->id)
            ->where('tingkat_kecepatan', $validated['tingkat_kecepatan'])
            ->where(function ($q) use ($validated) {
                $q->whereNull('berlaku_sampai')
                    ->orWhereDate('berlaku_sampai', '>=', $validated['berlaku_mulai']);
            })
            ->update([
                'berlaku_sampai' => now()->parse($validated['berlaku_mulai'])->subDay()->toDateString(),
            ]);

        HargaLayanan::create([
            'layanan_id' => $layanan->id,
            'tingkat_kecepatan' => $validated['tingkat_kecepatan'],
            'harga_per_satuan' => $validated['harga_per_satuan'],
            'berlaku_mulai' => $validated['berlaku_mulai'],
            'berlaku_sampai' => $validated['berlaku_sampai'] ?? null,
        ]);

        return back()->with('success', "Tarif baru {$layanan->nama_layanan} ({$validated['tingkat_kecepatan']}) disimpan. Nota lama tetap aman menggunakan harga snapshot.");
    }

    // === VOUCHER ===
    public function vouchers(Request $request)
    {
        $statusFilter = $request->query('status', 'semua');
        $search = trim((string) $request->query('search', ''));

        $query = Voucher::with('transaksi')->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('no_voucher', 'like', "%{$search}%")
                    ->orWhere('nama_promo', 'like', "%{$search}%");
            });
        }

        if ($statusFilter === 'aktif') {
            $query->where('status_pakai', 'Belum')->whereDate('masa_berlaku', '>=', today());
        } elseif ($statusFilter === 'terpakai') {
            $query->where('status_pakai', 'Terpakai');
        } elseif ($statusFilter === 'kedaluwarsa') {
            $query->where('status_pakai', 'Belum')->whereDate('masa_berlaku', '<', today());
        }

        $vouchers = $query->get();

        return view('master.voucher', compact('vouchers', 'statusFilter', 'search'));
    }

    public function storeVoucher(Request $request)
    {
        $validated = $request->validate([
            'no_voucher' => ['required', 'string', 'max:50', 'unique:vouchers,no_voucher'],
            'nama_promo' => ['nullable', 'string', 'max:120'],
            'nilai' => ['required', 'integer', 'min:1000'],
            'masa_berlaku' => ['required', 'date'],
        ]);

        Voucher::create([
            'no_voucher' => strtoupper(trim($validated['no_voucher'])),
            'nama_promo' => $validated['nama_promo'] ?? null,
            'nilai' => $validated['nilai'],
            'masa_berlaku' => $validated['masa_berlaku'],
            'status_pakai' => 'Belum',
        ]);

        return back()->with('success', 'Voucher ' . strtoupper($validated['no_voucher']) . ' berhasil diterbitkan.');
    }

    public function updateVoucher(Request $request, Voucher $voucher)
    {
        if ($voucher->status_pakai === 'Terpakai') {
            return back()->with('error', "Voucher {$voucher->no_voucher} sudah terpakai dan tidak dapat diubah.");
        }

        $validated = $request->validate([
            'nama_promo' => ['nullable', 'string', 'max:120'],
            'nilai' => ['required', 'integer', 'min:1000'],
            'masa_berlaku' => ['required', 'date'],
        ]);

        $voucher->update($validated);

        return back()->with('success', "Voucher {$voucher->no_voucher} berhasil diperbarui.");
    }

    public function destroyVoucher(Voucher $voucher)
    {
        if ($voucher->status_pakai === 'Terpakai' || $voucher->transaksi()->exists()) {
            return back()->with('error', "Voucher {$voucher->no_voucher} sudah digunakan dalam transaksi dan tidak dapat dihapus.");
        }

        $kode = $voucher->no_voucher;
        $voucher->delete();

        return back()->with('success', "Voucher {$kode} berhasil dihapus.");
    }

    // === KEBIJAKAN KOMPENSASI & PETUGAS ===
    public function kompensasi()
    {
        $kebijakans = KebijakanKompensasi::orderBy('jenis_pakaian')->get();
        $petugases = User::orderBy('id')->get();

        return view('master.kompensasi', compact('kebijakans', 'petugases'));
    }

    public function storeKompensasi(Request $request)
    {
        $validated = $request->validate([
            'jenis_pakaian' => ['required', 'string', 'max:100'],
            'jenis_kejadian' => ['required', 'in:Rusak,Hilang'],
            'persentase' => ['required', 'integer', 'min:1', 'max:100'],
            'batas_maksimal' => ['required', 'integer', 'min:1000'],
        ]);

        KebijakanKompensasi::create($validated);

        return back()->with('success', 'Kebijakan kompensasi berhasil ditambahkan.');
    }

    public function updateKompensasi(Request $request, KebijakanKompensasi $kebijakan)
    {
        $validated = $request->validate([
            'jenis_pakaian' => ['required', 'string', 'max:100'],
            'jenis_kejadian' => ['required', 'in:Rusak,Hilang'],
            'persentase' => ['required', 'integer', 'min:1', 'max:100'],
            'batas_maksimal' => ['required', 'integer', 'min:1000'],
        ]);

        $kebijakan->update($validated);

        return back()->with('success', 'Kebijakan kompensasi berhasil diperbarui.');
    }

    public function destroyKompensasi(KebijakanKompensasi $kebijakan)
    {
        $kebijakan->delete();

        return back()->with('success', 'Kebijakan kompensasi berhasil dihapus.');
    }

    public function storePetugas(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'peran' => ['required', 'in:Admin,Kasir,Produksi,Kurir'],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'peran' => $validated['peran'],
            'no_telepon' => $validated['no_telepon'] ?? null,
            'password' => Hash::make($validated['password']),
            'aktif' => true,
        ]);

        return back()->with('success', "Petugas {$validated['name']} ({$validated['peran']}) berhasil dibuat.");
    }

    public function updatePetugas(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'peran' => ['required', 'in:Admin,Kasir,Produksi,Kurir'],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:6'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $aktif = $request->boolean('aktif');
        if ($user->id === $request->user()->id && (! $aktif || $validated['peran'] !== 'Admin')) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan atau menurunkan peran akun Admin yang sedang digunakan.');
        }

        $payload = [
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'peran' => $validated['peran'],
            'no_telepon' => $validated['no_telepon'] ?? null,
            'aktif' => $aktif,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return back()->with('success', "Data petugas {$user->name} berhasil diperbarui.");
    }
}
