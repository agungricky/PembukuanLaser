<?php

namespace App\Services\Mengantar;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class MengantarService
{
    protected function client(): PendingRequest
    {
        $url = config('services.mengantar.base_url');
        $key = config('services.mengantar.api_key');

        if (blank($url)) {
            throw new \RuntimeException('Base URL Mengantar belum dikonfigurasi.');
        }

        if (blank($key)) {
            throw new \RuntimeException('API Key Mengantar belum dikonfigurasi.');
        }

        return Http::baseUrl(rtrim($url, '/') . '/api/public/' . rawurlencode($key))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout(30);
    }

    public function searchAddress(array $params): Response
    {
        return $this->client()->get('address/search', $params);
    }

    public function checkShippingFee(array $params): Response
    {
        return $this->client()->get('order/estimate', $params);
    }

    public function getAddresses(): Response
    {
        return $this->client()->get('address');
    }

    public function getConfiguredAddressId(): ?string
    {
        if (Cache::has('mengantar:address_id')) {
            return Cache::get('mengantar:address_id') ?: null;
        }

        return config('services.mengantar.address_id') ?: null;
    }

    public function getConfiguredAddress(): ?array
    {
        $addressId = $this->getConfiguredAddressId();

        if (blank($addressId)) {
            return null;
        }

        $response = $this->getAddresses();

        if (!$response->successful() || !$response->json('success')) {
            return null;
        }

        return collect($response->json('data', []))->first(
            fn ($address) => data_get($address, '_id') === $addressId
        );
    }

    public function setConfiguredAddressId(string $addressId): void
    {
        Cache::forever('mengantar:address_id', $addressId);
        config(['services.mengantar.address_id' => $addressId]);
    }

    public function clearConfiguredAddressId(?string $addressId = null): void
    {
        if ($addressId === null || $addressId === $this->getConfiguredAddressId()) {
            // Simpan penanda kosong agar fallback ke MENGANTAR_ADDRESS_ID tidak
            // menghidupkan kembali alamat yang baru saja dihapus pada request berikutnya.
            Cache::forever('mengantar:address_id', '');
            config(['services.mengantar.address_id' => null]);
        }
    }

    public function getPickupTimes(): Response
    {
        return $this->client()->get('time');
    }

    public function getPickupDate(): string
    {
        return now('Asia/Jakarta')
            ->addDays(config('services.mengantar.pickup_days', 2))
            ->toDateString();
    }

    public function createOrder(array $payload): Response
    {
        return $this->client()->post('order', $payload);
    }

    public function getOrders(array $params = []): Response
    {
        return $this->client()->get('order', $params);
    }

    public function printLabel(array $payload): Response
    {
        return $this->client()->post('label-generation', $payload);
    }

    public function getLabelStatus(string $labelGenerationId): Response
    {
        return $this->client()->get("label-generation/{$labelGenerationId}");
    }

    public function addAddress(array $payload): Response
    {
        return $this->client()->post('address', $payload);
    }

    public function updateAddress(string $id, array $payload): Response
    {
        return $this->client()->put("address/{$id}", $payload);
    }

    public function deleteAddress(string $id): Response
    {
        return $this->client()->delete('address', [
            'id' => $id,
        ]);
    }

    public function addPickupTime(array $payload): Response
    {
        return $this->client()->post('time', $payload);
    }

    public function getPickupPayload(): array
    {
        return [
            'address_id' => $this->getConfiguredAddressId(),
            'date' => now('Asia/Jakarta')
                ->addDays(config('services.mengantar.pickup_days', 2))
                ->format('m-d-Y'),
            'time' => config('services.mengantar.pickup_time', '15:00'),
        ];
    }

    public function getOrCreatePickupTime(): string
    {
        $payload = $this->getPickupPayload();

        if (empty($payload['address_id'])) {
            throw new \RuntimeException('Alamat pengirim belum dikonfigurasi.');
        }

        $lockKey = 'mengantar:pickup:' . md5(json_encode($payload));

        return Cache::lock($lockKey, 150)->block(10, function () use ($payload) {
            // VALIDASI ALAMAT PENGIRIM
            $addresses = $this->getAddresses()->throw();

            if (!$addresses->json('success')) {
                throw new \RuntimeException('Gagal mengambil alamat pengirim.');
            }

            $alamat = $addresses->json('data', []);

            $configuredAddressExists = collect($alamat)->contains(
                fn ($address) => data_get($address, '_id') === $payload['address_id']
            );

            if (!$configuredAddressExists) {
                throw new \RuntimeException('Alamat pickup tidak dapat dipastikan.');
            }

            // AMBIL DAFTAR JADWAL PICKUP
            $response = $this->getPickupTimes()->throw();
            $data = $response->json('data');

            if (!$response->json('success') || !is_array($data)) {
                throw new \RuntimeException('Gagal mengambil jadwal pickup.');
            }

            // CARI JADWAL BERDASARKAN TANGGAL DAN JAM
            $pickup = collect($data)->first(function ($item) use ($payload) {
                $tanggal = Carbon::createFromTimestampMs($item['date'], 'UTC')->format('m-d-Y');

                return $tanggal === $payload['date']
                    && $item['time'] === $payload['time'];
            });

            // GUNAKAN JADWAL LAMA
            if (!empty($pickup['_id'])) {
                return $pickup['_id'];
            }

            // BUAT JADWAL BARU
            $response = $this->addPickupTime($payload)->throw();
            $timeId = $response->json('data._id');

            if (!$response->json('success') || !$timeId) {
                throw new \RuntimeException('Gagal membuat jadwal pickup.');
            }

            return $timeId;
        });
    }
}
