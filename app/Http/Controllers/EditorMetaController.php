<?php

namespace App\Http\Controllers;

use App\Models\PesananPerProduk;
use App\Services\EditorMeta\EditorMetaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class EditorMetaController extends Controller
{
    public function __construct(
        protected EditorMetaService $editorMetaService
    ) {}

    public function index()
    {
        $kategori = $this->editorMetaService->kategoriPekerjaan();
        return view('meta.editor.pekerjaan', compact('kategori'));
    }

    public function pekerjaan($kategori)
    {
        $data = $this->editorMetaService->dataPekerjaan($kategori);
        return view('meta.editor.list_pekerjaan', $data);
    }

    public function datapesanan(Request $request, $kategori)
    {
        return $this->editorMetaService->datapesanan($request, $kategori);
    }

    public function simpanPekerjaan(Request $request)
    {
        $request->validate([
            'id_per_produk' => 'required|array|min:1',
            'id_per_produk.*' => 'required|integer|distinct|exists:pesanan_per_produk,id_per_produk',
        ]);

        $jumlah = PesananPerProduk::whereIn('id_per_produk', $request->id_per_produk)
            ->whereNull('editor_id')
            ->update([
                'editor_id' => Auth::id()
            ]);

        return response()->json([
            'success' => $jumlah > 0,
            'message' => $jumlah > 0 ? "$jumlah perproduk berhasil diambil." 
                    : 'Pekerjaan sudah diambil atau tidak tersedia.',
            'jumlah' => $jumlah
        ]);
    }
}
