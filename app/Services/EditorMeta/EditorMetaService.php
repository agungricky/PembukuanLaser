<?php

namespace App\Services\EditorMeta;

use App\Models\kategori;
use App\Models\PesananPerProduk;
use App\Models\User;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class EditorMetaService
{
    public function kategoriPekerjaan(?int $kategoriId = null)
    {
        $perproduk = PesananPerProduk::with('produk.kategori')
            ->whereNull('editor_id')
            ->whereNull('pengerjaan_editor_at')
            ->whereHas('pesanan', function ($query) {
                $query->where('platform', 'meta')
                    ->where('status', 'proses');
            })
            ->when($kategoriId === 0, function ($query) {
                $query->whereDoesntHave('produk.kategori');
            })
            ->when($kategoriId !== null && $kategoriId !== 0, function ($query) use ($kategoriId) {
                $query->whereHas('produk.kategori', function ($kategori) use ($kategoriId) {
                    $kategori->whereKey($kategoriId);
                });
            })
            ->get();

        $kategori = $perproduk
            ->groupBy(function ($item) {
                return $item->produk?->kategori?->nama_kategori
                    ?? 'Belum Punya Kategori';
            })
            ->map(function ($items) {
                return [
                    'id' => $items->first()->produk?->kategori?->id ?? 0,
                    'total_perproduk' => $items->count(),
                ];
            });

        return $kategori;
    }

    public function dataPekerjaan($kategori)
    {
        $kategoriId = (int) $kategori;
        $kategoriNama = $kategoriId === 0 ? 'Belum Punya Kategori' : kategori::whereKey($kategoriId)->value('nama_kategori');

        $dataCS = User::query()
            ->where('role', 'cs')
            ->orderBy('name')
            ->get(['id', 'name']);

        return compact('kategoriId', 'kategoriNama', 'dataCS');
    }

    private function queryPekerjaan(int $kategoriId)
    {
        return PesananPerProduk::query()
            ->whereNull('editor_id')
            ->whereNull('pengerjaan_editor_at')
            ->whereHas('pesanan', function ($query) {
                $query->where('platform', 'meta')
                    ->where('status', 'proses');
            })
            ->when($kategoriId === 0, function ($query) {
                $query->whereDoesntHave('produk.kategori');
            }, function ($query) use ($kategoriId) {
                $query->whereHas('produk.kategori', function ($q) use ($kategoriId) {
                    $q->where('id', $kategoriId);
                });
            });
    }

    public function datapesanan(Request $request, $kategori)
    {
        $query = $this->queryPekerjaan((int) $kategori)
            ->with(['pesanan.user', 'produk.kategori']);

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->filter(function ($query) use ($request) {
                $keyword = $request->input('search.value');
                $tanggal = $request->input('tanggal');
                $custom = $request->input('custom');

                if (filled($keyword)) {
                    $query->where(function ($q) use ($keyword) {
                        $like = "%{$keyword}%";
                        $q->where('no_pesanan', 'like', $like)
                            ->orWhere('nama_produk', 'like', $like)
                            ->orWhere('variasi', 'like', $like)
                            ->orWhere('sku', 'like', $like)
                            ->orWhere('catatan', 'like', $like)
                            ->orWhereHas('pesanan', function ($pesanan) use ($like) {
                                $pesanan->where('nama_pembeli', 'like', $like)
                                    ->orWhereHas('user', function ($user) use ($like) {
                                        $user->where('name', 'like', $like);
                                    });
                            });
                    });
                }

                if (filled($tanggal)) {
                    $query->whereHas('pesanan', function ($pesanan) use ($tanggal) {
                        $pesanan->whereDate('batas_kirim_at', $tanggal);
                    });
                }

                // Filter jenis produk
                if ($custom === 'custom') {
                    $query->whereRaw("UPPER(TRIM(sku)) LIKE ?", ['%C']);
                } elseif ($custom === 'non_custom') {
                    $query->where(function ($q) {
                        $q->whereRaw("UPPER(TRIM(sku)) NOT LIKE ?", ['%C'])
                            ->orWhereNull('sku');
                    });
                }
            })
            ->addColumn('tanggal', function ($row) {
                return $row->pesanan?->tanggal?->format('d/m/Y') ?? '-';
            })
            ->addColumn('cs', function ($row) {
                return $row->pesanan?->user?->name ?? '-';
            })
            ->addColumn('batas_kirim_at', function ($row) {
                return $row->pesanan?->batas_kirim_at?->format('Y-m-d') ?? null;
            })
            ->make(true);
    }
}
