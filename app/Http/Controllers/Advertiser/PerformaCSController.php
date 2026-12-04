<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Services\Meta\PerformaService;
use Illuminate\Http\Request;

class PerformaCSController extends Controller
{
    protected PerformaService $performaService;

    public function __construct(
        PerformaService $performaService
    ) {
        $this->performaService = $performaService;
    }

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

    public function index(Request $request)
    {
        $this->checkAccess($request);

        return view('meta.advertiser.performa-cs');
    }

    public function data(Request $request)
    {
        $this->checkAccess($request);


        // VALIDASI PERIODE BULAN

        $validated = $request->validate([

            'bulan' => [
                'required',
                'date_format:Y-m',
                'before_or_equal:' . now('Asia/Jakarta')
                    ->format('Y-m'),
            ],

        ]);

        $bulan = $validated['bulan'];

        $performance = $this->performaService
            ->getMonthlyPerformance($bulan);

        $summary = $this->performaService
            ->getMonthlySummary($bulan);

        return response()->json([

            'success' => true,

            'bulan' => $bulan,

            'summary' => $summary,

            'data' => $performance['data'],

        ]);
    }

    public function detail(Request $request, int $id)
    {
        $this->checkAccess($request);

        $validated = $request->validate([

            'bulan' => [

                'nullable',

                'date_format:Y-m',

                'before_or_equal:' . now('Asia/Jakarta')
                    ->format('Y-m'),

            ],

        ]);

        $bulan = $validated['bulan']
            ?? now('Asia/Jakarta')->format('Y-m');

        $detail = $this->performaService
            ->getDetailPerformance(
                $bulan,
                $id
            );

        abort_if(
            $detail === null,
            404,
            'Data Customer Service tidak ditemukan.'
        );

        return view('meta.advertiser.detail-cs', [

            'csId' => $id,

            'bulan' => $bulan,

            'dataCS' => $detail['summary'],

        ]);
    }

    public function detailData(Request $request, int $id)
    {
        $this->checkAccess($request);

        $validated = $request->validate([

            'bulan' => [

                'required',

                'date_format:Y-m',

                'before_or_equal:' . now('Asia/Jakarta')
                    ->format('Y-m'),

            ],

        ]);

        $bulan = $validated['bulan'];

        $detail = $this->performaService
            ->getDetailPerformance(
                $bulan,
                $id
            );

        if ($detail === null) {

            return response()->json([

                'success' => false,

                'message' => 'Data Customer Service tidak ditemukan pada periode ini.',

            ], 404);

        }

        return response()->json([

            'success' => true,

            'bulan' => $bulan,

            'tanggal_awal' => $detail['tanggal_awal'],

            'tanggal_akhir' => $detail['tanggal_akhir'],

            'summary' => $detail['summary'],

            'evaluasi' => $detail['evaluasi'],

            'terbaik' => $detail['terbaik'],

            'daily' => $detail['daily'],

        ]);
    }
}
