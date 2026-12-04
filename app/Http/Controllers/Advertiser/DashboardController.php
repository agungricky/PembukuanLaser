<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Services\Meta\PerformaService;
use App\Services\Meta\LeadService;
use App\Services\Meta\DanaIklanService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    protected PerformaService $performaService;
    protected LeadService $leadService;
    protected DanaIklanService $danaIklanService;

    // CONSTRUCTOR
    public function __construct(
        PerformaService $performaService,
        LeadService $leadService,
        DanaIklanService $danaIklanService
    ) {
        $this->performaService = $performaService;
        $this->leadService = $leadService;
        $this->danaIklanService = $danaIklanService;
    }

    // VALIDASI AKSES PLATFORM
    private function checkAccess(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user && (
                $user->role === 'developer'
                || ($user->role === 'advertiser' && $user->platform === 'meta')
            ),
            403
        );
    }

    // HALAMAN DASHBOARD ADVERTISER
    public function index(Request $request)
    {
        $this->checkAccess($request);

        return view('meta.advertiser.dashboard');
    }

    // DATA DASHBOARD ADVERTISER
    public function data(Request $request)
    {
        $this->checkAccess($request);

        // VALIDASI FILTER BULAN
        $validated = $request->validate([
            'bulan' => [
                'required',
                'date_format:Y-m',
                'before_or_equal:' . now('Asia/Jakarta')->format('Y-m'),
            ],
        ]);

        $bulan = $validated['bulan'];
        $hariIni = Carbon::now('Asia/Jakarta')->toDateString();
        $kemarin = Carbon::now('Asia/Jakarta')->subDay()->toDateString();

        // RINGKASAN KEUANGAN META
        $ringkasan = $this->performaService->getMetaSummary($bulan);
        $summary = $ringkasan['summary'];

        // PERBANDINGAN DENGAN BULAN SEBELUMNYA
        $comparison = $this->performaService->getMetaMonthlyComparison($bulan);

        // RINGKASAN DANA IKLAN
        $danaIklan = $this->danaIklanService->getMonthlySummary($bulan);

        // MONITORING LEAD HARI INI DAN KEMARIN
        $leadHariIni = $this->leadService->getDailySummary($hariIni);
        $leadKemarin = $this->leadService->getDailySummary($kemarin);

        // PERFORMA CUSTOMER SERVICE
        $performaCS = $this->performaService->getMonthlyPerformance($bulan);
        $dataCS = $performaCS['data']
            ->sortByDesc('omzet')
            ->values();

        // PERFORMA PRODUK
        $performaProduk = $this->performaService->getProductPerformance($bulan);

        // LIMA PRODUK DENGAN PENJUALAN TERTINGGI
        $produkTerlaris = $performaProduk['data']
            ->whereNotNull('total_penjualan')
            ->sortByDesc('total_penjualan')
            ->take(5)
            ->values();

        // MONITORING KELENGKAPAN INPUT
        $monitoring = [
            'cs_belum_input' => $summary['cs_belum_input'],
            'ads_belum_input' => $summary['ads_belum_input'],
            'spend_belum_input' => $summary['spend_belum_input'],
            'lead_cs_lengkap' => $summary['lead_cs_lengkap'],
            'lead_ads_lengkap' => $summary['lead_ads_lengkap'],
            'spend_lengkap' => $summary['spend_lengkap'],
            'omzet_lengkap' => $summary['omzet_lengkap'],
            'profit_lengkap' => $summary['profit_lengkap'],
        ];

        // INFORMASI HARI TANPA DATA LEAD
        $monitoring['hari_tanpa_lead'] = collect($ringkasan['daily'])
            ->where('total_cs', 0)
            ->count();

        // RESPONSE JSON DASHBOARD
        return response()->json([
            'success' => true,
            'bulan' => $bulan,
            'tanggal_awal' => $ringkasan['tanggal_awal'],
            'tanggal_akhir' => $ringkasan['tanggal_akhir'],
            'hari_ini' => $hariIni,
            'kemarin' => $kemarin,

            // RINGKASAN KEUANGAN
            'summary' => $summary,
            'comparison' => $comparison,
            'dana_iklan' => $danaIklan,

            // MONITORING OPERASIONAL
            'monitoring' => $monitoring,
            'lead_hari_ini' => $leadHariIni,
            'lead_kemarin' => $leadKemarin,

            // PERFORMA CUSTOMER SERVICE
            'performa_cs' => $dataCS,

            // PERFORMA PRODUK
            'summary_produk' => $performaProduk['summary'],
            'produk_terbaik' => $performaProduk['terbaik'],
            'produk_terlaris' => $produkTerlaris,

            // TREN HARIAN
            'daily' => $ringkasan['daily'],
            'terbaik' => $ringkasan['terbaik'],
        ]);
    }
}