<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Services\Meta\PerformaService;
use Illuminate\Http\Request;

class PerformaProdukController extends Controller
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

        return view(
            'meta.advertiser.performa-produk'
        );
    }

    public function data(Request $request)
    {
        $this->checkAccess($request);

        $validated = $request->validate([

            'bulan' => [

                'required',

                'date_format:Y-m',

                'before_or_equal:' . now('Asia/Jakarta')
                    ->format('Y-m'),

            ],

            'cs_id' => [

                'nullable',

                'integer',

                'exists:users,id',

            ],

        ]);

        $bulan = $validated['bulan'];

        $csId = isset($validated['cs_id'])

            ? (int) $validated['cs_id']

            : null;

        $performance = $this->performaService
            ->getProductPerformance(
                $bulan,
                $csId
            );


        if (
            $csId !== null
            && !$performance['daftar_cs']->contains(
                'id',
                $csId
            )
        ) {

            return response()->json([

                'success' => false,

                'message' => 'Customer Service tidak tersedia pada periode ini.',

            ], 422);

        }

        return response()->json([

            'success' => true,

            'bulan' => $performance['bulan'],

            'tanggal_awal'
                => $performance['tanggal_awal'],

            'tanggal_akhir'
                => $performance['tanggal_akhir'],

            'cs_id' => $performance['cs_id'],

            'daftar_cs' => $performance['daftar_cs'],

            'summary' => $performance['summary'],

            'terbaik' => $performance['terbaik'],

            'data' => $performance['data'],

        ]);
    }
}
