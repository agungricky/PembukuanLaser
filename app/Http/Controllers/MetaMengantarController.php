<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Services\Mengantar\MengantarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class MetaMengantarController extends Controller
{
    public function __construct(private MengantarService $mengantar)
    {
    }

    public function create(Request $request): View
    {
        $orderNumbers = collect(Arr::wrap($request->query('orders', [])))
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn ($value) => trim($value))
            ->unique()
            ->values();

        $orders = Pesanan::query()
            ->with(['customer_address', 'pesanan_per_produk'])
            ->where('platform', 'meta')
            ->where('status', 'proses')
            ->whereNull('no_resi')
            ->where('pengajuan_resi_meta', false)
            ->whereHas('pesanan_per_produk', fn ($query) => $query->whereNotNull('editor_id'))
            ->when($orderNumbers->isNotEmpty(), fn ($query) => $query->whereIn('no_pesanan', $orderNumbers))
            ->get();

        return view('meta.pesanan.create_mengantar', [
            'orders' => $orders,
            'requestedOrderNumbers' => $orderNumbers,
            'pickupDate' => $this->mengantar->getPickupDate(),
        ]);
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
            'orders.*.courier' => ['required', 'string', 'max:50'],
            'orders.*.service' => ['nullable', 'string', 'max:100'],
            'orders.*.package_type' => ['required', 'in:parcel,document,other'],
            'orders.*.goods_name' => ['required', 'string', 'max:255'],
            'orders.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'orders.*.weight' => ['required', 'numeric', 'min:1', 'max:100000'],
            'orders.*.goods_value' => ['nullable', 'numeric', 'min:0'],
            'orders.*.cod_value' => ['nullable', 'numeric', 'min:0'],
            'orders.*.payment_type' => ['required', 'in:cod,non_cod'],
            'orders.*.delivery_instruction' => ['nullable', 'string', 'max:500'],
            'orders.*.dangerous_goods' => ['nullable', 'boolean'],
            'orders.*.verified' => ['nullable', 'boolean'],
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
            $pickupTimeId = $this->mengantar->getOrCreatePickupTime();
        } catch (\Throwable $exception) {
            Log::error('Gagal menyiapkan pickup Mengantar.', ['exception' => $exception]);

            return back()
                ->withInput()
                ->with('error', 'Jadwal pickup Mengantar belum siap. Periksa konfigurasi dan koneksi Mengantar.');
        }

        $successes = [];
        $failures = [];

        foreach ($validated['orders'] as $input) {
            $order = $orders->get($input['no_pesanan']);

            if (!$order) {
                continue;
            }

            try {
                $response = $this->mengantar->createOrder(
                    $this->makePayload($order, $input, $pickupTimeId)
                );

                $responseData = $response->json('data', []);
                if (!$response->successful() || $response->json('success') === false) {
                    $failures[] = $this->responseMessage($response, $order->no_pesanan);
                    continue;
                }

                $trackingNumber = $this->trackingNumber($responseData);
                $order->forceFill([
                    'pengajuan_resi_meta' => true,
                    'no_resi' => $trackingNumber ?: $order->no_resi,
                    'kurir' => $input['courier'],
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

    private function makePayload(Pesanan $order, array $input, string $pickupTimeId): array
    {
        $address = $order->customer_address;

        return array_filter([
            'reference_id' => $order->no_pesanan,
            'origin_id' => config('services.mengantar.origin_id'),
            'pickup_time_id' => $pickupTimeId,
            'pickup_volume' => config('services.mengantar.pickup_volume', 'volumeMotor'),
            'courier' => $input['courier'],
            'service' => $input['service'] ?? null,
            'receiver_name' => $input['receiver_name'],
            'receiver_phone' => $input['receiver_phone'],
            'receiver_address' => $input['receiver_address'],
            'receiver_province' => $input['receiver_province'] ?? $address?->provinsi,
            'receiver_city' => $input['receiver_city'] ?? $address?->kabupaten_kota,
            'receiver_district' => $input['receiver_district'] ?? $address?->kecamatan,
            'receiver_subdistrict' => $input['receiver_subdistrict'] ?? $address?->desa,
            'receiver_zip' => $input['receiver_zip'] ?? null,
            'package_type' => $input['package_type'],
            'goods_name' => $input['goods_name'],
            'quantity' => (int) $input['quantity'],
            'weight' => (int) $input['weight'],
            'goods_value' => (float) ($input['goods_value'] ?? $order->total_harga ?? 0),
            'cod_value' => $input['payment_type'] === 'cod'
                ? (float) ($input['cod_value'] ?? $order->total_harga ?? 0)
                : 0,
            'payment_type' => strtoupper($input['payment_type']),
            'delivery_instruction' => $input['delivery_instruction'] ?? null,
            'dangerous_goods' => (bool) ($input['dangerous_goods'] ?? false),
        ], fn ($value) => $value !== null && $value !== '');
    }

    private function trackingNumber(mixed $data): ?string
    {
        if (!is_array($data)) {
            return null;
        }

        foreach (['tracking_number', 'awb', 'waybill', 'resi', 'no_resi', 'tracking'] as $key) {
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
