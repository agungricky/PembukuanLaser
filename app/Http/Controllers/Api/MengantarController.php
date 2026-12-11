<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Mengantar\MengantarService;
use Illuminate\Http\Request;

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

        $response = $this->mengantar->searchAddress([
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
     * | origin_id | ID wilayah asal pengiriman berdasarkan konfigurasi sistem. |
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
     * - `origin_id` ditentukan secara otomatis oleh backend.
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

        $response = $this->mengantar->checkShippingFee([
            'origin_id' => config('services.mengantar.origin_id'),
            'destination_id' => $request->destination_id,
            'courier' => 'all',
            'weight' => $request->input('weight', 1),
        ]);

        return response()->json($response->json(), $response->status());
    }
}
