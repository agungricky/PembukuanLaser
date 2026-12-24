<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\dashboardController;
use App\Http\Controllers\Api\FileGatorController;
use App\Http\Controllers\Api\KategoriController;
use App\Http\Controllers\Api\pesananController;
use App\Http\Controllers\Api\ProdukController;
use App\Http\Controllers\Api\RingkasanController;
use App\Http\Controllers\Api\WilayahController as ApiWilayahController;
use App\Http\Controllers\Api\ChatKlarifikasiMediaController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ChatKlarifikasiPackingController;
use App\Http\Controllers\Api\MengantarController;
use App\Http\Controllers\Api\MengantarWebhookController;
use App\Http\Controllers\Api\PushNotificationController;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::post('/login', [AuthController::class, 'login'])->name('api.login');
Route::get('/file', [FileGatorController::class, 'show'])
    ->withoutMiddleware('auth:sanctum')
    ->middleware('signed')
    ->name('file');

// ===================== WEBHOOK MENGANTAR ===================== //
Route::prefix('webhooks')->name('webhooks.')->group(function () {
    Route::post('/mengantar', [MengantarWebhookController::class, 'handle'])
        ->middleware('throttle:60,1')
        ->name('mengantar');
});

Route::post('/notifications/send', [PushNotificationController::class, 'send'])
    ->middleware([
        'auth:sanctum',
        'role:all'
    ])
    ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class);

Route::middleware(['auth:sanctum'])->name('api.')->group(function () {
    // Auth
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('chat-klarifikasi-packing')
        ->name('chat-klarifikasi-packing.')
        ->group(function () {
            // Daftar percakapan
            Route::get('/', [ChatKlarifikasiPackingController::class, 'index'])->name('index');

            // Membuat percakapan baru
            Route::post('/', [ChatKlarifikasiPackingController::class, 'store'])->name('store');

            // Cari chat berdasarkan nomor pesanan META
            Route::get('/pesanan/{noPesanan}', [ChatKlarifikasiPackingController::class, 'findByOrder'])->name('find-by-order');

            // Detail percakapan dan pesan
            Route::get('/{chatId}', [ChatKlarifikasiPackingController::class, 'show'])
                ->whereNumber('chatId')->name('show');

            // Mengirim pesan
            Route::post('/{chatId}/pesan', [ChatKlarifikasiPackingController::class, 'send'])
                ->whereNumber('chatId')->name('send');

            // Menandai pesan sudah dibaca
            Route::post('/{chatId}/dibaca', [ChatKlarifikasiPackingController::class, 'markRead'])
                ->whereNumber('chatId')->name('mark-read');

            // Menyelesaikan klarifikasi
            Route::post('/{chatId}/selesai', [ChatKlarifikasiPackingController::class, 'finish'])
                ->whereNumber('chatId')->name('finish');

            // Daftar pengguna yang dapat di-mention
            Route::get('/{chatId}/mentionable-users', [ChatKlarifikasiPackingController::class, 'mentionableUsers'])
                ->whereNumber('chatId')->name('mentionable-users');

            // Media percakapan
            Route::get('/media/{pesanId}', [ChatKlarifikasiMediaController::class, 'show'])
                ->whereNumber('pesanId')->name('media');

            Route::post('/{chatId}/typing', [ChatKlarifikasiPackingController::class, 'typing'])
                ->whereNumber('chatId')
                ->middleware('throttle:60,1')
                ->name('typing');
        });

    Route::middleware(['role:cs'])->group(function () {
        // Dashboard
        Route::get('/dashboard/cs', [dashboardController::class, 'dashboardCs'])->name('dashboard.cs');

        // Kategori
        Route::get('/kategoris', [KategoriController::class, 'index'])->name('kategori.index');

        // Produk
        Route::get('/produk/{kategori}', [ProdukController::class, 'index'])->name('produk.index');

        // Ringkasan
        Route::get('/ringkasan/cs', [RingkasanController::class, 'cs'])->name('ringkasan.cs');

        // Pesanan
        Route::prefix('pesanan')->controller(pesananController::class)->name('pesanan.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/detail/{no_pesanan}', 'detail')->name('detail');
            Route::get('/create', 'create')->name('create');
            Route::post('/store', 'store')->name('store');
            Route::get('/edit/{no_pesanan}', 'edit')->name('edit');
            Route::patch('/update', 'update')->name('pengajuan.update');
            Route::delete('/delete/{no_pesanan}', 'delete')->name('delete');
            Route::post('/komplain', 'komplain')->name('komplain');
            Route::get('/komplain/{no_pesanan}', 'viewKomplain')->name('komplainView');

            Route::post('/google-sheets/store', 'googleSheet');
        });

        // Wilayah
        // Route::prefix('wilayah')->controller(ApiWilayahController::class)->group(function () {
        //     Route::get('/provinsi', 'provinsi');
        //     Route::get('/kabupaten/{provinsiId}', 'kabupatenKota');
        //     Route::get('/kecamatan/{kabupatenId}', 'kecamatan');
        //     Route::get('/desa/{kecamatanId}', 'desa');
        //     Route::get('/alamat/{desaId}', 'alamatLengkap');
        // });

        // Storage / Drive
        Route::prefix('filegator')->name('filegator.')
            ->controller(FileGatorController::class)->group(function () {
                Route::post('/folders', 'createFolder');
                Route::post('/upload', 'upload');
                Route::delete('/delete', 'delete');
            });
    });

    Route::middleware(['role:packing'])->group(function () {
        Route::prefix('packing')->name('packing.')->group(function () {
            Route::get('/dashboard', [dashboardController::class, 'dashboardPacking'])->name('dashboard');

            Route::controller(pesananController::class)->group(function () {
                Route::get('/antrian', 'antrian')->name('antrian');
                Route::get('/antrian/ready', 'ready')->name('antrianReady');
                Route::get('/detail/{no_pesanan}', 'showDetail')->name('detail');
                Route::post('/foto_meta', 'uploadFoto')->name('uploadfoto');
                Route::get('/scan/{no_resi}', 'scanPesanan')->name('scan');
                Route::patch('/scan/update/{no_pesanan}', 'scanUpdate')->name('scanUpdate');
                Route::get('/riwayat', 'riwayat')->name('riwayat');
            });
        });
    });

    Route::group([
        'middleware' => ['role:cs,packing,pegawai'],
        'docs_key' => 'mengantar',
        'docs_title' => 'API Mengantar',
        'prefix' => 'mengantar',
        'as' => 'mengantar.',
    ], function () {
        Route::controller(MengantarController::class)->group(function () {
            Route::get('/ekspedisi', 'ekspedisi')->name('ekspedisi');
            Route::get('/cari-alamat', 'cariAlamat')->name('cariAlamat');
            Route::get('/alamat-pengirim', 'alamatPengirim')->name('alamatPengirim');
            Route::get('/jadwal-pickup', 'jadwalPickup')->name('jadwalPickup');
            Route::get('/tanggal-pickup', 'tanggalPickup')->name('tanggalPickup');
            Route::post('/buat-pesanan', 'buatPesanan')->name('buatPesanan');
            Route::get('/daftar-pesanan', 'daftarPesanan')->name('daftarPesanan');
            Route::post('/cetak-label', 'cetakLabel')->name('cetakLabel');
            Route::get('/cetak-label/{labelGenerationId}', 'statusCetakLabel')->name('statusCetakLabel');
            Route::post('/alamat-pengirim', 'tambahAlamatPengirim')->name('tambahAlamatPengirim');
            Route::put('/alamat-pengirim/{id}', 'editAlamatPengirim')->name('editAlamatPengirim');
            Route::delete('/alamat-pengirim/{id}', 'hapusAlamatPengirim')->name('hapusAlamatPengirim');
            Route::post('/jadwal-pickup', 'tambahJadwalPickup')->name('tambahJadwalPickup');
            Route::post('/jadwal-pickup-otomatis', 'ambilAtauBuatJadwalPickup')->name('ambilAtauBuatJadwalPickup');
        });
    });
});
