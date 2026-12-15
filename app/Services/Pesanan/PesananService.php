<?php

namespace App\Services\Pesanan;

use App\Models\bukti_pembayaran;
use App\Models\customer_addresses;
use App\Models\Komplain;
use App\Models\PengajuanEditPesanan;
use App\Models\PengajuanHapusPesanan;
use App\Models\Pesanan;
use App\Models\PesananPerProduk;
use App\Models\ReqFoto;
use App\Services\Api\FileGatorService as ApiFileGatorService;
use App\Services\Location\WilayahIndo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use App\Services\Storage\DriveService;
use Illuminate\Support\Str;

class PesananService
{
    public function __construct(
        private WilayahIndo $wilayahIndo,
        protected DriveService $driveService,
        protected ApiFileGatorService $filegator
    ) {}

    public function index(Request $request)
    {
        $pesanan = Pesanan::query()
            ->where('platform', 'meta')
            ->where('id_user', Auth::id())
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($q) use ($search) {
                    $q->where('no_pesanan', 'like', "%{$search}%")
                        ->orWhere('nama_pembeli', 'like', "%{$search}%")
                        ->orWhere('no_resi', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->input('status'));
            })
            ->select('no_pesanan', 'no_resi', 'input_at', 'nama_pembeli', 'total_harga', 'status')
            ->orderByDesc('input_at')
            ->get();

        return $pesanan;
    }

    public function detailpesanan($no_pesanan)
    {
        $pesanan = Pesanan::with([
            'pesanan_per_produk' => function ($query) {
                $query->select('id_per_produk', 'no_pesanan', 'jumlah', 'sku', 'catatan');
            },
            'pesanan_per_produk.produk' => function ($query) {
                $query->select('sku', 'nama_produk', 'variasi', 'kategori_id');
            },
            'pesanan_per_produk.produk.kategori' => function ($query) {
                $query->select('id', 'nama_kategori');
            },
            'pesanan_per_produk.reqfoto' => function ($query) {
                $query->select('per_produk_id', 'foto');
            },
            'pesanan_per_produk.fotoMeta' => function ($query) {
                $query->select('id', 'perproduk_id', 'foto');
            },
            'customer_address' => function ($query) {
                $query->select('no_pesanan', 'provinsi', 'kabupaten_kota', 'kecamatan', 'desa', 'alamat_lengkap', 'phone');
            },
            'bukti_pembayaran' => function ($query) {
                $query->select('no_pesanan', 'jenis_transaksi', 'cod', 'non_cod', 'dp', 'por', 'bukti_bayar');
            }
        ])
            ->where('no_pesanan', $no_pesanan)
            ->select('no_pesanan', 'nama_pembeli', 'total_harga', 'notes', 'input_at', 'no_resi', 'platform', 'foto_at')
            ->firstOrFail();

        $pesanan->pesanan_per_produk->each(function ($item) {
            $item->reqfoto->each(function ($foto) {
                if (!empty($foto->foto)) {
                    $foto->foto = URL::signedRoute(
                        'file',
                        [
                            'path' => $foto->foto,
                        ]
                    );
                }
            });

            if ($item->fotoMeta && !empty($item->fotoMeta->foto)) {
                $item->fotoMeta->foto = URL::signedRoute(
                    'file',
                    [
                        'path' => $item->fotoMeta->foto,
                    ]
                );
            }
        });

        // Relasi bukti_pembayaran adalah hasOne, sehingga bisa null pada
        // pesanan yang belum memiliki data pembayaran. Jangan panggil each()
        // pada relasi yang tidak ada.
        if ($pesanan->bukti_pembayaran && !empty($pesanan->bukti_pembayaran->bukti_bayar)) {
            $pesanan->bukti_pembayaran->bukti_bayar = URL::signedRoute(
                'file',
                [
                    'path' => $pesanan->bukti_pembayaran->bukti_bayar,
                ]
            );
        }

        $userAdress = $pesanan->customer_address;

        $adress = null;
        $desaValue = $userAdress?->getRawOriginal('desa');
        if (is_string($desaValue) && preg_match('/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/', $desaValue)) {
            try {
                $adress = $this->wilayahIndo->alamatLengkap($desaValue);
            } catch (\Throwable) {
                // Rincian tetap dapat dibuka jika data wilayah lama tidak
                // dapat dicari. Nilai mentah dari alamat dipakai sebagai fallback.
            }
        }

        $rawProvinsi = $userAdress?->getRawOriginal('provinsi');
        $rawKabupatenKota = $userAdress?->getRawOriginal('kabupaten_kota');
        $rawKecamatan = $userAdress?->getRawOriginal('kecamatan');
        $rawDesa = $userAdress?->getRawOriginal('desa');

        return (object) [
            'informasiPembeli' => [
                'namaPembeli' => $pesanan->nama_pembeli,
                'phone' => $userAdress?->phone,
                'address' => (object) [
                    'provinsi' => $adress?->provinsi?->name ?? $rawProvinsi,
                    'kabupatenKota' => $adress?->kabupaten_kota?->name ?? $rawKabupatenKota,
                    'kecamatan' => $adress?->kecamatan?->name ?? $rawKecamatan,
                    'desa' => $adress?->desa?->name ?? $rawDesa,
                    'alamatLengkap' => $userAdress?->alamat_lengkap,
                    'kodePos' => $adress?->kode_pos,
                ]
            ],
            'informasiProduk' => $pesanan->pesanan_per_produk,
            'pembayaran' => $pesanan->bukti_pembayaran,
            'pesanan' => [
                'noPesanan' => $pesanan->no_pesanan,
                'noResi' => $pesanan->no_resi,
                'foto_at' => $pesanan->foto_at,
                'platform' => $pesanan->platform,
                'tanggalInput' => $pesanan->input_at,
                'totalHarga' => $pesanan->total_harga,
                'catatanPesanan' => $pesanan->notes
            ]
        ];
    }

    private function generateNoPesanan(): string
    {
        $tanggal = now()->format('ymd');
        $nomorTerakhir = Pesanan::where('no_pesanan', 'like', $tanggal . '%')
            ->whereRaw(
                'no_pesanan REGEXP ?',
                ['^' . $tanggal . '[0-9]{3,}[A-Z]$']
            )
            ->selectRaw(
                'MAX(CAST(SUBSTRING(no_pesanan, 7, CHAR_LENGTH(no_pesanan) - 7) AS UNSIGNED)) as nomor'
            )
            ->value('nomor');

        $nomorBerikutnya = ($nomorTerakhir ?? 0) + 1;
        $nomorUrut = str_pad($nomorBerikutnya, 3, '0', STR_PAD_LEFT);
        $random = chr(random_int(65, 90));

        return $tanggal . $nomorUrut . $random;
    }

    public function create()
    {
        $noPesananBaru = $this->generateNoPesanan();
        $user = collect(Auth::user())
            ->only(['id', 'name'])
            ->toArray();

        return (object) [
            'no_pesanan' => $noPesananBaru,
            'user' => $user,
        ];
    }

    public function edit($no_pesanan)
    {
        $data = $this->detailpesanan($no_pesanan);
        $pesanan = Pesanan::with('customer_address', 'user')
            ->where('no_pesanan', data_get($data, 'pesanan.noPesanan'))
            ->firstOrFail();

        // 01. SISIPKAN DATA PESANAN
        $data->pesanan['totalHpp'] = $pesanan->total_hpp;
        $data->pesanan['totalAdmin'] = $pesanan->total_admin;
        $data->pesanan['chatMasuk'] = $pesanan->chat_masuk_at;
        $data->pesanan['pengajuan_resi_meta'] = $pesanan->pengajuan_resi_meta;
        $data->pesanan['namaCS'] = $pesanan->user->name;
        $data->pesanan['ekspedisi'] = $pesanan->kurir;
        $data->pesanan['batasKirim'] = $pesanan->batas_kirim_at;
        $data->pesanan['countResiCetak'] = $pesanan->resi_print_count;
        $data->pesanan['pengajuanResi'] = $pesanan->pengajuan_resi_meta;

        // 02. ALAMAT PENGIRIMAN
        $address = $pesanan->customer_address;
        $data->informasiPembeli['address'] = [
            'provinsi' => $address?->getRawOriginal('provinsi'),
            'kabupatenKota' => $address?->getRawOriginal('kabupaten_kota'),
            'kecamatan' => $address?->getRawOriginal('kecamatan'),
            'desa' => $address?->getRawOriginal('desa'),
            'alamatLengkap' => $address?->alamat_lengkap,
            'kodePos' => data_get($data, 'informasiPembeli.address.kodePos'),
        ];

        // 03. INFORMASI PRODUK
        $nominalProduk = PesananPerProduk::where('no_pesanan', $data->pesanan['noPesanan'])
            ->select('id_per_produk', 'hpp', 'harga')->get()
            ->keyBy('id_per_produk');

        $data->informasiProduk = collect($data->informasiProduk)
            ->map(function ($item) use ($nominalProduk) {
                $nominal = $nominalProduk->get($item->id_per_produk);
                $item->hpp = $nominal?->hpp;
                $item->harga = $nominal?->harga;
                $item->reqfoto->transform(function ($foto) {
                    $foto->nama_file = $foto->getRawOriginal('foto');

                    return $foto;
                });

                return $item;
            });

        // 04. PEMBAYARAN
        $data->pembayaran = $data->pembayaran
            ? collect([$data->pembayaran])
            ->map(function ($item) {
                $item->nama_file = $item->getRawOriginal('bukti_bayar');
                return $item;
            })
            : collect();

        return $data;
    }

    public function pengajuanUpdate($request)
    {
        DB::beginTransaction();
        try {
            $data = [
                'no_pesanan' => $request->no_pesanan,
                'tanggal_order' => Carbon::parse($request->tanggal_order)->format('Y-m-d'),
                'nama_pembeli' => $request->nama_pembeli,
                'user_id' => Auth::id(),
                'total_hpp' => $request->total_hpp,
                'total_harga' => $request->total_harga,
                'total_admin' => $request->total_admin,
                'notes' => $request->notes,
                'chat_masuk_at' => $request->chat_masuk_at,
                'provinsi' => $request->provinsi,
                'kabupaten_kota' => $request->kabupaten_kota,
                'kecamatan' => $request->kecamatan,
                'desa' => $request->desa,
                'alamat_lengkap' => $request->alamat_lengkap,
                'phone' => $request->phone,
                'jenis_transaksi' => $request->jenis_transaksi,
                'cod' => $request->cod ?? 0,
                'non_cod' => $request->non_cod ?? 0,
                'dp' => $request->dp ?? 0,
                'por' => $request->por ?? 0,
                'bukti_bayar' => null,
                'status' => 'pending',
            ];

            $fileBukti = $request->file('bukti_bayar');
            if ($fileBukti) {
                if (!$fileBukti->isValid()) {
                    throw new \RuntimeException(
                        'File bukti pembayaran tidak valid.'
                    );
                }

                $fileGatorService = app(ApiFileGatorService::class);
                $fileGatorService->login();
                $extension = strtolower(
                    $fileBukti->getClientOriginalExtension()
                );

                $namaFile = $request->no_pesanan . '_EP.' . $extension;
                $buktiBayar = $fileGatorService->upload($fileBukti, $namaFile, 'TF_META');
                if (!is_string($buktiBayar) || empty(trim($buktiBayar))) {
                    throw new \RuntimeException(
                        'Upload bukti pembayaran pengajuan gagal.'
                    );
                }

                $data['bukti_bayar'] = $buktiBayar;
            }

            $pengajuan = PengajuanEditPesanan::create($data);
            DB::commit();

            return [
                'success' => true,
                'message' => 'Pengajuan edit pesanan berhasil dibuat.',
                'data' => $pengajuan,
            ];
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    private function updateBuktibayar($request)
    {
        $bukti_pembayaran_old = bukti_pembayaran::where(
            'no_pesanan',
            $request->no_pesanan
        )->firstOrFail();

        $dataUpdate = [
            'jenis_transaksi' => $request->jenis_transaksi,
            'cod' => $request->cod,
            'non_cod' => $request->non_cod,
            'dp' => $request->dp,
            'por' => $request->por,
        ];

        $fileBukti = $request->file('bukti_bayar');

        // JIKA ADA UPLOAD FILE BARU
        if ($fileBukti) {
            if (!$fileBukti->isValid()) {
                throw new \RuntimeException(
                    'File bukti pembayaran tidak valid.'
                );
            }

            $fotoLama = $bukti_pembayaran_old
                ->getRawOriginal('bukti_bayar');
            $fileGatorService = app(ApiFileGatorService::class);
            $fileGatorService->login();
            $extension = strtolower(
                $fileBukti->getClientOriginalExtension()
            );

            $namaFile = $bukti_pembayaran_old->no_pesanan
                . '.' . $extension;

            if (!empty($fotoLama)) {
                $this->driveService->delete([$fotoLama]);
            }

            $buktiBayar = $fileGatorService->upload(
                $fileBukti,
                $namaFile,
                'TF_META'
            );

            if (!is_string($buktiBayar) || empty(trim($buktiBayar))) {
                throw new \RuntimeException(
                    'Upload bukti pembayaran gagal.'
                );
            }

            $dataUpdate['bukti_bayar'] = $buktiBayar;
        }

        $bukti_pembayaran_old->update($dataUpdate);
    }

    public function update($request)
    {
        DB::beginTransaction();

        try {
            // 01. UPDATE DATA PESANAN
            Pesanan::where('no_pesanan', $request->no_pesanan)->update([
                'tanggal' => Carbon::parse($request->tanggal_order)->format('Y-m-d'),
                'input_at' => Carbon::parse($request->tanggal_order)->format('Y-m-d H:i:s'),
                'nama_pembeli' => $request->nama_pembeli,
                'username' => $request->nama_pembeli,
                'total_hpp' => $request->total_hpp,
                'total_harga' => $request->total_harga,
                'total_admin' => $request->total_admin,
                'notes' => $request->notes,
                'batas_kirim_at' => Carbon::parse($request->tanggal_order)
                    ->addDays(3)
                    ->format('Y-m-d H:i:s'),
            ]);

            // 02. UPDATE ALAMAT PENGIRIMAN
            customer_addresses::where(
                'no_pesanan',
                $request->no_pesanan
            )->update([
                'provinsi' => $request->provinsi,
                'kabupaten_kota' => $request->kabupaten_kota,
                'kecamatan' => $request->kecamatan,
                'desa' => $request->desa,
                'alamat_lengkap' => $request->alamat_lengkap,
                'phone' => $request->phone,
            ]);

            // 03. UPDATE DATA PEMBAYARAN
            $this->updateBuktibayar($request);

            DB::commit();

            return [
                'success' => true,
                'message' => 'Pesanan berhasil diperbarui.',
            ];
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function store(Request $request)
    {
        return DB::transaction(function () use ($request) {
            $pesanan = Pesanan::create([
                'no_pesanan' => $request->no_pesanan,
                'platform' => $request->platform,
                'tanggal' => Carbon::parse($request->tanggal)->toDateString(),
                'input_at' => Carbon::parse($request->tanggal)->format('Y-m-d H:i:s'),
                'no_resi' => null,
                'resi_printed_at' => null,
                'resi_last_printed_at' => null,
                'resi_printed_by' => null,
                'resi_print_count' => 0,
                'id_toko' => null,
                'id_user' => $request->user_id,
                'id_user_kirim' => null,
                'tanggal_kirim' => null,
                'nama_pembeli' => $request->nama_pembeli,
                'username' => $request->nama_pembeli,
                'kurir' => $request->kurir,
                'status' => 'proses',
                'status_cek' => 0,
                'total_hpp' => $request->total_hpp,
                'total_harga' => $request->total_harga,
                'total_admin' => $request->total_admin,
                'pencairan' => null,
                'notes' => $request->notes,
                'chat_masuk_at' => $request->filled('chat_masuk_at')
                    ? \Carbon\Carbon::parse($request->chat_masuk_at)
                    ->setTimezone('Asia/Jakarta')
                    ->format('Y-m-d H:i:s')
                    : null,
                'batas_kirim_at' => Carbon::parse($request->tanggal_order)->addDays(3),
            ]);

            $customerAddress = customer_addresses::create([
                'no_pesanan' => $pesanan->no_pesanan,
                'id_alamat_mengantar'=>$request->id_alamat_mengantar,
                'provinsi' => $request->PROVINCE_NAME,
                'kabupaten_kota' => $request->CITY_NAME,
                'kecamatan' => $request->DISTRICT_NAME,
                'desa' => $request->SUBDISTRICT_NAME,
                'kodepos' => $request->ZIP_CODE,
                'alamat_lengkap' => $request->alamat_lengkap,
                'phone' => $request->phone,
            ]);

            $fileGatorService = app(ApiFileGatorService::class);
            $fileGatorService->login();

            $buktiBayar = null;
            $fileBukti = $request->file('bukti_bayar');
            if ($fileBukti) {
                $extension = strtolower(
                    $fileBukti->getClientOriginalExtension()
                );
                $namaFile = $pesanan->no_pesanan . '.' . $extension;
                $buktiBayar = $fileGatorService->upload($fileBukti, $namaFile, 'TF_META');
            }

            $buktiBayar = bukti_pembayaran::create([
                'no_pesanan' => $pesanan->no_pesanan,
                'jenis_transaksi' => $request->jenis_transaksi,
                'cod' => $request->cod,
                'non_cod' => $request->non_cod,
                'dp' => $request->dp,
                'por' => $request->por,
                'bukti_bayar' => $buktiBayar,
            ]);

            foreach ($request->input('pesanan_perproduk', []) as $index => $value) {
                $perproduk = PesananPerProduk::create([
                    'no_pesanan' => $pesanan->no_pesanan,
                    'nama_produk' => $value['nama_produk'],
                    'variasi' => $value['variasi'] ?? null,
                    'jumlah' => $value['jumlah'],
                    'hpp' => $value['hpp'],
                    'harga' => $value['harga'],
                    'sku' => $value['sku'],
                    'custom' => str_ends_with($value['sku'], 'C') ? 1 : 0,
                    'status_pesanan' => $value['status_pesanan'] ?? 0,
                    'mutasi_stok_id' => $value['mutasi_stok_id'] ?? null,
                    'catatan' => $value['catatan'] ?? null,
                ]);

                $fotoProduks = $request->file(
                    "pesanan_perproduk.$index.foto_produk",
                    []
                );

                foreach ($fotoProduks as $fotoIndex => $file) {

                    $extension = strtolower(
                        $file->getClientOriginalExtension()
                    );

                    $namaFile = $pesanan->no_pesanan . '_'
                        . str_pad($index + 1, 2, '0', STR_PAD_LEFT)
                        . '_'
                        . str_pad($fotoIndex + 1, 2, '0', STR_PAD_LEFT)
                        . '.' . $extension;

                    $fotoPath = $fileGatorService->upload(
                        $file,
                        $namaFile,
                        'REQ_FOTO'
                    );

                    ReqFoto::create([
                        'per_produk_id' => $perproduk->id_per_produk,
                        'foto' => $fotoPath,
                    ]);
                }
            }

            return [
                'pesanan' => $pesanan,
                'customerAddress' => $customerAddress,
                'buktiBayar' => $customerAddress
            ];
        });
    }

    public function delete($pesanan)
    {
        DB::beginTransaction();
        try {
            $noPesanan = $pesanan->no_pesanan;

            $buktiBayar = bukti_pembayaran::where('no_pesanan', $noPesanan)->first();
            if ($buktiBayar) {
                $foto = $buktiBayar->getRawOriginal('bukti_bayar');
                if (!empty($foto)) {
                    $this->driveService->delete([$foto]);
                }

                $buktiBayar->delete();
            }

            customer_addresses::where('no_pesanan', $noPesanan)->delete();
            PesananPerProduk::where('no_pesanan', $noPesanan)->delete();
            Pesanan::where('no_pesanan', $noPesanan)->delete();

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function komplain($request)
    {
        $no_pesanan = $request->no_pesanan;
        $folder = 'KOMPLAIN/' . $no_pesanan;
        $hasil = [];

        $fileGatorService = app(ApiFileGatorService::class);
        $fileGatorService->login();
        foreach ($request->file('files', []) as $index => $file) {
            $extension = strtolower(
                $file->getClientOriginalExtension()
            );

            $namaFile = $no_pesanan . '_'
                . str_pad($index + 1, 2, '0', STR_PAD_LEFT)
                . '.' . $extension;

            $path = $fileGatorService->upload(
                $file,
                $namaFile,
                $folder
            );

            if (!$path) {
                throw new \RuntimeException(
                    'Gagal upload file komplain.'
                );
            }

            $komplain = Komplain::create([
                'no_pesanan' => $no_pesanan,
                'user_id' => Auth::id(),
                'path' => ltrim($path, '/'),
                'keterangan' => $request->keterangan,
            ]);

            $hasil[] = $komplain;
        }

        return $hasil;
    }

    public function komplainView($no_pesanan)
    {
        $pesanan = Pesanan::where('no_pesanan', $no_pesanan)
            ->select('no_pesanan', 'nama_pembeli', 'no_resi', 'platform','status')
            ->firstOrFail();

        $komplain = Komplain::with('user:id,name')
            ->where('no_pesanan', $no_pesanan)
            ->orderBy('id', 'asc')
            ->get();

        $first = $komplain->first();
        $bukti = $komplain->map(function ($item) {
            return [
                'id' => $item->id,
                'path' => !empty($item->path)
                    ? URL::signedRoute('file', [
                        'path' => $item->path,
                    ])
                    : null,
            ];
        });

        return (object) [
            'pesanan' => [
                'noPesanan' => $pesanan->no_pesanan,
                'komplain' => $first?->keterangan,
                'user' => $first?->user?->name,
                'namaPembeli' => $pesanan->nama_pembeli,
                'noResi' => $pesanan->no_resi,
                'platform' => $pesanan->platform,
                'status' => $pesanan->status,
                'pengajuanKomplain' => $first?->status,
            ],
            'bukti' => $bukti,
        ];
    }

    public function pengajuanDelete($pesanan, $request)
    {
        PengajuanHapusPesanan::create([
            'no_pesanan' => $pesanan->no_pesanan,
            'keterangan' => $request->keterangan
        ]);
    }

    public function antrian($request)
    {
        $pesanan = Pesanan::query()
            ->where('platform', 'meta')
            ->where('status', 'proses')
            ->where('foto_at', null)
            ->whereNotNull('no_resi')
            ->where('input_at', '>=', now()->subMonths(3))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($q) use ($search) {
                    $q->where('no_pesanan', 'like', "%{$search}%")
                        ->orWhere('nama_pembeli', 'like', "%{$search}%")
                        ->orWhere('no_resi', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('batas_kirim'), function ($query) use ($request) {
                $query->whereDate('batas_kirim_at', $request->input('batas_kirim'));
            })
            ->select('no_pesanan', 'no_resi', 'input_at', 'nama_pembeli', 'status', 'batas_kirim_at', 'foto_at')
            ->orderBy('batas_kirim_at', 'asc')
            ->get()
            ->map(function ($item) {
                $item->foto_at = $item->foto_at === null ? 0 : 1;

                return $item;
            });;

        return (object) $pesanan;
    }

    public function ready()
    {
        if (userLogin()?->platform === 'meta') {
            $pesanan = Pesanan::query()
                ->with('toko')
                ->where('platform', 'meta')
                ->where('status', 'proses')
                ->whereNotNull('foto_at')
                ->whereNotNull('no_resi')
                ->orderBy('batas_kirim_at', 'asc')
                ->get();
        } else {
            $pesanan = Pesanan::query()
                ->with('toko')
                ->where('platform', 'marketplace')
                ->where('status', 'proses')
                ->whereNotNull('batas_kirim_at')
                ->whereDate('batas_kirim_at', '<=', today())
                ->orderBy('batas_kirim_at', 'asc')
                ->get();
        }

        return $pesanan->map(function ($item) {
            return (object) [
                'noPesanan' => $item->no_pesanan,
                'platform' => $item->platform,
                'noResi' => $item->no_resi,
                'pembeli' => $item->nama_pembeli,
                'marketplace' => $item->toko?->marketplace,
                'batasKirim' => $item->batas_kirim_at,
            ];
        });
    }
}
