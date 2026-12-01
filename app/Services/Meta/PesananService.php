<?php

namespace App\Services\Meta;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class PesananService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function getPesanan()
    {
        $pesanan = Pesanan::with('user')->where('platform', 'meta')
            ->where('status', 'proses')
            ->orderBy('no_pesanan', 'desc');

        return DataTables::eloquent($pesanan)
            ->addIndexColumn()
            ->filter(function ($query) {
                $keyword = request()->input('search.value');

                if (filled($keyword)) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('no_pesanan', 'like', "%{$keyword}%")
                            ->orWhere('nama_cs', 'like', "%{$keyword}%");
                    });
                }
            })
            ->make(true);
    }
}
