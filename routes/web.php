<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\EditorMetaController;
use App\Http\Controllers\GudangController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IklanController;
use App\Http\Controllers\kategoriController;
use App\Http\Controllers\MetaController;
use App\Http\Controllers\MetaMengantarController;
use App\Http\Controllers\PackingPesananController;
use App\Http\Controllers\PembeliController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\PesananAffiliateController;
use App\Http\Controllers\PesananBatalController;
use App\Http\Controllers\PesananCekController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PesananDetailController;
use App\Http\Controllers\PesananDiterimaController;
use App\Http\Controllers\PesananKirimController;
use App\Http\Controllers\PesananProsesController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\ProduksiController;
use App\Http\Controllers\ResiImportController;
use App\Http\Controllers\SkuController;
use App\Http\Controllers\TokoController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Advertiser\DashboardController as AdvertiserDashboardController;
use App\Http\Controllers\Advertiser\LeadController as AdvertiserLeadController;
use App\Http\Controllers\Advertiser\DanaIklanController as AdvertiserDanaIklanController;
use App\Http\Controllers\Advertiser\PerformaCSController as AdvertiserPerformaCSController;
use App\Http\Controllers\Advertiser\PerformaProdukController as AdvertiserPerformaProdukController;
use App\Http\Controllers\Advertiser\RingkasanController as AdvertiserRingkasanController;
use App\Http\Controllers\Advertiser\PesananController as AdvertiserPesananController;
use App\Http\Controllers\Api\ChatKlarifikasiPackingController;
use App\Http\Controllers\Meta\ChatKlarifikasiController;
use App\Http\Controllers\Api\ChatKlarifikasiMediaController;
use App\Http\Controllers\Api\MengantarWebhookController;
use App\Services\Api\DeveloperTrialToken as ApiDeveloperTrialToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use App\Support\ApiDocsOverview;

Route::middleware(['web', 'auth', 'auth.middleware'])->group(function () {

    // Endpoint autentikasi private channel Reverb untuk halaman web bersession.
    Route::post('/broadcasting/auth', function (Request $request) {
        return Broadcast::auth($request);
    })->name('broadcasting.auth');

    Route::get('/user/{role}', [UserController::class, 'datauser'])->name('user.data');

    // ===================== ADMIN PENJUALAN ===================== //
    Route::middleware(['role:pegawai'])->group(function () {
        Route::get('/me', [UserController::class, 'me'])->name('users.me');

        Route::post('/produk/export', [ProdukController::class, 'export'])->name('produk.export');
        Route::post('/produk/import', [ProdukController::class, 'import'])->name('produk.import');
        Route::post('/produk/import/confirm', [ProdukController::class, 'confirmImport'])->name('produk.import.confirm');

        Route::resource('/kategori', kategoriController::class);
    });

    // ===================== MANAGER ===================== //
    Route::middleware(['role:manager'])->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    // ===================== EDITOR ===================== //
    Route::prefix('editor')->name('editor.')->middleware('auth')->group(function () {
        Route::get('/', [EditorController::class, 'index'])->name('index');
        Route::get('/part', [EditorController::class, 'partIndex'])->name('part.index');
        Route::get('/part/{part}', [EditorController::class, 'partShow'])->name('part.show');
        Route::get('/part/{part}/download', [EditorController::class, 'downloadPlat'])->name('part.download');
        Route::get('/part/{part}/qr-pdf', [EditorController::class, 'downloadQrPart'])->name('part.qr.pdf');
        Route::get('/import', [EditorController::class, 'importPage'])->name('import.page');
        Route::post('/import', [EditorController::class, 'importEditor'])->name('import');
        Route::get('/riwayat', [EditorController::class, 'riwayatIndex'])->name('riwayat.index');
    });

    // Chat klarifikasi untuk editor Meta. Menggunakan controller chat yang sama,
    // tetapi melalui session web agar dapat dipakai dari halaman editor.
    Route::middleware(['role:pegawai,editor'])
        ->prefix('meta/editor/chat-klarifikasi-packing')
        ->controller(ChatKlarifikasiPackingController::class)
        ->name('meta.editor.chat.')
        ->group(function () {
            Route::get('/pesanan/{noPesanan}', 'findByOrder')->name('find-by-order');
            Route::post('/', 'store')->name('store');
            Route::get('/{chatId}', 'show')->whereNumber('chatId')->name('show');
            Route::post('/{chatId}/pesan', 'send')->whereNumber('chatId')->name('send');
            Route::post('/{chatId}/dibaca', 'markRead')->whereNumber('chatId')->name('mark-read');
            Route::get('/{chatId}/mentionable-users', 'mentionableUsers')->whereNumber('chatId')->name('mentionable-users');
    });

    // ===================== PACKING ===================== //
    Route::middleware(['role:packing'])->group(function () {
        Route::get('/packing/pesanan', [PackingPesananController::class, 'index'])->name('packing.pesanan');
        Route::post('/packing/scan', [PackingPesananController::class, 'scan'])->name('packing.scan');
        Route::get('/packing/stats', [PackingPesananController::class, 'stats'])->name('packing.stats');
        Route::get('/packing/cetak-resi', [PackingPesananController::class, 'cetakIndex'])->name('packing.cetak.index');
        Route::post('/packing/cari-request', [PackingPesananController::class, 'cariRequest'])->name('packing.cariRequest');
        Route::post('/packing/cetak-resi', [PackingPesananController::class, 'cetakResi'])->name('packing.cetakResi');
    });

    // ===================== Admin & Manager ===================== //
    Route::middleware(['role:manager,pegawai'])->group(function () {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Pesanan
        Route::prefix('pesanan')
            ->controller(PesananController::class)
            ->group(function () {

                // halaman import baru
                Route::get('import', 'importPage')->name('pesanan.import');

                // proses import
                Route::post('preview-upload', 'uploadPreviewExcel')->name('pesanan.preview');
                Route::get('preview-data', 'getPreviewData')->name('pesanan.getPreview');
                Route::post('simpan-import', 'simpanImport')->name('pesanan.simpanImport');

                // ajax toko berdasarkan marketplace
                Route::get('get-toko/{market}', 'getTokoByMarketplace')->name('pesanan.getToko');
                Route::get('pesanan-detail/{id}', 'pesananDetail')->name('pesanan.detail');
            });

        Route::prefix('resi')->controller(ResiImportController::class)
            ->group(function () {
                Route::get('/import', 'index')->name('resi.import');
                Route::post('/preview', 'preview')->name('resi.preview');
                Route::post('/simpan', 'store')->name('resi.store');
            });

        // Rincian
        Route::controller(PesananDetailController::class)
            ->group(function () {
                // Detail Rincian
                Route::get('pesanan/{no_pesanan}', 'show')->name('pesanan.show');
                Route::put('pesanan/{no_pesanan}', 'update')->name('pesanan.update');
            });

        Route::resource('pesanan', PesananController::class)
            ->except([
                'show',
            ]);

        // Perlu Dikirim
        Route::view('/perlu-dikirim', 'pesanan.perlu_dikirim')->name('pesanan.perludikirim');
        Route::get('/perlu-dikirim/json', [PesananProsesController::class, 'perludikirim'])->name('pesanan.perludikirim.json');

        // Pesanan Proses
        Route::get('/proses', [PesananProsesController::class, 'index'])->name('pesanan.proses');
        Route::post('/pesanan/ubah-status', [PesananProsesController::class, 'ubahStatus'])->name('pesanan.ubahStatus');

        // Pesanan KIRIM
        Route::get('/kirim', [PesananKirimController::class, 'index'])->name('pesanan.kirim');
        Route::post('/kirim/ubah-status', [PesananKirimController::class, 'ubahStatus'])->name('kirim.ubahStatus');
        Route::get('/kirim/import', [PesananKirimController::class, 'importPage'])->name('kirim.importPage');
        Route::post('/kirim/preview-pencairan', [PesananKirimController::class, 'previewPencairan'])->name('kirim.previewPencairan');
        Route::get('/kirim/preview-data', [PesananKirimController::class, 'getPreviewPencairan'])->name('kirim.getPreviewPencairan');
        Route::post('/kirim/simpan-pencairan', [PesananKirimController::class, 'simpanPencairan'])->name('kirim.simpanPencairan');

        // Pesanan Diterima
        Route::get('/terima', [PesananDiterimaController::class, 'index'])->name('pesanan.terima');

        // Pesanan Batal
        Route::get('/return', [PesananBatalController::class, 'index'])->name('pesanan.return');

        // Pesanan Afiliate
        Route::get('/affiliate', [PesananAffiliateController::class, 'index'])->name('pesanan.affiliate');

        // Pesanan Cek
        Route::prefix('cek')
            ->controller(PesananCekController::class)
            ->group(function () {
                Route::get('/', 'index')->name('pesanan.cek');
                Route::post('/{no_pesanan}/aktifkan', 'aktifkan')->name('pesanan.cek.aktifkan');
                Route::post('/{no_pesanan}/selesai', 'selesai')->name('pesanan.cek.selesai');
            });

        // Toko
        Route::resource('toko', TokoController::class)->only(['index', 'store', 'update', 'destroy', 'show']);

        // SKU
        Route::resource('sku', SkuController::class)->only(['index', 'store', 'edit', 'update', 'destroy', 'show']);
        Route::post('/sku-view', [SkuController::class, 'viewstore'])->name('sku.viewstore');

        // Iklan
        Route::resource('iklan', IklanController::class)->only(['index', 'store', 'update', 'destroy', 'show']);
        Route::get('/ajax/marketplace', [IklanController::class, 'getMarketplace'])->name('ajax.marketplace');
        Route::get('/ajax/toko-by-marketplace', [IklanController::class, 'getTokoByMarketplace'])->name('ajax.toko.marketplace');

        // Penjualan
        Route::get('/penjualan', [PenjualanController::class, 'performance'])->name('penjualan');

        // Pembeli
        Route::get('/pembeli', [PembeliController::class, 'index'])->name('pembeli');
        Route::post('/pembeli/filter', [PembeliController::class, 'storeFilter'])->name('pembeli.filter');
        Route::post('/pembeli/reset', [PembeliController::class, 'resetFilter'])->name('pembeli.reset');

        // Produk
        Route::get('/produk', [ProdukController::class, 'index'])->name('produk');
    });

    // ===================== GUDANG ===================== //
    Route::middleware(['role:gudang'])->group(function () {
        // Dashboard
        Route::get('/gudang', [GudangController::class, 'gudang'])->name('gudang.index');
        Route::get('/gudang/pesanan', [GudangController::class, 'gudanginventory'])->name('pesanan.json');
        Route::get('/semua-pesanan', [GudangController::class, 'allindex'])->name('allpesanan.index');
        Route::get('/semua-pesanan/{filter}', [GudangController::class, 'allpesanan'])->name('allpesanan.json');
        Route::get('/card-detail/{card}', [GudangController::class, 'detailcard'])->name('gudang.detailcard.json');
        Route::get('/kebutuhan/detail-pesanan/{filter}/{sku}', [GudangController::class, 'detailpesanan'])->name('kebutuhan.detailpesanan');

        // Transaksi
        Route::resource('/transaksi', GudangController::class)->parameters([
            'transaksi' => 'page',
        ]);
        Route::get('/show/{filter}', [GudangController::class, 'showdata'])->name('showdata.json');
        Route::post('/transaksi/update-status', [GudangController::class, 'updateStatus'])->name('transaksi.updatestatus');
        Route::post('/cetak-resi/transaksi', [GudangController::class, 'cetakResi'])->name('transaksi.cetak-resi');
        Route::get('/transaksi/preview-resi/{token}', [GudangController::class, 'previewResi'])->name('transaksi.preview-resi');
        Route::post('/update/pesanan-selesai', [GudangController::class, 'updateselesai'])->name('transaksi.update.selesai');
        Route::get('/riwayat-pesanan/diselesaikan', [GudangController::class, 'diselesaikanView'])->name('gudang.diselesaikan');

        // Produk
        Route::get('/semua-produk', [GudangController::class, 'produk'])->name('gudang.produk');
        Route::get('/semua-produk/{sku}', [GudangController::class, 'produkShow'])->name('produkshow.json');
        Route::patch('/update-stok/{sku}', [GudangController::class, 'updatestok'])->name('updatestok.json');
        Route::get('/stok/export', [GudangController::class, 'stokExport'])->name('gudang.stok.export');
        Route::post('/stok/import', [GudangController::class, 'stokImport'])->name('gudang.stok.import');
        Route::post('/stok/import/update', [GudangController::class, 'importUpdate'])->name('gudang.import.update');

        // Sampel
        Route::get('/sampel', [GudangController::class, 'barangsampel'])->name('gudang.sampel');
        Route::post('/sampel/create', [GudangController::class, 'sampelcreate'])->name('gudang.sampel.create');

        // Retur
        Route::get('/retur', [GudangController::class, 'barangretur'])->name('gudang.retur');
        Route::get('/retur/perpesanan/{no_pesanan}', [GudangController::class, 'detailRetur'])->name('gudang.retur.json');
        Route::post('/gudang/retur/create', [GudangController::class, 'returCreate'])->name('gudang.retur.create');

        // Produk Custom
        Route::get('/produk-custom', [GudangController::class, 'produkcustom'])->name('produk-custom.index');
        Route::get('/produk-custom/json', [GudangController::class, 'custom_data'])->name('produk-custom.json');

        // Kategori
        Route::get('/kategori-produk', [GudangController::class, 'kategori'])->name('gudang.kategori');

        // Riwayat Aktifitas
        Route::get('/riwayat-aktivitas/gudang', [GudangController::class, 'riwayataktivitas'])->name('gudang.aktivitas');
        Route::get('/riwayat-aktivitas/data', [GudangController::class, 'riwayatAktivitasData'])->name('gudang.riwayataktivitas.data');
    });

    Route::middleware(['role:produksi'])->group(function () {
        Route::resource('/produksi', ProduksiController::class)->only(['index', 'show']);
        Route::get('/produksi/reguler/json', [ProduksiController::class, 'showreguler'])->name('produksi.pesanan.json');
        Route::post('/produksi/ambil-tugas', [ProduksiController::class, 'ambiltugas'])->name('produksi.ambiltugas');

        Route::get('/stok_menipis', [ProduksiController::class, 'stokmenipis'])->name('produksi.stokmenipis');
        Route::get('/stok_menipis/json', [ProduksiController::class, 'stokdata'])->name('stokmenipis.json');

        Route::get('/tasks/{page}', [ProduksiController::class, 'task'])->name('penugasan.task');
        Route::get('/tasks/{page}/json', [ProduksiController::class, 'taskdata'])->name('penugasan.task.json');
        Route::post('/tasks/{page}/cancel', [ProduksiController::class, 'taskcancel'])->name('penugasan.task.cancel');
        Route::get('/tasks/{page}/export', [ProduksiController::class, 'export'])->name('penugasan.export');
        Route::post('/tasks/{id}/selesai', [ProduksiController::class, 'taskdone'])->name('penugasan.done');
    });

    // ===================== Admin & Manager ===================== //
    Route::middleware(['role:gudang,pegawai'])->group(function () {
        Route::get('/kategori-produk/{id}', [GudangController::class, 'kategorishow'])->name('gudang.kategori.json');
        Route::get('/produk-sku', [ProdukController::class, 'produkshow'])->name('produk.json');
        Route::post('/cetak-resi/pesanan', [PesananController::class, 'cetakResi'])->name('pesanan.cetak-resi');
        Route::get('/pesanan/preview-resi/{token}', [PesananController::class, 'previewResi'])->name('pesanan.preview-resi');
    });

    // ===================== DEVELOPER ===================== //
    Route::middleware(['auth', 'role:developer'])->group(function () {
        Route::get('/docs/panel', function () {
            $groups = ApiDocsOverview::groups();
            $totalEndpoints = $groups->sum('total');
            $totalGroups = $groups->count();
            return response()
                ->view('api.overview', compact('groups', 'totalEndpoints', 'totalGroups'))
                ->header('Cache-Control', 'no-store, private');
        })->name('docs.panel');

        Route::get('/docs/swagger', function (Request $request) {
            $groups = ApiDocsOverview::groups();
            $groupKey = $request->query('group');
            $selectedGroup = null;
            $allowedEndpoints = null;
            if ($groupKey !== null) {
                abort_unless(is_string($groupKey), 404);
                $selectedGroup = $groups->firstWhere('key', $groupKey);
                abort_unless($selectedGroup, 404);
                $allowedEndpoints = $selectedGroup['endpoints'];
            }

            $token = $request->session()->get('developer_trial_token');
            $tokenId = $request->session()->get('developer_trial_token_id');
            $environment = app()->environment('local') ? 'local' : 'production';
            $record = $tokenId ? $request->user()->tokens()->find($tokenId) : null;
            $valid = $token
                && $record
                && $record->name === 'docs-trial-' . $environment
                && (!$record->expires_at || $record->expires_at->isFuture())
                && $request->session()->get('developer_trial_environment') === $environment;
            if (!$valid) {
                $token = ApiDeveloperTrialToken::issue($request);
            }

            return response()
                ->view('api.sweger', [
                    'token' => $token,
                    'environment' => $environment,
                    'selectedGroup' => $selectedGroup,
                    'allowedEndpoints' => $allowedEndpoints,
                ])
                ->header('Cache-Control', 'no-store, private');
        })->name('docs.swagger');

        Route::post('/docs/logout', function (Request $request) {
            $tokenId = $request->session()->get('developer_trial_token_id');
            if ($tokenId) {
                $request->user()
                    ->tokens()
                    ->whereKey($tokenId)
                    ->where('name', 'like', 'docs-trial-%')
                    ->delete();
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login');
        })->name('docs.logout');
    });

    // ===================== RINCIAN PESANAN META ===================== //
    Route::middleware(['role:pegawai,advertiser'])
        ->prefix('meta')
        ->controller(MetaController::class)
        ->name('meta.')
        ->group(function () {
            Route::get('/pesanan/rincian/{no_pesanan}', 'rincianPesanan')->name('pesanan.rincian');
    });

    // ===================== ADMIN META ===================== //
    Route::middleware(['auth', 'role:pegawai'])->controller(MetaController::class)->group(function () {
        Route::prefix('meta')->name('meta.')->group(function () {
            Route::get('/', 'dashboard')->name('dashboard');

            // Halaman Pesanan
            Route::get('/pesanan/{proses}', 'pesananView')->name('pesanan');
            Route::get('/pesanan/{proses}/json', 'pesanan')->name('pesanan.json');
            Route::get('/urgent/json', 'urgent')->name('urgent.json');

            // Halaman Resi
            Route::get('/resi/{proses}', 'kelolaResi')->name('kelolaResi');
            Route::get('/resi/{proses}/json', 'kelolaResiJson')->name('kelolaResi.json');
        });

        Route::prefix('meta/mengantar')->name('meta.mengantar.')->group(function () {
            // Halaman Pesanan
            Route::get('/pesanan/create', 'create')->name('create');
            Route::post('/pesanan', 'store')->name('store');

            // Estimasi Ongkos Kirim
            Route::get('/ongkos-kirim', 'estimasiOngkosKirim')->name('shippingEstimate');

            // Kelola Alamat Pickup
            Route::get('/alamat-pickup/cari', 'searchPickupAddress')->name('pickupAddress.search');
            Route::post('/alamat-pickup', 'storePickupAddress')->name('pickupAddress.store');
            Route::put('/alamat-pickup/{id}', 'updatePickupAddress')->name('pickupAddress.update');
            Route::delete('/alamat-pickup/{id}', 'destroyPickupAddress')->name('pickupAddress.destroy');

            // Preview dan Create Order
            Route::post('/preview-pesanan', 'previewMengantar')->name('preview');
            Route::post('/buat-pesanan', 'buatPesananMengantar')->name('createOrder');
        });


        Route::post('/webhooks/mengantar', [MengantarWebhookController::class, 'handle'])->name('webhooks.mengantar');
    });

    // ===================== EDITOR META ===================== //
    Route::middleware(['auth', 'role:editor'])->prefix('meta/editor')
        ->controller(EditorMetaController::class)->name('meta.editor.')->group(function () {
            // Halaman Editor Awal
            Route::get('/', 'index')->name('ambilPekerjaan');

            // Rincian
            Route::get('/rincian/{idPerproduk}', 'rincian')->whereNumber('idPerproduk')->name('rincian');
            Route::post('/rincian/{idPerproduk}/selesai', 'selesaikanTugas')->whereNumber('idPerproduk')
                ->name('selesaikanTugas');

            // List Pekerjaan
            Route::get('/{kategori}', 'datapesanan')->whereNumber('kategori')->name('json');;
            Route::get('/pekerjaan/{kategori}', 'pekerjaan')->whereNumber('kategori')->name('pekerjaan');
            Route::post('/simpan-pekerjaan', 'simpanPekerjaan')->name('simpanPekerjaan');

            // Sedang diEdit
            Route::get('/sedang-diedit', 'sedangDiedit')->name('sedangDiedit');
            Route::get('/sedang-diedit/json', 'dataSedangDiedit')->name('sedangDiedit.json');

            // Selesai diEdit
            Route::get('/selesai-diedit', 'selesaiDiedit')->name('selesaiDiedit');
            Route::get('/selesai-diedit/json', 'dataSelesaiDiedit')->name('selesaiDiedit.json');
            Route::get('/selesai-diedit/{tanggal}', 'selesaiDieditDetail')->name('selesaiDiedit.detail');
            Route::get('/selesai-diedit/{tanggal}/json', 'dataSelesaiDieditDetail')->name('selesaiDiedit.detail.json');

            // Leader CS
            Route::get('/ringkasan', 'ringkasanLeader')->name('ringkasanLeader');
            Route::get('/ringkasan/json', 'ringkasanLeaderJson')->name('ringkasanLeader.json');
            Route::get('/ringkasan/detail/json', 'ringkasanLeaderDetailJson')->name('ringkasanLeader.detail.json');
            Route::post('/ringkasan/crate', 'createLaporan')->name('ringkasanLeader.create');
    });

    // ===================== ADVERTISER META ===================== //
    Route::middleware(['auth', 'role:advertiser'])
        ->prefix('advertiser')
        ->name('advertiser.')
        ->group(function () {

            // DASHBOARD ADVERTISER
            Route::get('/', [AdvertiserDashboardController::class, 'index'])
                ->name('dashboard');

            // DATA DASHBOARD ADVERTISER
            Route::get('/data', [AdvertiserDashboardController::class, 'data'])
                ->name('dashboard.data');

            Route::prefix('lead')
                ->controller(AdvertiserLeadController::class)
                ->name('lead.')
                ->group(function () {

                    Route::get('/', 'index')->name('index');

                    Route::get('/data', 'data')->name('data');

                    Route::post('/', 'store')->name('store');

                    Route::get('/riwayat', 'riwayat')
                        ->name('riwayat');
                });

            Route::prefix('dana-iklan')
                ->controller(AdvertiserDanaIklanController::class)
                ->name('dana-iklan.')
                ->group(function () {

                    // HALAMAN DANA IKLAN
                    Route::get('/', 'index')
                        ->name('index');

                    // DATA DANA IKLAN
                    Route::get('/data', 'data')
                        ->name('data');

                    // TAMBAH TOP UP
                    Route::post('/', 'store')
                        ->name('store');

                    // UPDATE TOP UP
                    Route::put('/{id}', 'update')
                        ->whereNumber('id')
                        ->name('update');

                    // HAPUS TOP UP
                    Route::delete('/{id}', 'destroy')
                        ->whereNumber('id')
                        ->name('destroy');

                    // LIHAT BUKTI TOP UP
                    Route::get('/{id}/bukti', 'bukti')
                        ->whereNumber('id')
                        ->name('bukti');
                });

            Route::prefix('performa-cs')
                ->controller(AdvertiserPerformaCSController::class)
                ->name('performa-cs.')
                ->group(function () {

                    // HALAMAN PERFORMA CS
                    Route::get('/', 'index')
                        ->name('index');

                    // DATA PERFORMA SELURUH CS
                    Route::get('/data', 'data')
                        ->name('data');

                    // HALAMAN DETAIL PERFORMA CS
                    Route::get('/{id}', 'detail')
                        ->whereNumber('id')
                        ->name('detail');

                    // DATA DETAIL PERFORMA CS
                    Route::get('/{id}/data', 'detailData')
                        ->whereNumber('id')
                        ->name('detail.data');
                });

            Route::prefix('performa-cs')
                ->controller(AdvertiserPerformaCSController::class)
                ->name('performa-cs.')
                ->group(function () {

                    // HALAMAN PERFORMA CS
                    Route::get('/', 'index')
                        ->name('index');


                    // DATA PERFORMA CS
                    Route::get('/data', 'data')
                        ->name('data');
                });

            Route::prefix('performa-cs')
                ->controller(AdvertiserPerformaCSController::class)
                ->name('performa-cs.')
                ->group(function () {

                    // HALAMAN PERFORMA CS
                    Route::get('/', 'index')
                        ->name('index');


                    // DATA PERFORMA CS
                    Route::get('/data', 'data')
                        ->name('data');


                    // HALAMAN DETAIL PERFORMA CS
                    Route::get('/{id}', 'detail')
                        ->whereNumber('id')
                        ->name('detail');


                    // DATA DETAIL PERFORMA CS
                    Route::get('/{id}/data', 'detailData')
                        ->whereNumber('id')
                        ->name('detail.data');
                });

            Route::prefix('performa-produk')
                ->controller(AdvertiserPerformaProdukController::class)
                ->name('performa-produk.')
                ->group(function () {

                    // HALAMAN PERFORMA PRODUK
                    Route::get('/', 'index')
                        ->name('index');

                    // DATA PERFORMA PRODUK
                    Route::get('/data', 'data')
                        ->name('data');
                });

            Route::prefix('ringkasan')
                ->controller(AdvertiserRingkasanController::class)
                ->name('ringkasan.')
                ->group(function () {
                    // HALAMAN RINGKASAN META
                    Route::get('/', 'index')->name('index');

                    // DATA RINGKASAN META
                    Route::get('/data', 'data')->name('data');

                    // PERBANDINGAN BULANAN
                    Route::get('/comparison', 'comparison')->name('comparison');
                });

            // SEMUA PESANAN ADVERTISER
            Route::prefix('pesanan')
                ->controller(AdvertiserPesananController::class)
                ->name('pesanan.')
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/data', 'data')->name('data');
                });
    });

    // ===================== CHAT KLARIFIKASI META ===================== //
    Route::prefix('meta/chat-klarifikasi-packing')
        ->name('meta.chat.')
        ->group(function () {
            // Halaman utama
            Route::get('/', [ChatKlarifikasiController::class, 'index'])->name('index');

            // Media percakapan
            Route::get('/media/{pesanId}', [ChatKlarifikasiMediaController::class, 'show'])
                ->whereNumber('pesanId')->name('media');

            Route::controller(ChatKlarifikasiPackingController::class)->group(function () {
                // Inbox percakapan
                Route::get('/data', 'index')->name('data');

                // Membuat percakapan
                Route::post('/', 'store')->name('store');

                // Cari percakapan berdasarkan nomor pesanan
                Route::get('/pesanan/{noPesanan}', 'findByOrder')->name('find-by-order');

                // Detail percakapan
                Route::get('/{chatId}', 'show')->whereNumber('chatId')->name('show');

                // Mengirim pesan
                Route::post('/{chatId}/pesan', 'send')->whereNumber('chatId')->name('send');

                // Menandai pesan dibaca
                Route::post('/{chatId}/dibaca', 'markRead')->whereNumber('chatId')->name('mark-read');

                // Menyelesaikan percakapan
                Route::post('/{chatId}/selesai', 'finish')->whereNumber('chatId')->name('finish');

                // Autocomplete mention
                Route::get('/{chatId}/mentionable-users', 'mentionableUsers')
                    ->whereNumber('chatId')->name('mentionable-users');

                Route::post('/{chatId}/typing', [ChatKlarifikasiPackingController::class, 'typing'])
                    ->whereNumber('chatId')
                    ->middleware('throttle:60,1')
                    ->name('typing');
            });
    });
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/', [HomeController::class, 'index']);
Route::get('/emblem', [HomeController::class, 'emblem']);
Route::get('/punyalcknihbossenggoldong', [HomeController::class, 'gancinama']);
Route::get('/sound', function () {
    return view('sound');
});

Route::get('/cek-template-editor', function () {
    $path = storage_path('app/templates/editor_plat.xlsx');

    return [
        'path' => $path,
        'exists' => file_exists($path),
        'readable' => is_readable($path),
        'size' => file_exists($path) ? filesize($path) : null,
    ];
});

Route::redirect('/', '/login');

Route::get('/push-notification/test', function () {
    // Batasi akses hanya pada environment lokal
    abort_unless(app()->isLocal(), 404);
    return view('firebase.tesNotifFirebase');
});

// Jadwal Upload TikTok IZA
Route::get('/jadwal-iza', function () {
    return view('jadwaliza');
})->name('jadwal-iza');

Route::get('/jadwal-elsa', function () {
    return view('jadwalelsa');
})->name('jadwal-elsa');

Route::get('/jadwal-piket-lck', function () {
    return view('piket');
})->name('jadwal-piket-lck');
