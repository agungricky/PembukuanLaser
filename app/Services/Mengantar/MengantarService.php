<?php

namespace App\Services\Mengantar;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class MengantarService
{
    // FUNCTION UTAMA KMUNIKASI DENGAN MENGANTAR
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

    // ALAMAT PENGIRIM
    public function getAddresses(): Response
    {
        return $this->client()->get('address');
    }

    // PENCARIAN ALAMAT
    public function searchAddress(array $params): Response
    {
        return $this->client()->get('address/search', $params);
    }

    // JADWAL PICKUP
    public function getPickupTimes(): Response
    {
        return $this->client()->get('time');
    }

    // TANGGAL PICKUP OTOMATIS
    public function getPickupDate(): string
    {
        return now('Asia/Jakarta')
            ->addDays(config('services.mengantar.pickup_days', 2))
            ->toDateString();
    }

    // CEK ONGKIR
    public function checkShippingFee(array $params): Response
    {
        return $this->client()->get('order/estimate', $params);
    }

    // BUAT PESANAN
    public function createOrder(array $payload): Response
    {
        return $this->client()->post('order', $payload);
    }

    // AMBIL PESANAN
    public function getOrders(array $params = []): Response
    {
        return $this->client()->get('order', $params);
    }

    // CETAK LABEL
    public function printLabel(array $payload): Response
    {
        return $this->client()->post('label-generation', $payload);
    }

    // TAMBAH ALAMAT PENGIRIM
    public function addAddress(array $payload): Response
    {
        return $this->client()->post('address', $payload);
    }

    // TAMBAH JADWAL PICKUP
    public function addPickupTime(array $payload): Response
    {
        return $this->client()->post('time', $payload);
    }

    // PAYLOAD PICKUP OTOMATIS
    public function getPickupPayload(): array
    {
        return [
            'address_id' => config('services.mengantar.address_id'),
            'date' => now('Asia/Jakarta')
                ->addDays(config('services.mengantar.pickup_days', 2))
                ->format('m-d-Y'),
            'time' => config('services.mengantar.pickup_time', '15:00'),
        ];
    }

    // AMBIL ATAU BUAT JADWAL PICKUP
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

            if (count($alamat) !== 1 || data_get($alamat, '0._id') !== $payload['address_id']) {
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
