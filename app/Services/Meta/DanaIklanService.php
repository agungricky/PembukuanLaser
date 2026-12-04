<?php

namespace App\Services\Meta;

use App\Models\MetaAdsTopup;
use App\Models\MetaLead;
use Carbon\Carbon;

class DanaIklanService
{
    public function getMonthlySummary(string $bulan): array
    {
        $awalBulan = Carbon::createFromFormat(
            'Y-m-d',
            $bulan . '-01',
            'Asia/Jakarta'
        )->startOfMonth()->toDateString();

        $akhirBulan = Carbon::parse($awalBulan)
            ->endOfMonth()
            ->toDateString();

        $topupSebelumnya = MetaAdsTopup::where(
            'tanggal',
            '<',
            $awalBulan
        )->sum('nominal');

        $spendSebelumnya = MetaLead::where(
            'tanggal',
            '<',
            $awalBulan
        )->sum('spend');

        $saldoAwal = $topupSebelumnya
            - $spendSebelumnya;

        $totalTopup = MetaAdsTopup::whereBetween(
            'tanggal',
            [
                $awalBulan,
                $akhirBulan,
            ]
        )->sum('nominal');

        $totalSpend = MetaLead::whereBetween(
            'tanggal',
            [
                $awalBulan,
                $akhirBulan,
            ]
        )->sum('spend');

        $saldoAkhir = $saldoAwal
            + $totalTopup
            - $totalSpend;

        $spendBelumInput = MetaLead::whereBetween(
            'tanggal',
            [
                $awalBulan,
                $akhirBulan,
            ]
        )
            ->whereNull('spend')
            ->count();

        return [

            'bulan' => $bulan,

            'tanggal_awal' => $awalBulan,

            'tanggal_akhir' => $akhirBulan,

            'saldo_awal' => round($saldoAwal, 2),

            'total_topup' => round($totalTopup, 2),

            'total_spend' => round($totalSpend, 2),

            'saldo_akhir' => round($saldoAkhir, 2),

            'spend_belum_input' => $spendBelumInput,

        ];
    }

    public function getMonthlyTopups(string $bulan)
    {
        $awalBulan = Carbon::parse(
            $bulan . '-01'
        )->startOfMonth()->toDateString();

        $akhirBulan = Carbon::parse($awalBulan)
            ->endOfMonth()
            ->toDateString();

        return MetaAdsTopup::with([
                'createdBy:id,name',
                'updatedBy:id,name',
            ])
            ->whereBetween('tanggal', [
                $awalBulan,
                $akhirBulan,
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,

                    'tanggal' => $item->tanggal->format('Y-m-d'),

                    'nominal' => $item->nominal,

                    'catatan' => $item->catatan,

                    'bukti' => $item->bukti,

                    'created_by_id' => $item->created_by,

                    'created_by' => $item->createdBy,

                    'updated_by_id' => $item->updated_by,

                    'updated_by' => $item->updatedBy,

                    'created_at' => $item->created_at,

                    'updated_at' => $item->updated_at,
                ];
            });
    }

    public function getDailyTransactions(string $bulan)
    {
        $awalBulan = Carbon::parse(
            $bulan . '-01',
            'Asia/Jakarta'
        )->startOfMonth();

        $akhirBulan = $awalBulan->copy()
            ->endOfMonth();

        $hariIni = now('Asia/Jakarta')
            ->startOfDay();

        if ($akhirBulan->gt($hariIni)) {

            $akhirBulan = $hariIni->copy();

        }


        // TOTAL TOP UP PER TANGGAL

        $topups = MetaAdsTopup::whereBetween(
            'tanggal',
            [
                $awalBulan->toDateString(),
                $akhirBulan->toDateString(),
            ]
        )
            ->selectRaw('tanggal, SUM(nominal) as total')
            ->groupBy('tanggal')
            ->pluck('total', 'tanggal');


        // TOTAL SPEND PER TANGGAL

        $spends = MetaLead::whereBetween(
            'tanggal',
            [
                $awalBulan->toDateString(),
                $akhirBulan->toDateString(),
            ]
        )
            ->selectRaw('tanggal, SUM(spend) as total')
            ->groupBy('tanggal')
            ->pluck('total', 'tanggal');


        // GABUNGKAN DATA BERDASARKAN TANGGAL

        $data = [];

        $tanggal = $awalBulan->copy();

        while ($tanggal->lte($akhirBulan)) {

            $key = $tanggal->toDateString();

            $data[] = [

                'tanggal' => $key,

                'topup' => (float) (
                    $topups[$key] ?? 0
                ),

                'spend' => isset($spends[$key])
                    ? (float) $spends[$key]
                    : null,

            ];

            $tanggal->addDay();
        }

        return $data;
    }
}
