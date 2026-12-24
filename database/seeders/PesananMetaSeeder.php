<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PesananMetaSeeder extends Seeder
{
    public function run(): void
    {
        $faker = \Faker\Factory::create('id_ID');

        $jumlahPesanan = 1000;
        $batchSize = 200;
        $sekarang = now();

        // ID CS
        $idCs = [40, 42];

        // Probabilitas status pesanan
        $statusList = [
            'proses' => 60,
            'kirim' => 30,
            'batal' => 10,
        ];

        $produk = [
            [
                'nama_produk' => 'Emblem Mobil Custom',
                'variasi' => 'SILVER',
                'hpp' => 15000,
                'harga' => 35000,
            ],
            [
                'nama_produk' => 'Gantungan Kunci Akrilik',
                'variasi' => 'CUSTOM NAMA',
                'hpp' => 4000,
                'harga' => 15000,
            ],
            [
                'nama_produk' => 'Kaligrafi Allah Muhammad',
                'variasi' => 'GOLD',
                'hpp' => 45000,
                'harga' => 95000,
            ],
            [
                'nama_produk' => 'Sticker Custom',
                'variasi' => 'PUTIH',
                'hpp' => 5000,
                'harga' => 20000,
            ],
            [
                'nama_produk' => 'Banner Sound System',
                'variasi' => '100x50 CM',
                'hpp' => 45000,
                'harga' => 95000,
            ],
        ];

        // Validasi ID CS
        $csTersedia = DB::table('users')
            ->whereIn('id', $idCs)
            ->where('role', 'cs')
            ->pluck('id')
            ->all();

        if (count($csTersedia) !== count($idCs)) {
            $this->command->error(
                'Pastikan user ID 40 dan 42 tersedia dengan role cs.'
            );

            return;
        }

        // Ambil nomor pesanan yang sudah digunakan
        $nomorTerpakai = DB::table('pesanan')
            ->whereBetween('no_pesanan', [
                $sekarang->copy()->subDays(30)->format('Ymd'),
                $sekarang->format('Ymd') . 'ZZZZZZZZ',
            ])
            ->pluck('no_pesanan')
            ->flip()
            ->all();

        $this->command->info(
            "Generate {$jumlahPesanan} pesanan Meta..."
        );

        $bar = $this->command->getOutput()
            ->createProgressBar($jumlahPesanan);

        $bar->start();

        $statistik = [
            'proses' => 0,
            'kirim' => 0,
            'batal' => 0,
        ];

        $statistikCs = [
            40 => 0,
            42 => 0,
        ];

        DB::transaction(function () use (
            $faker,
            $jumlahPesanan,
            $batchSize,
            $produk,
            $idCs,
            $statusList,
            $sekarang,
            $nomorTerpakai,
            $bar,
            &$statistik,
            &$statistikCs
        ) {
            $dataPesanan = [];
            $dataDetail = [];
            $nomorUrut = [];

            for ($i = 0; $i < $jumlahPesanan; $i++) {

                // =========================
                // NOMOR PESANAN
                // =========================

                $tanggal = $sekarang->copy()
                    ->subDays(rand(0, 30));

                $kodeTanggal = $tanggal->format('Ymd');

                $nomorUrut[$kodeTanggal] =
                    $nomorUrut[$kodeTanggal] ?? 0;

                do {
                    $nomorUrut[$kodeTanggal]++;

                    $noPesanan = $kodeTanggal
                        . str_pad(
                            $nomorUrut[$kodeTanggal],
                            3,
                            '0',
                            STR_PAD_LEFT
                        )
                        . 'A';

                } while (isset($nomorTerpakai[$noPesanan]));

                $nomorTerpakai[$noPesanan] = true;


                // =========================
                // TANGGAL DAN WAKTU
                // =========================

                $inputAt = $tanggal->copy()->setTime(
                    rand(8, 17),
                    rand(0, 59),
                    rand(0, 59)
                );

                if ($inputAt->gt($sekarang)) {
                    $inputAt = $sekarang->copy();
                }

                $batasKirim = $inputAt->copy()->addDays(3);


                // =========================
                // RANDOM CS
                // =========================

                $userCs = $idCs[array_rand($idCs)];

                $statistikCs[$userCs]++;


                // =========================
                // RANDOM STATUS
                // =========================

                $randomStatus = rand(1, 100);
                $batas = 0;
                $status = 'proses';

                foreach ($statusList as $key => $persen) {
                    $batas += $persen;

                    if ($randomStatus <= $batas) {
                        $status = $key;
                        break;
                    }
                }

                $statistik[$status]++;


                // =========================
                // INFORMASI PEMBELI
                // =========================

                $namaPembeli = $faker->name();


                // =========================
                // DEFAULT PENGIRIMAN
                // =========================

                $pengajuanResi = 0;
                $noResi = null;
                $fotoAt = null;
                $tanggalKirim = null;
                $kurir = null;
                $idUserKirim = null;

                $resiPrintedAt = null;
                $resiLastPrintedAt = null;
                $resiPrintedBy = null;
                $resiPrintCount = 0;

                $statusPerProduk = '0';


                // =========================
                // STATUS PROSES
                // =========================

                if ($status === 'proses') {

                    $pengajuanResi = rand(0, 1);

                    if ($pengajuanResi && rand(0, 1)) {

                        $noResi = 'JP'
                            . $faker->numerify('############');

                        $kurir = 'J&T Express';

                        if (rand(0, 1)) {

                            $fotoAt = $inputAt->copy()
                                ->addMinutes(rand(1, 30));

                            if ($fotoAt->gt($sekarang)) {
                                $fotoAt = null;
                            }
                        }
                    }
                }


                // =========================
                // STATUS KIRIM
                // =========================

                if ($status === 'kirim') {

                    $pengajuanResi = 1;

                    $noResi = 'JP'
                        . $faker->numerify('############');

                    $kurir = 'J&T Express';

                    $fotoAt = $inputAt->copy()
                        ->addHours(rand(1, 5));

                    if ($fotoAt->gt($sekarang)) {
                        $fotoAt = $sekarang->copy();
                    }

                    $tanggalKirim = $fotoAt->copy()
                        ->addHours(rand(1, 24));

                    if ($tanggalKirim->gt($sekarang)) {
                        $tanggalKirim = $sekarang->copy();
                    }

                    $resiPrintedAt = $fotoAt->copy();
                    $resiLastPrintedAt = $resiPrintedAt->copy();

                    $resiPrintCount = rand(1, 2);

                    $statusPerProduk = '1';
                }


                // =========================
                // STATUS BATAL
                // =========================

                if ($status === 'batal') {

                    $pengajuanResi = 0;
                    $noResi = null;
                    $fotoAt = null;
                    $kurir = null;

                    $statusPerProduk = '0';
                }


                // =========================
                // DETAIL PRODUK
                // =========================

                $totalHpp = 0;
                $totalHarga = 0;

                $jumlahProduk = rand(1, 3);

                for ($j = 0; $j < $jumlahProduk; $j++) {

                    $item = $produk[array_rand($produk)];

                    $qty = rand(1, 5);

                    $totalHpp += $item['hpp'] * $qty;

                    $totalHarga += $item['harga'] * $qty;

                    $dataDetail[] = [
                        'no_pesanan' => $noPesanan,
                        'nama_produk' => $item['nama_produk'],
                        'variasi' => $item['variasi'],
                        'jumlah' => $qty,
                        'hpp' => $item['hpp'],
                        'harga' => $item['harga'],
                        'sku' => null,
                        'custom' => rand(0, 1),
                        'status_pesanan' => $statusPerProduk,
                        'mutasi_stok_id' => null,
                        'catatan' => null,
                        'created_at' => $inputAt,
                        'updated_at' => $inputAt,
                    ];
                }


                // =========================
                // PESANAN UTAMA
                // =========================

                $dataPesanan[] = [
                    'no_pesanan' => $noPesanan,
                    'platform' => 'meta',
                    'tanggal' => $inputAt->toDateString(),
                    'input_at' => $inputAt,

                    'no_resi' => $noResi,
                    'pengajuan_resi_meta' => $pengajuanResi,

                    'resi_printed_at' => $resiPrintedAt,
                    'resi_last_printed_at' => $resiLastPrintedAt,
                    'resi_printed_by' => $resiPrintedBy,
                    'resi_print_count' => $resiPrintCount,

                    'id_toko' => null,
                    'id_user' => $userCs,
                    'id_user_kirim' => $idUserKirim,
                    'tanggal_kirim' => $tanggalKirim,

                    'nama_pembeli' => $namaPembeli,
                    'username' => $namaPembeli,

                    'kurir' => $kurir,
                    'status' => $status,
                    'status_cek' => 0,

                    'total_hpp' => $totalHpp,
                    'total_harga' => $totalHarga,

                    'total_admin' => $status === 'batal'
                        ? 0
                        : rand(5000, 15000),

                    'pencairan' => null,

                    'notes' => 'DATA DUMMY SEEDER META',
                    'tag' => null,

                    'chat_masuk_at' => $inputAt,
                    'batas_kirim_at' => $batasKirim,
                    'foto_at' => $fotoAt,

                    'batas_kirim_source' => null,
                    'batas_kirim_raw' => null,
                ];


                // =========================
                // BULK INSERT
                // =========================

                if (
                    count($dataPesanan) >= $batchSize ||
                    $i === $jumlahPesanan - 1
                ) {

                    DB::table('pesanan')
                        ->insert($dataPesanan);

                    foreach (array_chunk($dataDetail, 500) as $chunk) {

                        DB::table('pesanan_per_produk')
                            ->insert($chunk);

                    }

                    $bar->advance(count($dataPesanan));

                    $dataPesanan = [];
                    $dataDetail = [];
                }
            }
        });


        // =========================
        // HASIL SEEDER
        // =========================

        $bar->finish();

        $this->command->newLine(2);

        $this->command->info(
            "{$jumlahPesanan} pesanan Meta berhasil dibuat."
        );

        $this->command->table(
            ['Status', 'Jumlah'],
            [
                ['Proses', $statistik['proses']],
                ['Kirim', $statistik['kirim']],
                ['Batal', $statistik['batal']],
            ]
        );

        $this->command->table(
            ['ID CS', 'Nama CS', 'Jumlah Pesanan'],
            [
                [40, 'IKA', $statistikCs[40]],
                [42, 'SOFI', $statistikCs[42]],
            ]
        );
    }
}