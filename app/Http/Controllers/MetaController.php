<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Services\Meta\PesananService;
use Illuminate\Http\Request;

class MetaController extends Controller
{
    protected $pesananService;

    public function __construct(PesananService $pesananService)
    {
        $this->pesananService = $pesananService;
    }

    public function dashboard()
    {
        $pesanan = Pesanan::where('platform', 'meta')
            ->where('status', 'proses')
            ->get();

        $perluVerifikasi = $pesanan
            ->where('pengajuan_resi_meta', false)
            ->count();

        $perluResi = $pesanan
            ->whereNull('no_resi')
            ->count();

        $antreanPacking = $pesanan
            ->whereNotNull('no_resi')
            ->whereNull('foto_at')
            ->count();

        $terlambat = $pesanan
            ->whereNotNull('batas_kirim_at')
            ->where('batas_kirim_at', '<', now()->startOfDay())
            ->count();

        return view('meta.dashboard', compact(
            'perluVerifikasi',
            'perluResi',
            'antreanPacking',
            'terlambat'
        ));
    }

    public function pesanan()
    {
        return $this->pesananService->getPesanan();
    }
}
