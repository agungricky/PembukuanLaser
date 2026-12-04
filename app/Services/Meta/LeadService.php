<?php

namespace App\Services\Meta;

use App\Models\User;
use App\Models\MetaLead;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LeadService
{
    public function generateDaily(): int
    {
        $tanggal = now('Asia/Jakarta')->toDateString();

        $daftarCs = User::csMeta()
            ->aktif()
            ->pluck('id');

        $now = now();

        $data = $daftarCs->map(function ($csId) use ($tanggal, $now) {

            return [
                'tanggal'    => $tanggal,
                'cs_id'      => $csId,
                'created_at' => $now,
                'updated_at' => $now,
            ];

        })->all();

        if (empty($data)) {
            return 0;
        }

        return MetaLead::insertOrIgnore($data);
    }

    public function getDailyData(string $tanggal)
    {
        $tanggal = Carbon::parse($tanggal)->toDateString();

        if ($tanggal === now('Asia/Jakarta')->toDateString()) {
            $this->generateDaily();
        }

        return MetaLead::with([
                'cs:id,name,aktif',
                'csInputBy:id,name',
                'adsInputBy:id,name',
            ])
            ->whereDate('tanggal', $tanggal)
            ->orderBy('cs_id')
            ->get();
    }

    public function saveLeadCS(
        string $tanggal,
        int $csId,
        int $leadCS,
        int $inputBy
    ): MetaLead {

        $tanggal = Carbon::parse($tanggal)->toDateString();

        return DB::transaction(function () use (
            $tanggal,
            $csId,
            $leadCS,
            $inputBy
        ) {

            $data = MetaLead::where('tanggal', $tanggal)
                ->where('cs_id', $csId)
                ->lockForUpdate()
                ->firstOrFail();

            $data->update([
                'lead_cs'     => $leadCS,
                'cs_input_at' => now(),
                'cs_input_by' => $inputBy,
            ]);

            return $data->refresh();
        });
    }

    public function saveLeadAds(
        string $tanggal,
        int $csId,
        int $leadAds,
        string $spend,
        int $inputBy
    ): MetaLead {

        $tanggal = Carbon::parse($tanggal)->toDateString();

        return DB::transaction(function () use (
            $tanggal,
            $csId,
            $leadAds,
            $spend,
            $inputBy
        ) {

            $data = MetaLead::where('tanggal', $tanggal)
                ->where('cs_id', $csId)
                ->lockForUpdate()
                ->firstOrFail();

            $data->update([
                'lead_ads'     => $leadAds,
                'spend'        => $spend,
                'ads_input_at' => now(),
                'ads_input_by' => $inputBy,
            ]);

            return $data->refresh();
        });
    }

    public function getPendingLeadCS(int $csId)
    {
        $hariIni = now('Asia/Jakarta')->toDateString();

        return MetaLead::where('cs_id', $csId)
            ->where('tanggal', '<', $hariIni)
            ->whereNull('lead_cs')
            ->orderBy('tanggal', 'asc')
            ->get();
    }

    public function getIncompleteData(string $tanggal)
    {
        $tanggal = Carbon::parse($tanggal)->toDateString();

        return MetaLead::with('cs:id,name,aktif')
            ->whereDate('tanggal', $tanggal)
            ->where(function ($query) {

                $query->whereNull('lead_cs')
                    ->orWhereNull('lead_ads')
                    ->orWhereNull('spend');

            })
            ->orderBy('cs_id')
            ->get();
    }

    public function getDailySummary(string $tanggal): array
    {
        $data = $this->getDailyData($tanggal);

        return [
            'total_cs' => $data->count(),

            'total_lead_cs' => $data->sum('lead_cs'),

            'total_lead_ads' => $data->sum('lead_ads'),

            'total_spend' => $data->sum('spend'),

            'cs_sudah_input' => $data->filter(function ($item) {

                return !is_null($item->lead_cs);

            })->count(),

            'cs_belum_input' => $data->filter(function ($item) {

                return is_null($item->lead_cs);

            })->count(),

            'ads_sudah_input' => $data->filter(function ($item) {

                return !is_null($item->lead_ads)
                    && !is_null($item->spend);

            })->count(),

            'ads_belum_input' => $data->filter(function ($item) {

                return is_null($item->lead_ads)
                    || is_null($item->spend);

            })->count(),

            'data_lengkap' => $data->filter(function ($item) {

                return !is_null($item->lead_cs)
                    && !is_null($item->lead_ads)
                    && !is_null($item->spend);

            })->count(),

            'data_belum_lengkap' => $data->filter(function ($item) {

                return is_null($item->lead_cs)
                    || is_null($item->lead_ads)
                    || is_null($item->spend);

            })->count(),
        ];
    }
}
