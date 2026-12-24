<?php

namespace Database\Seeders;

use App\Models\User;
use Faker\Factory as FakerFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PesananMetaApiSeeder extends Seeder
{
    public function run(): void
    {
        $faker = FakerFactory::create('id_ID');
        $jumlah = max(1, (int) env('META_API_SEED_COUNT', 10));
        $url = env(
            'META_API_SEED_URL',
            rtrim((string) config('app.url', 'https://pembukuan.test'), '/') . '/api/pesanan/store'
        );

        $cs = User::query()
            ->where('role', 'cs')
            ->where('aktif', true)
            ->inRandomOrder()
            ->first();

        if (!$cs) {
            $this->command->error('User aktif dengan role cs tidak ditemukan.');
            return;
        }

        $alamatMeta = DB::table('customer_addresses')
            ->whereNotNull('id_alamat_mengantar')
            ->whereRaw('CHAR_LENGTH(id_alamat_mengantar) = 24')
            ->whereNotNull('provinsi')
            ->whereNotNull('kabupaten_kota')
            ->whereNotNull('kecamatan')
            ->whereNotNull('desa')
            ->whereNotNull('kodepos')
            ->inRandomOrder()
            ->get();

        if ($alamatMeta->isEmpty()) {
            // Fallback wilayah Mengantar yang dipakai pada data/contoh Meta.
            // Dipilih acak agar seeder tetap dapat berjalan pada database baru.
            $alamatMeta = collect([
                (object) [
                    'id_alamat_mengantar' => '5fc638f9f8f44b34aa4c7f30',
                    'provinsi' => 'JAWA TIMUR',
                    'kabupaten_kota' => 'NGANJUK',
                    'kecamatan' => 'PRAMBON',
                    'desa' => 'TANJUNG TANI',
                    'kodepos' => '64484',
                    'alamat_lengkap' => 'Alamat uji Meta, Tanjung Tani, Nganjuk',
                ],
                (object) [
                    'id_alamat_mengantar' => '5fc638f8f8f44b34aa4c7f27',
                    'provinsi' => 'JAWA TIMUR',
                    'kabupaten_kota' => 'NGANJUK',
                    'kecamatan' => 'PRAMBON',
                    'desa' => 'GONDANGLEGI',
                    'kodepos' => '64484',
                    'alamat_lengkap' => 'Alamat uji Meta, Gondanglegi, Nganjuk',
                ],
                (object) [
                    'id_alamat_mengantar' => '5fc62f63f8f44b34aa4c0e0a',
                    'provinsi' => 'JAWA TIMUR',
                    'kabupaten_kota' => 'NGANJUK',
                    'kecamatan' => 'PRAMBON',
                    'desa' => 'TANJUNG TANI',
                    'kodepos' => '64484',
                    'alamat_lengkap' => 'Alamat uji Meta, Tanjung Tani, Nganjuk',
                ],
            ]);
        }

        $token = $cs->createToken('pesanan-meta-api-seeder');
        $berhasil = 0;

        try {
            $client = Http::withoutVerifying()
                ->acceptJson()
                ->withToken($token->plainTextToken)
                ->asForm()
                ->timeout(60);

            $this->command->info("Mengirim {$jumlah} pesanan Meta ke {$url}...");

            for ($i = 0; $i < $jumlah; $i++) {
                $payload = $this->buatPayload($faker, $cs->id, $alamatMeta);
                $response = $client->post($url, $payload);

                if ($response->successful()) {
                    $berhasil++;
                    $nomor = data_get($response->json(), 'data.pesanan.no_pesanan', $payload['no_pesanan']);
                    $this->command->info("✓ {$nomor}");
                    continue;
                }

                $this->command->error(sprintf(
                    'Gagal %s: HTTP %s — %s',
                    $payload['no_pesanan'],
                    $response->status(),
                    Str::limit($response->body(), 500)
                ));
            }
        } finally {
            $token->accessToken?->delete();
        }

        $this->command->info("Selesai: {$berhasil}/{$jumlah} pesanan berhasil disimpan melalui API.");
    }

    private function buatPayload($faker, int $userId, $alamatMeta): array
    {
        $tanggal = now()->subDays(random_int(0, 30))->setTime(
            random_int(8, 18),
            random_int(0, 59),
            random_int(0, 59)
        );
        $alamat = $alamatMeta->random();
        $produk = [];
        $totalHpp = 0;
        $totalHarga = 0;

        for ($i = 0; $i < random_int(1, 3); $i++) {
            $jumlah = random_int(1, 4);
            $hpp = random_int(5000, 75000);
            $harga = $hpp + random_int(5000, 50000);
            $produk[] = [
                'nama_produk' => $faker->randomElement([
                    'Kaos Custom Meta',
                    'Emblem Mobil Custom',
                    'Gantungan Kunci Akrilik',
                    'Sticker Custom',
                    'Banner Custom',
                ]),
                'variasi' => $faker->optional(0.7)->randomElement(['REGULER', 'PREMIUM', 'HITAM', 'PUTIH']),
                'jumlah' => $jumlah,
                'hpp' => $hpp,
                'harga' => $harga,
                'sku' => 'META-TEST-' . strtoupper(Str::random(8)),
                'status_pesanan' => 0,
                'mutasi_stok_id' => null,
                'catatan' => null,
            ];
            $totalHpp += $hpp * $jumlah;
            $totalHarga += $harga * $jumlah;
        }

        $jenisTransaksi = $faker->randomElement(['cod', 'non-cod', 'dp', 'por']);
        $nominalPembayaran = [
            'cod' => $totalHarga,
            'non-cod' => $totalHarga,
            'dp' => random_int((int) ceil($totalHarga * 0.3), (int) ceil($totalHarga * 0.7)),
            'por' => $totalHarga,
        ][$jenisTransaksi];

        $noPesanan = $this->nomorPesananUnik($tanggal);

        return [
            'no_pesanan' => $noPesanan,
            'platform' => 'meta',
            'tanggal' => $tanggal->toDateTimeString(),
            'tanggal_order' => $tanggal->toDateTimeString(),
            'user_id' => $userId,
            'nama_pembeli' => $faker->name(),
            'kurir' => $faker->randomElement(['JNE', 'JT', 'SiCepat', 'Sap', 'iDexpress', 'lion', 'anteraja', 'pos', 'spx']),
            'total_hpp' => $totalHpp,
            'total_harga' => $totalHarga,
            'total_admin' => (int) round($totalHarga * 0.05),
            'chat_masuk_at' => null,
            'notes' => 'Data uji Meta dari PesananMetaApiSeeder.',
            'id_alamat_mengantar' => $alamat->id_alamat_mengantar,
            'PROVINCE_NAME' => $alamat->provinsi,
            'CITY_NAME' => $alamat->kabupaten_kota,
            'DISTRICT_NAME' => $alamat->kecamatan,
            'SUBDISTRICT_NAME' => $alamat->desa,
            'ZIP_CODE' => $alamat->kodepos,
            'alamat_lengkap' => $alamat->alamat_lengkap ?: $faker->address(),
            'phone' => '628' . random_int(10000000, 9999999999),
            'jenis_transaksi' => $jenisTransaksi,
            'cod' => $jenisTransaksi === 'cod' ? $nominalPembayaran : null,
            'non_cod' => $jenisTransaksi === 'non-cod' ? $nominalPembayaran : null,
            'dp' => $jenisTransaksi === 'dp' ? $nominalPembayaran : null,
            'por' => $jenisTransaksi === 'por' ? $nominalPembayaran : null,
            'pesanan_perproduk' => $produk,
        ];
    }

    private function nomorPesananUnik($tanggal): string
    {
        do {
            $nomor = $tanggal->format('Ymd') . random_int(100, 999) . 'A';
        } while (DB::table('pesanan')->where('no_pesanan', $nomor)->exists());

        return $nomor;
    }
}
