<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Mengantar\MengantarService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class MengantarController extends Controller
{
    public function __construct(
        protected MengantarService $mengantar
    ) {}

    /**
     * Cari Alamat Mengantar
     *
     * Digunakan untuk mencari data wilayah tujuan pengiriman
     * secara langsung melalui API Mengantar.
     *
     * ### Fitur
     *
     * - Pencarian wilayah secara realtime dari Mengantar.
     * - Mendukung pencarian kota, kabupaten, kecamatan, desa, dan kode pos.
     * - Mendapatkan ID wilayah untuk pengecekan ongkos kirim.
     * - Mendapatkan informasi wilayah untuk pembuatan pesanan.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * ```
     *
     * ### Parameter Request
     *
     * Parameter dikirim melalui query string.
     *
     * | Parameter | Tipe | Wajib | Keterangan |
     * | --- | --- | --- | --- |
     * | keyword | string | Ya | Kata kunci pencarian, minimal 3 karakter. |
     *
     * Contoh keyword yang dapat digunakan:
     *
     * - `Nganjuk`
     * - `Kediri Banyakan`
     * - `Jakarta Selatan Kebayoran Baru`
     * - `Nganjuk Prambon Tanjung Tani` (Disarankan)
     * - `64484`
     *
     * ### Contoh Request
     *
     * **Berdasarkan nama wilayah:**
     *
     * ```http
     * GET /api/mengantar/cari-alamat?keyword=Nganjuk%20Prambon
     * ```
     *
     * **Berdasarkan kode pos:**
     *
     * ```http
     * GET /api/mengantar/cari-alamat?keyword=64484
     * ```
     *
     * ### Hasil Response
     *
     * **200 — Pencarian berhasil**
     *
     * Contoh sebagian data yang dikembalikan:
     *
     * ```json
     * {
     *     "success": true,
     *     "data": [
     *         {
     *             "_id": "5fc638f9f8f44b34aa4c7f30",
     *             "COUNTRY_NAME": "Indonesia",
     *             "PROVINCE_NAME": "JAWA TIMUR",
     *             "CITY_NAME": "NGANJUK",
     *             "DISTRICT_NAME": "PRAMBON",
     *             "SUBDISTRICT_NAME": "TANJUNG TANI",
     *             "ZIP_CODE": "64484",
     *             "fullAddress": "JAWA TIMUR, NGANJUK, PRAMBON, TANJUNG TANI"
     *         },
     *         {
     *             "_id": "5fc638f8f8f44b34aa4c7f27",
     *             "COUNTRY_NAME": "Indonesia",
     *             "PROVINCE_NAME": "JAWA TIMUR",
     *             "CITY_NAME": "NGANJUK",
     *             "DISTRICT_NAME": "PRAMBON",
     *             "SUBDISTRICT_NAME": "GONDANGLEGI",
     *             "ZIP_CODE": "64484",
     *             "fullAddress": "JAWA TIMUR, NGANJUK, PRAMBON, GONDANGLEGI"
     *         }
     *     ]
     * }
     * ```
     *
     * **200 — Wilayah tidak ditemukan**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": []
     * }
     * ```
     *
     * ### Keterangan Response
     *
     * | Field | Tipe | Keterangan |
     * | --- | --- | --- |
     * | success | boolean | Status keberhasilan request. |
     * | data | array | Daftar wilayah hasil pencarian. |
     * | _id | string | ID unik wilayah Mengantar. |
     * | COUNTRY_NAME | string | Nama negara. |
     * | PROVINCE_NAME | string | Nama provinsi. |
     * | CITY_NAME | string | Nama kota atau kabupaten. |
     * | DISTRICT_NAME | string | Nama kecamatan. |
     * | SUBDISTRICT_NAME | string | Nama desa atau kelurahan. |
     * | ZIP_CODE | string | Kode pos wilayah. |
     * | fullAddress | string | Gabungan nama wilayah lengkap. |
     *
     * ### Keterangan Error
     *
     * **400 — Bad Request**
     *
     * Request tidak valid atau ditolak oleh API Mengantar.
     *
     * **401 — Unauthorized**
     *
     * Token autentikasi tidak tersedia, tidak valid, atau sudah kedaluwarsa.
     *
     * **403 — Forbidden**
     *
     * Pengguna tidak memiliki hak akses atau API key Mengantar
     * tidak memiliki izin yang diperlukan.
     *
     * **422 — Unprocessable Entity**
     *
     * Parameter keyword tidak dikirim atau tidak memenuhi validasi.
     *
     * ```json
     * {
     *     "message": "The keyword field is required.",
     *     "errors": {
     *         "keyword": [
     *             "The keyword field is required."
     *         ]
     *     }
     * }
     * ```
     *
     * **500 — Internal Server Error**
     *
     * Terjadi kesalahan pada server saat memproses request.
     *
     * ### Catatan
     *
     * - Disarankan menggunakan kombinasi kota/kabupaten dan kecamatan
     *   agar hasil pencarian lebih spesifik.
     * - Satu kode pos dapat digunakan oleh beberapa desa atau kelurahan.
     * - Jangan langsung menggunakan hasil pencarian pertama.
     *   Pastikan wilayah sesuai dengan alamat penerima.
     * - Simpan field `_id` dari wilayah yang dipilih.
     * - Gunakan `_id` sebagai `destination_id` saat pengecekan ongkos kirim.
     * - Gunakan `_id` sebagai `customerAddressDataId` saat membuat pesanan.
     * - ID wilayah Mengantar berbeda dengan kode wilayah Kemendagri.
     * - API ini hanya mencari wilayah, bukan nama jalan, nomor rumah, RT/RW.
     * - API key Mengantar tidak perlu dikirim dari frontend.
     * - Request tidak membutuhkan request body.
     * - Disarankan menggunakan debounce 500 ms jika pencarian dilakukan
     *   secara realtime melalui input pada frontend.
     * - Response asli Mengantar dapat memuat field tambahan
     *   di luar contoh dokumentasi ini.
     */
    public function cariAlamat(Request $request)
    {
        $request->validate([
            /**
             * Kata kunci pencarian wilayah, minimal 3 karakter.
             *
             * @example Nganjuk Prambon
             */
            'keyword' => 'required|string|min:3',
        ]);

        $response = $this->mengantar->cariAlamat([
            'keyword' => $request->keyword,
        ]);

        return response()->json($response->json(), $response->status());
    }

    /**
     * Cek Ekspedisi dan Ongkos Kirim Mengantar
     *
     * Mendapatkan daftar ekspedisi, layanan pengiriman, estimasi ongkos kirim,
     * diskon, dan ketersediaan pengiriman langsung melalui API Mengantar.
     *
     * ### Fitur
     *
     * - Mengambil daftar ekspedisi secara realtime dari Mengantar.
     * - Menampilkan ongkos kirim setiap ekspedisi.
     * - Menampilkan diskon ongkos kirim.
     * - Menampilkan estimasi waktu pengiriman.
     * - Mengetahui ketersediaan ekspedisi berdasarkan wilayah tujuan.
     * - Mendapatkan informasi dukungan pengiriman COD.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * ```
     *
     
     * ### Parameter Request
     *
     * Parameter dikirim melalui query string.
     *
     * **destination_id — Wajib**
     *
     * ```text
     * Tipe    : string
     * Sumber  : ID wilayah Mengantar
     * Contoh  : 5fc638f9f8f44b34aa4c7f30
     * ```
     *
     * **weight — Opsional**
     *
     * ```text
     * Tipe    : numeric
     * Satuan  : kilogram (kg)
     * Default : 1
     * Minimum : 0.01
     * Contoh  : 0.5, 1, 2
     * ```

     *
     * ### Parameter Otomatis
     *
     * Parameter berikut ditentukan oleh backend dan tidak perlu dikirim
     * dari frontend:
     *
     * | Parameter | Keterangan |
     * | --- | --- |
     * | origin_id | ID wilayah asal dari PICKUP_AUTOFILL alamat Mengantar. |
     * | courier | Menggunakan `all` untuk mengambil seluruh ekspedisi dan layanan. |
     * | API Key | Diambil dari konfigurasi Mengantar pada backend. |
     *
     * ### Contoh Request
     *
     * **Menggunakan berat default 1 kg:**
     *
     * ```http
     * GET /api/mengantar/ekspedisi?destination_id=5fc638f9f8f44b34aa4c7f30
     * ```
     *
     * **Menggunakan berat 2 kg:**
     *
     * ```http
     * GET /api/mengantar/ekspedisi?destination_id=5fc638f9f8f44b34aa4c7f30&weight=2
     * ```
     *
     * **Menggunakan berat 500 gram:**
     *
     * ```http
     * GET /api/mengantar/ekspedisi?destination_id=5fc638f9f8f44b34aa4c7f30&weight=0.5
     * ```
     *
     * ### Hasil Response
     *
     * **200 — Berhasil mendapatkan ekspedisi dan ongkos kirim**
     *
     * Berikut contoh sebagian response dari pengujian Sandbox Mengantar
     * dengan tujuan Tanjung Tani, Prambon, Nganjuk, dan berat 1 kg.
     *
     * ```json
     * {
     *     "success": true,
     *     "data": {
     *         "JNE": {
     *             "price": 12500,
     *             "currency": "IDR",
     *             "discountPercent": 0,
     *             "discount": 100,
     *             "codFee": 0,
     *             "estimatedPrice": 12500,
     *             "estimatedSpecialPrice": 12400,
     *             "estimatedDate": "2-4 hari"
     *         },
     *         "JT": {
     *             "price": 37600,
     *             "currency": "IDR",
     *             "discountPercent": 30,
     *             "discount": 11280,
     *             "codFee": 0,
     *             "estimatedPrice": 37600,
     *             "estimatedSpecialPrice": 26320
     *         },
     *         "SiCepat": {
     *             "price": 28300,
     *             "currency": "IDR",
     *             "codFee": 0,
     *             "estimatedPrice": 28300,
     *             "estimatedSpecialPrice": 28200
     *         },
     *         "spx": {
     *             "price": 6720,
     *             "currency": "IDR",
     *             "estimatedPrice": 6720,
     *             "estimatedSpecialPrice": 5376,
     *             "unsupported_cod": true
     *         }
     *     }
     * }
     * ```
     *
     * ### Daftar Ekspedisi
     *
     * Berikut kode ekspedisi utama yang digunakan oleh API Mengantar:
     *
     * | Kode API | Nama Ekspedisi |
     * | --- | --- |
     * | JNE | JNE |
     * | JT | J&T Express |
     * | SiCepat | SiCepat Express |
     * | Sap | SAP Express |
     * | iDexpress | ID Express |
     * | lion | Lion Parcel |
     * | anteraja | AnterAja |
     * | pos | Pos Indonesia |
     * | spx | SPX Express |
     *
     * ### Daftar Layanan Tambahan
     *
     * Response pengecekan ongkos kirim juga dapat memuat layanan berikut:
     *
     * | Key Response | Layanan |
     * | --- | --- |
     * | JNECargo | JNE Cargo |
     * | SiCepatCargo | SiCepat Cargo |
     * | SAPLite | SAP Lite |
     * | SapCargo | SAP Cargo |
     * | iDexpressCargo | ID Express Cargo |
     * | JTEco | J&T Economy |
     *
     * Layanan tambahan tidak selalu tersedia pada setiap wilayah tujuan.
     *
     * ### Keterangan Response
     *
     * | Field | Tipe | Keterangan |
     * | --- | --- | --- |
     * | success | boolean | Status keberhasilan request. |
     * | data | object | Daftar ekspedisi berdasarkan key masing-masing layanan. |
     * | price | number | Ongkos kirim normal sebelum diskon. |
     * | currency | string | Mata uang yang digunakan, yaitu IDR. |
     * | weight | string/number | Berat paket yang digunakan dalam perhitungan. |
     * | discountPercent | number | Persentase diskon ongkos kirim. |
     * | discount | number | Nominal diskon ongkos kirim. |
     * | discountExtraPercent | number | Persentase diskon tambahan. |
     * | discountExtra | number | Nominal diskon tambahan. |
     * | codFee | number | Biaya layanan COD. |
     * | estimatedPrice | number | Estimasi ongkos kirim ditambah biaya COD sebelum diskon. |
     * | estimatedSpecialPrice | number | Estimasi biaya yang dibayarkan setelah diskon. |
     * | estimatedDate | string | Estimasi waktu pengiriman. |
     * | estimate_delivery | string | Estimasi pengiriman dari ekspedisi. |
     * | unsupported | boolean | Status ketidaktersediaan pengiriman. |
     * | unsupported_cod | boolean | Status ketidaktersediaan pengiriman COD. |
     * | unsupportedPickup | boolean | Status ketidaktersediaan pickup. |
     * | cargoPrice | number | Ongkos kirim layanan cargo. |
     * | cargoDiscountPercent | number | Persentase diskon cargo. |
     * | cargoDiscount | number | Nominal diskon cargo. |
     * | cargoEstimatedPrice | number | Estimasi biaya cargo sebelum diskon. |
     * | cargoEstimatedSpecialPrice | number | Estimasi biaya cargo setelah diskon. |
     * | minimumWeightCargo | number | Minimum berat layanan cargo dalam kilogram. |
     *
     * ### Keterangan Ketersediaan Ekspedisi
     *
     * | unsupported | unsupported_cod | Keterangan |
     * | --- | --- | --- |
     * | false | false | Mendukung pengiriman COD dan NON-COD. |
     * | false | true | Hanya mendukung pengiriman NON-COD. |
     * | true | false | Tidak mendukung pengiriman ke wilayah tujuan. |
     * | true | true | Tidak mendukung pengiriman ke wilayah tujuan. |
     *
     * Jika field ketersediaan tidak dikembalikan, jangan langsung
     * menganggap seluruh jenis pengiriman tersedia.
     *
     * ### Contoh Perhitungan Ongkos Kirim
     *
     * Contoh menggunakan ekspedisi J&T Express:
     *
     * | Keterangan | Nominal |
     * | --- | ---: |
     * | Ongkos kirim normal | Rp37.600 |
     * | Diskon 30% | Rp11.280 |
     * | Ongkos kirim setelah diskon | Rp26.320 |
     *
     * Gunakan `price` untuk mendapatkan tarif normal dan
     * `estimatedSpecialPrice` untuk mendapatkan estimasi biaya setelah diskon.
     *
     * ### Keterangan Error
     *
     * **400 — Bad Request**
     *
     * Parameter yang dikirim tidak valid atau wilayah tujuan tidak ditemukan.
     *
     * ```json
     * {
     *     "success": false,
     *     "message": "destination not found"
     * }
     * ```
     *
     * **401 — Unauthorized**
     *
     * Token autentikasi tidak tersedia atau tidak valid.
     *
     * ```json
     * {
     *     "message": "Unauthenticated."
     * }
     * ```
     *
     * **403 — Forbidden**
     *
     * Pengguna tidak memiliki hak akses atau API Key Mengantar
     * tidak memiliki izin yang diperlukan.
     *
     * **422 — Unprocessable Entity**
     *
     * Parameter destination_id tidak dikirim atau berat paket
     * tidak memenuhi validasi.
     *
     * ```json
     * {
     *     "message": "The destination id field is required.",
     *     "errors": {
     *         "destination_id": [
     *             "The destination id field is required."
     *         ]
     *     }
     * }
     * ```
     *
     * **500 — Internal Server Error**
     *
     * Terjadi kesalahan pada server atau koneksi menuju API Mengantar gagal.
     *
     * ### Catatan
     *
     * - `destination_id` didapatkan dari field `_id` pada endpoint
     *   `/api/mengantar/cari-alamat`.
     * - Jangan menggunakan kode wilayah Kemendagri atau kode pos
     *   sebagai destination_id.
     * - `origin_id` diambil dari `PICKUP_AUTOFILL` alamat pickup Mengantar.
     * - Berat paket menggunakan satuan kilogram, bukan gram.
     * - Jika parameter weight tidak dikirim, berat default adalah 1 kg.
     * - Ongkos kirim dapat berbeda berdasarkan wilayah tujuan dan berat paket.
     * - Diskon ongkos kirim mengikuti ketentuan akun Mengantar.
     * - Harga pada Sandbox belum tentu sama dengan harga Production.
     * - Response dapat memuat ekspedisi yang tidak mendukung wilayah tujuan.
     * - Periksa field `unsupported` sebelum memilih ekspedisi.
     * - Periksa field `unsupported_cod` sebelum memilih pengiriman COD.
     * - Endpoint ini belum mengirim parameter COD_AMOUNT sehingga
     *   biaya layanan COD belum dihitung berdasarkan nominal pesanan.
     * - Kode ekspedisi bersifat case sensitive.
     * - Key response tidak selalu sama dengan kode pembuatan pesanan.
     *   Contohnya `SAP` pada response menggunakan kode `Sap` saat Create Order.
     * - Layanan cargo dan economy memiliki ketentuan pemesanan tersendiri.
     * - API Key Mengantar tidak perlu dikirim dari frontend.
     * - Request tidak membutuhkan request body.
     * - Setiap ekspedisi dapat memiliki struktur response yang berbeda.
     * - Response asli Mengantar dapat memuat field tambahan di luar
     *   contoh dokumentasi ini.
     */
    public function ekspedisi(Request $request)
    {
        $request->validate([
            /**
             * ID wilayah tujuan pengiriman dari hasil pencarian alamat Mengantar.
             *
             * @example 5fc638f9f8f44b34aa4c7f30
             */
            'destination_id' => 'required|string',

            /**
             * Berat paket dalam kilogram.
             * Default 1 kg jika parameter tidak dikirim.
             *
             * @example 1
             */
            'weight' => 'nullable|numeric|min:0.01',
        ]);

        try {
            $originId = $this->mengantar->ambilIdWilayahAsal();

            if (blank($originId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Wilayah asal pickup belum tersedia di Mengantar.',
                ], 422);
            }

            $parameterEstimasi = [
                'origin_id' => $originId,
                'destination_id' => $request->destination_id,
                'courier' => 'all',
                'weight' => $request->input('weight', 1),
            ];

            $response = $this->mengantar->cekOngkosKirim($parameterEstimasi);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil wilayah asal dari Mengantar.',
            ], 502);
        }

        return response()->json($response->json(), $response->status());
    }

    /**
     * Daftar Alamat Pengirim
     *
     * Mengambil daftar alamat pengirim atau lokasi pickup yang
     * sudah terdaftar pada akun Mengantar.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * ```
     *
     * ### Parameter Request
     *
     * Endpoint ini tidak membutuhkan parameter request.
     *
     * ### Contoh Request
     *
     * ```http
     * GET /api/mengantar/alamat-pengirim
     * ```
     *
     * ### Contoh Response
     *
     * **200 — Berhasil**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": [
     *         {
     *             "_id": "6b1a2b29a69f31e0dd260da4",
     *             "PICKUP_NAME": "Laser Custom Kediri",
     *             "PICKUP_ADDRESS": "Dusun Bulawen",
     *             "PICKUP_REGION": "JAWA TIMUR",
     *             "PICKUP_CITY": "KEDIRI",
     *             "PICKUP_DISTRICT": "BANYAKAN",
     *             "PICKUP_SUBDISTRICT": "TIRON",
     *             "PICKUP_ZIP": "64157"
     *         }
     *     ]
     * }
     * ```
     *
     * ### Keterangan Response
     *
     * - `_id` : ID alamat pengirim yang terdaftar.
     * - `PICKUP_NAME` : Nama toko atau pengirim.
     * - `PICKUP_ADDRESS` : Alamat lengkap pengirim.
     * - `PICKUP_REGION` : Nama provinsi.
     * - `PICKUP_CITY` : Nama kota atau kabupaten.
     * - `PICKUP_DISTRICT` : Nama kecamatan.
     * - `PICKUP_SUBDISTRICT` : Nama desa atau kelurahan.
     * - `PICKUP_ZIP` : Kode pos pengirim.
     * - `PICKUP_AUTOFILL` : ID wilayah asal pengiriman Mengantar.
     *
     * ### Catatan
     *
     * - Data diambil langsung dari API Mengantar.
     * - Tidak membutuhkan query parameter maupun request body.
     * - API Key Mengantar sudah ditangani oleh backend.
     * - Satu akun Mengantar dapat memiliki beberapa alamat pengirim.
     * - Gunakan field `_id` sebagai `pickup.address_id`
     *   ketika membuat pesanan pengiriman.
     * - ID alamat pengirim berbeda dengan `origin_id`
     *   yang digunakan untuk pengecekan ongkos kirim.
     * - Endpoint ini hanya mengambil data, tidak mengubah alamat.
     * - Contoh response hanya menampilkan sebagian field.
     *   Response asli dapat memuat field tambahan.
     */
    public function alamatPengirim()
    {
        $response = $this->mengantar->ambilAlamat();
        return response()->json($response->json(), $response->status());
    }

    /**
     * Daftar Jadwal Pickup
     *
     * Mengambil daftar jadwal penjemputan paket yang sudah dibuat
     * pada akun Mengantar.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * ```
     *
     * ### Parameter Request
     *
     * Endpoint ini tidak membutuhkan parameter request.
     *
     * ### Contoh Request
     *
     * ```http
     * GET /api/mengantar/jadwal-pickup
     * ```
     *
     * ### Contoh Response
     *
     * **200 — Berhasil**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": [
     *         {
     *             "_id": "6af583fb9708e74dced0799e",
     *             "date": 1797206400000,
     *             "time": "15:00"
     *         }
     *     ]
     * }
     * ```
     *
     * ### Keterangan Response
     *
     * ```text
     * success : boolean
     * data    : array
     * _id     : string
     * date    : timestamp (milliseconds)
     * time    : string (HH:mm)
     * ```
     *
     * **Keterangan:**
     *
     * - `success` : Status keberhasilan request.
     * - `data` : Daftar jadwal pickup.
     * - `_id` : ID unik jadwal pickup dari Mengantar.
     * - `date` : Tanggal pickup dalam format Unix Timestamp milliseconds.
     * - `time` : Jam penjemputan paket.
     *
     * ### Catatan
     *
     * - Data diambil langsung dari API Mengantar.
     * - Tidak membutuhkan query parameter maupun request body.
     * - API Key Mengantar sudah ditangani oleh backend.
     * - Gunakan field `_id` sebagai `pickup.time_id`
     *   ketika membuat pesanan pengiriman.
     * - Jadwal pickup yang sudah melewati waktunya tidak ditampilkan.
     * - Endpoint ini hanya mengambil jadwal yang sudah dibuat,
     *   bukan membuat jadwal pickup baru.
     * - Jika belum terdapat jadwal pickup, data dapat berupa array kosong.
     * - Contoh response hanya menampilkan sebagian field.
     */
    public function jadwalPickup()
    {
        $response = $this->mengantar->ambilWaktuPenjemputan();
        return response()->json($response->json(), $response->status());
    }

    /**
     * Tanggal Pickup Otomatis
     *
     * Mendapatkan tanggal dari jadwal pickup paling awal
     * yang dikembalikan oleh API Mengantar.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * ```
     *
     * ### Parameter Request
     *
     * Endpoint ini tidak membutuhkan parameter request.
     *
     * ### Contoh Request
     *
     * ```http
     * GET /api/mengantar/tanggal-pickup
     * ```
     *
     * ### Contoh Response
     *
     * **200 — Berhasil**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": {
     *         "date": "2026-12-13"
     *     }
     * }
     * ```
     *
     * ### Keterangan Response
     *
     * ```text
     * success : boolean
     * data    : object
     * date    : string (YYYY-MM-DD)
     * ```
     *
     * ### Catatan
     *
     * - Tanggal pickup diambil langsung dari response Mengantar.
     * - Jadwal paling awal digunakan sebagai tanggal pickup.
     * - Endpoint tidak membutuhkan query parameter maupun request body.
     * - Endpoint hanya menghitung tanggal pickup secara otomatis,
     *   bukan membuat jadwal pickup pada server Mengantar.
     * - Perhitungan menggunakan hari kalender, termasuk hari Minggu
     *   dan hari libur.
     */
    public function tanggalPickup()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'date' => $this->mengantar->ambilTanggalPenjemputan(),
            ],
        ]);
    }

    /**
     * Buat Pesanan Mengantar
     *
     * Membuat pesanan pengiriman secara langsung melalui API Mengantar.
     * Mendukung pengiriman COD dan NON-COD serta beberapa pesanan
     * dalam satu request dengan ekspedisi dan jadwal pickup yang sama.
     *
     * ## Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * Content-Type: application/json
     * ```
     *
     * ## Parameter Request
     *
     * ### 01. Ekspedisi
     *
     * ```text
     * courier : string (Wajib)
     * ```
     *
     * **Kode ekspedisi yang tersedia:**
     *
     * ```text
     * JNE       : JNE
     * JT        : J&T Express
     * SiCepat   : SiCepat Express
     * Sap       : SAP Express
     * iDexpress : ID Express
     * lion      : Lion Parcel
     * anteraja  : AnterAja
     * pos       : Pos Indonesia
     * spx       : SPX Express
     * ```
     *
     * ### 02. Data Pickup
     *
     * Parameter `pickup` dikirim dalam bentuk object.
     *
     * ```text
     * type       : string (Wajib)
     * address_id : string (Wajib)
     * time_id    : string (Wajib jika scheduledPickup)
     * volume     : string (Wajib jika scheduledPickup)
     * ```
     *
     * **Keterangan:**
     *
     * - `type` : Metode penyerahan paket kepada ekspedisi.
     * - `address_id` : ID alamat pengirim yang terdaftar di Mengantar.
     * - `time_id` : ID jadwal pickup yang sudah dibuat.
     * - `volume` : Jenis kendaraan untuk penjemputan paket.
     *
     * **Metode pickup:**
     *
     * ```text
     * scheduledPickup : Paket dijemput oleh kurir
     * dropOff         : Paket diantar ke agen ekspedisi
     * ```
     *
     * **Jenis kendaraan:**
     *
     * ```text
     * volumeMotor : Motor
     * volumeMobil : Mobil
     * volumeTruck : Truk
     * ```
     *
     * Data alamat pengirim diperoleh melalui endpoint:
     *
     * ```http
     * GET /api/mengantar/alamat-pengirim
     * ```
     *
     * Data jadwal pickup diperoleh melalui endpoint:
     *
     * ```http
     * GET /api/mengantar/jadwal-pickup
     * ```
     *
     * ### 03. Data Pesanan
     *
     * Parameter `orders` dikirim dalam bentuk array.
     * Minimal terdapat satu pesanan dalam satu request.
     *
     * ```text
     * COD                   : numeric (Wajib untuk COD)
     * goodsValue            : numeric (Wajib untuk NON-COD)
     * customerName          : string  (Wajib)
     * customerAddress       : string  (Wajib)
     * customerAddressDataId : string  (Wajib)
     * customerPhone         : string  (Wajib)
     * parcelContent         : string  (Wajib)
     * weight                : numeric (Wajib)
     * quantity              : integer (Wajib)
     * ```
     *
     * **Keterangan:**
     *
     * - `COD` : Total tagihan yang dibayarkan penerima,
     *   termasuk harga barang, ongkos kirim, dan biaya COD.
     * - `goodsValue` : Nilai barang untuk pengiriman NON-COD.
     * - `customerName` : Nama lengkap penerima.
     * - `customerAddress` : Detail alamat penerima.
     * - `customerAddressDataId` : ID wilayah tujuan Mengantar.
     * - `customerPhone` : Nomor telepon penerima, 10-15 digit.
     * - `parcelContent` : Nama atau deskripsi isi paket.
     * - `weight` : Berat total paket dalam kilogram.
     * - `quantity` : Jumlah barang dalam paket.
     *
     * ### 04. Draft Pesanan
     *
     * ```text
     * draft : boolean (Opsional, default false)
     * ```
     *
     * **Keterangan:**
     *
     * - `true` : Menyimpan pesanan sebagai draft.
     * - `false` : Membuat pesanan pengiriman secara langsung.
     *
     * Draft tidak menghasilkan nomor resi.
     *
     * ## Contoh Request
     *
     * ### Pesanan COD
     *
     * ```json
     * {
     *     "courier": "JT",
     *     "pickup": {
     *         "type": "scheduledPickup",
     *         "address_id": "6b1a2b29a69f31e0dd260da4",
     *         "time_id": "6b1a2c01a69f31e0dd26114f",
     *         "volume": "volumeMotor"
     *     },
     *     "orders": [
     *         {
     *             "COD": 150000,
     *             "customerName": "Yanto",
     *             "customerAddress": "Jl. Melati No. 10, RT 01/RW 02",
     *             "customerAddressDataId": "5fc638f9f8f44b34aa4c7f30",
     *             "customerPhone": "6281234567890",
     *             "parcelContent": "Emblem Akrilik Custom",
     *             "weight": 1,
     *             "quantity": 2
     *         }
     *     ]
     * }
     * ```
     *
     * ### Pesanan NON-COD
     *
     * ```json
     * {
     *     "courier": "JT",
     *     "pickup": {
     *         "type": "scheduledPickup",
     *         "address_id": "6b1a2b29a69f31e0dd260da4",
     *         "time_id": "6b1a2c01a69f31e0dd26114f",
     *         "volume": "volumeMotor"
     *     },
     *     "orders": [
     *         {
     *             "goodsValue": 150000,
     *             "customerName": "Yanto",
     *             "customerAddress": "Jl. Melati No. 10, RT 01/RW 02",
     *             "customerAddressDataId": "5fc638f9f8f44b34aa4c7f30",
     *             "customerPhone": "6281234567890",
     *             "parcelContent": "Emblem Akrilik Custom",
     *             "weight": 1,
     *             "quantity": 2
     *         }
     *     ]
     * }
     * ```
     *
     * ## Contoh Response
     *
     * ### Berhasil — HTTP 200
     *
     * Contoh sebagian response pesanan yang berhasil dibuat:
     *
     * ```json
     * {
     *     "success": true,
     *     "data": [
     *         {
     *             "_id": "6b1a2fff571c53f9d08a6459",
     *             "ORDER_ID": "2612100AY6FI",
     *             "cnote_no": "JO7833591162",
     *             "isPaid": true,
     *             "status": "active",
     *             "statusCategory": "active",
     *             "COD_AMOUNT": 100000,
     *             "WEIGHT": 1,
     *             "QTY": 1,
     *             "address_id": "6b1a2b29a69f31e0dd260da4",
     *             "time_id": "6b1a2c01a69f31e0dd26114f"
     *         }
     *     ],
     *     "courier": "JT",
     *     "errors": [],
     *     "ordersClosedDestination": []
     * }
     * ```
     *
     * ### Keterangan Response
     *
     * ```text
     * success                 : boolean
     * data                    : array
     * _id                     : string
     * ORDER_ID                : string
     * cnote_no                : string
     * isPaid                  : boolean
     * status                  : string
     * statusCategory          : string
     * COD_AMOUNT              : numeric
     * WEIGHT                  : numeric
     * QTY                     : numeric
     * address_id              : string
     * time_id                 : string
     * courier                 : string
     * errors                  : array
     * ordersClosedDestination : array
     * ```
     *
     * **Keterangan:**
     *
     * - `_id` : ID unik pesanan Mengantar.
     * - `ORDER_ID` : Nomor order Mengantar.
     * - `cnote_no` : Nomor resi pengiriman.
     * - `isPaid` : Status pembayaran biaya pengiriman.
     * - `status` : Status pesanan Mengantar.
     * - `statusCategory` : Kategori status pesanan.
     * - `COD_AMOUNT` : Nominal tagihan COD.
     * - `WEIGHT` : Berat paket dalam kilogram.
     * - `QTY` : Jumlah barang.
     * - `address_id` : ID alamat pengirim.
     * - `time_id` : ID jadwal pickup.
     * - `courier` : Kode ekspedisi.
     * - `errors` : Daftar kesalahan pembuatan pesanan.
     * - `ordersClosedDestination` : Daftar pesanan dengan tujuan
     *   pengiriman yang tidak dapat dilayani.
     *
     * ## Keterangan Error
     *
     * ### HTTP 400 — Bad Request
     *
     * Request tidak valid atau ditolak oleh Mengantar.
     *
     * Contoh penyebab:
     *
     * - Jadwal pickup tidak valid.
     * - Alamat pengirim tidak ditemukan.
     * - Ekspedisi tidak mendukung wilayah tujuan.
     * - Nominal COD melebihi batas ekspedisi.
     * - Waktu pickup kurang dari 90 menit.
     * - Berat paket tidak memenuhi ketentuan ekspedisi.
     *
     * ### HTTP 401 — Unauthorized
     *
     * Token autentikasi tidak tersedia atau tidak valid.
     *
     * ### HTTP 403 — Forbidden
     *
     * Pengguna atau API Key Mengantar tidak memiliki izin.
     *
     * ### HTTP 422 — Unprocessable Entity
     *
     * Parameter request tidak memenuhi validasi Controller.
     *
     * ```json
     * {
     *     "message": "The courier field is required.",
     *     "errors": {
     *         "courier": [
     *             "The courier field is required."
     *         ]
     *     }
     * }
     * ```
     *
     * ### HTTP 500 — Internal Server Error
     *
     * Terjadi kesalahan ketika memproses request.
     *
     * ## Catatan
     *
     * - Gunakan method POST dengan Content-Type application/json.
     * - API Key Mengantar ditangani oleh backend.
     * - Kode ekspedisi bersifat case sensitive.
     * - Semua pesanan dalam satu request menggunakan ekspedisi
     *   dan jadwal pickup yang sama.
     * - Jadwal pickup harus minimal 90 menit dari waktu pembuatan order.
     * - Jam pickup yang diperbolehkan Mengantar adalah 09:00-20:00.
     * - Tidak semua ekspedisi mendukung pickup hari Minggu.
     * - SPX memiliki ketentuan slot pickup tersendiri.
     * - COD dan goodsValue tidak boleh dikirim bersamaan.
     * - Minimal COD umumnya Rp1.000, kecuali Lion Parcel Rp10.000.
     * - Maksimal COD mengikuti ketentuan masing-masing ekspedisi.
     * - Berat menggunakan kilogram, bukan gram.
     * - customerAddressDataId menggunakan ID wilayah Mengantar.
     * - Jangan menggunakan ID alamat pengirim sebagai ID wilayah tujuan.
     * - Periksa data, errors, dan ordersClosedDestination pada response.
     * - Pastikan cnote_no tersedia sebelum menyimpan nomor resi.
     * - Status success true tidak menjamin seluruh pesanan berhasil.
     * - Pesanan dengan isPaid false mungkin sudah tercatat di Mengantar.
     * - Jangan langsung mengirim ulang request ketika terjadi timeout
     *   karena berpotensi membuat pesanan ganda.
     * - Endpoint ini belum menyimpan nomor resi ke database internal.
     * - Contoh response merupakan ilustrasi sebagian field.
     * - ID jadwal pada contoh harus diganti jika sudah tidak berlaku.
     *
     * @requestMediaType application/json
     */
    public function buatPesanan(Request $request)
    {
        $payload = $request->validate([
            // 01. EKSPEDISI
            'courier' => 'required|string|in:JNE,JT,SiCepat,Sap,iDexpress,lion,anteraja,pos,spx',

            // 02. PICKUP
            'pickup' => 'required|array:type,address_id,time_id,volume',
            'pickup.type' => 'required|in:scheduledPickup,dropOff',
            'pickup.address_id' => 'required|string|size:24',
            'pickup.time_id' => 'exclude_unless:pickup.type,scheduledPickup|required|string|size:24',
            'pickup.volume' => 'exclude_unless:pickup.type,scheduledPickup|required|in:volumeMotor,volumeMobil,volumeTruck',

            // 03. PESANAN
            'orders' => 'required|array|min:1',
            'orders.*' => 'required|array:COD,goodsValue,customerName,customerAddress,customerAddressDataId,customerPhone,parcelContent,weight,quantity',
            'orders.*.COD' => 'nullable|required_without:orders.*.goodsValue|prohibits:orders.*.goodsValue|numeric|min:1000',
            'orders.*.goodsValue' => 'nullable|required_without:orders.*.COD|numeric|min:0',
            'orders.*.customerName' => 'required|string',
            'orders.*.customerAddress' => 'required|string',
            'orders.*.customerAddressDataId' => 'required|string|size:24',
            'orders.*.customerPhone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
            'orders.*.parcelContent' => 'required|string',
            'orders.*.weight' => 'required|numeric|min:0.01',
            'orders.*.quantity' => 'required|integer|min:1',

            // 04. DRAFT
            'draft' => 'sometimes|boolean',
        ]);

        $payload['orders'] = array_map(
            fn($order) => array_filter($order, fn($value) => $value !== null),
            $payload['orders']
        );

        $response = $this->mengantar->buatPesanan($payload);

        return response()->json($response->json(), $response->status());
    }

    /**
     * Daftar Pesanan Mengantar
     *
     * Mengambil daftar pesanan pengiriman yang sudah
     * tercatat pada akun Mengantar.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * ```
     *
     * ### Parameter Request
     *
     * Untuk pengujian awal, request dikirim tanpa parameter.
     *
     * ### Contoh Request
     *
     * ```http
     * GET /api/mengantar/daftar-pesanan
     * ```
     *
     * ### Catatan
     *
     * - Data diambil langsung dari API Mengantar.
     * - API Key Mengantar ditangani oleh backend.
     * - Mendukung pembacaan pesanan COD dan NON-COD.
     * - Tidak membuat pesanan pengiriman baru.
     * - Tidak mengubah status pesanan.
     * - Tidak melakukan perubahan pada database internal.
     * - Response dan HTTP status mengikuti API Mengantar.
     */
    public function daftarPesanan()
    {
        $response = $this->mengantar->ambilPesanan();
        return response()->json($response->json(), $response->status());
    }

    /**
     * Cetak Label Pengiriman Mengantar
     *
     * Mengajukan pembuatan label pengiriman dalam format PDF.
     * Proses pembuatan label dilakukan secara asynchronous
     * oleh server Mengantar.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * Content-Type: application/json
     * ```
     *
     * ### Parameter Request
     *
     * ```text
     * orderId : string (Wajib)
     * courier : string (Wajib)
     * format  : string (Wajib)
     * ```
     *
     * **Keterangan:**
     *
     * - `orderId` : Nomor pesanan Mengantar dari field ORDER_ID.
     *   Bukan ID database (_id) dan bukan nomor resi (cnote_no).
     * - `courier` : Kode ekspedisi sesuai pesanan.
     * - `format` : Format atau layout label pengiriman.
     *
     * Data pesanan dapat diperoleh melalui endpoint:
     *
     * ```http
     * GET /api/mengantar/daftar-pesanan
     * ```
     *
     * ### Format Label
     *
     * ```text
     * normal-1
     * normal-2
     * normal-4
     * normal-6
     * thermal-10x10
     * thermal-10x15
     * thermal-8x6
     * thermal-new-10x10
     * thermal-new-10x15
     * ```
     *
     * Format thermal-new hanya tersedia untuk ekspedisi
     * J&T Express dan SPX Express.
     *
     * ### Contoh Request
     *
     * ```json
     * {
     *     "orderId": "261210153AIU",
     *     "courier": "JT",
     *     "format": "thermal-10x15"
     * }
     * ```
     *
     * ### Contoh Response
     *
     * **200 — Berhasil mengajukan pembuatan label**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": {
     *         "labelGenerationId": "6af6e184ce96b86fe958b5a7",
     *         "status": "PENDING"
     *     }
     * }
     * ```
     *
     * ### Keterangan Response
     *
     * ```text
     * success           : boolean
     * data              : object
     * labelGenerationId : string
     * status            : string
     * ```
     *
     * - `success` : Status keberhasilan request.
     * - `labelGenerationId` : ID proses pembuatan label.
     * - `status` : Status proses pembuatan label.
     *
     * ### Keterangan Error
     *
     * - 400 : Parameter tidak valid atau format tidak didukung.
     * - 401 : Token autentikasi tidak valid.
     * - 403 : Tidak memiliki izin akses.
     * - 404 : Pesanan tidak ditemukan atau kurir tidak sesuai.
     * - 422 : Parameter tidak memenuhi validasi backend.
     * - 429 : Batas jumlah cetak label telah tercapai.
     * - 500 : Kesalahan internal server.
     *
     * ### Catatan
     *
     * - Satu request hanya dapat mencetak satu pesanan.
     * - Pesanan harus memiliki nomor resi dan sudah dibayar
     *   agar label dapat berhasil dibuat.
     * - API Key Mengantar ditangani oleh backend.
     * - Endpoint tidak langsung menghasilkan file PDF.
     * - Endpoint tidak mengembalikan downloadUrl.
     * - Simpan labelGenerationId untuk memeriksa status label.
     * - Jangan mengirim ulang POST untuk mengecek status.
     * - Batas cetak adalah 8 aksi dalam 60 detik.
     * - Batas cetak digunakan bersama antara Seller Web
     *   dan Public API pada akun induk yang sama.
     * - Belum memperbarui riwayat pencetakan database internal.
     *
     * @requestMediaType application/json
     */
    public function cetakLabel(Request $request)
    {
        $payload = $request->validate([
            'orderId' => ['required', 'string', 'regex:/^[^\s,;]+$/'],
            'courier' => 'required|string',
            'format' => 'required|string|in:normal-1,normal-2,normal-4,normal-6,thermal-10x10,thermal-10x15,thermal-8x6,thermal-new-10x10,thermal-new-10x15',
        ]);

        if (
            str_starts_with($payload['format'], 'thermal-new-') &&
            !in_array(strtolower($payload['courier']), ['jt', 'spx'], true)
        ) {
            throw ValidationException::withMessages([
                'format' => 'Format thermal-new hanya tersedia untuk J&T dan SPX.',
            ]);
        }

        $response = $this->mengantar->cetakLabel($payload);

        return response()->json($response->json(), $response->status());
    }

    /**
     * Status Cetak Label Mengantar
     *
     * Memeriksa status pembuatan label pengiriman
     * berdasarkan labelGenerationId.
     *
     * Jika proses berhasil, endpoint mengembalikan
     * URL untuk mengunduh file PDF label pengiriman.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * ```
     *
     * ### Path Parameter
     *
     * ```text
     * labelGenerationId : string (Wajib, 24 karakter)
     * ```
     *
     * ID diperoleh dari response endpoint:
     *
     * ```http
     * POST /api/mengantar/cetak-label
     * ```
     *
     * ### Contoh Request
     *
     * ```http
     * GET /api/mengantar/cetak-label/6af6e184ce96b86fe958b5a7
     * ```
     *
     * ### Contoh Response
     *
     * **200 — Menunggu antrean**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": {
     *         "labelGenerationId": "6af6e184ce96b86fe958b5a7",
     *         "status": "PENDING"
     *     }
     * }
     * ```
     *
     * **200 — Label berhasil dibuat**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": {
     *         "labelGenerationId": "6af6e184ce96b86fe958b5a7",
     *         "status": "COMPLETED",
     *         "format": "thermal-10x15",
     *         "downloadUrl": "https://storage.googleapis.com/..."
     *     }
     * }
     * ```
     *
     * **200 — Label gagal dibuat**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": {
     *         "labelGenerationId": "6af6e184ce96b86fe958b5a7",
     *         "status": "FAILED",
     *         "errorMessage": "Pesan kesalahan dari Mengantar"
     *     }
     * }
     * ```
     *
     * ### Status Pembuatan Label
     *
     * ```text
     * PENDING    : Menunggu antrean
     * PROCESSING : Sedang membuat label
     * COMPLETED  : Label berhasil dibuat
     * FAILED     : Label gagal dibuat
     * ```
     *
     * ### Keterangan Response
     *
     * ```text
     * success           : boolean
     * data              : object
     * labelGenerationId : string
     * status            : string
     * format            : string (Jika COMPLETED)
     * downloadUrl       : string (Jika COMPLETED)
     * errorMessage      : string (Jika FAILED)
     * ```
     *
     * ### Keterangan Error
     *
     * - 401 : Token autentikasi tidak valid.
     * - 403 : Tidak memiliki izin akses.
     * - 404 : ID pembuatan label tidak ditemukan.
     * - 422 : ID tidak memenuhi validasi backend.
     * - 500 : Kesalahan internal server.
     *
     * ### Catatan
     *
     * - Endpoint tidak membutuhkan request body.
     * - Endpoint hanya membaca status pembuatan label.
     * - Pemeriksaan status tidak mengurangi batas cetak.
     * - Disarankan melakukan polling setiap 3-5 detik.
     * - Hentikan polling jika status COMPLETED atau FAILED.
     * - Proses pembuatan label di Sandbox sekitar 25 detik.
     * - Download URL berlaku selama 15 menit.
     * - Lakukan GET kembali untuk mendapatkan URL baru.
     * - Status FAILED tetap dapat mengembalikan HTTP 200
     *   dengan success bernilai true.
     * - Keberhasilan pembuatan label harus diperiksa
     *   melalui data.status, bukan hanya field success.
     */
    public function statusCetakLabel(string $labelGenerationId)
    {
        validator(
            ['labelGenerationId' => $labelGenerationId],
            ['labelGenerationId' => 'required|string|size:24|regex:/^[a-fA-F0-9]+$/']
        )->validate();

        $response = $this->mengantar->ambilStatusLabel($labelGenerationId);

        return response()->json(
            $response->json(),
            $response->status(),
            [],
            JSON_UNESCAPED_SLASHES
        );
    }

    /**
     * Tambah Alamat Pengirim
     *
     * Menambahkan alamat pengirim atau lokasi penjemputan
     * paket pada akun Mengantar.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * Content-Type: application/json
     * ```
     *
     * ### Parameter Request
     *
     * #### 01. Alamat Pickup
     *
     * ```text
     * PICKUP_NAME      : string (Wajib)
     * PICKUP_PIC       : string (Wajib)
     * PICKUP_PIC_PHONE : string (Wajib)
     * PICKUP_ADDRESS   : string (Wajib)
     * PICKUP_AUTOFILL  : string (Wajib)
     * ```
     *
     * **Keterangan:**
     *
     * - `PICKUP_NAME` : Nama toko atau gudang pengirim.
     * - `PICKUP_PIC` : Nama penanggung jawab.
     * - `PICKUP_PIC_PHONE` : Nomor telepon penanggung jawab.
     * - `PICKUP_ADDRESS` : Detail alamat penjemputan.
     * - `PICKUP_AUTOFILL` : ID wilayah Mengantar.
     *
     * ID wilayah diperoleh melalui endpoint:
     *
     * ```http
     * GET /api/mengantar/cari-alamat
     * ```
     *
     * #### 02. Koordinat Lokasi
     *
     * ```text
     * pinpointData     : object (Opsional)
     * pinpointData.lat : numeric
     * pinpointData.lng : numeric
     * ```
     *
     * **Keterangan:**
     *
     * - `lat` : Latitude, antara -90 sampai 90.
     * - `lng` : Longitude, antara -180 sampai 180.
     * - Koordinat wajib dilengkapi apabila alamat digunakan
     *   untuk scheduled pickup Pos Indonesia.
     *
     * #### 03. Alamat Retur
     *
     * Diisi apabila alamat retur berbeda dengan alamat pickup.
     *
     * ```text
     * SHIPPER_ADDR1    : string (Opsional)
     * SHIPPER_AUTOFILL : string (Opsional)
     * SHIPPER_CONTACT  : string (Opsional)
     * SHIPPER_PHONE    : string (Opsional)
     * ```
     *
     * **Keterangan:**
     *
     * - `SHIPPER_ADDR1` : Detail alamat retur.
     * - `SHIPPER_AUTOFILL` : ID wilayah alamat retur.
     * - `SHIPPER_CONTACT` : Nama toko penerima retur.
     * - `SHIPPER_PHONE` : Nomor telepon penerima retur.
     *
     * ### Contoh Request
     *
     * ```json
     * {
     *     "PICKUP_NAME": "Gudang Utama",
     *     "PICKUP_PIC": "Admin Gudang",
     *     "PICKUP_PIC_PHONE": "081234567890",
     *     "PICKUP_ADDRESS": "Dusun Bulawen, Desa Tiron",
     *     "PICKUP_AUTOFILL": "5fc63402f8f44b34aa4c4f7e"
     * }
     * ```
     *
     * ### Contoh Response
     *
     * **200 — Berhasil**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": {
     *         "_id": "6af555fc8109274a92d72fb3",
     *         "PICKUP_NAME": "Gudang Utama",
     *         "PICKUP_PIC": "Admin Gudang",
     *         "PICKUP_PIC_PHONE": "081234567890",
     *         "PICKUP_ADDRESS": "Dusun Bulawen, Desa Tiron",
     *         "PICKUP_REGION": "JAWA TIMUR",
     *         "PICKUP_CITY": "KEDIRI",
     *         "PICKUP_DISTRICT": "BANYAKAN",
     *         "PICKUP_SUBDISTRICT": "TIRON",
     *         "PICKUP_ZIP": "64157"
     *     }
     * }
     * ```
     *
     * ### Keterangan Error
     *
     * - 400 : Parameter atau alamat tidak valid.
     * - 401 : Token autentikasi tidak valid.
     * - 403 : Tidak memiliki izin akses.
     * - 422 : Parameter tidak memenuhi validasi backend.
     * - 500 : Kesalahan internal server.
     *
     * ### Catatan
     *
     * - API Key Mengantar ditangani oleh backend.
     * - Provinsi, kota, kecamatan, desa dan kode pos
     *   ditentukan otomatis berdasarkan PICKUP_AUTOFILL.
     * - Simpan field _id dari response sebagai ID alamat pengirim.
     * - Gunakan _id sebagai pickup.address_id saat membuat order.
     * - PICKUP_AUTOFILL berbeda dengan ID alamat pengirim.
     * - Endpoint menambahkan alamat langsung ke akun Mengantar.
     * - Tidak otomatis mengubah konfigurasi alamat default.
     * - Contoh response merupakan ilustrasi sebagian field.
     *
     * @requestMediaType application/json
     */
    public function tambahAlamatPengirim(Request $request)
    {
        $payload = $request->validate([
            // ALAMAT PICKUP
            'PICKUP_NAME' => 'required|string',
            'PICKUP_PIC' => 'required|string',
            'PICKUP_PIC_PHONE' => 'required|string',
            'PICKUP_ADDRESS' => 'required|string',
            'PICKUP_AUTOFILL' => 'required|string|size:24',

            // KOORDINAT LOKASI
            'pinpointData' => 'nullable|array:lat,lng',
            'pinpointData.lat' => 'required_with:pinpointData|numeric|between:-90,90',
            'pinpointData.lng' => 'required_with:pinpointData|numeric|between:-180,180',

            // ALAMAT RETUR
            'SHIPPER_ADDR1' => 'sometimes|required|string',
            'SHIPPER_AUTOFILL' => 'sometimes|required|string|size:24',
            'SHIPPER_CONTACT' => 'sometimes|required|string',
            'SHIPPER_PHONE' => 'sometimes|required|string',
        ]);
        $response = $this->mengantar->tambahAlamat($payload);
        return response()->json($response->json(), $response->status(), [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * Edit Alamat Pengirim
     *
     * Memperbarui alamat pengirim atau lokasi penjemputan
     * paket yang sudah terdaftar pada akun Mengantar.
     *
     * Endpoint mendukung perubahan sebagian data.
     * Field yang tidak dikirim akan tetap seperti sebelumnya.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * Content-Type: application/json
     * ```
     *
     * ### Path Parameter
     *
     * ```text
     * id : string (Wajib, 24 karakter)
     * ```
     *
     * **Keterangan:**
     *
     * - `id` : ID alamat pengirim yang akan diperbarui.
     * - Menggunakan field `_id` dari daftar alamat pengirim.
     * - Alamat harus terdaftar pada akun Mengantar yang digunakan.
     *
     * ID alamat dapat diperoleh melalui endpoint:
     *
     * ```http
     * GET /api/mengantar/alamat-pengirim
     * ```
     *
     * ### Body Parameter
     *
     * Seluruh parameter body bersifat opsional.
     * Kirim hanya parameter yang ingin diperbarui.
     *
     * #### 01. Alamat Pickup
     *
     * ```text
     * PICKUP_NAME      : string (Opsional)
     * PICKUP_PIC       : string (Opsional)
     * PICKUP_PIC_PHONE : string (Opsional)
     * PICKUP_ADDRESS   : string (Opsional)
     * PICKUP_AUTOFILL  : string (Opsional)
     * ```
     *
     * **Keterangan:**
     *
     * - `PICKUP_NAME` : Nama toko atau gudang pengirim.
     * - `PICKUP_PIC` : Nama penanggung jawab.
     * - `PICKUP_PIC_PHONE` : Nomor telepon penanggung jawab.
     * - `PICKUP_ADDRESS` : Detail alamat penjemputan.
     * - `PICKUP_AUTOFILL` : ID wilayah baru dari Mengantar.
     *
     * Jika ingin mengubah provinsi, kota, kecamatan, kelurahan,
     * atau kode pos, gunakan PICKUP_AUTOFILL yang baru.
     *
     * ID wilayah dapat diperoleh melalui endpoint:
     *
     * ```http
     * GET /api/mengantar/cari-alamat
     * ```
     *
     * #### 02. Koordinat Lokasi
     *
     * ```text
     * pinpointData     : object|null (Opsional)
     * pinpointData.lat : numeric
     * pinpointData.lng : numeric
     * ```
     *
     * **Keterangan:**
     *
     * - `lat` : Latitude, antara -90 sampai 90.
     * - `lng` : Longitude, antara -180 sampai 180.
     * - Jika pinpointData dikirim sebagai object,
     *   lat dan lng harus dilengkapi.
     * - Koordinat wajib tersedia apabila alamat digunakan
     *   untuk scheduled pickup Pos Indonesia.
     *
     * #### 03. Alamat Retur
     *
     * ```text
     * SHIPPER_ADDR1    : string (Opsional)
     * SHIPPER_AUTOFILL : string (Opsional)
     * SHIPPER_CONTACT  : string (Opsional)
     * SHIPPER_PHONE    : string (Opsional)
     * ```
     *
     * **Keterangan:**
     *
     * - `SHIPPER_ADDR1` : Detail alamat retur.
     * - `SHIPPER_AUTOFILL` : ID wilayah alamat retur.
     * - `SHIPPER_CONTACT` : Nama toko penerima retur.
     * - `SHIPPER_PHONE` : Nomor telepon penerima retur.
     *
     * ### Contoh Request
     *
     * ```http
     * PUT /api/mengantar/alamat-pengirim/6b1a2b29a69f31e0dd260da4
     * ```
     *
     * Mengubah nama toko:
     *
     * ```json
     * {
     *     "PICKUP_NAME": "Laser Custom Kediri"
     * }
     * ```
     *
     * Mengubah penanggung jawab dan nomor telepon:
     *
     * ```json
     * {
     *     "PICKUP_PIC": "Admin Packing",
     *     "PICKUP_PIC_PHONE": "081234567890"
     * }
     * ```
     *
     * Mengubah alamat dan wilayah:
     *
     * ```json
     * {
     *     "PICKUP_ADDRESS": "Dusun Bulawen, Desa Tiron",
     *     "PICKUP_AUTOFILL": "5fc63402f8f44b34aa4c4f7e"
     * }
     * ```
     *
     * ### Contoh Response
     *
     * **200 — Berhasil memperbarui alamat**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": {
     *         "_id": "6b1a2b29a69f31e0dd260da4",
     *         "PICKUP_NAME": "Laser Custom Kediri",
     *         "PICKUP_PIC": "Admin Packing",
     *         "PICKUP_PIC_PHONE": "081234567890",
     *         "PICKUP_ADDRESS": "Dusun Bulawen, Desa Tiron",
     *         "PICKUP_AUTOFILL": "5fc63402f8f44b34aa4c4f7e",
     *         "PICKUP_REGION": "JAWA TIMUR",
     *         "PICKUP_CITY": "KEDIRI",
     *         "PICKUP_DISTRICT": "BANYAKAN",
     *         "PICKUP_SUBDISTRICT": "TIRON",
     *         "PICKUP_ZIP": "64157"
     *     },
     *     "message": "Request successful"
     * }
     * ```
     *
     * ### Keterangan Error
     *
     * **400 — Bad Request**
     *
     * ID alamat tidak valid menurut API Mengantar.
     *
     * **401 — Unauthorized**
     *
     * Token autentikasi tidak tersedia atau tidak valid.
     *
     * **403 — Forbidden**
     *
     * API Key tidak valid atau tidak memiliki izin Create order.
     *
     * **422 — Unprocessable Entity**
     *
     * Parameter tidak memenuhi validasi backend,
     * alamat tidak ditemukan, nomor telepon tidak valid,
     * atau wilayah yang dipilih tidak tersedia.
     *
     * ```json
     * {
     *     "name": "ValidationError",
     *     "message": "address not found",
     *     "success": false
     * }
     * ```
     *
     * **500 — Internal Server Error**
     *
     * Terjadi kesalahan internal pada server.
     *
     * ### Catatan
     *
     * - Endpoint menggunakan method PUT.
     * - API Key Mengantar ditangani oleh backend.
     * - Seluruh parameter body bersifat opsional.
     * - Body kosong tidak menyebabkan perubahan data.
     * - Field yang tidak dikirim tidak mengalami perubahan.
     * - ID alamat pengirim tetap sama setelah diperbarui.
     * - Perubahan wilayah menggunakan PICKUP_AUTOFILL.
     * - Tidak perlu mengirim nama provinsi, kota, kecamatan,
     *   kelurahan, atau kode pos secara manual.
     * - Response mengembalikan data alamat setelah diperbarui.
     * - Wilayah asal selalu dibaca dari `PICKUP_AUTOFILL` alamat pickup.
     * - Contoh response merupakan ilustrasi sebagian field.
     *
     * @requestMediaType application/json
     */
    public function editAlamatPengirim(Request $request, string $id)
    {
        validator(
            ['id' => $id],
            ['id' => 'required|string|size:24|regex:/^[a-fA-F0-9]+$/']
        )->validate();
        $payload = $request->validate([
            // ALAMAT PICKUP
            'PICKUP_NAME' => 'sometimes|required|string',
            'PICKUP_PIC' => 'sometimes|required|string',
            'PICKUP_PIC_PHONE' => 'sometimes|required|string',
            'PICKUP_ADDRESS' => 'sometimes|required|string',
            'PICKUP_AUTOFILL' => 'sometimes|required|string|size:24',

            // KOORDINAT LOKASI
            'pinpointData' => 'sometimes|nullable|array:lat,lng',
            'pinpointData.lat' => 'required_with:pinpointData|numeric|between:-90,90',
            'pinpointData.lng' => 'required_with:pinpointData|numeric|between:-180,180',

            // ALAMAT RETUR
            'SHIPPER_ADDR1' => 'sometimes|required|string',
            'SHIPPER_AUTOFILL' => 'sometimes|required|string|size:24',
            'SHIPPER_CONTACT' => 'sometimes|required|string',
            'SHIPPER_PHONE' => 'sometimes|required|string',
        ]);

        $response = $this->mengantar->perbaruiAlamat($id, $payload);
        return response()->json($response->json(), $response->status(), [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * Hapus Alamat Pengirim
     *
     * Menghapus alamat pengirim atau lokasi penjemputan
     * paket yang sudah terdaftar pada akun Mengantar.
     *
     * Penghapusan bersifat permanen dan alamat yang sudah
     * dihapus tidak dapat dikembalikan.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * ```
     *
     * ### Path Parameter
     *
     * ```text
     * id : string (Wajib, 24 karakter)
     * ```
     *
     * **Keterangan:**
     *
     * - `id` : ID alamat pengirim yang akan dihapus.
     * - Menggunakan field `_id` dari daftar alamat pengirim.
     * - Alamat harus terdaftar pada akun Mengantar.
     * - Alamat pengirim default tidak dapat dihapus.
     *
     * ID alamat dapat diperoleh melalui endpoint:
     *
     * ```http
     * GET /api/mengantar/alamat-pengirim
     * ```
     *
     * ### Body Parameter
     *
     * Endpoint tidak membutuhkan request body.
     * ID alamat diambil melalui URL dan diteruskan
     * oleh backend sebagai request body ke API Mengantar.
     *
     * ### Contoh Request
     *
     * ```http
     * DELETE /api/mengantar/alamat-pengirim/6af555fc8109274a92d72fb3
     * ```
     *
     * ### Contoh Response
     *
     * **200 — Berhasil menghapus alamat**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": {
     *         "_id": "6af555fc8109274a92d72fb3",
     *         "PICKUP_NAME": "Gudang Utama 2",
     *         "PICKUP_PIC": "Budi",
     *         "PICKUP_PIC_PHONE": "081234567890",
     *         "PICKUP_ADDRESS": "Jl. Margasuka Raya No. 14",
     *         "PICKUP_AUTOFILL": "5fc62de8f8f44b34aa4bdc49",
     *         "PICKUP_REGION": "JAWA BARAT",
     *         "PICKUP_CITY": "BANDUNG",
     *         "PICKUP_DISTRICT": "BABAKAN CIPARAY",
     *         "PICKUP_SUBDISTRICT": "MARGASUKA",
     *         "PICKUP_ZIP": "40225"
     *     }
     * }
     * ```
     *
     * ### Keterangan Response
     *
     * ```text
     * success : boolean
     * data    : object
     * ```
     *
     * **Keterangan:**
     *
     * - `success` : Status keberhasilan penghapusan.
     * - `data` : Informasi alamat sebelum dihapus.
     *
     * ### Keterangan Error
     *
     * **400 — Bad Request**
     *
     * Alamat tidak ditemukan, sudah dihapus sebelumnya,
     * atau bukan milik akun Mengantar yang digunakan.
     *
     * ```json
     * {
     *     "success": false,
     *     "message": "Something went wrong"
     * }
     * ```
     *
     * **401 — Unauthorized**
     *
     * Token autentikasi tidak tersedia atau tidak valid.
     *
     * **403 — Forbidden**
     *
     * Pengguna tidak memiliki izin akses atau API Key
     * Mengantar tidak memiliki izin Create order.
     *
     * **422 — Unprocessable Entity**
     *
     * ID alamat tidak memenuhi validasi backend
     * atau alamat merupakan alamat pengirim default.
     *
     * ```json
     * {
     *     "success": false,
     *     "message": "Alamat pengirim default tidak dapat dihapus."
     * }
     * ```
     *
     * **500 — Internal Server Error**
     *
     * Terjadi kesalahan internal pada server.
     *
     * ### Catatan
     *
     * - Endpoint menggunakan method DELETE.
     * - API Key Mengantar ditangani oleh backend.
     * - Tidak membutuhkan query parameter maupun request body.
     * - Penghapusan dilakukan langsung pada akun Mengantar.
     * - Penghapusan bersifat permanen.
     * - Alamat yang telah dihapus tidak dapat dikembalikan.
     * - Alamat pengirim default dilindungi dari penghapusan.
     * - Response data berisi informasi alamat sebelum dihapus.
     * - Menghapus alamat yang sama untuk kedua kalinya
     *   akan menghasilkan error.
     * - Frontend disarankan menampilkan konfirmasi penghapusan.
     * - Contoh response hanya menampilkan sebagian field.
     */
    public function hapusAlamatPengirim(string $id)
    {
        validator(
            ['id' => $id],
            ['id' => 'required|string|size:24|regex:/^[a-fA-F0-9]+$/']
        )->validate();

        $response = $this->mengantar->hapusAlamat($id);
        return response()->json($response->json(), $response->status(), [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * Tambah Jadwal Pickup
     *
     * Menambahkan jadwal penjemputan paket pada akun Mengantar
     * berdasarkan alamat pengirim, tanggal, dan jam pickup.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * Content-Type: application/json
     * ```
     *
     * ### Parameter Request
     *
     * ```text
     * address_id : string (Wajib, 24 karakter)
     * date       : string (Wajib, YYYY-MM-DD)
     * time       : string (Wajib, HH:mm)
     * ```
     *
     * **Keterangan:**
     *
     * - `address_id` : ID alamat pengirim yang terdaftar
     *   pada akun Mengantar.
     * - `date` : Tanggal penjemputan paket.
     * - `time` : Jam penjemputan paket dalam WIB.
     *
     * ID alamat pengirim diperoleh melalui endpoint:
     *
     * ```http
     * GET /api/mengantar/alamat-pengirim
     * ```
     *
     * Tanggal pickup otomatis dapat diperoleh melalui endpoint:
     *
     * ```http
     * GET /api/mengantar/tanggal-pickup
     * ```
     *
     * ### Pilihan Jam Pickup
     *
     * ```text
     * 09:00
     * 10:00
     * 11:00
     * 12:00
     * 13:00
     * 14:00
     * 15:00
     * 16:00
     * 17:00
     * 18:00
     * 19:00
     * 20:00
     * ```
     *
     * ### Contoh Request
     *
     * ```json
     * {
     *     "address_id": "6b1a2b29a69f31e0dd260da4",
     *     "date": "2026-12-14",
     *     "time": "15:00"
     * }
     * ```
     *
     * ### Contoh Response
     *
     * **200 — Berhasil menambahkan jadwal pickup**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": {
     *         "_id": "6af583fb9708e74dced0799e",
     *         "date": "2026-12-14T00:00:00.000Z",
     *         "time": "15:00",
     *         "isSunday": false,
     *         "address": {
     *             "_id": "6b1a2b29a69f31e0dd260da4",
     *             "PICKUP_NAME": "Laser Custom Kediri"
     *         }
     *     }
     * }
     * ```
     *
     * ### Keterangan Response
     *
     * ```text
     * success  : boolean
     * data     : object
     * _id      : string
     * date     : string
     * time     : string
     * isSunday : boolean
     * address  : object
     * ```
     *
     * **Keterangan:**
     *
     * - `success` : Status keberhasilan request.
     * - `_id` : ID jadwal pickup yang berhasil dibuat.
     * - `date` : Tanggal pickup.
     * - `time` : Jam pickup.
     * - `isSunday` : Menandakan apakah tanggal pickup
     *   jatuh pada hari Minggu.
     * - `address` : Salinan informasi alamat pengirim.
     *
     * ### Keterangan Error
     *
     * **400 — Bad Request**
     *
     * Parameter tidak valid atau jam pickup tidak tersedia.
     *
     * **401 — Unauthorized**
     *
     * Token autentikasi tidak tersedia atau tidak valid.
     *
     * **403 — Forbidden**
     *
     * API Key Mengantar tidak valid atau tidak memiliki
     * hak akses Create order.
     *
     * **404 — Not Found**
     *
     * Alamat pengirim tidak ditemukan.
     *
     * ```json
     * {
     *     "success": false,
     *     "message": "address not found"
     * }
     * ```
     *
     * **422 — Unprocessable Entity**
     *
     * Parameter tidak memenuhi validasi backend.
     *
     * **500 — Internal Server Error**
     *
     * Terjadi kesalahan internal pada server.
     *
     * ### Catatan
     *
     * - Endpoint menggunakan method POST.
     * - API Key Mengantar ditangani oleh backend.
     * - Format tanggal request menggunakan YYYY-MM-DD.
     * - Backend otomatis mengonversi tanggal menjadi MM-DD-YYYY.
     * - Tanggal pickup tidak boleh sebelum hari ini.
     * - Jam pickup hanya tersedia dari 09:00 sampai 20:00.
     * - Gunakan field _id sebagai pickup.time_id saat membuat order.
     * - Jadwal pickup yang digunakan untuk membuat order
     *   harus minimal 90 menit dari waktu pembuatan order.
     * - Validasi minimal 90 menit dilakukan oleh Mengantar
     *   ketika membuat order, bukan ketika menambahkan jadwal.
     * - Tidak semua ekspedisi mendukung pickup hari Minggu.
     * - Setiap request membuat jadwal pickup baru,
     *   meskipun alamat, tanggal, dan jamnya sama.
     * - Gunakan kembali ID jadwal jika sudah tersedia.
     * - Menambahkan jadwal tidak langsung meminta
     *   penjemputan paket kepada ekspedisi.
     * - Contoh response merupakan ilustrasi sebagian field.
     *
     * @requestMediaType application/json
     */
    public function tambahJadwalPickup(Request $request)
    {
        $payload = $request->validate([
            'address_id' => 'required|string|size:24|regex:/^[a-fA-F0-9]+$/',
            'date' => 'required|date_format:Y-m-d|after_or_equal:' . now('Asia/Jakarta')->toDateString(),
            'time' => 'required|string|in:09:00,10:00,11:00,12:00,13:00,14:00,15:00,16:00,17:00,18:00,19:00,20:00',
        ]);

        $payload['date'] = Carbon::createFromFormat('Y-m-d', $payload['date'])->format('m-d-Y');
        $response = $this->mengantar->tambahWaktuPenjemputan($payload);
        return response()->json($response->json(), $response->status(), [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * Ambil atau Buat Jadwal Pickup Otomatis
     *
     * Mengambil ID jadwal pickup yang sesuai dengan konfigurasi
     * sistem internal. Apabila jadwal belum tersedia, sistem
     * otomatis membuat jadwal pickup baru pada akun Mengantar.
     *
     * ### Header Request
     *
     * ```http
     * Authorization: Bearer {token}
     * Accept: application/json
     * ```
     *
     * ### Parameter Request
     *
     * Endpoint ini tidak membutuhkan parameter request.
     * Seluruh parameter ditentukan secara otomatis oleh backend.
     *
     * ### Parameter Otomatis
     *
     * ```text
     * address_id : ID alamat pengirim pertama dari response Mengantar
     * date       : Hari ini + 2 hari
     * time       : 19:00 WIB
     * ```
     *
     * **Sumber alamat:**
     *
     * Diambil langsung dari daftar alamat pengirim pada akun Mengantar.
     * Sistem menggunakan alamat pertama yang dikembalikan API.
     *
     * ### Contoh Request
     *
     * ```http
     * POST /api/mengantar/jadwal-pickup-otomatis
     * ```
     *
     * ### Contoh Response
     *
     * **200 — Berhasil mendapatkan ID jadwal pickup**
     *
     * ```json
     * {
     *     "success": true,
     *     "data": {
     *         "time_id": "6b1a2c01a69f31e0dd26114f"
     *     }
     * }
     * ```
     *
     * ### Keterangan Response
     *
     * ```text
     * success : boolean
     * data    : object
     * time_id : string
     * ```
     *
     * **Keterangan:**
     *
     * - `success` : Status keberhasilan request.
     * - `time_id` : ID jadwal pickup Mengantar, baik jadwal
     *   yang sudah tersedia maupun jadwal yang baru dibuat.
     *
     * ### Penggunaan
     *
     * Gunakan time_id sebagai parameter pickup.time_id
     * ketika membuat pesanan pengiriman melalui endpoint:
     *
     * ```http
     * POST /api/mengantar/buat-pesanan
     * ```
     *
     * ### Keterangan Error
     *
     * **401 — Unauthorized**
     *
     * Token autentikasi tidak tersedia atau tidak valid.
     *
     * **403 — Forbidden**
     *
     * Pengguna tidak memiliki izin akses endpoint.
     *
     * **500 — Internal Server Error**
     *
     * Terjadi kesalahan ketika mengambil atau membuat
     * jadwal pickup.
     *
     * Contoh penyebab:
     *
     * - Belum ada alamat pengirim pada akun Mengantar.
     * - Gagal mengambil alamat pengirim.
     * - Alamat pickup tidak dapat dipastikan.
     * - Gagal mengambil daftar jadwal pickup.
     * - Belum ada jadwal pickup pada akun Mengantar.
     *
     * ### Catatan
     *
     * - Endpoint menggunakan method POST.
     * - Tidak membutuhkan query parameter maupun request body.
     * - API Key Mengantar ditangani oleh backend.
     * - Menggunakan alamat pertama yang dikembalikan API Mengantar.
     * - Default tanggal pickup adalah H+2.
     * - Default jam pickup adalah 19:00 WIB.
     * - Jika jadwal belum tersedia, sistem membuatnya melalui API Mengantar.
     * - Saat ini hanya mendukung kondisi satu alamat pengirim
     *   terdaftar pada akun Mengantar.
     * - Tidak langsung membuat pesanan pengiriman.
     * - Tidak langsung meminta penjemputan kepada ekspedisi.
     * - Belum memvalidasi ketentuan jadwal setiap ekspedisi.
     * - Contoh ID response merupakan ilustrasi.
     */
    public function ambilAtauBuatJadwalPickup()
    {
        $timeId = $this->mengantar->ambilAtauBuatWaktuPenjemputan();

        return response()->json([
            'success' => true,
            'data' => [
                'time_id' => $timeId,
            ],
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }
}
