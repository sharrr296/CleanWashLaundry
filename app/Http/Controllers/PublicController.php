<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function index(): View
    {
        $layanans = Layanan::with([
            'hargaLayanans' => fn ($q) => $q->aktifPada()->orderBy('harga_per_satuan'),
            'tahapLayanans',
        ])->where('aktif', true)->get();

        return view('public.landing', compact('layanans'));
    }
}
