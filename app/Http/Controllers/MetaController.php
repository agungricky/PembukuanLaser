<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\User;
use App\Services\Mengantar\MengantarService;
use App\Services\Mengantar\MengantarWebService;
use App\Services\Meta\DashboardService;
use App\Services\Pesanan\PesananWebService;
use App\Services\Pesanan\PesananService as PesananAppService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Cache;

class MetaController extends Controller
{
    public function __construct(
        protected DashboardService $dashboard,
        protected PesananWebService $pesananWebService,
        protected PesananAppService $pesananAppService,

        protected MengantarService $mengantar,
        protected MengantarWebService $pesananWebMengantar,
    ) {}

    public function dashboard()
    {
        return view('meta.adminLogistik.dashboard', $this->dashboard->adminLogistik());
    }

    public function pesananView(string $proses)
    {
        $dataCS = User::where('role', 'cs')->get();
        return match ($proses) {
            'all' => view('meta.adminLogistik.pesanan.semua_pesanan', compact('proses', 'dataCS')),
            'proses' => view('meta.adminLogistik.pesanan.proses', compact('proses', 'dataCS')),
            'kirim' => view('meta.adminLogistik.pesanan.kirim', compact('proses', 'dataCS')),
            'selesai' => view('meta.adminLogistik.pesanan.diterima', compact('proses', 'dataCS')),
            'batal' => view('meta.adminLogistik.pesanan.batal', compact('proses', 'dataCS')),
            'ceking' => view('meta.adminLogistik.pesanan.cek', compact('proses', 'dataCS')),
            'urgent' => view('meta.adminLogistik.pesanan.urgent', compact('proses', 'dataCS')),
            default => abort(404),
        };
    }

    public function pesanan(string $proses)
    {
        return $this->pesananWebService->getPesanan($proses);
    }

    public function urgent()
    {
        return $this->pesananWebService->urgent();
    }

    public function rincianPesanan(string $no_pesanan)
    {
        return view('meta.adminLogistik.pesanan.rincian', $this->pesananWebService->rincian($no_pesanan));
    }

    public function kelolaResi($proses)
    {
        $userCS = User::where('role', 'cs')->where('platform', 'meta')->get();
        return match ($proses) {
            'pengajuan' => view('meta.adminLogistik.resi.pengajuan_resi', compact('proses', 'userCS')),
            'proses' => view('meta.adminLogistik.resi.sedang_pengajuan_resi', compact('proses', 'userCS')),
            'cetak' => view('meta.adminLogistik.resi.cetak_resi', compact('proses', 'userCS')),
            // 'riwayat' => view('meta.pesanan.diterima', compact('proses', 'dataCS')),
            default => abort(404),
        };
    }

    public function kelolaResiJson($proses, Request $request)
    {
        return $this->pesananWebService->prepengajuanResi($proses, $request);
    }

    public function create(Request $request): View
    {
        return view(
            'meta.adminLogistik.resi.create_mengantar',
            $this->pesananWebMengantar->buatPesanan($request)
        );
    }

    public function searchPickupAddress(Request $request)
    {
        return $this->pesananWebMengantar->searchPickupAddress($request);
    }

    public function estimasiOngkosKirim(Request $request)
    {
        return $this->pesananWebMengantar->estimasiOngkosKirim($request);
    }

    public function storePickupAddress(Request $request)
    {
        return $this->pesananWebMengantar->storePickupAddress($request);
    }

    public function updatePickupAddress(Request $request, string $id)
    {
        return $this->pesananWebMengantar->updatePickupAddress($request, $id);
    }

    public function destroyPickupAddress(string $id)
    {
        return $this->pesananWebMengantar->destroyPickupAddress($id);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->pesananWebMengantar->store($request);
    }

    public function previewMengantar(Request $request)
    {
        return $this->pesananWebMengantar->previewMengantar($request);
    }

    public function buatPesananMengantar(Request $request)
    {
        return $this->pesananWebMengantar->buatPesananMengantar($request);
    }
}
