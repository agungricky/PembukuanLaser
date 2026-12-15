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
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Cache;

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
        $alamat = null;
        if (is_string($desaId) && preg_match('/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/', $desaId)) {
            try {
                $alamat = $this->wilayahIndo->alamatLengkap($desaId);
            } catch (\Throwable) {
                // Data pesanan lama dapat menyimpan nama wilayah, bukan kode.
                // Rincian tetap ditampilkan menggunakan nilai yang tersimpan.
            }
        }

        if (isset($data->informasiPembeli->address)) {
            $data->informasiPembeli->address->namaProvinsi = $alamat?->provinsi?->name
                ?? $data->informasiPembeli->address->provinsi
                ?? null;
            $data->informasiPembeli->address->namaKabupatenKota = $alamat?->kabupaten_kota?->name
                ?? $data->informasiPembeli->address->kabupatenKota
                ?? null;
            $data->informasiPembeli->address->namaKecamatan = $alamat?->kecamatan?->name
                ?? $data->informasiPembeli->address->kecamatan
                ?? null;
            $data->informasiPembeli->address->namaDesa = $alamat?->desa?->name
                ?? $data->informasiPembeli->address->desa
                ?? null;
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
            ->filter(fn($value) => is_string($value) && trim($value) !== '')
            ->map(fn($value) => trim($value))
            ->unique()
            ->values();

        $orders = Pesanan::query()
            ->with(['customer_address', 'pesanan_per_produk', 'bukti_pembayaran'])
            ->where('platform', 'meta')
            ->where('status', 'proses')
            ->whereNull('no_resi')
            ->where('pengajuan_resi_meta', false)
            ->whereHas('pesanan_per_produk', fn($query) => $query->whereNotNull('editor_id'))
            ->when($orderNumbers->isNotEmpty(), fn($query) => $query->whereIn('no_pesanan', $orderNumbers))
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
            ->whereHas('pesanan_per_produk', fn($query) => $query->whereNotNull('editor_id'))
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
    ): array {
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

    public function previewMengantar(Request $request)
    {
        $data = $request->validate([
            // Data Pickup
            'pickup_address_id' => 'required|string',
            'pickup_schedule_id' => 'required|string',
            'pickup_days' => 'required|integer|min:0|max:30',
            'pickup_time' => 'required|date_format:H:i',
            'pickup_volume' => 'required|in:volumeMotor,volumeMobil,volumeTruck',

            // Data Pesanan
            'orders' => 'required|array|min:1',
            'orders.*.no_pesanan' => 'required|string|distinct',
            'orders.*.receiver_name' => 'required|string',
            'orders.*.receiver_phone' => 'required|regex:/^[0-9]{10,15}$/',
            'orders.*.receiver_address' => 'required|string',
            'orders.*.receiver_province' => 'nullable|string',
            'orders.*.receiver_city' => 'nullable|string',
            'orders.*.receiver_district' => 'nullable|string',
            'orders.*.receiver_subdistrict' => 'nullable|string',
            'orders.*.kodepos' => 'nullable|digits:5',
            'orders.*.destination_id' => 'required|string',

            // Pembayaran
            'orders.*.payment_type' => 'required|in:cod,non_cod',
            'orders.*.cod_value' => 'required_if:orders.*.payment_type,cod|prohibited_if:orders.*.payment_type,non_cod|numeric|min:1000',
            'orders.*.goods_value' => 'required_if:orders.*.payment_type,non_cod|prohibited_if:orders.*.payment_type,cod|numeric|gt:0',

            // Pengiriman
            'orders.*.courier' => 'required|in:JNE,JT,SiCepat,SAP,Sap,iDexpress,lion,anteraja,pos,spx',
            'orders.*.service' => 'required|string',
            'orders.*.weight' => 'required|numeric|gt:0',
            'orders.*.quantity' => 'required|integer|min:1',
            'orders.*.delivery_instruction' => 'nullable|string',
            'orders.*.dangerous_goods' => 'required|boolean',
            'orders.*.verified' => 'required|accepted',
        ]);

        foreach ($data['orders'] as $index => $order) {
            if (
                $order['payment_type'] === 'cod' &&
                $order['courier'] === 'lion' &&
                $order['cod_value'] < 10000
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "orders.$index.cod_value" => 'Minimal COD Lion Parcel adalah Rp10.000.',
                ]);
            }
        }

        // Validasi pesanan berdasarkan database
        $data['orders'] = $this->validasiPesananMengantar(
            $request,
            $data['orders']
        );

        // Kelompokkan pesanan
        $groups = $this->kelompokkanPesananMengantar($data['orders']);
        // Siapkan jadwal pickup
        $pickup = $this->siapkanPickupMengantar($data);
        // Susun payload Create Order Mengantar
        $payloads = $this->buatPayloadMengantar($groups, $pickup);

        return response()->json([
            'success' => true,
            'message' => 'Payload pesanan Mengantar berhasil disiapkan.',
            'total' => count($data['orders']),
            'total_groups' => count($groups),
            'data' => $data,
            'groups' => $groups,
            'pickup' => $pickup,
            'payloads' => $payloads,
        ]);
    }

    // VALIDASI PESANAN BERDASARKAN DATABASE
    private function validasiPesananMengantar(Request $request, array $orders): array
    {
        // Ambil seluruh pesanan yang diajukan
        $nomorPesanan = array_column($orders, 'no_pesanan');

        $pesanan = Pesanan::with('pesanan_per_produk')
            ->whereIn('no_pesanan', $nomorPesanan)
            ->where('platform', 'meta')
            ->where('status', 'proses')
            ->whereNull('no_resi')
            ->when($request->user()->role === 'cs', function ($query) use ($request) {
                $query->where('id_user', $request->user()->id);
            })
            ->get()
            ->keyBy('no_pesanan');

        foreach ($orders as $index => $order) {
            $dataPesanan = $pesanan->get($order['no_pesanan']);

            // Pastikan pesanan masih dapat diajukan
            if (!$dataPesanan) {
                throw ValidationException::withMessages([
                    "orders.$index.no_pesanan" =>
                    'Pesanan ' . $order['no_pesanan'] . ' tidak dapat diajukan.',
                ]);
            }

            // Ambil detail produk
            $products = $dataPesanan->pesanan_per_produk;

            if ($products->isEmpty()) {
                throw ValidationException::withMessages([
                    "orders.$index.quantity" => 'Pesanan tidak memiliki produk.',
                ]);
            }

            // Gabungkan nama dan variasi produk
            $parcelContent = $products->map(function ($product) {
                return trim(
                    $product->nama_produk .
                        ($product->variasi ? ' - ' . $product->variasi : '')
                );
            })->filter()->unique()->implode(', ');

            // Hitung jumlah produk dari database
            $quantity = (int) $products->sum('jumlah');

            if ($quantity < 1 || $quantity !== (int) $order['quantity']) {
                throw ValidationException::withMessages([
                    "orders.$index.quantity" =>
                    'Jumlah produk tidak sesuai dengan database. Muat ulang halaman.',
                ]);
            }

            // Tambahkan data untuk kebutuhan API Mengantar
            $orders[$index]['parcelContent'] = $parcelContent;
            $orders[$index]['quantity'] = $quantity;
        }

        return $orders;
    }

    // KELOMPOKKAN PESANAN BERDASARKAN EKSPEDISI DAN LAYANAN
    private function kelompokkanPesananMengantar(array $orders): array
    {
        return collect($orders)
            ->map(function ($order) {
                // Normalisasi kode SAP sesuai dokumentasi Create Order
                if ($order['courier'] === 'SAP') {
                    $order['courier'] = 'Sap';
                }

                if (
                    $order['courier'] === 'Sap' &&
                    in_array($order['service'], ['SAP', 'Sap'], true)
                ) {
                    $order['service'] = 'Sap';
                }

                return $order;
            })
            ->groupBy(function ($order) {
                return $order['courier'] . '|' . $order['service'];
            })
            ->map(function ($items) {
                $first = $items->first();

                return [
                    'courier' => $first['courier'],
                    'service' => $first['service'],
                    'total_orders' => $items->count(),
                    'total_quantity' => $items->sum('quantity'),
                    'total_weight' => $items->sum('weight'),
                    'orders' => $items->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    // SIAPKAN JADWAL PICKUP MENGANTAR
    private function siapkanPickupMengantar(array $data): array
    {
        $mengantar = app(MengantarService::class);
        $addressId = $mengantar->ambilIdAlamatTerkonfigurasi();
        $scheduleId = $data['pickup_schedule_id'];

        // Validasi alamat pickup
        if (!$addressId || $addressId !== $data['pickup_address_id']) {
            throw ValidationException::withMessages([
                'pickup_address_id' => 'Alamat pickup tidak valid.',
            ]);
        }

        // Ambil seluruh jadwal pickup dari Mengantar
        $response = $mengantar->ambilWaktuPenjemputan()->throw();

        if (!$response->json('success')) {
            throw ValidationException::withMessages([
                'pickup_schedule_id' => 'Gagal mengambil jadwal pickup Mengantar.',
            ]);
        }

        // Normalisasi data jadwal pickup
        $schedules = collect($response->json('data', []))
            ->map(function ($item) {
                $date = $item['date'] ?? null;

                if (!$date || empty($item['_id']) || empty($item['time'])) {
                    return null;
                }

                $tanggal = is_numeric($date)
                    ? Carbon::createFromTimestampMs((int) $date, 'UTC')
                    : Carbon::parse($date, 'UTC')->utc();

                return [
                    'id' => $item['_id'],
                    'date' => $tanggal->format('Y-m-d'),
                    'time' => $item['time'],
                    'address_id' => data_get($item, 'address_id')
                        ?? data_get($item, 'address._id'),
                ];
            })
            ->filter()
            ->filter(fn($item) => !$item['address_id']
                || $item['address_id'] === $addressId)
            ->values();

        // Menggunakan jadwal pickup yang sudah tersedia
        if ($scheduleId !== 'custom') {
            $schedule = $schedules->firstWhere('id', $scheduleId);

            if (!$schedule) {
                throw ValidationException::withMessages([
                    'pickup_schedule_id' => 'Jadwal pickup sudah tidak tersedia.',
                ]);
            }

            $tanggal = $schedule['date'];
            $waktu = $schedule['time'];
            $timeId = $schedule['id'];
        } else {
            // Menggunakan jadwal pickup custom
            $tanggal = now('Asia/Jakarta')
                ->addDays((int) $data['pickup_days'])
                ->format('Y-m-d');

            $waktu = $data['pickup_time'];

            // Cari jadwal yang sama agar tidak membuat duplikasi
            $schedule = $schedules->first(function ($item) use ($tanggal, $waktu) {
                return $item['date'] === $tanggal
                    && $item['time'] === $waktu;
            });

            $timeId = $schedule['id'] ?? null;
        }

        // Validasi jam pickup
        if ($waktu < '09:00' || $waktu > '20:00') {
            throw ValidationException::withMessages([
                'pickup_time' => 'Jam pickup harus antara 09:00 sampai 20:00.',
            ]);
        }

        $tanggalPickup = Carbon::parse(
            $tanggal . ' ' . $waktu,
            'Asia/Jakarta'
        );

        // Minimal pickup 90 menit dari waktu pengajuan
        if ($tanggalPickup->lt(now('Asia/Jakarta')->addMinutes(90))) {
            throw ValidationException::withMessages([
                'pickup_time' => 'Jadwal pickup minimal 90 menit dari sekarang.',
            ]);
        }

        return [
            'type' => 'scheduledPickup',
            'address_id' => $addressId,
            'time_id' => $timeId,
            'volume' => $data['pickup_volume'],
            'date' => $tanggal,
            'time' => $waktu,
            'perlu_buat_jadwal' => !$timeId,
            'create_payload' => !$timeId ? [
                'address_id' => $addressId,
                'date' => $tanggalPickup->format('m-d-Y'),
                'time' => $waktu,
            ] : null,
        ];
    }

    // MENYUSUN PAYLOAD CREATE ORDER MENGANTAR
    private function buatPayloadMengantar(array $groups, array $pickup): array
    {
        $payloads = [];

        foreach ($groups as $index => $group) {
            $orders = [];
            $nomorPesanan = [];

            // Validasi layanan yang didukung dokumentasi Create Order
            if ($group['courier'] !== $group['service']) {
                throw ValidationException::withMessages([
                    "groups.$index.service" => 'Layanan ' . $group['service'] .
                        ' belum didukung dalam konfigurasi Create Order.',
                ]);
            }

            foreach ($group['orders'] as $order) {
                // Susun data penerima dan paket
                $item = [
                    'customerName' => $order['receiver_name'],
                    'customerAddress' => $order['receiver_address'],
                    'customerAddressDataId' => $order['destination_id'],
                    'customerPhone' => $order['receiver_phone'],
                    'parcelContent' => $order['parcelContent'],
                    'weight' => (float) $order['weight'],
                    'quantity' => (int) $order['quantity'],
                ];

                // Tentukan metode pembayaran
                if ($order['payment_type'] === 'cod') {
                    $item['COD'] = (float) $order['cod_value'];
                } else {
                    $item['goodsValue'] = (float) $order['goods_value'];
                }

                $orders[] = $item;
                $nomorPesanan[] = $order['no_pesanan'];
            }

            // Susun payload berdasarkan kelompok ekspedisi
            $payloads[] = [
                'no_pesanan' => $nomorPesanan,
                'total_orders' => count($orders),
                'payload' => [
                    'courier' => $group['courier'],
                    'pickup' => [
                        'type' => $pickup['type'],
                        'address_id' => $pickup['address_id'],
                        'time_id' => $pickup['time_id'],
                        'volume' => $pickup['volume'],
                    ],
                    'orders' => $orders,
                    'draft' => false,
                ],
            ];
        }

        return $payloads;
    }

    // BUAT PESANAN MELALUI API MENGANTAR
    public function buatPesananMengantar(Request $request)
    {
        // Pastikan masih menggunakan sandbox
        $baseUrl = config('services.mengantar.base_url');

        if (parse_url($baseUrl ?? '', PHP_URL_HOST) !== 'sandbox.mengantar.com') {
            return response()->json([
                'success' => false,
                'message' => 'Pengujian hanya diperbolehkan menggunakan sandbox Mengantar.',
            ], 403);
        }

        // Jalankan kembali seluruh validasi dan penyusunan payload
        $preview = $this->previewMengantar($request)->getData(true);

        if (empty($preview['success'])) {
            return response()->json($preview, 422);
        }

        $payloads = $preview['payloads'];

        // Batasi satu pesanan selama pengujian
        if (count($payloads) !== 1 || $payloads[0]['total_orders'] !== 1) {
            throw ValidationException::withMessages([
                'orders' => 'Untuk pengujian, pilih satu pesanan terlebih dahulu.',
            ]);
        }

        $payload = $payloads[0]['payload'];
        $noPesanan = $payloads[0]['no_pesanan'][0];

        // Pastikan jadwal pickup tersedia
        if (empty($payload['pickup']['time_id'])) {
            throw ValidationException::withMessages([
                'pickup_schedule_id' => 'Gunakan jadwal pickup yang sudah tersedia.',
            ]);
        }

        // Cegah pengajuan pesanan berulang selama pengujian
        $cacheKey = 'mengantar:sandbox:create:' . $noPesanan;

        if (!Cache::add($cacheKey, true, now()->addDay())) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan sudah pernah diajukan. Periksa Mengantar terlebih dahulu.',
            ], 409);
        }

        // Kirim pesanan ke Mengantar
        try {
            $mengantar = app(MengantarService::class);
            $response = $mengantar->buatPesanan($payload);
            $result = $response->json();

            return response()->json([
                'success' => $response->successful()
                    && data_get($result, 'success') === true
                    && filled(data_get($result, 'data.0.cnote_no')),
                'message' => data_get($result, 'message')
                    ?? 'Response Create Order Mengantar diterima.',
                'no_pesanan' => $noPesanan,
                'http_status' => $response->status(),
                'response' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Status pengajuan belum dapat dipastikan. Periksa dashboard Mengantar sebelum mengirim ulang.',
            ], 502);
        }
    }
}
