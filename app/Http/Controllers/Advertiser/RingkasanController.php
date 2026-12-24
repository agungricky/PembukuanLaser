<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Services\Meta\PerformaService;
use Illuminate\Http\Request;

class RingkasanController extends Controller
{
    protected PerformaService $performaService;

    // CONSTRUCTOR
    public function __construct(PerformaService $performaService)
    {
        $this->performaService = $performaService;
    }

    // VALIDASI AKSES PLATFORM
    private function checkAccess(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user && (
                $user->role === 'developer'
                || (
                    $user->role === 'advertiser'
                    && $user->platform === 'meta'
                )
            ),
            403
        );
    }

    // VALIDASI FILTER BULAN
    private function validateBulan(Request $request): string
    {
        $validated = $request->validate([
            'bulan' => [
                'required',
                'date_format:Y-m',
                'before_or_equal:' . now('Asia/Jakarta')->format('Y-m'),
            ],
        ]);

        return $validated['bulan'];
    }

    // HALAMAN RINGKASAN META
    public function index(Request $request)
    {
        $this->checkAccess($request);

        return view('meta.advertiser.ringkasan');
    }

    // DATA RINGKASAN META
    public function data(Request $request)
    {
        $this->checkAccess($request);
        $bulan = $this->validateBulan($request);

        // AMBIL RINGKASAN KEUANGAN META
        $ringkasan = $this->performaService->getMetaSummary($bulan);

        // RESPONSE JSON
        return response()->json([
            'success' => true,
            'bulan' => $ringkasan['bulan'],
            'tanggal_awal' => $ringkasan['tanggal_awal'],
            'tanggal_akhir' => $ringkasan['tanggal_akhir'],
            'summary' => $ringkasan['summary'],
            'komposisi_biaya' => $ringkasan['komposisi_biaya'],
            'komposisi_pembayaran' => $ringkasan['komposisi_pembayaran'],
            'kontribusi_cs' => $ringkasan['kontribusi_cs'],
            'terbaik' => $ringkasan['terbaik'],
            'daily' => $ringkasan['daily'],
        ]);
    }

    // PERBANDINGAN DENGAN BULAN SEBELUMNYA
    public function comparison(Request $request)
    {
        $this->checkAccess($request);
        $bulan = $this->validateBulan($request);

        // AMBIL DATA PERBANDINGAN BULANAN
        $comparison = $this->performaService->getMetaMonthlyComparison($bulan);

        // RESPONSE JSON
        return response()->json([
            'success' => true,
            'bulan_sekarang' => $comparison['bulan_sekarang'],
            'bulan_sebelumnya' => $comparison['bulan_sebelumnya'],
            'periode' => $comparison['periode'],
            'bulan_berjalan' => $comparison['bulan_berjalan'],
            'data' => $comparison['data'],
        ]);
    }
}