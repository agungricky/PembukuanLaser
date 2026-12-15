<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\User;
use App\Services\Location\WilayahIndo;
use App\Services\Mengantar\MengantarService;
use App\Services\Pesanan\PesananWebService;
use App\Services\Pesanan\PesananService as PesananAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Carbon\Carbon;


class MetaController extends Controller
{
    public function __construct(
        protected PesananWebService $pesananWebService,
        protected PesananAppService $pesananAppService,
        protected WilayahIndo $wilayahIndo,
        protected MengantarService $mengantar
    ) {}

    public function dashboard()
    {
        $pesanan = Pesanan::where('platform', 'meta')->where('status', 'proses')->get();
        $perluVerifikasi = $pesanan->where('pengajuan_resi_meta', false)->count();
        $perluResi = $pesanan->whereNull('no_resi')->count();
        $antreanPacking = $pesanan->whereNotNull('no_resi')->whereNull('foto_at')->count();
        $terlambat = $pesanan->whereNotNull('batas_kirim_at')->where('batas_kirim_at', '<', now()->startOfDay())->count();

        return view('meta.adminLogistik.dashboard', compact(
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

        return view('meta.adminLogistik.pesanan.rincian', compact('data', 'alamat', 'isAdvertiser'));
    }

    public function pesananView(string $proses)
    {
        $dataCS = User::where('role', 'cs')->get();
        return match ($proses) {
            'all' => view('meta.adminLogistik.pesanan.semua_pesanan', compact('proses', 'dataCS')),
            'proses' => view('meta.adminLogistik.pesanan.proses', compact('proses', 'dataCS')),
            'kirim' => view('meta.adminLogistik.pesanan.kirim', compact('proses', 'dataCS')),
            'selesai' => view('meta.adminLogistik.pesanan.diterima', compact('proses', 'dataCS')),
            'batal' => view('meta.adminLogistik.pesanan.batal', compact('proses', 'dataCS')),
            'ceking' => view('meta.adminLogistik.pesanan.cek', compact('proses', 'dataCS')),
            'urgent' => view('meta.adminLogistik.pesanan.urgent', compact('proses', 'dataCS')),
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
            'pengajuan' => view('meta.adminLogistik.resi.pengajuan_resi', compact('proses', 'userCS')),
            'proses' => view('meta.adminLogistik.resi.sedang_pengajuan_resi', compact('proses', 'userCS')),
            'cetak' => view('meta.adminLogistik.resi.cetak_resi', compact('proses', 'userCS')),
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
            ->when($proses === 'proses', function ($q) {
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

    public function create(Request $request): View
    {
        $orderNumbers = collect(Arr::wrap($request->query('orders', [])))
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn ($value) => trim($value))
            ->unique()
            ->values();

        $orders = Pesanan::query()
            ->with(['customer_address', 'pesanan_per_produk', 'bukti_pembayaran'])
            ->where('platform', 'meta')
            ->where('status', 'proses')
            ->whereNull('no_resi')
            ->where('pengajuan_resi_meta', false)
            ->whereHas('pesanan_per_produk', fn ($query) => $query->whereNotNull('editor_id'))
            ->when($orderNumbers->isNotEmpty(), fn ($query) => $query->whereIn('no_pesanan', $orderNumbers))
            ->get();

        // dd($orders->toArray());

        $pickupAddress = null;
        try {
            $pickupAddress = $this->mengantar->ambilAlamatTerkonfigurasi();
        } catch (\Throwable $exception) {
            Log::warning('Gagal mengambil alamat pickup Mengantar untuk halaman create.', [
                'exception' => $exception,
            ]);
        }

        $pickupSchedules = [];
        try {
            $pickupSchedules = $this->mengantar->ambilDaftarJadwalPenjemputan();
        } catch (\Throwable $exception) {
            Log::warning('Gagal mengambil jadwal pickup Mengantar untuk halaman create.', [
                'exception' => $exception,
            ]);
        }

        $hariIni = now('Asia/Jakarta')->startOfDay();
        $pickupDays = 2;
        $pickupTime = '19:00';
        $pickupDate = $hariIni->copy()->addDays($pickupDays)->toDateString();

        $jadwalAktif = $pickupSchedules[0] ?? null;
        if ($jadwalAktif && filled($jadwalAktif['date'] ?? null) && filled($jadwalAktif['time'] ?? null)) {
            $tanggalJadwal = Carbon::parse($jadwalAktif['date'], 'Asia/Jakarta')->startOfDay();

            $pickupDays = max(0, $hariIni->diffInDays($tanggalJadwal, false));
            $pickupTime = $jadwalAktif['time'];
            $pickupDate = $tanggalJadwal->toDateString();
        }

        return view('meta.adminLogistik.resi.create_mengantar', [
            'orders' => $orders,
            'requestedOrderNumbers' => $orderNumbers,
            'pickupDate' => $pickupDate,
            'pickupDays' => $pickupDays,
            'pickupTime' => $pickupTime,
            'pickupSchedules' => $pickupSchedules,
            'pickupAddress' => $pickupAddress,
        ]);
    }

    public function searchPickupAddress(Request $request)
    {
        $validated = $request->validate([
            'keyword' => ['required', 'string', 'min:3', 'max:100'],
        ]);

        try {
            $response = $this->mengantar->cariAlamat($validated);

            return response()->json($response->json(), $response->status());
        } catch (\Throwable $exception) {
            Log::error('Gagal mencari wilayah pickup Mengantar.', ['exception' => $exception]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal terhubung ke layanan wilayah Mengantar.',
            ], 502);
        }
    }

    public function estimasiOngkosKirim(Request $request)
    {
        $validated = $request->validate([
            'destination_id' => ['required', 'string', 'size:24', 'regex:/^[a-fA-F0-9]+$/'],
            'weight' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $originId = $this->mengantar->ambilIdWilayahAsal();

            if (blank($originId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Wilayah asal pickup belum tersedia di Mengantar.',
                ], 422);
            }

            $response = $this->mengantar->cekOngkosKirim([
                'origin_id' => $originId,
                'destination_id' => $validated['destination_id'],
                'courier' => 'all',
                'weight' => $validated['weight'],
            ]);

            return response()->json($response->json(), $response->status());
        } catch (\Throwable $exception) {
            Log::error('Gagal menghitung ongkos kirim Mengantar.', ['exception' => $exception]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghitung ongkos kirim dari Mengantar.',
            ], 502);
        }
    }

    public function storePickupAddress(Request $request)
    {
        $validated = $this->validatePickupAddress($request);

        try {
            $response = $this->mengantar->tambahAlamat($validated);

            return response()->json($response->json(), $response->status());
        } catch (\Throwable $exception) {
            Log::error('Gagal menambahkan alamat pickup Mengantar.', ['exception' => $exception]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan alamat pickup.',
            ], 502);
        }
    }

    public function updatePickupAddress(Request $request, string $id)
    {
        $this->validatePickupAddressId($id);
        $validated = $this->validatePickupAddress($request);

        try {
            $response = $this->mengantar->perbaruiAlamat($id, $validated);

            return response()->json($response->json(), $response->status());
        } catch (\Throwable $exception) {
            Log::error('Gagal memperbarui alamat pickup Mengantar.', [
                'address_id' => $id,
                'exception' => $exception,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui alamat pickup.',
            ], 502);
        }
    }

    public function destroyPickupAddress(string $id)
    {
        $this->validatePickupAddressId($id);

        try {
            $response = $this->mengantar->hapusAlamat($id);

            return response()->json($response->json(), $response->status());
        } catch (\Throwable $exception) {
            Log::error('Gagal menghapus alamat pickup Mengantar.', [
                'address_id' => $id,
                'exception' => $exception,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus alamat pickup.',
            ], 502);
        }
    }

    private function validatePickupAddress(Request $request): array
    {
        return $request->validate([
            'PICKUP_NAME' => ['required', 'string', 'max:150'],
            'PICKUP_PIC' => ['required', 'string', 'max:100'],
            'PICKUP_PIC_PHONE' => ['required', 'string', 'max:30'],
            'PICKUP_ADDRESS' => ['required', 'string', 'max:1000'],
            'PICKUP_AUTOFILL' => ['required', 'string', 'size:24', 'regex:/^[a-fA-F0-9]+$/'],
        ]);
    }

    private function validatePickupAddressId(string $id): void
    {
        validator(
            ['id' => $id],
            ['id' => ['required', 'string', 'size:24', 'regex:/^[a-fA-F0-9]+$/']]
        )->validate();
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'orders' => ['required', 'array', 'min:1', 'max:20'],
            'orders.*.no_pesanan' => ['required', 'string', 'max:50'],
            'orders.*.receiver_name' => ['required', 'string', 'max:100'],
            'orders.*.receiver_phone' => ['required', 'string', 'max:20'],
            'orders.*.receiver_address' => ['required', 'string', 'max:1000'],
            'orders.*.receiver_province' => ['nullable', 'string', 'max:100'],
            'orders.*.receiver_city' => ['nullable', 'string', 'max:100'],
            'orders.*.receiver_district' => ['nullable', 'string', 'max:100'],
            'orders.*.receiver_subdistrict' => ['nullable', 'string', 'max:100'],
            'orders.*.receiver_zip' => ['nullable', 'digits:5'],
            'orders.*.destination_id' => ['required', 'string', 'size:24', 'regex:/^[a-fA-F0-9]+$/'],
            'orders.*.courier' => ['required', 'string', 'max:50'],
            'orders.*.service' => ['nullable', 'string', 'max:100'],
            'orders.*.package_type' => ['required', 'in:parcel,document,other'],
            'orders.*.goods_name' => ['required', 'string', 'max:255'],
            'orders.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'orders.*.weight' => ['required', 'numeric', 'min:1', 'max:1000'],
            'orders.*.goods_value' => ['nullable', 'numeric', 'min:0'],
            'orders.*.cod_value' => ['nullable', 'numeric', 'min:0'],
            'orders.*.payment_type' => ['required', 'in:cod,non_cod'],
            'orders.*.delivery_instruction' => ['nullable', 'string', 'max:500'],
            'orders.*.dangerous_goods' => ['nullable', 'boolean'],
            'orders.*.verified' => ['nullable', 'boolean'],
            'pickup_days' => ['required', 'integer', 'min:0', 'max:30'],
            'pickup_time' => ['required', 'in:09:00,10:00,11:00,12:00,13:00,14:00,15:00,16:00,17:00,18:00,19:00,20:00'],
            'pickup_volume' => ['required', 'in:volumeMotor,volumeMobil,volumeTruck'],
        ]);

        $numbers = collect($validated['orders'])
            ->pluck('no_pesanan')
            ->unique()
            ->values();

        $orders = Pesanan::query()
            ->with(['customer_address', 'pesanan_per_produk'])
            ->whereIn('no_pesanan', $numbers)
            ->where('platform', 'meta')
            ->where('status', 'proses')
            ->whereNull('no_resi')
            ->where('pengajuan_resi_meta', false)
            ->whereHas('pesanan_per_produk', fn ($query) => $query->whereNotNull('editor_id'))
            ->get()
            ->keyBy('no_pesanan');

        if ($orders->count() !== $numbers->count()) {
            return back()
                ->withInput()
                ->with('error', 'Sebagian pesanan sudah berubah status atau tidak lagi tersedia untuk diajukan.');
        }

        try {
            $pickupTimeId = $this->mengantar->ambilAtauBuatWaktuPenjemputan(
                (int) $validated['pickup_days'],
                $validated['pickup_time']
            );
            $pickupAddressId = $this->mengantar->ambilIdAlamatTerkonfigurasi();

            if (blank($pickupAddressId)) {
                throw new \RuntimeException('Alamat pickup belum tersedia di Mengantar.');
            }
        } catch (\Throwable $exception) {
            Log::error('Gagal menyiapkan pickup Mengantar.', ['exception' => $exception]);

            return back()
                ->withInput()
                ->with('error', 'Jadwal pickup Mengantar belum tersedia. Periksa jadwal dan koneksi Mengantar.');
        }

        $successes = [];
        $failures = [];

        foreach ($validated['orders'] as $input) {
            $order = $orders->get($input['no_pesanan']);

            if (!$order) {
                continue;
            }

            $barangBerbahaya = filter_var($input['dangerous_goods'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($barangBerbahaya && !in_array($input['courier'], ['SiCepat', 'iDexpress'], true)) {
                $failures[] = "{$order->no_pesanan}: barang berbahaya hanya dapat menggunakan SiCepat atau ID Express full darat.";
                continue;
            }

            try {
                $response = $this->mengantar->buatPesanan(
                    $this->makePayload(
                        $order,
                        $input,
                        $pickupTimeId,
                        $validated['pickup_volume'],
                        $pickupAddressId
                    )
                );

                $responseData = $response->json('data', []);
                if (!$response->successful() || $response->json('success') === false) {
                    $failures[] = $this->responseMessage($response, $order->no_pesanan);
                    continue;
                }

                $trackingNumber = $this->trackingNumber($responseData);
                if ($order->customer_address) {
                    $order->customer_address->forceFill([
                        'id_alamat_mengantar' => $input['destination_id'],
                    ])->save();
                }

                $order->forceFill([
                    'pengajuan_resi_meta' => true,
                    'no_resi' => $trackingNumber ?: $order->no_resi,
                    'kurir' => $input['courier'],
                    'barang_berbahaya' => $barangBerbahaya,
                ])->save();

                $successes[] = $order->no_pesanan;
            } catch (\Throwable $exception) {
                Log::error('Gagal membuat pesanan Mengantar.', [
                    'no_pesanan' => $order->no_pesanan,
                    'exception' => $exception,
                ]);
                $failures[] = "{$order->no_pesanan}: gagal terhubung ke Mengantar.";
            }
        }

        $message = count($successes) . ' pesanan berhasil diajukan ke Mengantar.';
        if ($failures !== []) {
            $message .= ' ' . count($failures) . ' pesanan gagal diproses.';
        }

        return redirect()
            ->route('meta.kelolaResi', ['proses' => 'proses'])
            ->with(count($successes) > 0 ? 'success' : 'error', $message)
            ->with('mengantar_failures', $failures);
    }

    private function makePayload(
        Pesanan $order,
        array $input,
        string $pickupTimeId,
        string $pickupVolume,
        string $pickupAddressId
    ): array
    {
        $weightKg = max((float) $input['weight'], 1);

        $orderData = [
            'customerName' => $input['receiver_name'],
            'customerAddress' => $input['receiver_address'],
            'customerAddressDataId' => $input['destination_id'],
            'customerPhone' => $input['receiver_phone'],
            'parcelContent' => $input['goods_name'],
            'weight' => $weightKg,
            'quantity' => (int) $input['quantity'],
        ];

        if (filter_var($input['dangerous_goods'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $orderData['DG'] = 'yes';
        }

        if ($input['payment_type'] === 'cod') {
            $orderData['COD'] = (float) ($input['cod_value'] ?? $order->total_harga ?? 0);
        } else {
            $orderData['goodsValue'] = (float) ($input['goods_value'] ?? $order->total_harga ?? 0);
        }

        $kodeKurirMengantar = $input['courier'] === 'SAP'
            ? 'Sap'
            : $input['courier'];

        return [
            'courier' => $kodeKurirMengantar,
            'pickup' => [
                'type' => 'scheduledPickup',
                'address_id' => $pickupAddressId,
                'time_id' => $pickupTimeId,
                'volume' => $pickupVolume,
            ],
            'orders' => [$orderData],
        ];
    }

    private function trackingNumber(mixed $data): ?string
    {
        if (!is_array($data)) {
            return null;
        }

        if (array_is_list($data)) {
            foreach ($data as $item) {
                $trackingNumber = $this->trackingNumber($item);
                if (filled($trackingNumber)) {
                    return $trackingNumber;
                }
            }

            return null;
        }

        foreach (['tracking_number', 'awb', 'waybill', 'resi', 'no_resi', 'tracking', 'cnote_no'] as $key) {
            if (filled($data[$key] ?? null)) {
                return (string) $data[$key];
            }
        }

        return null;
    }

    private function responseMessage($response, string $orderNumber): string
    {
        $message = $response->json('message') ?: 'ditolak oleh Mengantar.';

        return "{$orderNumber}: {$message}";
    }
}
