<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Models\MetaLead;
use App\Services\Meta\LeadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeadController extends Controller
{
    protected LeadService $leadService;

    public function __construct(LeadService $leadService)
    {
        $this->leadService = $leadService;
    }

    // =========================================
    // VALIDASI AKSES PLATFORM
    // =========================================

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

    // =========================================
    // HALAMAN LEAD & SPEND
    // =========================================

    public function index(Request $request)
    {
        $this->checkAccess($request);

        return view('meta.advertiser.lead');
    }

    // =========================================
    // DATA LEAD BERDASARKAN TANGGAL
    // =========================================

    public function data(Request $request)
    {
        $this->checkAccess($request);

        $hariIni = now('Asia/Jakarta')->toDateString();

        $validated = $request->validate([
            'tanggal' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:' . $hariIni,
            ],
        ]);

        $tanggal = $validated['tanggal'];

        $data = $this->leadService
            ->getDailyData($tanggal);

        $summary = $this->leadService
            ->getDailySummary($tanggal);

        return response()->json([
            'success' => true,
            'tanggal' => $tanggal,
            'data'    => $data,
            'summary' => $summary,
        ]);
    }

    // =========================================
    // SIMPAN LEAD ADS DAN SPEND
    // =========================================

    public function store(Request $request)
    {
        $this->checkAccess($request);

        $hariIni = now('Asia/Jakarta')->toDateString();

        $validated = $request->validate([

            'tanggal' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:' . $hariIni,
            ],

            'data' => 'required|array|min:1',

            'data.*.cs_id' => [
                'required',
                'integer',
                'distinct',
                'exists:users,id',
            ],

            'data.*.lead_ads' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],

            'data.*.spend' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999999.99',
                'decimal:0,2',
            ],

        ]);

        $tanggal = $validated['tanggal'];
        $inputBy = $request->user()->id;

        // Generate cadangan hanya untuk hari ini
        if ($tanggal === $hariIni) {
            $this->leadService->generateDaily();
        }

        DB::transaction(function () use (
            $validated,
            $tanggal,
            $inputBy
        ) {

            // Urutkan CS untuk menjaga urutan locking
            $items = collect($validated['data'])
                ->sortBy('cs_id');

            foreach ($items as $item) {

                // Pastikan data harian CS tersedia
                $exists = MetaLead::where(
                    'tanggal',
                    $tanggal
                )
                    ->where('cs_id', $item['cs_id'])
                    ->exists();

                if (!$exists) {

                    throw ValidationException::withMessages([
                        'data' => 'Data harian CS tidak tersedia.',
                    ]);

                }

                // Simpan hanya kolom milik Advertiser
                $this->leadService->saveLeadAds(
                    $tanggal,
                    (int) $item['cs_id'],
                    (int) $item['lead_ads'],
                    (string) $item['spend'],
                    $inputBy
                );

            }

        });

        return response()->json([
            'success' => true,
            'message' => 'Data Lead Ads dan Spend berhasil disimpan.',
        ]);
    }

    // =========================================
    // RIWAYAT LEAD & SPEND
    // =========================================

    public function riwayat(Request $request)
    {
        $this->checkAccess($request);

        $validated = $request->validate([
            'bulan' => 'required|date_format:Y-m',
            'cs_id' => 'nullable|integer|exists:users,id',
        ]);

        $tanggalAwal = $validated['bulan'] . '-01';

        $tanggalAkhir = \Carbon\Carbon::parse($tanggalAwal)
            ->endOfMonth()
            ->toDateString();

        $data = MetaLead::with('cs:id,name,aktif')
            ->whereBetween('tanggal', [
                $tanggalAwal,
                $tanggalAkhir,
            ])
            ->when(
                !empty($validated['cs_id']),
                function ($query) use ($validated) {

                    $query->where(
                        'cs_id',
                        $validated['cs_id']
                    );

                }
            )
            ->orderBy('tanggal', 'desc')
            ->orderBy('cs_id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
