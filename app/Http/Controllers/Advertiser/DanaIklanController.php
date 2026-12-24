<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Models\MetaAdsTopup;
use App\Services\Meta\DanaIklanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Throwable;

class DanaIklanController extends Controller
{
    protected DanaIklanService $danaIklanService;

    public function __construct(
        DanaIklanService $danaIklanService
    ) {
        $this->danaIklanService = $danaIklanService;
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

        return view('meta.advertiser.dana-iklan');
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

        ]);

        $bulan = $validated['bulan'];

        return response()->json([

            'success' => true,

            'summary' => $this->danaIklanService
                ->getMonthlySummary($bulan),

            'topups' => $this->danaIklanService
                ->getMonthlyTopups($bulan),

            'transactions' => $this->danaIklanService
                ->getDailyTransactions($bulan),

        ]);
    }

    private function validateTopup(Request $request): array
    {
        return $request->validate([

            'tanggal' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:' . now('Asia/Jakarta')
                    ->toDateString(),
            ],

            'nominal' => [
                'required',
                'numeric',
                'min:1',
                'max:9999999999999.99',
                'decimal:0,2',
            ],

            'catatan' => [
                'nullable',
                'string',
                'max:255',
            ],

            'bukti' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

        ]);
    }

    public function store(Request $request)
    {
        $this->checkAccess($request);

        $validated = $this->validateTopup($request);

        $bukti = null;

        try {

            // UPLOAD BUKTI TRANSAKSI

            if ($request->hasFile('bukti')) {

                $bukti = $request->file('bukti')->store(
                    'META/DANA-IKLAN',
                    'local'
                );

                if (!$bukti) {
                    throw new \RuntimeException(
                        'Gagal menyimpan bukti top up.'
                    );
                }

            }

            DB::transaction(function () use (
                $request,
                $validated,
                $bukti
            ) {

                MetaAdsTopup::create([

                    'tanggal' => $validated['tanggal'],

                    'nominal' => $validated['nominal'],

                    'catatan' => $validated['catatan']
                        ?? null,

                    'bukti' => $bukti,

                    'created_by' => $request->user()->id,

                ]);

            });

        } catch (Throwable $e) {

            if ($bukti) {

                Storage::disk('local')->delete($bukti);

            }

            throw $e;

        }

        return response()->json([

            'success' => true,

            'message' => 'Data top up berhasil ditambahkan.',

        ]);
    }

    public function update(Request $request, int $id)
    {
        $this->checkAccess($request);

        $validated = $this->validateTopup($request);

        $buktiBaru = null;
        $buktiLama = null;

        try {

            if ($request->hasFile('bukti')) {

                $buktiBaru = $request->file('bukti')->store(
                    'META/DANA-IKLAN',
                    'local'
                );

                if (!$buktiBaru) {
                    throw new \RuntimeException(
                        'Gagal menyimpan bukti top up.'
                    );
                }

            }

            DB::transaction(function () use (
                $request,
                $validated,
                $id,
                $buktiBaru,
                &$buktiLama
            ) {

                $topup = MetaAdsTopup::lockForUpdate()
                    ->findOrFail($id);

                $buktiLama = $topup->bukti;

                $topup->update([

                    'tanggal' => $validated['tanggal'],

                    'nominal' => $validated['nominal'],

                    'catatan' => $validated['catatan']
                        ?? null,

                    'bukti' => $buktiBaru
                        ?? $buktiLama,

                    'updated_by' => $request->user()->id,

                ]);

            });

        } catch (Throwable $e) {

            if ($buktiBaru) {

                Storage::disk('local')
                    ->delete($buktiBaru);

            }

            throw $e;

        }

        if ($buktiBaru && $buktiLama) {

            Storage::disk('local')->delete($buktiLama);

        }

        return response()->json([

            'success' => true,

            'message' => 'Data top up berhasil diperbarui.',

        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->checkAccess($request);

        DB::transaction(function () use ($request, $id) {

            $topup = MetaAdsTopup::lockForUpdate()
                ->findOrFail($id);

            $topup->update([

                'updated_by' => $request->user()->id,

            ]);

            // Hapus data tanpa menghilangkan riwayat

            $topup->delete();

        });

        return response()->json([

            'success' => true,

            'message' => 'Data top up berhasil dihapus.',

        ]);
    }

    public function bukti(Request $request, int $id)
    {
        $this->checkAccess($request);

        $topup = MetaAdsTopup::findOrFail($id);

        abort_unless(

            $topup->bukti
            && Storage::disk('local')->exists($topup->bukti),

            404,
            'Bukti top up tidak ditemukan.'

        );

        return Storage::disk('local')
            ->response($topup->bukti);
    }
}
