<?php
namespace App\Services\Meta;
use App\Models\User;
use App\Models\Pesanan;
use App\Models\MetaLead;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
class PerformaService
{
    private const TARGET_CLOSING = 10;
    private const STATUS_VALID = [
        'proses',
        'kirim',
        'selesai',
    ];
    // CACHE SEMENTARA PER INSTANCE SERVICE
    private array $monthlyPerformanceCache = [];
    private array $monthlySummaryCache = [];

    // PERIODE BULANAN
    private function getPeriode(string $bulan): array
    {
        $awal = Carbon::parse(
            $bulan . '-01',
            'Asia/Jakarta'
        )->startOfMonth();
        $akhir = $awal->copy()
            ->endOfMonth();
        return [
            $awal->toDateString(),
            $akhir->toDateString(),
        ];
    }

    // QUERY PESANAN META
    private function queryPesanan(string $awal, string $akhir)
    {
        return Pesanan::query()
            ->where('pesanan.platform', 'meta')
            ->whereIn('pesanan.status', self::STATUS_VALID)
            ->whereBetween('pesanan.tanggal', [
                $awal,
                $akhir,
            ]);
    }

    // QUERY LEAD META
    private function queryLead(string $awal, string $akhir)
    {
        return MetaLead::query()
            ->whereBetween('tanggal', [
                $awal,
                $akhir,
            ]);
    }

    // DAFTAR CS AKTIF DAN HISTORIS
    private function getDaftarCS(string $awal, string $akhir)
    {
        $csAktif = User::csMeta()
            ->aktif()
            ->pluck('id');
        $csPesanan = Pesanan::where('platform', 'meta')
            ->whereBetween('tanggal', [
                $awal,
                $akhir,
            ])
            ->whereNotNull('id_user')
            ->distinct()
            ->pluck('id_user');
        $csLead = $this->queryLead($awal, $akhir)
            ->distinct()
            ->pluck('cs_id');
        $csIds = $csAktif
            ->merge($csPesanan)
            ->merge($csLead)
            ->unique()
            ->values();
        return User::withTrashed()
            ->whereIn('id', $csIds)
            ->select([
                'id',
                'name',
                'aktif',
            ])
            ->orderBy('name')
            ->get();
    }

    // PEMBAGIAN AMAN
    private function divide($nilai, $pembagi, float $pengali = 1): ?float
    {
        if (
            $nilai === null
            || $pembagi === null
            || $pembagi <= 0
        ) {
            return null;
        }
        return round(
            ($nilai / $pembagi) * $pengali,
            2
        );
    }

    // PEMBAYARAN TERBARU PER PESANAN
    private function queryPembayaran()
    {
        $pembayaranTerbaru = DB::table('bukti_pembayarans')
            ->selectRaw('
                no_pesanan,
                MAX(id) as id
            ')
            ->groupBy('no_pesanan');
        return DB::table('bukti_pembayarans as bp')
            ->joinSub(
                $pembayaranTerbaru,
                'bp_terbaru',
                function ($join) {
                    $join->on('bp.id', '=', 'bp_terbaru.id');
                }
            )
            ->selectRaw('
                bp.no_pesanan,
                COALESCE(bp.cod, 0) as cod,
                COALESCE(bp.non_cod, 0) as non_cod,
                COALESCE(bp.dp, 0) as dp
            ');
    }

    // PERFORMA BULANAN CS
    public function getMonthlyPerformance(string $bulan): array
    {
        // GUNAKAN HASIL AGREGASI DALAM INSTANCE SERVICE YANG SAMA
        if (isset($this->monthlyPerformanceCache[$bulan])) {
            return $this->monthlyPerformanceCache[$bulan];
        }
        [$awal, $akhir] = $this->getPeriode($bulan);
        $daftarCS = $this->getDaftarCS($awal, $akhir);
        $pesanan = $this->queryPesanan($awal, $akhir)
            ->leftJoinSub(
                $this->queryPembayaran(),
                'pembayaran',
                function ($join) {
                    $join->on('pesanan.no_pesanan', '=', 'pembayaran.no_pesanan');
                }
            )
            ->selectRaw('
                pesanan.id_user,
                COUNT(*) as total_order,
                SUM(pesanan.total_harga) as total_harga,
                SUM(pesanan.total_hpp) as total_hpp,
                SUM(pesanan.total_admin) as total_admin,
                SUM(
                    COALESCE(pembayaran.cod, 0)
                ) as total_cod,
                SUM(
                    COALESCE(pembayaran.non_cod, 0)
                ) as total_non_cod,
                SUM(
                    COALESCE(pembayaran.dp, 0)
                ) as total_dp,
                SUM(
                    COALESCE(pembayaran.cod, 0)
                    + COALESCE(pembayaran.non_cod, 0)
                    + COALESCE(pembayaran.dp, 0)
                ) as omzet,
                SUM(
                    CASE
                        WHEN pembayaran.no_pesanan IS NULL
                        THEN 1
                        ELSE 0
                    END
                ) as pembayaran_belum_tersedia,
                SUM(
                    CASE
                        WHEN pesanan.total_hpp IS NULL
                            OR pesanan.total_admin IS NULL
                        THEN 1
                        ELSE 0
                    END
                ) as biaya_belum_tersedia
            ')
            ->groupBy('pesanan.id_user')
            ->get()
            ->keyBy('id_user');
        $leads = $this->queryLead($awal, $akhir)
            ->selectRaw('
                cs_id,
                COUNT(*) as total_hari,
                COUNT(lead_cs) as hari_input_cs,
                COUNT(lead_ads) as hari_input_ads,
                COUNT(spend) as hari_input_spend,
                SUM(lead_cs) as total_lead_cs,
                SUM(lead_ads) as total_lead_ads,
                SUM(spend) as total_spend
            ')
            ->groupBy('cs_id')
            ->get()
            ->keyBy('cs_id');
        $data = $daftarCS->map(function ($cs) use (
            $pesanan,
            $leads
        ) {
            $order = $pesanan->get($cs->id);
            $lead = $leads->get($cs->id);
            $totalOrder = (int) ($order->total_order ?? 0);
            $totalHarga = (float) ($order->total_harga ?? 0);
            $totalHpp = (float) ($order->total_hpp ?? 0);
            $totalAdmin = (float) ($order->total_admin ?? 0);
            $totalCOD = (float) ($order->total_cod ?? 0);
            $totalNonCOD = (float) ($order->total_non_cod ?? 0);
            $totalDP = (float) ($order->total_dp ?? 0);
            $pembayaranBelumTersedia = (int) ($order->pembayaran_belum_tersedia ?? 0);
            $biayaBelumTersedia = (int) ($order->biaya_belum_tersedia ?? 0);
            $omzet = $pembayaranBelumTersedia === 0
                ? round(
                    (float) ($order->omzet ?? 0),
                    2
                )
                : null;
            $leadCS = isset($lead->total_lead_cs)
                ? (int) $lead->total_lead_cs
                : null;
            $leadAds = isset($lead->total_lead_ads)
                ? (int) $lead->total_lead_ads
                : null;
            $spend = isset($lead->total_spend)
                ? (float) $lead->total_spend
                : null;
            $totalHari = (int) ($lead->total_hari ?? 0);
            $hariInputCS = (int) ($lead->hari_input_cs ?? 0);
            $hariInputAds = (int) ($lead->hari_input_ads ?? 0);
            $hariInputSpend = (int) ($lead->hari_input_spend ?? 0);
            $csLengkap = $totalHari > 0
                && $hariInputCS === $totalHari;
            $adsLengkap = $totalHari > 0
                && $hariInputAds === $totalHari;
            $spendLengkap = $totalHari > 0
                && $hariInputSpend === $totalHari;
            $closingRate = $csLengkap
                ? $this->divide($totalOrder, $leadCS, 100)
                : null;
            $pencapaianTarget = $this->divide($closingRate, self::TARGET_CLOSING, 100);
            $cplCS = $csLengkap && $spendLengkap
                ? $this->divide($spend, $leadCS)
                : null;
            $cplAds = $adsLengkap && $spendLengkap
                ? $this->divide($spend, $leadAds)
                : null;
            $cpo = $spendLengkap
                ? $this->divide($spend, $totalOrder)
                : null;
            $profitSebelumIklan = $omzet !== null
                && $biayaBelumTersedia === 0
                ? round($omzet - $totalHpp - $totalAdmin, 2)
                : null;
            $profit = $spendLengkap
                && $profitSebelumIklan !== null
                ? round($profitSebelumIklan - $spend, 2)
                : null;
            $profitMargin = $this->divide($profit, $omzet, 100);
            $roas = $spendLengkap
                ? $this->divide($omzet, $spend)
                : null;
            if ($closingRate === null) {
                $statusTarget = 'data_belum_cukup';
            } elseif (
                $closingRate >= self::TARGET_CLOSING
            ) {
                $statusTarget = 'tercapai';
            } else {
                $statusTarget = 'belum_tercapai';
            }
            return [
                'cs_id' => $cs->id,
                'nama_cs' => $cs->name,
                'aktif' => (bool) $cs->aktif,
                'total_order' => $totalOrder,
                'total_harga' => $totalHarga,
                'total_hpp' => $totalHpp,
                'total_admin' => $totalAdmin,
                'total_cod' => $totalCOD,
                'total_non_cod' => $totalNonCOD,
                'total_dp' => $totalDP,
                'pembayaran_belum_tersedia' => $pembayaranBelumTersedia,
                'biaya_belum_tersedia' => $biayaBelumTersedia,
                'omzet' => $omzet,
                'profit_sebelum_iklan' => $profitSebelumIklan,
                'profit' => $profit,
                'profit_margin' => $profitMargin,
                'roas' => $roas,
                'lead_cs' => $leadCS,
                'lead_ads' => $leadAds,
                'spend' => $spend,
                'closing_rate' => $closingRate,
                'target_closing' => self::TARGET_CLOSING,
                'pencapaian_target' => $pencapaianTarget,
                'status_target' => $statusTarget,
                'cpl_cs' => $cplCS,
                'cpl_ads' => $cplAds,
                'cpo' => $cpo,
                'total_hari' => $totalHari,
                'cs_belum_input' => $totalHari
                    - $hariInputCS,
                'ads_belum_input' => $totalHari
                    - $hariInputAds,
                'spend_belum_input' => $totalHari
                    - $hariInputSpend,
                'cs_lengkap' => $csLengkap,
                'ads_lengkap' => $adsLengkap,
                'spend_lengkap' => $spendLengkap,
            ];
        })->values();
        return $this->monthlyPerformanceCache[$bulan] = [
            'bulan' => $bulan,
            'tanggal_awal' => $awal,
            'tanggal_akhir' => $akhir,
            'target_closing' => self::TARGET_CLOSING,
            'total_cs' => $data->count(),
            'data' => $data,
        ];
    }

    // RINGKASAN BULANAN CS
    public function getMonthlySummary(string $bulan): array
    {
        // GUNAKAN HASIL AGREGASI DALAM INSTANCE SERVICE YANG SAMA
        if (isset($this->monthlySummaryCache[$bulan])) {
            return $this->monthlySummaryCache[$bulan];
        }
        $performance = $this->getMonthlyPerformance($bulan);
        $data = $performance['data'];
        $totalCS = $data->count();
        $totalCSAktif = $data
            ->where('aktif', true)
            ->count();
        $totalOrder = $data->sum('total_order');
        $omzetLengkap = $totalCS > 0
            && $data->every(fn ($item) =>
                $item['omzet'] !== null
            );
        $profitSebelumIklanLengkap = $totalCS > 0
            && $data->every(fn ($item) =>
                $item['profit_sebelum_iklan'] !== null
            );
        $profitLengkap = $totalCS > 0
            && $data->every(fn ($item) =>
                $item['profit'] !== null
            );
        $leadCSLengkap = $totalCS > 0
            && $data->every(fn ($item) =>
                $item['cs_lengkap']
            );
        $leadAdsLengkap = $totalCS > 0
            && $data->every(fn ($item) =>
                $item['ads_lengkap']
            );
        $spendLengkap = $totalCS > 0
            && $data->every(fn ($item) =>
                $item['spend_lengkap']
            );
        $totalOmzet = $omzetLengkap
            ? $data->sum('omzet')
            : null;
        $totalHpp = $data->sum('total_hpp');
        $totalAdmin = $data->sum('total_admin');
        $totalProfitSebelumIklan = $profitSebelumIklanLengkap
            ? $data->sum('profit_sebelum_iklan')
            : null;
        $totalProfit = $profitLengkap
            ? $data->sum('profit')
            : null;
        $totalLeadCS = $data->contains(
            fn ($item) => $item['lead_cs'] !== null
        )
            ? $data->sum('lead_cs')
            : null;
        $totalLeadAds = $data->contains(
            fn ($item) => $item['lead_ads'] !== null
        )
            ? $data->sum('lead_ads')
            : null;
        $totalSpend = $data->contains(
            fn ($item) => $item['spend'] !== null
        )
            ? $data->sum('spend')
            : null;
        $closingRate = $leadCSLengkap
            ? $this->divide($totalOrder, $totalLeadCS, 100)
            : null;
        $pencapaianTarget = $this->divide($closingRate, self::TARGET_CLOSING, 100);
        $cplCS = $leadCSLengkap && $spendLengkap
            ? $this->divide($totalSpend, $totalLeadCS)
            : null;
        $cplAds = $leadAdsLengkap && $spendLengkap
            ? $this->divide($totalSpend, $totalLeadAds)
            : null;
        $cpo = $spendLengkap
            ? $this->divide($totalSpend, $totalOrder)
            : null;
        $roas = $spendLengkap
            ? $this->divide($totalOmzet, $totalSpend)
            : null;
        $profitMargin = $this->divide($totalProfit, $totalOmzet, 100);
        $csMencapaiTarget = $data
            ->where('status_target', 'tercapai')
            ->count();
        $csBelumMencapaiTarget = $data
            ->where('status_target', 'belum_tercapai')
            ->count();
        $csDataBelumCukup = $data
            ->where('status_target', 'data_belum_cukup')
            ->count();
        return $this->monthlySummaryCache[$bulan] = [
            'bulan' => $bulan,
            'tanggal_awal' => $performance['tanggal_awal'],
            'tanggal_akhir' => $performance['tanggal_akhir'],
            'total_cs' => $totalCS,
            'total_cs_aktif' => $totalCSAktif,
            'total_order' => $totalOrder,
            'total_omzet' => $totalOmzet,
            'total_hpp' => $totalHpp,
            'total_admin' => $totalAdmin,
            'total_profit_sebelum_iklan' => $totalProfitSebelumIklan,
            'total_profit' => $totalProfit,
            'profit_margin' => $profitMargin,
            'total_cod' => $data->sum('total_cod'),
            'total_non_cod' => $data->sum('total_non_cod'),
            'total_dp' => $data->sum('total_dp'),
            'total_lead_cs' => $totalLeadCS,
            'total_lead_ads' => $totalLeadAds,
            'total_spend' => $totalSpend,
            'closing_rate' => $closingRate,
            'target_closing' => self::TARGET_CLOSING,
            'pencapaian_target' => $pencapaianTarget,
            'cpl_cs' => $cplCS,
            'cpl_ads' => $cplAds,
            'cpo' => $cpo,
            'roas' => $roas,
            'cs_mencapai_target' => $csMencapaiTarget,
            'cs_belum_mencapai_target' => $csBelumMencapaiTarget,
            'cs_data_belum_cukup' => $csDataBelumCukup,
            'cs_belum_input' => $data->sum('cs_belum_input'),
            'ads_belum_input' => $data->sum('ads_belum_input'),
            'spend_belum_input' => $data->sum('spend_belum_input'),
            'lead_cs_lengkap' => $leadCSLengkap,
            'lead_ads_lengkap' => $leadAdsLengkap,
            'spend_lengkap' => $spendLengkap,
            'omzet_lengkap' => $omzetLengkap,
            'profit_lengkap' => $profitLengkap,
        ];
    }

    // PERFORMA HARIAN CS
    public function getDailyPerformance(string $bulan, int $csId): array
    {
        [$awal, $akhir] = $this->getPeriode($bulan);
        $hariIni = Carbon::now('Asia/Jakarta')
            ->toDateString();
        $akhir = min($akhir, $hariIni);
        $pesanan = $this->queryPesanan($awal, $akhir)
            ->where('pesanan.id_user', $csId)
            ->leftJoinSub(
                $this->queryPembayaran(),
                'pembayaran',
                function ($join) {
                    $join->on('pesanan.no_pesanan', '=', 'pembayaran.no_pesanan');
                }
            )
            ->selectRaw('
                DATE(pesanan.tanggal) as tanggal,
                COUNT(*) as total_order,
                SUM(pesanan.total_hpp) as total_hpp,
                SUM(pesanan.total_admin) as total_admin,
                SUM(
                    COALESCE(pembayaran.cod, 0)
                ) as total_cod,
                SUM(
                    COALESCE(pembayaran.non_cod, 0)
                ) as total_non_cod,
                SUM(
                    COALESCE(pembayaran.dp, 0)
                ) as total_dp,
                SUM(
                    COALESCE(pembayaran.cod, 0)
                    + COALESCE(pembayaran.non_cod, 0)
                    + COALESCE(pembayaran.dp, 0)
                ) as omzet,
                SUM(
                    CASE
                        WHEN pembayaran.no_pesanan IS NULL
                        THEN 1
                        ELSE 0
                    END
                ) as pembayaran_belum_tersedia,
                SUM(
                    CASE
                        WHEN pesanan.total_hpp IS NULL
                            OR pesanan.total_admin IS NULL
                        THEN 1
                        ELSE 0
                    END
                ) as biaya_belum_tersedia
            ')
            ->groupByRaw('DATE(pesanan.tanggal)')
            ->get()
            ->keyBy(function ($item) {
                return Carbon::parse($item->tanggal)
                    ->format('Y-m-d');
            });
        $leads = $this->queryLead($awal, $akhir)
            ->where('cs_id', $csId)
            ->get()
            ->keyBy(function ($item) {
                return Carbon::parse($item->tanggal)
                    ->format('Y-m-d');
            });
        $tanggal = Carbon::parse($awal, 'Asia/Jakarta');
        $tanggalAkhir = Carbon::parse(
            $akhir,
            'Asia/Jakarta'
        );
        $data = [];
        while ($tanggal->lte($tanggalAkhir)) {
            $key = $tanggal->toDateString();
            $order = $pesanan->get($key);
            $lead = $leads->get($key);
            $totalOrder = (int) ($order->total_order ?? 0);
            $totalHpp = (float) ($order->total_hpp ?? 0);
            $totalAdmin = (float) ($order->total_admin ?? 0);
            $totalCOD = (float) ($order->total_cod ?? 0);
            $totalNonCOD = (float) ($order->total_non_cod ?? 0);
            $totalDP = (float) ($order->total_dp ?? 0);
            $pembayaranBelumTersedia = (int) ($order->pembayaran_belum_tersedia ?? 0);
            $biayaBelumTersedia = (int) ($order->biaya_belum_tersedia ?? 0);
            $omzet = $pembayaranBelumTersedia === 0
                ? round(
                    (float) ($order->omzet ?? 0),
                    2
                )
                : null;
            $leadCS = isset($lead->lead_cs)
                ? (int) $lead->lead_cs
                : null;
            $leadAds = isset($lead->lead_ads)
                ? (int) $lead->lead_ads
                : null;
            $spend = isset($lead->spend)
                ? (float) $lead->spend
                : null;
            $profitSebelumIklan = $omzet !== null
                && $biayaBelumTersedia === 0
                ? round($omzet - $totalHpp - $totalAdmin, 2)
                : null;
            $profit = $profitSebelumIklan !== null
                && $spend !== null
                ? round($profitSebelumIklan - $spend, 2)
                : null;
            $closingRate = $this->divide($totalOrder, $leadCS, 100);
            $pencapaianTarget = $this->divide($closingRate, self::TARGET_CLOSING, 100);
            $cplCS = $this->divide($spend, $leadCS);
            $cplAds = $this->divide($spend, $leadAds);
            $cpo = $this->divide($spend, $totalOrder);
            $roas = $this->divide($omzet, $spend);
            $profitMargin = $this->divide($profit, $omzet, 100);
            if ($closingRate === null) {
                $statusTarget = 'data_belum_cukup';
            } elseif (
                $closingRate >= self::TARGET_CLOSING
            ) {
                $statusTarget = 'tercapai';
            } else {
                $statusTarget = 'belum_tercapai';
            }
            if ($lead === null) {
                $statusData = 'belum_tersedia';
            } elseif (
                $leadCS === null
                || $leadAds === null
                || $spend === null
            ) {
                $statusData = 'belum_lengkap';
            } else {
                $statusData = 'lengkap';
            }
            $data[] = [
                'tanggal' => $key,
                'label_tanggal' => $tanggal
                    ->format('d/m'),
                'total_order' => $totalOrder,
                'total_hpp' => $totalHpp,
                'total_admin' => $totalAdmin,
                'total_cod' => $totalCOD,
                'total_non_cod' => $totalNonCOD,
                'total_dp' => $totalDP,
                'pembayaran_belum_tersedia' => $pembayaranBelumTersedia,
                'biaya_belum_tersedia' => $biayaBelumTersedia,
                'omzet' => $omzet,
                'profit_sebelum_iklan' => $profitSebelumIklan,
                'profit' => $profit,
                'profit_margin' => $profitMargin,
                'lead_cs' => $leadCS,
                'lead_ads' => $leadAds,
                'spend' => $spend,
                'closing_rate' => $closingRate,
                'target_closing' => self::TARGET_CLOSING,
                'pencapaian_target' => $pencapaianTarget,
                'status_target' => $statusTarget,
                'cpl_cs' => $cplCS,
                'cpl_ads' => $cplAds,
                'cpo' => $cpo,
                'roas' => $roas,
                'lead_tersedia' => $lead !== null,
                'cs_lengkap' => $leadCS !== null,
                'ads_lengkap' => $leadAds !== null,
                'spend_lengkap' => $spend !== null,
                'status_data' => $statusData,
            ];
            $tanggal->addDay();
        }
        return $data;
    }

    // DETAIL INDIVIDUAL CS
    public function getDetailPerformance(string $bulan, int $csId): ?array
    {
        $performance = $this->getMonthlyPerformance($bulan);
        $cs = $performance['data']->firstWhere('cs_id', $csId);
        if (!$cs) {
            return null;
        }
        $daily = collect(
            $this->getDailyPerformance($bulan, $csId)
        );
        $hariMencapaiTarget = $daily
            ->where('status_target', 'tercapai')
            ->count();
        $hariBelumMencapaiTarget = $daily
            ->where('status_target', 'belum_tercapai')
            ->count();
        $hariDataBelumCukup = $daily
            ->where('status_target', 'data_belum_cukup')
            ->count();
        $hariDataLengkap = $daily
            ->where('status_data', 'lengkap')
            ->count();
        $hariDataBelumLengkap = $daily
            ->where('status_data', 'belum_lengkap')
            ->count();
        $hariDataBelumTersedia = $daily
            ->where('status_data', 'belum_tersedia')
            ->count();
        $closingTerbaik = $daily
            ->whereNotNull('closing_rate')
            ->sortByDesc('closing_rate')
            ->first();
        $omzetTertinggi = $daily
            ->filter(fn ($item) =>
                $item['omzet'] !== null
                && $item['omzet'] > 0
            )
            ->sortByDesc('omzet')
            ->first();
        $profitTertinggi = $daily
            ->whereNotNull('profit')
            ->sortByDesc('profit')
            ->first();
        return [
            'bulan' => $bulan,
            'tanggal_awal' => $performance['tanggal_awal'],
            'tanggal_akhir' => $performance['tanggal_akhir'],
            'summary' => $cs,
            'evaluasi' => [
                'total_hari' => $daily->count(),
                'hari_mencapai_target' => $hariMencapaiTarget,
                'hari_belum_mencapai_target' => $hariBelumMencapaiTarget,
                'hari_data_belum_cukup' => $hariDataBelumCukup,
                'hari_data_lengkap' => $hariDataLengkap,
                'hari_data_belum_lengkap' => $hariDataBelumLengkap,
                'hari_data_belum_tersedia' => $hariDataBelumTersedia,
            ],
            'terbaik' => [
                'closing_rate' => $closingTerbaik
                    ? [
                        'tanggal' => $closingTerbaik['tanggal'],
                        'nilai' => $closingTerbaik['closing_rate'],
                    ]
                    : null,
                'omzet' => $omzetTertinggi
                    ? [
                        'tanggal' => $omzetTertinggi['tanggal'],
                        'nilai' => $omzetTertinggi['omzet'],
                    ]
                    : null,
                'profit' => $profitTertinggi
                    ? [
                        'tanggal' => $profitTertinggi['tanggal'],
                        'nilai' => $profitTertinggi['profit'],
                    ]
                    : null,
            ],
            'daily' => $daily->values(),
        ];
    }

    // PERFORMA PRODUK
    public function getProductPerformance(string $bulan, ?int $csId = null): array
    {
        [$awal, $akhir] = $this->getPeriode($bulan);
        $query = DB::table('pesanan_per_produk as pp')
            ->join('pesanan as p', 'pp.no_pesanan', '=', 'p.no_pesanan')
            ->where('p.platform', 'meta')
            ->whereIn('p.status', self::STATUS_VALID)
            ->whereBetween('p.tanggal', [
                $awal,
                $akhir,
            ]);
        if ($csId !== null) {
            $query->where('p.id_user', $csId);
        }
        $produk = (clone $query)
            ->selectRaw('
                pp.nama_produk,
                COUNT(DISTINCT pp.no_pesanan)
                    as total_order,
                COUNT(DISTINCT pp.sku)
                    as total_sku,
                SUM(pp.jumlah)
                    as total_qty,
                SUM(pp.harga * pp.jumlah)
                    as total_penjualan,
                SUM(pp.hpp * pp.jumlah)
                    as total_hpp,
                SUM(
                    CASE
                        WHEN pp.harga IS NULL
                            OR pp.jumlah IS NULL
                        THEN 1
                        ELSE 0
                    END
                ) as harga_belum_tersedia,
                SUM(
                    CASE
                        WHEN pp.hpp IS NULL
                            OR pp.jumlah IS NULL
                        THEN 1
                        ELSE 0
                    END
                ) as hpp_belum_tersedia
            ')
            ->groupBy('pp.nama_produk')
            ->orderByDesc('total_penjualan')
            ->get();
        $penjualanLengkap = $produk->every(
            fn ($item) =>
                (int) $item->harga_belum_tersedia === 0
        );
        $hppLengkap = $produk->every(
            fn ($item) =>
                (int) $item->hpp_belum_tersedia === 0
        );
        $totalPenjualan = $penjualanLengkap
            ? round(
                (float) $produk->sum('total_penjualan'),
                2
            )
            : null;
        $totalHpp = $hppLengkap
            ? round(
                (float) $produk->sum('total_hpp'),
                2
            )
            : null;
        $totalLabaKotor = $totalPenjualan !== null
            && $totalHpp !== null
            ? round($totalPenjualan - $totalHpp, 2)
            : null;
        $totalOrder = (clone $query)
            ->distinct()
            ->count('pp.no_pesanan');
        $data = $produk->map(function ($item) use (
            $totalPenjualan
        ) {
            $namaProduk = $item->nama_produk
                ?? 'Produk Tanpa Nama';
            $totalQty = (int) ($item->total_qty ?? 0);
            $totalOrder = (int) ($item->total_order ?? 0);
            $totalSku = (int) ($item->total_sku ?? 0);
            $hargaLengkap = (int)
                $item->harga_belum_tersedia === 0;
            $hppLengkap = (int)
                $item->hpp_belum_tersedia === 0;
            $penjualan = $hargaLengkap
                ? round(
                    (float) ($item->total_penjualan ?? 0),
                    2
                )
                : null;
            $hpp = $hppLengkap
                ? round(
                    (float) ($item->total_hpp ?? 0),
                    2
                )
                : null;
            $labaKotor = $penjualan !== null
                && $hpp !== null
                ? round($penjualan - $hpp, 2)
                : null;
            $margin = $this->divide($labaKotor, $penjualan, 100);
            $kontribusi = $this->divide($penjualan, $totalPenjualan, 100);
            $hargaRataRata = $this->divide($penjualan, $totalQty);
            $hppRataRata = $this->divide($hpp, $totalQty);
            return [
                'nama_produk' => $namaProduk,
                'total_sku' => $totalSku,
                'total_order' => $totalOrder,
                'total_qty' => $totalQty,
                'total_penjualan' => $penjualan,
                'total_hpp' => $hpp,
                'laba_kotor' => $labaKotor,
                'margin' => $margin,
                'kontribusi' => $kontribusi,
                'harga_rata_rata' => $hargaRataRata,
                'hpp_rata_rata' => $hppRataRata,
                'harga_lengkap' => $hargaLengkap,
                'hpp_lengkap' => $hppLengkap,
            ];
        })->values();
        $produkPenjualanTertinggi = $data
            ->whereNotNull('total_penjualan')
            ->sortByDesc('total_penjualan')
            ->first();
        $produkQtyTertinggi = $data
            ->sortByDesc('total_qty')
            ->first();
        $produkLabaTertinggi = $data
            ->whereNotNull('laba_kotor')
            ->sortByDesc('laba_kotor')
            ->first();
        $daftarCS = $this->getDaftarCS($awal, $akhir);
        return [
            'bulan' => $bulan,
            'tanggal_awal' => $awal,
            'tanggal_akhir' => $akhir,
            'cs_id' => $csId,
            'summary' => [
                'total_produk' => $data->count(),
                'total_order' => $totalOrder,
                'total_qty' => $data->sum('total_qty'),
                'total_penjualan' => $totalPenjualan,
                'total_hpp' => $totalHpp,
                'total_laba_kotor' => $totalLabaKotor,
                'margin' => $this->divide($totalLabaKotor, $totalPenjualan, 100),
                'harga_lengkap' => $penjualanLengkap,
                'hpp_lengkap' => $hppLengkap,
            ],
            'terbaik' => [
                'penjualan' => $produkPenjualanTertinggi,
                'qty' => $produkQtyTertinggi,
                'laba_kotor' => $produkLabaTertinggi,
            ],
            'daftar_cs' => $daftarCS,
            'data' => $data,
        ];
    }

    // PERFORMA HARIAN META
    public function getDailyMetaPerformance(string $bulan): array
    {
        [$awal, $akhir] = $this->getPeriode($bulan);
        $akhir = min($akhir, Carbon::now('Asia/Jakarta')->toDateString());
        // AGREGASI PESANAN HARIAN
        $pesanan = $this->queryPesanan($awal, $akhir)
            ->leftJoinSub($this->queryPembayaran(), 'pembayaran', function ($join) {
                $join->on('pesanan.no_pesanan', '=', 'pembayaran.no_pesanan');
            })
            ->selectRaw('
                DATE(pesanan.tanggal) as tanggal,
                COUNT(*) as total_order,
                SUM(pesanan.total_hpp) as total_hpp,
                SUM(pesanan.total_admin) as total_admin,
                SUM(COALESCE(pembayaran.cod, 0)) as total_cod,
                SUM(COALESCE(pembayaran.non_cod, 0)) as total_non_cod,
                SUM(COALESCE(pembayaran.dp, 0)) as total_dp,
                SUM(
                    COALESCE(pembayaran.cod, 0)
                    + COALESCE(pembayaran.non_cod, 0)
                    + COALESCE(pembayaran.dp, 0)
                ) as omzet,
                SUM(CASE WHEN pembayaran.no_pesanan IS NULL
                    THEN 1 ELSE 0 END) as pembayaran_belum_tersedia,
                SUM(CASE WHEN pesanan.total_hpp IS NULL
                    OR pesanan.total_admin IS NULL
                    THEN 1 ELSE 0 END) as biaya_belum_tersedia
            ')
            ->groupByRaw('DATE(pesanan.tanggal)')
            ->get()
            ->keyBy(fn ($item) => Carbon::parse($item->tanggal)->toDateString());
        // AGREGASI LEAD DAN SPEND HARIAN
        $leads = $this->queryLead($awal, $akhir)
            ->selectRaw('
                tanggal,
                COUNT(*) as total_cs,
                COUNT(lead_cs) as cs_sudah_input,
                COUNT(lead_ads) as ads_sudah_input,
                COUNT(spend) as spend_sudah_input,
                SUM(lead_cs) as total_lead_cs,
                SUM(lead_ads) as total_lead_ads,
                SUM(spend) as total_spend
            ')
            ->groupBy('tanggal')
            ->get()
            ->keyBy(fn ($item) => Carbon::parse($item->tanggal)->toDateString());
        // MEMBUAT PERIODE HARIAN
        $tanggal = Carbon::parse($awal, 'Asia/Jakarta');
        $tanggalAkhir = Carbon::parse($akhir, 'Asia/Jakarta');
        $data = [];
        while ($tanggal->lte($tanggalAkhir)) {
            $key = $tanggal->toDateString();
            $order = $pesanan->get($key);
            $lead = $leads->get($key);
            // DATA PESANAN
            $totalOrder = (int) ($order->total_order ?? 0);
            $totalHpp = (float) ($order->total_hpp ?? 0);
            $totalAdmin = (float) ($order->total_admin ?? 0);
            $totalCOD = (float) ($order->total_cod ?? 0);
            $totalNonCOD = (float) ($order->total_non_cod ?? 0);
            $totalDP = (float) ($order->total_dp ?? 0);
            // KELENGKAPAN DATA KEUANGAN
            $pembayaranBelumTersedia = (int) ($order->pembayaran_belum_tersedia ?? 0);
            $biayaBelumTersedia = (int) ($order->biaya_belum_tersedia ?? 0);
            // TOTAL OMZET
            $omzet = $pembayaranBelumTersedia === 0
                ? round((float) ($order->omzet ?? 0), 2)
                : null;
            // DATA LEAD DAN SPEND
            $leadCS = isset($lead->total_lead_cs)
                ? (int) $lead->total_lead_cs : null;
            $leadAds = isset($lead->total_lead_ads)
                ? (int) $lead->total_lead_ads : null;
            $spend = isset($lead->total_spend)
                ? (float) $lead->total_spend : null;
            // KELENGKAPAN INPUT HARIAN
            $totalCS = (int) ($lead->total_cs ?? 0);
            $csSudahInput = (int) ($lead->cs_sudah_input ?? 0);
            $adsSudahInput = (int) ($lead->ads_sudah_input ?? 0);
            $spendSudahInput = (int) ($lead->spend_sudah_input ?? 0);
            $csLengkap = $totalCS > 0 && $csSudahInput === $totalCS;
            $adsLengkap = $totalCS > 0 && $adsSudahInput === $totalCS;
            $spendLengkap = $totalCS > 0 && $spendSudahInput === $totalCS;
            // PROFIT SEBELUM IKLAN
            $profitSebelumIklan = $omzet !== null && $biayaBelumTersedia === 0
                ? round($omzet - $totalHpp - $totalAdmin, 2)
                : null;
            // ESTIMASI PROFIT SETELAH IKLAN
            $profit = $spendLengkap && $profitSebelumIklan !== null
                ? round($profitSebelumIklan - $spend, 2)
                : null;
            // BIAYA TERCATAT
            $biayaTercatat = $biayaBelumTersedia === 0
                ? round($totalHpp + $totalAdmin + ($spend ?? 0), 2)
                : null;
            // TOTAL BIAYA HPP, ADMIN, DAN IKLAN
            $totalBiaya = $spendLengkap && $biayaTercatat !== null
                ? $biayaTercatat : null;
            // EFISIENSI DAN CLOSING RATE
            $closingRate = $csLengkap
                ? $this->divide($totalOrder, $leadCS, 100) : null;
            $cplCS = $csLengkap && $spendLengkap
                ? $this->divide($spend, $leadCS) : null;
            $cplAds = $adsLengkap && $spendLengkap
                ? $this->divide($spend, $leadAds) : null;
            $cpo = $spendLengkap
                ? $this->divide($spend, $totalOrder) : null;
            $roas = $spendLengkap
                ? $this->divide($omzet, $spend) : null;
            $profitMargin = $this->divide($profit, $omzet, 100);
            // HASIL PERFORMA HARIAN META
            $data[] = [
                'tanggal' => $key,
                'label_tanggal' => $tanggal->format('d/m'),
                'total_cs' => $totalCS,
                'total_order' => $totalOrder,
                'total_cod' => $totalCOD,
                'total_non_cod' => $totalNonCOD,
                'total_dp' => $totalDP,
                'omzet' => $omzet,
                'total_hpp' => $totalHpp,
                'total_admin' => $totalAdmin,
                'spend' => $spend,
                'biaya_tercatat' => $biayaTercatat,
                'total_biaya' => $totalBiaya,
                'profit_sebelum_iklan' => $profitSebelumIklan,
                'profit' => $profit,
                'profit_margin' => $profitMargin,
                'lead_cs' => $leadCS,
                'lead_ads' => $leadAds,
                'closing_rate' => $closingRate,
                'target_closing' => self::TARGET_CLOSING,
                'cpl_cs' => $cplCS,
                'cpl_ads' => $cplAds,
                'cpo' => $cpo,
                'roas' => $roas,
                'cs_belum_input' => $totalCS - $csSudahInput,
                'ads_belum_input' => $totalCS - $adsSudahInput,
                'spend_belum_input' => $totalCS - $spendSudahInput,
                'cs_lengkap' => $csLengkap,
                'ads_lengkap' => $adsLengkap,
                'spend_lengkap' => $spendLengkap,
                'pembayaran_belum_tersedia' => $pembayaranBelumTersedia,
                'biaya_belum_tersedia' => $biayaBelumTersedia,
            ];
            $tanggal->addDay();
        }
        return $data;
    }

    // RINGKASAN META
    public function getMetaSummary(string $bulan): array
    {
        // AMBIL RINGKASAN DAN PERFORMA CS
        $summary = $this->getMonthlySummary($bulan);
        $performance = $this->getMonthlyPerformance($bulan);
        $daily = collect($this->getDailyMetaPerformance($bulan));
        // DATA KEUANGAN
        $omzet = $summary['total_omzet'];
        $hpp = $summary['total_hpp'];
        $admin = $summary['total_admin'];
        $spend = $summary['total_spend'];
        $profit = $summary['total_profit'];
        // VALIDASI KELENGKAPAN HPP DAN ADMIN
        $biayaLengkap = $performance['data']->every(
            fn ($item) => $item['biaya_belum_tersedia'] === 0
        );
        // TOTAL BIAYA YANG SUDAH TERCATAT
        $biayaTercatat = $biayaLengkap
            ? round($hpp + $admin + ($spend ?? 0), 2)
            : null;
        // TOTAL BIAYA HPP, ADMIN, DAN IKLAN
        $totalBiaya = $summary['spend_lengkap'] && $biayaTercatat !== null
            ? $biayaTercatat : null;
        // PERSENTASE BIAYA TERHADAP OMZET
        $rasioHpp = $biayaLengkap
            ? $this->divide($hpp, $omzet, 100) : null;
        $rasioAdmin = $biayaLengkap
            ? $this->divide($admin, $omzet, 100) : null;
        $rasioSpend = $summary['spend_lengkap']
            ? $this->divide($spend, $omzet, 100) : null;
        $rasioBiaya = $this->divide($totalBiaya, $omzet, 100);
        // KOMPOSISI BIAYA TERCATAT
        $komposisiBiaya = [
            [
                'label' => 'HPP',
                'nominal' => $hpp,
                'persentase' => $this->divide($hpp, $biayaTercatat, 100),
                'lengkap' => $biayaLengkap,
            ],
            [
                'label' => 'Admin',
                'nominal' => $admin,
                'persentase' => $this->divide($admin, $biayaTercatat, 100),
                'lengkap' => $biayaLengkap,
            ],
            [
                'label' => 'Spend',
                'nominal' => $spend,
                'persentase' => $this->divide($spend, $biayaTercatat, 100),
                'lengkap' => $summary['spend_lengkap'],
            ],
        ];
        // KOMPOSISI PEMBAYARAN
        $komposisiPembayaran = [
            [
                'label' => 'COD',
                'nominal' => $summary['total_cod'],
                'persentase' => $this->divide($summary['total_cod'], $omzet, 100),
            ],
            [
                'label' => 'Non-COD',
                'nominal' => $summary['total_non_cod'],
                'persentase' => $this->divide($summary['total_non_cod'], $omzet, 100),
            ],
            [
                'label' => 'DP',
                'nominal' => $summary['total_dp'],
                'persentase' => $this->divide($summary['total_dp'], $omzet, 100),
            ],
        ];
        // KONTRIBUSI PER CUSTOMER SERVICE
        $kontribusiCS = $performance['data']->map(function ($item) use ($omzet, $profit) {
            return [
                'cs_id' => $item['cs_id'],
                'nama_cs' => $item['nama_cs'],
                'aktif' => $item['aktif'],
                'total_order' => $item['total_order'],
                'omzet' => $item['omzet'],
                'spend' => $item['spend'],
                'spend_lengkap' => $item['spend_lengkap'],
                'profit' => $item['profit'],
                'profit_sebelum_iklan' => $item['profit_sebelum_iklan'],
                'closing_rate' => $item['closing_rate'],
                'roas' => $item['roas'],
                'kontribusi_omzet' => $this->divide($item['omzet'], $omzet, 100),
                'kontribusi_profit' => $profit > 0
                    ? $this->divide($item['profit'], $profit, 100)
                    : null,
            ];
        })->sortByDesc('omzet')->values();
        // PERFORMA HARIAN TERBAIK
        $omzetTertinggi = $daily
            ->filter(fn ($item) => $item['omzet'] !== null && $item['omzet'] > 0)
            ->sortByDesc('omzet')
            ->first();
        $profitTertinggi = $daily
            ->whereNotNull('profit')
            ->sortByDesc('profit')
            ->first();
        $closingTertinggi = $daily
            ->whereNotNull('closing_rate')
            ->sortByDesc('closing_rate')
            ->first();
        // TAMBAHAN RINGKASAN KEUANGAN
        $summary['total_biaya_tercatat'] = $biayaTercatat;
        $summary['total_biaya'] = $totalBiaya;
        $summary['biaya_lengkap'] = $biayaLengkap && $summary['spend_lengkap'];
        $summary['rasio_hpp'] = $rasioHpp;
        $summary['rasio_admin'] = $rasioAdmin;
        $summary['rasio_spend'] = $rasioSpend;
        $summary['rasio_biaya'] = $rasioBiaya;
        $summary['rata_rata_order'] = $this->divide($omzet, $summary['total_order']);
        // HASIL RINGKASAN META
        return [
            'bulan' => $bulan,
            'tanggal_awal' => $summary['tanggal_awal'],
            'tanggal_akhir' => $summary['tanggal_akhir'],
            'summary' => $summary,
            'komposisi_biaya' => $komposisiBiaya,
            'komposisi_pembayaran' => $komposisiPembayaran,
            'kontribusi_cs' => $kontribusiCS,
            'terbaik' => [
                'omzet' => $omzetTertinggi,
                'profit' => $profitTertinggi,
                'closing_rate' => $closingTertinggi,
            ],
            'daily' => $daily->values(),
        ];
    }

    // PERBANDINGAN BULANAN META
    public function getMetaMonthlyComparison(string $bulan): array
    {
        // MENENTUKAN BULAN SEBELUMNYA
        $bulanSebelumnya = Carbon::parse($bulan . '-01', 'Asia/Jakarta')
            ->subMonthNoOverflow()
            ->format('Y-m');
        // AMBIL RINGKASAN KEDUA PERIODE
        $sekarang = $this->getMonthlySummary($bulan);
        $sebelumnya = $this->getMonthlySummary($bulanSebelumnya);
        // VALIDASI KELENGKAPAN DATA PARSIAL
        foreach (['lead_cs', 'lead_ads', 'spend'] as $key) {
            $field = 'total_' . $key;
            $flag = $key . '_lengkap';
            if (!$sekarang[$flag]) {
                $sekarang[$field] = null;
            }
            if (!$sebelumnya[$flag]) {
                $sebelumnya[$field] = null;
            }
        }
        // DAFTAR INDIKATOR PERBANDINGAN
        $indikator = [
            'total_omzet',
            'total_hpp',
            'total_admin',
            'total_profit_sebelum_iklan',
            'total_profit',
            'total_spend',
            'total_order',
            'total_lead_cs',
            'total_lead_ads',
            'closing_rate',
            'profit_margin',
            'cpl_cs',
            'cpl_ads',
            'cpo',
            'roas',
        ];
        $data = [];
        foreach ($indikator as $key) {
            $nilaiSekarang = $sekarang[$key] ?? null;
            $nilaiSebelumnya = $sebelumnya[$key] ?? null;
            // SELISIH NOMINAL ATAU NILAI
            $selisih = $nilaiSekarang !== null && $nilaiSebelumnya !== null
                ? round($nilaiSekarang - $nilaiSebelumnya, 2)
                : null;
            // PERSENTASE PERUBAHAN
            $persentase = $nilaiSebelumnya !== null && $nilaiSebelumnya != 0
                ? $this->divide($selisih, abs($nilaiSebelumnya), 100)
                : null;
            // STATUS PERUBAHAN
            $status = match (true) {
                $selisih === null => 'data_belum_cukup',
                $selisih > 0 => 'naik',
                $selisih < 0 => 'turun',
                default => 'tetap',
            };
            $data[$key] = [
                'sekarang' => $nilaiSekarang,
                'sebelumnya' => $nilaiSebelumnya,
                'selisih' => $selisih,
                'persentase' => $persentase,
                'status' => $status,
            ];
        }
        // HASIL PERBANDINGAN
        return [
            'bulan_sekarang' => $bulan,
            'bulan_sebelumnya' => $bulanSebelumnya,
            'periode' => 'bulanan',
            'bulan_berjalan' => $bulan === now('Asia/Jakarta')->format('Y-m'),
            'data' => $data,
        ];
    }
    // RESET CACHE SETELAH PERUBAHAN DATA ATAU UNTUK PENGUJIAN
    public function clearPerformanceCache(): void
    {
        $this->monthlyPerformanceCache = [];
        $this->monthlySummaryCache = [];
    }
}