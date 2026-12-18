<?php

namespace App\Services\Meta;

use App\Models\User;
use App\Models\MetaLead;
use App\Models\Pesanan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function adminLogistik(){
        $pesanan = Pesanan::where('platform', 'meta')->where('status', 'proses')->get();
        $perluVerifikasi = $pesanan->where('pengajuan_resi_meta', false)->count();
        $perluResi = $pesanan->whereNull('no_resi')->count();
        $antreanPacking = $pesanan->whereNotNull('no_resi')->whereNull('foto_at')->count();
        $terlambat = $pesanan->whereNotNull('batas_kirim_at')->where('batas_kirim_at', '<', now()->startOfDay())->count();

        return (object) [
            'perluVerifikasi' => $perluVerifikasi,
            'perluResi' => $perluResi,
            'antreanPacking' => $antreanPacking,
            'terlambat' => $terlambat
        ];
    }
}