<?php

namespace App\Http\Controllers;

use App\Models\kategori;
use App\Models\PesananPerProduk;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class EditorMetaController extends Controller
{
    public function index()
    {
        $perproduk = PesananPerProduk::with('produk.kategori')
            ->whereNull('editor_id')
            ->where('pengerjaan_editor', false)
            ->whereHas('pesanan', function ($query) {
                $query->where('platform', 'meta')
                    ->where('status', 'proses');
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

        return view('meta.editor.pekerjaan', compact('kategori'));
    }

    // QUERY PEKERJAAN EDITOR
    private function queryPekerjaan(int $kategoriId)
    {
        return PesananPerProduk::query()
            ->whereNull('editor_id')
            ->where('pengerjaan_editor', false)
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

    // HALAMAN PEKERJAAN
    public function pekerjaan($kategori)
    {
        $kategoriId = (int) $kategori;
        $kategoriNama = $kategoriId === 0
            ? 'Belum Punya Kategori'
            : kategori::whereKey($kategoriId)->value('nama_kategori');

        $dataCS = User::query()
            ->where('role', 'cs')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('meta.editor.list_pekerjaan', compact(
            'kategoriId',
            'kategoriNama',
            'dataCS'
        ));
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
                $cs = $request->input('cs');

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
                        $pesanan->whereDate('tanggal', $tanggal);
                    });
                }

                if (filled($cs)) {
                    $query->whereHas('pesanan.user', function ($user) use ($cs) {
                        $user->whereKey($cs);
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
