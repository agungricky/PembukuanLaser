<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\User;
use App\Services\Location\WilayahIndo;
use App\Services\Pesanan\PesananWebService;
use App\Services\Pesanan\PesananService as PesananAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;

class MetaController extends Controller
{
    public function __construct(
        protected PesananWebService $pesananWebService,
        protected PesananAppService $pesananAppService,
        protected WilayahIndo $wilayahIndo
    ) {}

    public function dashboard()
    {
        $pesanan = Pesanan::where('platform', 'meta')->where('status', 'proses')->get();
        $perluVerifikasi = $pesanan->where('pengajuan_resi_meta', false)->count();
        $perluResi = $pesanan->whereNull('no_resi')->count();
        $antreanPacking = $pesanan->whereNotNull('no_resi')->whereNull('foto_at')->count();
        $terlambat = $pesanan->whereNotNull('batas_kirim_at')->where('batas_kirim_at', '<', now()->startOfDay())->count();

        return view('meta.dashboard', compact(
            'perluVerifikasi',
            'perluResi',
            'antreanPacking',
            'terlambat'
        ));
    }

    public function rincianPesanan(string $no_pesanan)
    {
        $user = auth()->user();

        // VALIDASI HAK AKSES
        abort_unless(
            $user && $user->aktif
            && $user->platform === 'meta'
            && in_array($user->role, ['pegawai', 'advertiser'], true),
            403
        );

        // VALIDASI PESANAN META
        Pesanan::query()
            ->where('no_pesanan', $no_pesanan)
            ->where('platform', 'meta')
            ->firstOrFail();

        $data = json_decode(json_encode(
            $this->pesananAppService->edit($no_pesanan)
        ));

        $desaId = $data->informasiPembeli->address->desa ?? null;
        $alamat = filled($desaId) ? $this->wilayahIndo->alamatLengkap($desaId) : null;

        if (isset($data->informasiPembeli->address)) {
            $data->informasiPembeli->address->namaProvinsi = $alamat->provinsi->name ?? null;
            $data->informasiPembeli->address->namaKabupatenKota = $alamat->kabupaten_kota->name ?? null;
            $data->informasiPembeli->address->namaKecamatan = $alamat->kecamatan->name ?? null;
            $data->informasiPembeli->address->namaDesa = $alamat->desa->name ?? null;
        }

        $isAdvertiser = $user->role === 'advertiser';

        return view('meta.pesanan.rincian', compact('data', 'alamat', 'isAdvertiser'));
    }

    public function pesananView(string $proses)
    {
        $dataCS = User::where('role', 'cs')->get();
        return match ($proses) {
            'all' => view('meta.pesanan.semua_pesanan', compact('proses', 'dataCS')),
            'proses' => view('meta.pesanan.proses', compact('proses', 'dataCS')),
            'kirim' => view('meta.pesanan.kirim', compact('proses', 'dataCS')),
            'selesai' => view('meta.pesanan.diterima', compact('proses', 'dataCS')),
            'batal' => view('meta.pesanan.batal', compact('proses', 'dataCS')),
            'ceking' => view('meta.pesanan.cek', compact('proses', 'dataCS')),
            'urgent' => view('meta.pesanan.urgent', compact('proses', 'dataCS')),
            default => abort(404),
        };
    }

    public function pesanan(string $proses)
    {
        return $this->pesananWebService->getPesanan($proses);
    }

    public function urgent(){
        return $this->pesananWebService->urgent();
    }

    public function pengajuanResi()
    {
        $dataCS = Pesanan::where('platform', 'meta')
            ->whereNull('no_resi')
            ->whereNull('pengajuan_resi_meta')
            ->get();

        $userCS = User::where('role', 'cs')->get();

        return view('meta.pesanan.pengajuan_resi', compact('dataCS', 'userCS'));
    }

    public function pengajuanResi_json(Request $request)
    {
        $query = Pesanan::query()
            ->with('user')
            ->where('platform', 'meta')
            ->where('status', 'proses')
            ->where(function ($q) {
                $q->whereNull('no_resi')
                    ->orWhere('no_resi', '');
            })

            // FILTER CS
            ->when($request->filled('cs'), function ($q) use ($request) {
                $q->whereHas('user', function ($user) use ($request) {
                    $user->where('name', $request->cs);
                });
            })

            // FILTER TANGGAL
            ->when($request->filled('tanggal'), function ($q) use ($request) {
                $q->whereDate('tanggal', $request->tanggal);
            });

        return DataTables::eloquent($query)

            // CHECKBOX
            ->addColumn('checkbox', function ($row) {
                return '
                <input type="checkbox"
                    class="form-check-input check-item"
                    value="' . e($row->id) . '">
            ';
            })

            // TANGGAL
            ->editColumn('tanggal', function ($row) {
                return $row->tanggal
                    ? Carbon::parse($row->tanggal)->format('d/m/Y')
                    : '-';
            })

            // NOMOR PESANAN
            ->editColumn('no_pesanan', function ($row) {
                return '
                <span class="fw-semibold">
                    ' . e($row->no_pesanan) . '
                </span>
            ';
            })

            // NAMA PEMBELI
            ->editColumn('nama_pembeli', function ($row) {
                return Str::title($row->nama_pembeli ?? '-');
            })

            // NAMA CS
            ->addColumn('nama_cs', function ($row) {
                return Str::title($row->user?->name ?? '-');
            })

            // PEMBAYARAN
            ->addColumn('pembayaran', function ($row) {

                $jenis = strtoupper($row->jenis_transaksi ?? '-');

                $warna = match ($jenis) {
                    'COD' => 'text-warning-emphasis bg-warning-subtle',
                    'NON COD', 'NON-COD' => 'text-success-emphasis bg-success-subtle',
                    'DP' => 'text-primary-emphasis bg-primary-subtle',
                    default => 'text-secondary bg-secondary-subtle'
                };

                return '
                <span class="badge fw-medium ' . $warna . '">
                    ' . e($jenis) . '
                </span>
            ';
            })

            // PENGIRIMAN
            ->addColumn('pengiriman', function ($row) {
                return '
                <div class="d-flex flex-column">
                    <span class="fw-medium">
                        ' . e($row->ekspedisi ?? '-') . '
                    </span>
                    <small class="text-muted">
                        Belum ada resi
                    </small>
                </div>
            ';
            })

            // AKSI
            ->addColumn('aksi', function ($row) {
                return '
                <button type="button"
                    class="btn btn-sm text-primary border border-primary
                        fw-medium btn-rincian pesanan-proses-rincian"
                    data-id="' . e($row->id) . '"
                    data-pesanan="' . e($row->no_pesanan) . '">

                    <i class="bi bi-file-earmark-text"></i>
                    Rincian

                </button>
            ';
            })

            ->rawColumns([
                'checkbox',
                'no_pesanan',
                'pembayaran',
                'pengiriman',
                'aksi'
            ])

            ->make(true);
    }
}
