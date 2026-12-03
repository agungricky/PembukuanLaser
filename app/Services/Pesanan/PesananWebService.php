<?php

namespace App\Services\Pesanan;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;

class PesananWebService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function getPesanan($proses)
    {
        $pesanan = Pesanan::with([
            'user',
            'pesanan_per_produk.produk'
        ])
            ->where('platform', 'meta')
            ->where('tanggal', '>=', now()->subMonths(6)->startOfDay())
            ->when($proses !== 'all', function ($query) use ($proses) {
                $query->where('status', $proses);
            })
            ->orderBy('tanggal', $proses === 'all' ? 'asc' : 'desc');

        return DataTables::eloquent($pesanan)
            ->addIndexColumn()
            ->filter(function ($query) use ($proses) {
                $keyword = request()->input('search.value');
                $tanggal = request()->input('tanggal');
                $cs = request()->input('cs');

                if (filled($keyword)) {
                    $query->where(function ($q) use ($keyword, $proses) {
                        $q->where('no_pesanan', 'like', "%{$keyword}%")
                            ->orWhere('no_resi', 'like', "%{$keyword}%")
                            ->when($proses !== 'proses', function ($q) use ($keyword) {
                                $q->orWhere('nama_pembeli', 'like', "%{$keyword}%");
                            });
                    });
                }

                if (filled($tanggal)) {
                    $query->whereDate('tanggal', $tanggal);
                }

                if (filled($cs)) {
                    $query->whereHas('user', function ($userQuery) use ($cs) {
                        $userQuery->where('id', $cs);
                    });
                }
            })
            ->editColumn('tanggal', function ($row) {
                return $row->tanggal
                    ? Carbon::parse($row->tanggal)->format('d/m/Y')
                    : '-';
            })
            ->rawColumns(['kurir'])
            ->make(true);
    }
}
