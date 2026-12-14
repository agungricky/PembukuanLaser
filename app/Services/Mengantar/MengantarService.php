<?php

namespace App\Services\Mengantar;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Carbon\Carbon;

class MengantarService
{
    protected function klien(): PendingRequest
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

    public function cariAlamat(array $params): Response
    {
        return $this->klien()->get('address/search', $params);
    }

    public function cekOngkosKirim(array $params): Response
    {
        return $this->klien()->get('order/estimate', $params);
    }

    public function ambilAlamat(): Response
    {
        return $this->klien()->get('address');
    }

    public function ambilIdAlamatTerkonfigurasi(): ?string
    {
        return data_get($this->ambilAlamatTerkonfigurasi(), '_id');
    }

    public function ambilIdWilayahAsal(): ?string
    {
        return data_get($this->ambilAlamatTerkonfigurasi(), 'PICKUP_AUTOFILL');
    }

    public function ambilAlamatTerkonfigurasi(): ?array
    {
        $response = $this->ambilAlamat();
        if (!$response->successful() || !$response->json('success')) {
            return null;
        }

        return collect($response->json('data', []))->first();
    }

    public function ambilWaktuPenjemputan(): Response
    {
        return $this->klien()->get('time');
    }

    public function ambilDaftarJadwalPenjemputan(): array
    {
        $response = $this->ambilWaktuPenjemputan()->throw();

        if (!$response->json('success')) {
            throw new \RuntimeException('Gagal mengambil jadwal pickup dari Mengantar.');
        }

        return collect($response->json('data', []))
            ->map(function ($jadwal) {
                $tanggal = $this->ubahTanggalJadwal($jadwal['date'] ?? null);

                return [
                    'id' => data_get($jadwal, '_id'),
                    'date' => $tanggal,
                    'time' => data_get($jadwal, 'time'),
                ];
            })
            ->filter(fn ($jadwal) => filled($jadwal['id']) && filled($jadwal['date']) && filled($jadwal['time']))
            ->sortBy(fn ($jadwal) => $jadwal['date'] . ' ' . $jadwal['time'])
            ->values()
            ->all();
    }

    public function ambilTanggalPenjemputan(): ?string
    {
        return data_get($this->ambilDaftarJadwalPenjemputan(), '0.date');
    }

    public function buatPesanan(array $payload): Response
    {
        return $this->klien()->post('order', $payload);
    }

    public function ambilPesanan(array $params = []): Response
    {
        return $this->klien()->get('order', $params);
    }

    public function cetakLabel(array $payload): Response
    {
        return $this->klien()->post('label-generation', $payload);
    }

    public function ambilStatusLabel(string $labelGenerationId): Response
    {
        return $this->klien()->get("label-generation/{$labelGenerationId}");
    }

    public function tambahAlamat(array $payload): Response
    {
        return $this->klien()->post('address', $payload);
    }

    public function perbaruiAlamat(string $id, array $payload): Response
    {
        return $this->klien()->put("address/{$id}", $payload);
    }

    public function hapusAlamat(string $id): Response
    {
        return $this->klien()->delete('address', [
            'id' => $id,
        ]);
    }

    public function tambahWaktuPenjemputan(array $payload): Response
    {
        return $this->klien()->post('time', $payload);
    }

    public function ambilAtauBuatWaktuPenjemputan(int $jarakHari = 2, string $waktu = '19:00'): string
    {
        $addressId = $this->ambilIdAlamatTerkonfigurasi();
        if (blank($addressId)) {
            throw new \RuntimeException('Belum ada alamat pengirim pada akun Mengantar.');
        }

        $tanggal = now('Asia/Jakarta')
            ->addDays($jarakHari)
            ->format('m-d-Y');

        $tanggalTerformat = Carbon::createFromFormat('m-d-Y', $tanggal, 'Asia/Jakarta')
            ->toDateString();

        $jadwal = collect($this->ambilDaftarJadwalPenjemputan())
            ->first(fn ($item) => $item['date'] === $tanggalTerformat && $item['time'] === $waktu);

        if (filled($jadwal['id'] ?? null)) {
            return $jadwal['id'];
        }

        $response = $this->tambahWaktuPenjemputan([
            'address_id' => $addressId,
            'date' => $tanggal,
            'time' => $waktu,
        ])->throw();

        if (!$response->json('success') || blank($response->json('data._id'))) {
            throw new \RuntimeException('Gagal membuat jadwal pickup di Mengantar.');
        }

        return $response->json('data._id');
    }

    private function ubahTanggalJadwal(mixed $tanggal): ?string
    {
        if (is_numeric($tanggal)) {
            return Carbon::createFromTimestampMs((int) $tanggal, 'UTC')->toDateString();
        }

        if (blank($tanggal)) {
            return null;
        }

        try {
            return Carbon::parse($tanggal, 'Asia/Jakarta')->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
