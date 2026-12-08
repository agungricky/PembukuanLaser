<?php

namespace App\Services\EditorMeta;

use App\Models\LaporanEditor;
use App\Models\PesananPerProduk;
use App\Models\User;
use Carbon\Carbon;

class LeaderEditorService
{
    private function card($bulanTahun, $editorId, $awalBulan, $akhirBulan)
    {
        $user = User::where('platform', 'meta')
            ->where('role', 'editor')
            ->when($editorId, fn($query) => $query->where('id', $editorId))
            ->get();

        $selesai = PesananPerProduk::whereBetween('pengerjaan_editor_at', [$awalBulan, $akhirBulan])
            ->when($editorId, fn($query) => $query->where('editor_id', $editorId))
            ->whereNotnull('pengerjaan_editor_at')
            ->whereHas('pesanan', function ($query) {
                $query->where('status', 'proses')
                    ->where('platform', 'meta');
            })->get();

        $belumSelesai = PesananPerProduk::whereNull('pengerjaan_editor_at')
            ->when($editorId, fn($query) => $query->where('editor_id', $editorId))
            ->whereHas('pesanan', function ($query) use ($awalBulan, $akhirBulan) {
                $query->where('status', 'proses')
                    ->where('platform', 'meta')
                    ->whereBetween('input_at', [$awalBulan, $akhirBulan]);
            })->get();

        $editorTerbanyak = PesananPerProduk::with('editor')
            ->whereNotNull('editor_id')
            ->whereBetween('pengerjaan_editor_at', [$awalBulan, $akhirBulan])
            ->when($editorId, fn($query) => $query->where('editor_id', $editorId))
            ->whereHas('pesanan', function ($query) {
                $query->where('platform', 'meta');
            })
            ->selectRaw('editor_id, COUNT(*) as total')
            ->groupBy('editor_id')
            ->orderByDesc('total')
            ->first();

        return (object) [
            'user' => $user,
            'selesai' => $selesai,
            'belumSelesai' => $belumSelesai,
            'editorTerbanyak' => $editorTerbanyak
        ];
    }

    private function laporanHarian(?int $editorId = null)
    {
        $today = today();
        $user = User::where('platform', 'meta')
            ->where('role', 'editor')
            ->where('aktif', 1)
            ->when($editorId, fn($query) => $query->whereKey($editorId))
            ->get();

        $data = $user->map(function ($item) use ($today) {
            return (object) [
                'id' => $item->id,
                'nama' => $item->name,
                'total' => PesananPerProduk::where('editor_id', $item->id)
                    ->whereDate('pengerjaan_editor_at', $today)
                    ->whereHas('pesanan', fn($query) => $query->where('platform', 'meta'))
                    ->count(),
            ];
        })->sortByDesc('total')->values();

        return $data;
    }

    private function rekapHarian($awalBulan, $akhirBulan, ?int $editorId = null)
    {
        $jumlahHari = $awalBulan->daysInMonth;
        $users = User::where('platform', 'meta')
            ->where('role', 'editor')
            ->where('aktif', 1)
            ->when($editorId, fn($query) => $query->whereKey($editorId))
            ->orderBy('name')
            ->get();

        $laporan = LaporanEditor::selectRaw('user_id, DAY(tanggal) as hari, SUM(terselesaikan) as total')
            ->whereBetween('tanggal', [$awalBulan->toDateString(), $akhirBulan->toDateString()])
            ->groupBy('user_id')
            ->groupByRaw('DAY(tanggal)')
            ->toBase()
            ->get()
            ->groupBy('user_id')
            ->map(fn($item) => $item->pluck('total', 'hari'));

        $data = $users->map(function ($item) use ($laporan, $jumlahHari) {
            $laporanUser = $laporan->get($item->id, collect());
            $harian = [];
            for ($i = 1; $i <= $jumlahHari; $i++) {
                $harian[$i] = $laporanUser->has($i)
                    ? (int) $laporanUser->get($i)
                    : null;
            }
            return (object) [
                'id' => $item->id,
                'nama' => $item->name,
                'harian' => $harian,
                'total' => array_sum($harian),
            ];
        });

        $totalHarian = [];
        for ($i = 1; $i <= $jumlahHari; $i++) {
            $nilai = $data->pluck("harian.$i")->filter(fn($item) => $item !== null);
            $totalHarian[$i] = $nilai->isEmpty() ? null : $nilai->sum();
        }

        return (object) [
            'jumlahHari' => $jumlahHari,
            'data' => $data,
            'totalHarian' => $totalHarian,
            'totalBulanan' => $data->sum('total'),
        ];
    }

    public function ringkasan($request)
    {
        $bulanTahun = $request->bulan ?? now()->format('Y-m');
        $editorId = $request->filled('editor') ? (int) $request->editor : null;
        $awalBulan = Carbon::createFromFormat('Y-m', $bulanTahun)->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $card = $this->card($bulanTahun, $editorId, $awalBulan, $akhirBulan);

        $laporanHarian = $this->laporanHarian($editorId);
        $rekapHarian = $this->rekapHarian($awalBulan, $akhirBulan, $editorId);

        return (object) [
            'periode' => $awalBulan,
            'card' => (object) [
                'user' => $card->user,
                'selesai' => $card->selesai,
                'belumSelesai' => $card->belumSelesai,
                'editorTerbanyak' => $card->editorTerbanyak,
            ],
            'laporanHarian' => $laporanHarian,
            'rekapHarian' => $rekapHarian,
        ];
    }
}
