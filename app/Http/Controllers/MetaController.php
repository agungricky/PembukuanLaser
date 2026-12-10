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
use Illuminate\Support\Facades\Auth;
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
        $user = Auth::user();
        abort_unless(
            $user && $user->aktif
                && $user->platform === 'meta'
                && in_array($user->role, ['pegawai', 'advertiser'], true),
            403
        );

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

    public function urgent()
    {
        return $this->pesananWebService->urgent();
    }

    public function kelolaResi($proses)
    {
        $userCS = User::where('role', 'cs')->where('platform', 'meta')->get();
        return match ($proses) {
            'pengajuan' => view('meta.pesanan.pengajuan_resi', compact('proses', 'userCS')),
            'sedang' => view('meta.pesanan.sedang_pengajuan_resi', compact('proses', 'userCS')),
            'cetak' => view('meta.pesanan.cetak_resi', compact('proses', 'userCS')),
            // 'proses' => view('meta.pesanan.proses', compact('proses', 'dataCS')),
            // 'selesai' => view('meta.pesanan.kirim', compact('proses', 'dataCS')),
            // 'riwayat' => view('meta.pesanan.diterima', compact('proses', 'dataCS')),
            default => abort(404),
        };
    }

    public function kelolaResiJson($proses, Request $request)
    {
        $query = Pesanan::query()
            ->with('user', 'pesanan_per_produk.editor', 'pesanan_per_produk.produk.kategori', 'bukti_pembayaran')
            ->where('platform', 'meta')
            ->where('status', 'proses')
            ->when($proses === 'pengajuan', function ($q) {
                $q->whereNull('no_resi')
                    ->where('pengajuan_resi_meta', false)
                    ->whereHas('pesanan_per_produk', function ($q) {
                        $q->whereNotNull('editor_id');
                    });
            })
            ->when($proses === 'sedang', function ($q) {
                $q->whereNull('no_resi')
                    ->where('pengajuan_resi_meta', true);
            })
            ->when($proses === 'cetak', function ($q) {
                $q->whereNotNull('no_resi')
                    ->where('no_resi', '!=', '')
                    ->where('pengajuan_resi_meta', true)
                    ->whereNull('resi_printed_at');
            })
            ->when($proses === 'proses', function ($q) {
                $q->where('status', 'proses');
            })
            ->when($proses === 'riwayat', function ($q) {
                $q->whereNotNull('no_resi')
                    ->where('no_resi', '!=', '');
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

        return DataTables::eloquent($query)->make(true);
    }
}
