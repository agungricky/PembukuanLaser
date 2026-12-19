@extends('meta.layout.index')
@section('content')
    @php
        $canShowChat =
            filled($data->pesanan->noPesanan ?? null) &&
            ($data->pesanan->platform ?? '') === 'meta' &&
            app(\App\Services\Meta\ChatAccessService::class)->canUseChat(auth()->user());
    @endphp
    <div class="detail-pesanan">
        <div class="detail-heading">
            <div class="detail-heading-left">
                <a href="{{ $isAdvertiser ? route('advertiser.pesanan.index') : route('meta.pesanan', 'all') }}"
                    class="detail-btn detail-btn-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Kembali
                </a>
                <h4 class="detail-title">Rincian Pesanan</h4>
                <div class="detail-actions">
                    {{-- CHAT KLARIFIKASI --}}
                    <button type="button" class="detail-btn detail-btn-secondary" id="editorChatToggle">
                        <i class="bi bi-chat-dots"></i>
                        Chat
                    </button>

                    {{-- KHUSUS ADMIN LOGISTIK --}}
                    @unless ($isAdvertiser)
                        <button type="button" class="detail-btn detail-btn-primary">
                            <i class="bi bi-pencil-square"></i>
                            Edit Pesanan
                        </button>
                        <button type="button" class="detail-btn detail-btn-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            Masukkan Cek
                        </button>
                        <button type="button" class="detail-btn detail-btn-secondary">
                            <i class="bi bi-printer"></i>
                            Cetak Resi
                        </button>
                    @endunless
                </div>
            </div>
            <span class="detail-status status-proses">PROSES</span>
        </div>

        <div class="detail-main-grid">
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="bi bi-card-list"></i>
                    <span>Informasi Pesanan</span>
                </div>
                <div class="detail-card-body">
                    @php
                        $pesanan = $data->pesanan;
                        $pembeli = $data->informasiPembeli;
                        $pembayaran = $data->pembayaran[0] ?? null;
                        $informasiProduk = $data->informasiProduk ?? [];
                        $refoto = collect($informasiProduk)
                            ->flatMap(fn($produk) => $produk->reqfoto ?? [])
                            ->filter(fn($item) => filled($item->foto ?? null))
                            ->values();
                        $rupiah = fn($nominal) => 'Rp' . number_format($nominal ?? 0, 0, ',', '.');
                    @endphp

                    <div class="detail-info-grid">
                        {{-- INFORMASI KIRI --}}
                        <div>
                            {{-- NOMOR PESANAN --}}
                            <div class="detail-info-row">
                                <span class="detail-label">No. Pesanan</span>
                                <div class="detail-value">
                                    <strong>{{ $pesanan->noPesanan ?? '-' }}</strong>
                                    <button type="button" class="detail-copy ms-1"
                                        data-copy="{{ $pesanan->noPesanan ?? '' }}" title="Salin nomor pesanan"
                                        data-tooltip="Copy Text" aria-label="Salin nomor pesanan">
                                        <i class="bi bi-clipboard"></i>
                                    </button>
                                </div>
                            </div>

                            {{-- PLATFORM --}}
                            <div class="detail-info-row">
                                <span class="detail-label">Platform</span>
                                <div class="detail-value">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="10"
                                        viewBox="0 0 60 40" fill="none">
                                        <path d="M30 20
                                                    C22 7 19 4 14 4
                                                    C6 4 2 17 3 28
                                                    C4 39 13 40 20 28
                                                    L35 7
                                                    C44 -3 55 8 57 23
                                                    C59 36 51 42 43 30
                                                    L23 5" stroke="#0866ff" stroke-width="6" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                    <strong>
                                        {{ ($pesanan->platform ?? '') === 'meta' ? 'Meta Ads' : Str::title($pesanan->platform ?? '-') }}
                                    </strong>
                                </div>
                            </div>

                            {{-- NAMA CS --}}
                            <div class="detail-info-row">
                                <span class="detail-label">Nama CS</span>
                                <div class="detail-value">
                                    <i class="bi bi-headset"></i>
                                    <strong>
                                        {{ Str::title($pesanan->namaCS ?? '-') }}
                                    </strong>
                                </div>
                            </div>

                            @unless ($isAdvertiser)
                                {{-- NAMA PEMBELI --}}
                                <div class="detail-info-row">
                                    <span class="detail-label">Pembeli</span>
                                    <div class="detail-value">
                                        {{ Str::title($pembeli->namaPembeli ?? '-') }}
                                    </div>
                                </div>

                                {{-- NOMOR HP --}}
                                <div class="detail-info-row">
                                    <span class="detail-label">No. HP</span>
                                    <div class="detail-value">
                                        <strong>{{ $pembeli->phone ?? '-' }}</strong>
                                        <button type="button" class="detail-copy ms-1" data-copy="{{ $pembeli->phone ?? '' }}"
                                            data-tooltip="Copy Text" aria-label="Salin nomor HP">
                                            <i class="bi bi-clipboard"></i>
                                        </button>
                                    </div>
                                </div>
                            @endunless

                            {{-- TANGGAL ORDER --}}
                            <div class="detail-info-row">
                                <span class="detail-label">Tanggal Order</span>
                                <div class="detail-value">
                                    {{ !empty($pesanan->tanggalInput)
                                        ? \Carbon\Carbon::parse($pesanan->tanggalInput)->timezone(config('app.timezone'))->format('d/m/Y H:i')
                                        : '-' }}
                                </div>
                            </div>

                            {{-- HEADER PEMBAYARAN --}}
                            <div class="detail-info-row">
                                <span class="detail-label">Pembayaran</span>
                                <div class="detail-value d-flex align-items-center gap-2">
                                    {{-- METODE PEMBAYARAN --}}
                                    <button type="button"
                                        class="bg-transparent border-0 p-0 d-inline-flex align-items-center gap-2 text-reset"
                                        data-bs-toggle="collapse" data-bs-target="#paymentCollapse" aria-expanded="false"
                                        aria-controls="paymentCollapse">
                                        <strong>{{ Str::upper($pembayaran->jenis_transaksi ?? '-') }}</strong>
                                        <i class="bi bi-caret-down-fill small text-secondary"></i>
                                    </button>

                                    {{-- BUKTI BAYAR --}}
                                    @if (!$isAdvertiser && !empty($pembayaran->bukti_bayar))
                                        <span class="vr text-secondary"></span>
                                        <button type="button" class="border-0 bg-transparent p-0 text-primary fw-medium"
                                            style="font-size: 12px;" data-src="{{ $pembayaran->bukti_bayar }}"
                                            onclick="openPhotoPreview(this.dataset.src)">
                                            <i class="bi bi-image me-1"></i>
                                            Bukti Bayar
                                        </button>
                                    @endif
                                </div>
                            </div>

                            {{-- RINCIAN PEMBAYARAN --}}
                            <div class="collapse" id="paymentCollapse">
                                <div class="border rounded-2 p-3 my-2">
                                    {{-- HEADER --}}
                                    <div class="d-flex align-items-center gap-2 mb-3 text-secondary">
                                        <i class="bi bi-receipt"></i>
                                        <span class="small fw-semibold">RINCIAN PEMBAYARAN</span>
                                    </div>

                                    {{-- TABEL PEMBAYARAN --}}
                                    <table class="table table-sm table-borderless align-middle small mb-0">
                                        <tbody>
                                            <tr>
                                                <td class="text-secondary ps-0">Metode Pembayaran</td>
                                                <td class="text-end pe-0 fw-semibold">
                                                    {{ Str::upper($pembayaran->jenis_transaksi ?? '-') }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="text-secondary ps-0">COD</td>
                                                <td class="text-end pe-0">
                                                    {{ $rupiah($pembayaran->cod ?? 0) }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="text-secondary ps-0">NON COD</td>
                                                <td class="text-end pe-0">
                                                    {{ $rupiah($pembayaran->non_cod ?? 0) }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="text-secondary ps-0">DP</td>
                                                <td class="text-end pe-0">
                                                    {{ $rupiah($pembayaran->dp ?? 0) }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="text-secondary ps-0">POR</td>
                                                <td class="text-end pe-0">
                                                    {{ $rupiah($pembayaran->por ?? 0) }}
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tfoot class="border-top">
                                            <tr>
                                                <td class="fw-semibold pt-3 ps-0">Total Harga Pesanan</td>
                                                <td class="text-end text-primary fw-bold pt-3 pe-0">
                                                    {{ $rupiah($pesanan->totalHarga ?? 0) }}
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            @unless ($isAdvertiser)
                                {{-- HEADER ALAMAT PENGIRIMAN --}}
                                <div class="detail-info-row">
                                    <span class="detail-label">Alamat Pengiriman</span>
                                    <div class="detail-value">
                                        <button type="button"
                                            class="bg-transparent border-0 p-0 d-inline-flex align-items-center gap-2 text-reset"
                                            data-bs-toggle="collapse" data-bs-target="#addressCollapse" aria-expanded="false"
                                            aria-controls="addressCollapse">
                                            <strong>Lihat Alamat</strong>
                                            <i class="bi bi-caret-down-fill small text-secondary"></i>
                                        </button>
                                    </div>
                                </div>

                                {{-- RINCIAN ALAMAT --}}
                                <div class="collapse" id="addressCollapse">
                                    <div class="border rounded-2 p-3 my-2">
                                        @php
                                            $alamatLengkap = implode(', ', [
                                                $alamat->provinsi,
                                                $alamat->kabupatenKota,
                                                $alamat->kecamatan,
                                                $alamat->desa,
                                                $alamat->alamatLengkap,
                                                $alamat->kodePos,
                                            ]);
                                        @endphp
                                        {{-- HEADER --}}
                                        <div class="d-flex align-items-center gap-2 mb-3 text-secondary">
                                            <i class="bi bi-geo-alt"></i>
                                            <span class="small fw-semibold">RINCIAN ALAMAT</span>
                                            <button type="button" class="detail-copy ms-auto"
                                                data-copy="{{ $alamatLengkap ?? '' }}" data-tooltip="Copy Text"
                                                aria-label="Salin alamat">
                                                <i class="bi bi-clipboard"></i>
                                            </button>
                                        </div>

                                        {{-- TABEL ALAMAT --}}
                                        <table class="table table-sm table-borderless align-middle small mb-0">
                                            <tbody>
                                                <tr>
                                                    <td class="text-secondary ps-0">Nama Penerima</td>
                                                    <td class="text-end pe-0 fw-semibold">
                                                        {{ Str::title($pembeli->namaPembeli ?? '-') }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="text-secondary ps-0">Provinsi</td>
                                                    <td class="text-end pe-0">
                                                        {{ $alamat->provinsi ?? '-' }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="text-secondary ps-0">Kabupaten / Kota</td>
                                                    <td class="text-end pe-0">
                                                        {{ $alamat->kabupatenKota ?? '-' }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="text-secondary ps-0">Kecamatan</td>
                                                    <td class="text-end pe-0">
                                                        {{ $alamat->kecamatan ?? '-' }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="text-secondary ps-0">Desa / Kelurahan</td>
                                                    <td class="text-end pe-0">
                                                        {{ $alamat->desa ?? '-' }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="text-secondary ps-0">Kode Pos</td>
                                                    <td class="text-end pe-0">
                                                        {{ $alamat->kodePos ?? '-' }}
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>

                                        {{-- ALAMAT LENGKAP --}}
                                        <div class="border-top mt-2 pt-3">
                                            <div class="small text-secondary mb-2">Alamat Lengkap</div>
                                            <div class="small lh-lg text-break">
                                                {{ $alamatLengkap ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endunless
                        </div>

                        {{-- INFORMASI KANAN --}}
                        <div>
                            {{-- NOMOR RESI --}}
                            <div class="detail-info-row">
                                <span class="detail-label">No. Resi</span>
                                <div class="detail-value">
                                    <strong>{{ $pesanan->noResi ?? '-' }}</strong>
                                    @if (!empty($pesanan->noResi))
                                        <button type="button" class="detail-copy ms-1"
                                            data-copy="{{ $pesanan->noResi }}" data-tooltip="Copy Text"
                                            aria-label="Salin nomor resi">
                                            <i class="bi bi-clipboard"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            {{-- KURIR --}}
                            <div class="detail-info-row">
                                <span class="detail-label">Kurir</span>
                                <div class="detail-value">
                                    <span class="detail-courier">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M7 5h10v12H7" />
                                            <path d="M17 9h3l3 4v4h-6" />
                                            <circle cx="10" cy="17" r="2" />
                                            <circle cx="20" cy="17" r="2" />
                                            <path d="M2 7h3M1 10h4M3 13h2" />
                                        </svg>
                                        {{ $pesanan->ekspedisi ?? '-' }}
                                    </span>
                                </div>
                            </div>

                            {{-- BATAS KIRIM --}}
                            <div class="detail-info-row">
                                <span class="detail-label">Batas Kirim</span>
                                <div class="detail-value">
                                    <strong>
                                        {{ !empty($pesanan->batasKirim) ? \Carbon\Carbon::parse($pesanan->batasKirim)->format('d/m/Y H:i') : '-' }}
                                    </strong>
                                </div>
                            </div>

                            {{-- DEADLINE PESANAN --}}
                            <div class="detail-info-row">
                                <span class="detail-label">Deadline Pesanan</span>
                                <div class="detail-value">
                                    @if (!empty($pesanan->batasKirim))
                                        @php
                                            $deadline = \Carbon\Carbon::parse($pesanan->batasKirim);
                                        @endphp
                                        @if ($deadline->isPast())
                                            <span class="deadline-badge bg-danger text-white">
                                                <span>
                                                    <i class="bi bi-exclamation-circle"></i>
                                                    TERLAMBAT
                                                </span>
                                            </span>
                                        @elseif ($deadline->isToday())
                                            <span class="deadline-badge bg-warning text-dark">
                                                <span>
                                                    <i class="bi bi-clock-history"></i>
                                                    HARI INI
                                                </span>
                                            </span>
                                        @elseif ($deadline->isTomorrow())
                                            <span class="deadline-badge bg-primary text-white">
                                                <span>
                                                    <i class="bi bi-clock"></i>
                                                    BESOK
                                                </span>
                                            </span>
                                        @else
                                            <span class="deadline-badge bg-success text-white">
                                                <span>
                                                    <i class="bi bi-calendar-check"></i>
                                                    {{ $deadline->format('d/m/Y') }}
                                                </span>
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-secondary">-</span>
                                    @endif
                                </div>
                            </div>

                            {{-- CETAK RESI --}}
                            <div class="detail-info-row">
                                <span class="detail-label">Cetak Resi</span>
                                <div class="detail-value">
                                    <i class="bi bi-printer"></i>
                                    {{ isset($pesanan->countResiCetak) ? $pesanan->countResiCetak . 'x' : '-' }}
                                </div>
                            </div>

                            {{-- VERIFIKASI --}}
                            <div class="detail-info-row">
                                <span class="detail-label">Verifikasi</span>
                                <div class="detail-value">
                                    @if (!isset($pesanan->pengajuanResi))
                                        <span class="text-secondary">-</span>
                                    @elseif ($pesanan->pengajuanResi == 1)
                                        <span class="detail-badge badge-success">
                                            <i class="bi bi-check-circle"></i>
                                            Terverifikasi
                                        </span>
                                    @else
                                        <span class="detail-badge badge-warning">
                                            <i class="bi bi-clock"></i>
                                            Belum Terverifikasi
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- RINGKASAN KEUANGAN --}}
            <div class="detail-card">
                <div class="detail-card-header">
                    <i class="bi bi-wallet2"></i>
                    <span>Ringkasan Keuangan</span>
                </div>
                <div class="detail-card-body">
                    <div class="detail-finance-row">
                        <span>Total Pesanan</span>
                        <strong>Rp150.000</strong>
                    </div>
                    <div class="detail-finance-row">
                        <span>HPP</span>
                        <span class="text-danger">-Rp45.000</span>
                    </div>
                    <div class="detail-finance-row">
                        <span>Biaya Iklan</span>
                        <span class="text-danger">-Rp20.000</span>
                    </div>
                    <div class="detail-finance-row">
                        <span>Ongkir</span>
                        <span class="text-danger">-Rp10.000</span>
                    </div>
                    <div class="detail-finance-row">
                        <span>DP</span>
                        <strong>Rp50.000</strong>
                    </div>
                    <div class="detail-finance-row finance-total">
                        <span>Sisa Pembayaran</span>
                        <strong class="text-primary">Rp100.000</strong>
                    </div>

                    {{-- LABA DAN MARGIN --}}
                    <div class="finance-summary">
                        <div class="finance-box">
                            <span>Laba Bersih</span>
                            <strong class="text-success">Rp75.000</strong>
                        </div>
                        <div class="finance-box">
                            <span>Margin</span>
                            <strong class="text-success">50,00%</strong>
                        </div>
                        <div class="finance-box">
                            <span>Status</span>
                            <strong class="text-success">
                                <i class="bi bi-graph-up-arrow"></i>
                                Untung
                            </strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="detail-card product-section-card">
            <div class="detail-card-header product-section-header">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-box-seam"></i>
                    <span>Daftar Produk</span>
                </div>
                <span class="detail-muted ms-auto">
                    1 Item &bull; 1 Qty
                </span>
            </div>
            <div class="detail-product-wrapper">
                <table class="detail-product-table">
                    <thead>
                        <tr>
                            <th width="45">NO</th>
                            <th width="110">SKU</th>
                            <th>PRODUK</th>
                            <th width="70" class="text-center">QTY</th>
                            <th width="110" class="text-end">HPP</th>
                            <th width="110" class="text-end">HARGA</th>
                            <th width="130" class="text-end">SUBTOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1</td>
                            <td>
                                <span class="detail-sku">GKA001C</span>
                            </td>
                            <td>
                                <div class="detail-product-name">
                                    Gantungan Kunci Akrilik Custom
                                </div>
                                <div class="detail-product-subtitle">
                                    Variasi: CREAM
                                </div>
                                <div class="detail-product-subtitle">
                                    ID Item: 272215
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="detail-qty">1</span>
                            </td>
                            <td class="text-end">Rp45.000</td>
                            <td class="text-end">Rp150.000</td>
                            <td class="text-end fw-semibold">Rp150.000</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6" class="text-end">TOTAL PENJUALAN</td>
                            <td class="text-end text-success">Rp150.000</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="row g-3 align-items-start">
            {{-- DETAIL PRODUK --}}
            <div class="col-12 col-lg-6">
                <div class="detail-card product-section-card">
                    <div class="detail-card-header product-section-header">
                        <i class="bi bi-box-seam"></i>
                        <span>Detail Produk</span>
                        <span class="ms-auto text-secondary fw-normal" style="font-size: 12px;">3 Item</span>
                    </div>
                    <div class="detail-card-body p-2">
                        <div class="border rounded-2 p-2 mb-2">
                            <div class="row g-2 align-items-center">
                                {{-- INFORMASI PRODUK --}}
                                <div class="col-6">

                                    <div class="d-flex align-items-center gap-2">

                                        <img src="{{ asset('images/contoh.jpg') }}" width="55" height="60"
                                            class="rounded-2 object-fit-cover flex-shrink-0" style="cursor: zoom-in;"
                                            onclick="openPhotoPreview(this.src)" alt="Produk">

                                        <div style="font-size: 12px;">

                                            <div class="fw-semibold">
                                                Gantungan Kunci Akrilik Custom
                                            </div>

                                            <div class="text-secondary">
                                                Variasi: CREAM
                                            </div>

                                            <div class="text-secondary">
                                                Qty: 1
                                            </div>

                                        </div>

                                    </div>

                                </div>

                                {{-- FOTO REQUEST --}}
                                <div class="col-6">

                                    <div class="bg-primary-subtle rounded-2 p-2 reqfoto-panel">

                                        <div class="text-primary fw-medium mb-2 reqfoto-panel-heading">

                                            <i class="bi bi-images me-1"></i>
                                            <span>Foto Request</span>
                                            <span class="reqfoto-count">4 file</span>

                                        </div>

                                        <div class="d-flex flex-wrap gap-1">

                                            <img src="{{ asset('images/contoh.jpg') }}" width="34" height="38"
                                                class="rounded-1 object-fit-cover reqfoto-thumb"
                                                onclick="openPhotoPreview(this.src)" alt="Request 1">

                                            <img src="{{ asset('images/contoh.jpg') }}" width="34" height="38"
                                                class="rounded-1 object-fit-cover reqfoto-thumb"
                                                onclick="openPhotoPreview(this.src)" alt="Request 2">

                                            <img src="{{ asset('images/contoh.jpg') }}" width="34" height="38"
                                                class="rounded-1 object-fit-cover reqfoto-thumb"
                                                onclick="openPhotoPreview(this.src)" alt="Request 3">

                                            {{-- POPUP GALERI --}}
                                            <button type="button"
                                                class="border-0 rounded-1 bg-secondary text-white p-0 reqfoto-more"
                                                data-bs-toggle="modal" data-bs-target="#requestProduk1">

                                                +1

                                            </button>

                                        </div>

                                    </div>

                                </div>

                            </div>

                            {{-- KETERANGAN --}}
                            <div class="border-top mt-2 pt-2" style="font-size: 12px;">

                                <span class="text-secondary">
                                    <i class="bi bi-card-text me-1"></i>
                                    Catatan:
                                </span>

                                Ukuran 6 cm, lubang gantungan di atas.

                            </div>

                        </div>


                        {{-- =====================================
                     PRODUK 02
                ====================================== --}}

                        <div class="border rounded-2 p-2 mb-2">

                            <div class="row g-2 align-items-center">

                                {{-- INFORMASI PRODUK --}}
                                <div class="col-6">

                                    <div class="d-flex align-items-center gap-2">

                                        <img src="{{ asset('images/contoh.jpg') }}" width="55" height="60"
                                            class="rounded-2 object-fit-cover flex-shrink-0" style="cursor: zoom-in;"
                                            onclick="openPhotoPreview(this.src)" alt="Produk">

                                        <div style="font-size: 12px;">

                                            <div class="fw-semibold">
                                                Plakat Akrilik Custom
                                            </div>

                                            <div class="text-secondary">
                                                Variasi: 15 cm
                                            </div>

                                            <div class="text-secondary">
                                                Qty: 1
                                            </div>

                                        </div>

                                    </div>

                                </div>

                                {{-- FOTO REQUEST --}}
                                <div class="col-6">

                                    <div class="bg-primary-subtle rounded-2 p-2 reqfoto-panel">

                                        <div class="text-primary fw-medium mb-2 reqfoto-panel-heading">

                                            <i class="bi bi-images me-1"></i>
                                            <span>Foto Request</span>
                                            <span class="reqfoto-count">5 file</span>

                                        </div>

                                        <div class="d-flex flex-wrap gap-1">

                                            <img src="{{ asset('images/contoh.jpg') }}" width="34" height="38"
                                                class="rounded-1 object-fit-cover reqfoto-thumb"
                                                onclick="openPhotoPreview(this.src)" alt="Request 1">

                                            <img src="{{ asset('images/contoh.jpg') }}" width="34" height="38"
                                                class="rounded-1 object-fit-cover reqfoto-thumb"
                                                onclick="openPhotoPreview(this.src)" alt="Request 2">

                                            <img src="{{ asset('images/contoh.jpg') }}" width="34" height="38"
                                                class="rounded-1 object-fit-cover reqfoto-thumb"
                                                onclick="openPhotoPreview(this.src)" alt="Request 3">

                                            <button type="button"
                                                class="border-0 rounded-1 bg-secondary text-white p-0 reqfoto-more"
                                                data-bs-toggle="modal" data-bs-target="#requestProduk2">

                                                +2

                                            </button>

                                        </div>

                                    </div>

                                </div>

                            </div>

                            {{-- KETERANGAN --}}
                            <div class="border-top mt-2 pt-2" style="font-size: 12px;">

                                <span class="text-secondary">
                                    <i class="bi bi-card-text me-1"></i>
                                    Catatan:
                                </span>

                                Tambahkan nama dan logo pelanggan.

                            </div>

                        </div>


                        {{-- =====================================
                     PRODUK 03
                ====================================== --}}

                        <div class="border rounded-2 p-2">

                            <div class="row g-2 align-items-center">

                                {{-- INFORMASI PRODUK --}}
                                <div class="col-6">

                                    <div class="d-flex align-items-center gap-2">

                                        <img src="{{ asset('images/contoh.jpg') }}" width="55" height="60"
                                            class="rounded-2 object-fit-cover flex-shrink-0" style="cursor: zoom-in;"
                                            onclick="openPhotoPreview(this.src)" alt="Produk">

                                        <div style="font-size: 12px;">

                                            <div class="fw-semibold">
                                                Stiker Vinyl Custom
                                            </div>

                                            <div class="text-secondary">
                                                Variasi: Die Cut
                                            </div>

                                            <div class="text-secondary">
                                                Qty: 1
                                            </div>

                                        </div>

                                    </div>

                                </div>

                                {{-- FOTO REQUEST --}}
                                <div class="col-6">

                                    <div class="bg-primary-subtle rounded-2 p-2 reqfoto-panel">

                                        <div class="text-primary fw-medium mb-2 reqfoto-panel-heading">

                                            <i class="bi bi-images me-1"></i>
                                            <span>Foto Request</span>
                                            <span class="reqfoto-count">3 file</span>

                                        </div>

                                        <div class="d-flex flex-wrap gap-1">

                                            <img src="{{ asset('images/contoh.jpg') }}" width="34" height="38"
                                                class="rounded-1 object-fit-cover reqfoto-thumb"
                                                onclick="openPhotoPreview(this.src)" alt="Request 1">

                                            <img src="{{ asset('images/contoh.jpg') }}" width="34" height="38"
                                                class="rounded-1 object-fit-cover reqfoto-thumb"
                                                onclick="openPhotoPreview(this.src)" alt="Request 2">

                                            <img src="{{ asset('images/contoh.jpg') }}" width="34" height="38"
                                                class="rounded-1 object-fit-cover reqfoto-thumb"
                                                onclick="openPhotoPreview(this.src)" alt="Request 3">

                                        </div>

                                    </div>

                                </div>

                            </div>

                            {{-- KETERANGAN --}}
                            <div class="border-top mt-2 pt-2" style="font-size: 12px;">

                                <span class="text-secondary">
                                    <i class="bi bi-card-text me-1"></i>
                                    Catatan:
                                </span>

                                Potong mengikuti bentuk desain.

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            {{-- =====================================
         KOMPLAIN PESANAN
    ====================================== --}}

            <div class="col-12 col-lg-6">

                <div class="detail-card complaint-card">

                    {{-- HEADER --}}
                    <div class="detail-card-header complaint-header">

                        <i class="bi bi-exclamation-circle text-danger"></i>

                        <span class="text-danger">
                            Komplain
                        </span>

                        <span class="ms-auto badge bg-danger-subtle text-danger fw-medium complaint-count">
                            1 Komplain
                        </span>

                    </div>

                    <div class="detail-card-body p-2 complaint-body">

                        {{-- INFORMASI KOMPLAIN --}}
                        <div class="border border-danger-subtle rounded-2 p-2 complaint-summary">

                            <div class="d-flex align-items-start gap-3">

                                {{-- FOTO UTAMA --}}
                                <img src="{{ asset('images/komplain.jpg') }}" width="110" height="100"
                                    class="rounded-2 object-fit-cover flex-shrink-0 complaint-cover"
                                    onclick="openPhotoPreview(this.src)" alt="Komplain">

                                {{-- KETERANGAN --}}
                                <div class="flex-grow-1 complaint-summary-copy">

                                    <div class="fw-semibold mb-1 complaint-summary-title">
                                        Kerusakan pada kemasan
                                    </div>

                                    <div class="complaint-summary-description">
                                        Paket datang dalam kondisi kemasan robek.
                                    </div>

                                    <div class="text-secondary mt-1 complaint-summary-date">
                                        01 Des 2026 · 10:20 WIB
                                    </div>

                                    {{-- POPUP DETAIL KOMPLAIN --}}
                                    <button type="button"
                                        class="btn btn-outline-primary btn-sm mt-2 px-3 py-1 complaint-detail-button"
                                        data-bs-toggle="modal" data-bs-target="#detailKomplain">

                                        Lihat Detail

                                    </button>

                                </div>

                            </div>

                        </div>

                        {{-- LAMPIRAN KOMPLAIN --}}
                        <div class="mt-3 complaint-attachments">

                            <div class="fw-semibold mb-2 complaint-attachments-title">

                                Foto & Video Komplain

                            </div>

                            <div class="d-flex flex-wrap gap-2">

                                {{-- FOTO 01 --}}
                                <img src="{{ asset('images/komplain.jpg') }}" width="60" height="60"
                                    class="rounded-2 object-fit-cover complaint-thumb"
                                    onclick="openPhotoPreview(this.src)" alt="Komplain 1">

                                {{-- FOTO 02 --}}
                                <img src="{{ asset('images/komplain.jpg') }}" width="60" height="60"
                                    class="rounded-2 object-fit-cover complaint-thumb"
                                    onclick="openPhotoPreview(this.src)" alt="Komplain 2">

                                {{-- FOTO 03 --}}
                                <img src="{{ asset('images/komplain.jpg') }}" width="60" height="60"
                                    class="rounded-2 object-fit-cover complaint-thumb"
                                    onclick="openPhotoPreview(this.src)" alt="Komplain 3">

                                {{-- VIDEO --}}
                                <button type="button"
                                    class="position-relative border-0 bg-transparent p-0 complaint-video-thumb"
                                    data-bs-toggle="modal" data-bs-target="#videoKomplain">

                                    <img src="{{ asset('images/komplain.jpg') }}" width="60" height="60"
                                        class="rounded-2 object-fit-cover" alt="Video Komplain">

                                    {{-- ICON PLAY --}}
                                    <span
                                        class="position-absolute top-50 start-50 translate-middle
                                bg-dark bg-opacity-75 rounded-circle text-white px-1">

                                        <i class="bi bi-play-fill fs-5"></i>

                                    </span>

                                    {{-- DURASI --}}
                                    <span
                                        class="position-absolute bottom-0 end-0 m-1
                                bg-dark text-white rounded-1 px-1"
                                        style="font-size: 9px;">

                                        00:15

                                    </span>

                                </button>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="detail-card">

            <div class="detail-card-header">

                <i class="bi bi-journal-text"></i>

                <span>Catatan Pesanan</span>

            </div>

            <div class="detail-card-body">

                <div class="detail-note">

                    Belum ada catatan pesanan.

                </div>

            </div>

        </div>

        <div class="row g-3 align-items-start">
            <div class="col-12 col-lg-4">
                <div class="detail-card">
                    <div class="detail-card-header">
                        <i class="bi bi-diagram-3"></i>
                        <span>Proses Pesanan</span>
                    </div>

                    <div class="detail-card-body">

                        {{-- 01. ADMIN CS --}}
                        <div class="d-flex gap-3">

                            <div class="d-flex flex-column align-items-center flex-shrink-0">

                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;">

                                    <i class="bi bi-check-lg"></i>

                                </div>

                                <div class="border-start border-success border-2 flex-grow-1"></div>

                            </div>

                            <div class="flex-grow-1 pb-4">

                                <div class="fw-semibold text-success" style="font-size: 13px;">
                                    ADMIN CS
                                </div>

                                <div class="mt-1" style="font-size: 13px;">
                                    Arnetta
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 12px;">

                                    <i class="bi bi-clock me-1"></i>
                                    30/11/2026 · 08:30

                                </div>

                            </div>

                        </div>

                        {{-- 02. VERIFIKASI --}}
                        <div class="d-flex gap-3">

                            <div class="d-flex flex-column align-items-center flex-shrink-0">

                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;">

                                    <i class="bi bi-check-lg"></i>

                                </div>

                                <div class="border-start border-2 flex-grow-1"></div>

                            </div>

                            <div class="flex-grow-1 pb-4">

                                <div class="fw-semibold text-success" style="font-size: 13px;">
                                    VERIFIKASI
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 12px;">

                                    <i class="bi bi-clock me-1"></i>
                                    30/11/2026 · 08:40

                                </div>

                            </div>

                        </div>

                        {{-- 03. CETAK RESI --}}
                        <div class="d-flex gap-3">

                            <div class="d-flex flex-column align-items-center flex-shrink-0">

                                <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;">

                                    <i class="bi bi-printer"></i>

                                </div>

                                <div class="border-start border-2 flex-grow-1"></div>

                            </div>

                            <div class="flex-grow-1 pb-4">

                                <div class="fw-semibold text-secondary" style="font-size: 13px;">
                                    CETAK RESI
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 12px;">
                                    Menunggu
                                </div>

                            </div>

                        </div>

                        {{-- 04. PACKING --}}
                        <div class="d-flex gap-3">

                            <div class="d-flex flex-column align-items-center flex-shrink-0">

                                <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;">

                                    <i class="bi bi-box-seam"></i>

                                </div>

                                <div class="border-start border-2 flex-grow-1"></div>

                            </div>

                            <div class="flex-grow-1 pb-4">

                                <div class="fw-semibold text-secondary" style="font-size: 13px;">
                                    PACKING
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 12px;">
                                    Menunggu
                                </div>

                            </div>

                        </div>

                        {{-- 05. PENGIRIMAN --}}
                        <div class="d-flex gap-3">

                            <div class="d-flex flex-column align-items-center flex-shrink-0">

                                <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;">

                                    <i class="bi bi-truck"></i>

                                </div>

                            </div>

                            <div class="flex-grow-1">

                                <div class="fw-semibold text-secondary" style="font-size: 13px;">
                                    PENGIRIMAN
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 12px;">
                                    Menunggu
                                </div>

                            </div>

                        </div>

                    </div>

                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="detail-card">
                    <div class="detail-card-header">
                        <i class="bi bi-truck"></i>
                        <span>Riwayat Pengiriman</span>
                        <span class="badge bg-success-subtle text-success ms-auto">
                            Terkirim
                        </span>
                    </div>

                    <div class="detail-card-body">
                        {{-- 01. PAKET DITERIMA --}}
                        <div class="d-flex gap-3">

                            {{-- TANGGAL --}}
                            <div class="flex-shrink-0" style="width: 85px; font-size: 12px;">

                                <div class="fw-medium">01 Des 2026</div>

                                <div class="text-secondary mt-1">11:25 WIB</div>

                            </div>

                            {{-- ICON TIMELINE --}}
                            <div class="d-flex flex-column align-items-center flex-shrink-0">

                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;">

                                    <i class="bi bi-check-lg"></i>

                                </div>

                                <div class="border-start border-2 flex-grow-1"></div>

                            </div>

                            {{-- INFORMASI --}}
                            <div class="flex-grow-1 pb-4">

                                <div class="fw-semibold text-success" style="font-size: 13px;">
                                    Paket telah diterima
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 12px;">
                                    Paket telah diterima oleh pembeli.
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 11px;">

                                    <i class="bi bi-geo-alt me-1"></i>
                                    NGANJUK

                                </div>

                            </div>

                        </div>

                        {{-- 02. PAKET SEDANG DIANTAR --}}
                        <div class="d-flex gap-3">

                            <div class="flex-shrink-0" style="width: 85px; font-size: 12px;">

                                <div class="fw-medium">01 Des 2026</div>

                                <div class="text-secondary mt-1">08:15 WIB</div>

                            </div>

                            <div class="d-flex flex-column align-items-center flex-shrink-0">

                                <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;">

                                    <i class="bi bi-truck"></i>

                                </div>

                                <div class="border-start border-2 flex-grow-1"></div>

                            </div>

                            <div class="flex-grow-1 pb-4">

                                <div class="fw-semibold" style="font-size: 13px;">
                                    Paket sedang diantar
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 12px;">
                                    Paket sedang diantar oleh kurir ke alamat penerima.
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 11px;">

                                    <i class="bi bi-geo-alt me-1"></i>
                                    NGANJUK

                                </div>

                            </div>

                        </div>

                        {{-- 03. TIBA DI DROP POINT --}}
                        <div class="d-flex gap-3">

                            <div class="flex-shrink-0" style="width: 85px; font-size: 12px;">

                                <div class="fw-medium">01 Des 2026</div>

                                <div class="text-secondary mt-1">05:40 WIB</div>

                            </div>

                            <div class="d-flex flex-column align-items-center flex-shrink-0">

                                <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;">

                                    <i class="bi bi-geo-alt"></i>

                                </div>

                                <div class="border-start border-2 flex-grow-1"></div>

                            </div>

                            <div class="flex-grow-1 pb-4">

                                <div class="fw-semibold" style="font-size: 13px;">
                                    Paket tiba di drop point
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 12px;">
                                    Paket telah tiba di drop point tujuan.
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 11px;">

                                    <i class="bi bi-geo-alt me-1"></i>
                                    NGANJUK

                                </div>

                            </div>

                        </div>

                        {{-- 04. PAKET DALAM PERJALANAN --}}
                        <div class="d-flex gap-3">

                            <div class="flex-shrink-0" style="width: 85px; font-size: 12px;">

                                <div class="fw-medium">30 Nov 2026</div>

                                <div class="text-secondary mt-1">22:30 WIB</div>

                            </div>

                            <div class="d-flex flex-column align-items-center flex-shrink-0">

                                <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;">

                                    <i class="bi bi-truck"></i>

                                </div>

                                <div class="border-start border-2 flex-grow-1"></div>

                            </div>

                            <div class="flex-grow-1 pb-4">

                                <div class="fw-semibold" style="font-size: 13px;">
                                    Paket dalam perjalanan
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 12px;">
                                    Paket dikirim dari pusat sortir menuju kota tujuan.
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 11px;">

                                    <i class="bi bi-geo-alt me-1"></i>
                                    KEDIRI

                                </div>

                            </div>

                        </div>

                        {{-- 05. PAKET DITERIMA EKSPEDISI --}}
                        <div class="d-flex gap-3">

                            <div class="flex-shrink-0" style="width: 85px; font-size: 12px;">

                                <div class="fw-medium">30 Nov 2026</div>

                                <div class="text-secondary mt-1">16:20 WIB</div>

                            </div>

                            <div class="d-flex flex-column align-items-center flex-shrink-0">

                                <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;">

                                    <i class="bi bi-box-seam"></i>

                                </div>

                            </div>

                            <div class="flex-grow-1">

                                <div class="fw-semibold" style="font-size: 13px;">
                                    Paket telah diterima J&T
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 12px;">
                                    Paket telah diterima dari pengirim.
                                </div>

                                <div class="text-secondary mt-1" style="font-size: 11px;">

                                    <i class="bi bi-geo-alt me-1"></i>
                                    KEDIRI

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    {{-- POPUP PREVIEW FOTO --}}
    <div id="photoPreview" class="photo-preview-overlay" aria-hidden="true">
        <div class="photo-preview-dialog" role="dialog" aria-modal="true" aria-labelledby="photoPreviewTitle">
            <div class="photo-preview-header">
                <div class="photo-preview-heading">
                    <span class="photo-preview-icon"><i class="bi bi-image"></i></span>
                    <div>
                        <div id="photoPreviewTitle" class="photo-preview-title">Pratinjau Bukti</div>
                        <div class="photo-preview-subtitle">Pratinjau dokumen bukti</div>
                    </div>
                </div>

                <button type="button" class="photo-preview-close" onclick="closePhotoPreview()"
                    aria-label="Tutup pratinjau">
                    <i class="bi bi-x-lg"></i>
                    <span>Tutup</span>
                </button>
            </div>

            <div class="photo-preview-stage">
                <div id="photoPreviewLoader" class="photo-preview-loader" aria-live="polite">
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <span>Memuat gambar...</span>
                </div>
                <img id="photoPreviewImage" alt="Preview Foto" draggable="false">
            </div>
        </div>
    </div>

    {{-- =====================================
     POPUP REQUEST PRODUK 01
====================================== --}}

    <div class="modal fade request-gallery-modal" id="requestProduk1" tabindex="-1"
        aria-labelledby="requestProduk1Label" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">

        <div class="modal-dialog modal-dialog-centered modal-lg">

            <div class="modal-content border-0 rounded-3 shadow">

                {{-- HEADER --}}
                <div class="modal-header py-2 evidence-modal-header">

                    <div>

                        <div class="fw-semibold" id="requestProduk1Label" style="font-size: 14px;">

                            <i class="bi bi-images text-primary me-1"></i>
                            Foto Request

                        </div>

                        <div class="text-secondary" style="font-size: 12px;">

                            Gantungan Kunci Akrilik Custom · 4 Foto

                        </div>

                    </div>

                    <button type="button" class="btn evidence-close-button" data-bs-dismiss="modal"
                        aria-label="Tutup popup">

                        <i class="bi bi-x-lg"></i>
                        <span>Tutup</span>

                    </button>

                </div>

                {{-- BODY --}}
                <div class="modal-body evidence-modal-body">

                    <div class="row row-cols-2 row-cols-md-4 g-2">

                        @for ($i = 1; $i <= 4; $i++)
                            <div class="col">

                                <div class="ratio ratio-1x1">

                                    <span class="gallery-image-loader" aria-hidden="true">
                                        <span class="spinner-border spinner-border-sm"></span>
                                    </span>

                                    <img src="{{ asset('images/contoh.jpg') }}" class="rounded-2 border object-fit-cover"
                                        style="cursor: zoom-in;" onclick="openPhotoPreview(this.src)"
                                        alt="Request {{ $i }}">

                                </div>

                                <div class="text-center text-secondary mt-1" style="font-size: 12px;">

                                    Request {{ $i }}

                                </div>

                            </div>
                        @endfor

                    </div>

                </div>

            </div>

        </div>

    </div>

    <style>
        /* HAPUS BACKGROUND PUTIH DI LUAR POPUP */
        .request-gallery-modal {
            background: transparent !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 0 !important;
        }

        .request-gallery-modal.modal.show {
            display: flex !important;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 16px !important;
        }

        .request-gallery-modal .modal-dialog {
            width: calc(100% - 32px);
            max-width: 760px;
            min-height: auto;
            margin: 0 auto;
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
        }

        /* PERTAHANKAN BACKGROUND KONTEN GALERI */
        .request-gallery-modal .modal-content {
            background: #ffffff !important;
            border-radius: 10px !important;
        }
    </style>

    {{-- =====================================
     POPUP REQUEST PRODUK 02
====================================== --}}

    <div class="modal fade request-gallery-modal" id="requestProduk2" tabindex="-1"
        aria-labelledby="requestProduk2Label" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">

        <div class="modal-dialog modal-dialog-centered modal-lg">

            <div class="modal-content border-0 rounded-3 evidence-modal-content">

                <div class="modal-header py-2 evidence-modal-header">

                    <div>

                        <div class="fw-semibold" id="requestProduk2Label" style="font-size: 14px;">

                            <i class="bi bi-images text-primary me-1"></i>
                            Foto Request

                        </div>

                        <div class="text-secondary" style="font-size: 12px;">

                            Plakat Akrilik Custom · 5 Foto

                        </div>

                    </div>

                    <button type="button" class="btn evidence-close-button" data-bs-dismiss="modal"
                        aria-label="Tutup popup">
                        <i class="bi bi-x-lg"></i>
                        <span>Tutup</span>
                    </button>

                </div>

                <div class="modal-body evidence-modal-body">

                    <div class="row row-cols-2 row-cols-md-5 g-2">

                        @for ($i = 1; $i <= 5; $i++)
                            <div class="col">

                                <div class="ratio ratio-1x1">

                                    <span class="gallery-image-loader" aria-hidden="true">
                                        <span class="spinner-border spinner-border-sm"></span>
                                    </span>

                                    <img src="{{ asset('images/contoh.jpg') }}" class="rounded-2 border object-fit-cover"
                                        style="cursor: zoom-in;" onclick="openPhotoPreview(this.src)"
                                        alt="Request {{ $i }}">

                                </div>

                                <div class="text-center text-secondary mt-1" style="font-size: 12px;">

                                    Request {{ $i }}

                                </div>

                            </div>
                        @endfor

                    </div>

                </div>

            </div>

        </div>

    </div>

    {{-- =====================================
     POPUP DETAIL KOMPLAIN
====================================== --}}

    <div class="modal fade" id="detailKomplain" tabindex="-1" aria-labelledby="detailKomplainLabel" aria-hidden="true"
        data-bs-backdrop="static" data-bs-keyboard="false">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content border-0 rounded-3 evidence-modal-content complaint-modal-content">

                {{-- HEADER --}}
                <div class="modal-header py-3 evidence-modal-header complaint-modal-header">

                    <div class="fw-semibold" id="detailKomplainLabel" style="font-size: 14px;">

                        <i class="bi bi-exclamation-circle text-danger me-1"></i>
                        Detail Komplain

                    </div>

                    <button type="button" class="btn evidence-close-button" data-bs-dismiss="modal"
                        aria-label="Tutup popup">
                        <i class="bi bi-x-lg"></i>
                        <span>Tutup</span>
                    </button>

                </div>

                {{-- BODY --}}
                <div class="modal-body evidence-modal-body complaint-modal-body">

                    <div class="d-flex justify-content-between border-bottom py-2">

                        <span class="text-secondary">
                            Jenis Komplain
                        </span>

                        <strong>Barang Rusak</strong>

                    </div>

                    <div class="d-flex justify-content-between border-bottom py-2">

                        <span class="text-secondary">
                            Dilaporkan Oleh
                        </span>

                        <strong>Ricky</strong>

                    </div>

                    <div class="d-flex justify-content-between border-bottom py-2">

                        <span class="text-secondary">
                            Tanggal Komplain
                        </span>

                        <strong>01/12/2026 10:20</strong>

                    </div>

                    <div class="d-flex justify-content-between border-bottom py-2">

                        <span class="text-secondary">
                            Estimasi Kerugian
                        </span>

                        <strong class="text-danger">
                            Rp45.000
                        </strong>

                    </div>

                    <div class="d-flex justify-content-between border-bottom py-2">

                        <span class="text-secondary">
                            Status
                        </span>

                        <span class="text-warning-emphasis fw-medium">

                            <i class="bi bi-clock me-1"></i>
                            Menunggu Penanganan

                        </span>

                    </div>

                    {{-- KETERANGAN --}}
                    <div class="mt-3">

                        <div class="text-secondary mb-2">
                            Keterangan Komplain
                        </div>

                        <div class="bg-light rounded-2 border p-3">

                            Paket datang dalam kondisi kemasan robek
                            dan barang mengalami kerusakan.
                            Pelanggan meminta pengecekan dan
                            penggantian barang.

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    {{-- =====================================
     POPUP VIDEO KOMPLAIN
====================================== --}}

    <div class="modal fade" id="videoKomplain" tabindex="-1" aria-labelledby="videoKomplainLabel" aria-hidden="true"
        data-bs-backdrop="static" data-bs-keyboard="false">

        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-3 evidence-modal-content complaint-modal-content">
                <div class="modal-header py-3 evidence-modal-header complaint-modal-header">
                    <div class="fw-semibold" id="videoKomplainLabel" style="font-size: 14px;">
                        <i class="bi bi-play-circle text-danger me-1"></i>
                        Video Komplain
                    </div>

                    <button type="button" class="btn evidence-close-button" data-bs-dismiss="modal"
                        aria-label="Tutup popup">
                        <i class="bi bi-x-lg"></i>
                        <span>Tutup</span>
                    </button>
                </div>

                <div class="modal-body evidence-modal-body">
                    <div class="video-preview-placeholder">
                        <i class="bi bi-camera-video"></i>
                        <span>Preview video komplain</span>
                        <small>File video akan tampil di area ini.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @if ($canShowChat)
        @include('meta.components.chat_klarifikasi', [
            'chatOrderNumber' => $data->pesanan->noPesanan,
            'chatProductId' => null,
        ])
    @endif
@endsection


@push('styles')
    <link rel="stylesheet" href="{{ asset('css/Meta/rincian.css') }}">
@endpush

@push('scripts')
    <script>
        $(document).on('click', '.detail-copy', async function() {
            const button = $(this);
            const value = button.attr('data-copy');

            try {
                await navigator.clipboard.writeText(value);

                button.html('<i class="bi bi-check-lg text-success"></i>');
                button.attr('title', 'Berhasil disalin');

                setTimeout(function() {
                    button.html('<i class="bi bi-clipboard"></i>');
                    button.attr('title', 'Salin');
                }, 1500);

            } catch (error) {
                console.error('Gagal menyalin:', error);
                alert('Gagal menyalin data');
            }
        });

        $(document).on('click', '.preview-photo', function() {
            const src = $(this).attr('data-src');
            const title = $(this).attr('data-title');

            $('#documentPreviewTitle').text(title);
            $('#documentPreviewImage').attr('src', src);
            $('#documentOriginalLink').attr('href', src);

            const modal = bootstrap.Modal.getOrCreateInstance(
                document.getElementById('documentPreviewModal')
            );

            modal.show();
        });

        $('#documentPreviewModal').on('hidden.bs.modal', function() {
            $('#documentPreviewImage').removeAttr('src');
            $('#documentOriginalLink').attr('href', '#');
        });
    </script>

    <script>
        const photoPreview = document.getElementById('photoPreview');
        const photoImage = document.getElementById('photoPreviewImage');
        const photoPreviewLoader = document.getElementById('photoPreviewLoader');
        const photoPreviewLoaderSpinner = photoPreviewLoader?.querySelector('.spinner-border');
        const photoPreviewLoaderMessage = photoPreviewLoader?.querySelector('span:last-child');

        let scale = 1;
        let positionX = 0;
        let positionY = 0;

        let isDragging = false;
        let startX = 0;
        let startY = 0;

        let initialDistance = 0;
        let initialScale = 1;
        let previousOverflow = '';

        const minScale = 1;
        const maxScale = 5;

        function showPhotoPreviewLoader(message = 'Memuat gambar...') {
            if (!photoPreviewLoader) return;

            photoPreviewLoader.classList.remove('is-hidden');
            photoPreviewLoaderMessage.textContent = message;
            photoPreviewLoaderSpinner.style.display = '';
            photoImage.classList.remove('is-loaded');
        }

        function hidePhotoPreviewLoader() {
            if (!photoPreviewLoader) return;

            photoPreviewLoader.classList.add('is-hidden');
            photoImage.classList.add('is-loaded');
        }

        // =====================================
        // UPDATE POSISI DAN ZOOM FOTO
        // =====================================

        function updatePhotoTransform() {

            photoImage.style.transform = `
            translate(${positionX}px, ${positionY}px)
            scale(${scale})
        `;

            photoImage.style.cursor = scale > 1 ?
                (isDragging ? 'grabbing' : 'grab') :
                'zoom-in';

        }

        // =====================================
        // RESET ZOOM
        // =====================================

        function resetPhotoZoom() {

            scale = 1;
            positionX = 0;
            positionY = 0;
            isDragging = false;
            initialDistance = 0;

            updatePhotoTransform();

        }

        // =====================================
        // BUKA POPUP FOTO
        // =====================================

        function openPhotoPreview(src) {

            if (!src) return;

            resetPhotoZoom();

            if (photoPreview.style.display !== 'flex') {
                previousOverflow = document.body.style.overflow;
            }

            document.body.appendChild(photoPreview);

            showPhotoPreviewLoader();

            photoImage.onload = hidePhotoPreviewLoader;
            photoImage.onerror = function() {
                if (!photoPreviewLoader) return;

                photoPreviewLoaderMessage.textContent = 'Gambar gagal dimuat';
                photoPreviewLoaderSpinner.style.display = 'none';
            };

            photoImage.src = src;
            photoPreview.style.display = 'flex';
            photoPreview.setAttribute('aria-hidden', 'false');

            document.body.style.overflow = 'hidden';

        }

        // =====================================
        // TUTUP POPUP FOTO
        // =====================================

        function closePhotoPreview() {

            if (photoPreview.style.display !== 'flex') return;

            photoPreview.style.display = 'none';
            photoPreview.setAttribute('aria-hidden', 'true');

            photoImage.removeAttribute('src');
            photoImage.onload = null;
            photoImage.onerror = null;
            photoImage.classList.remove('is-loaded');

            if (photoPreviewLoader) {
                photoPreviewLoader.classList.remove('is-hidden');
                photoPreviewLoaderMessage.textContent = 'Memuat gambar...';
                photoPreviewLoaderSpinner.style.display = '';
            }

            document.body.style.overflow = previousOverflow;

            resetPhotoZoom();

        }

        // =====================================
        // ZOOM IN / ZOOM OUT SCROLL MOUSE
        // =====================================

        photoPreview.addEventListener('wheel', function(e) {

            e.preventDefault();

            const zoomStep = e.deltaY < 0 ? 0.2 : -0.2;

            scale = Math.min(
                Math.max(scale + zoomStep, minScale),
                maxScale
            );

            if (scale === 1) {
                positionX = 0;
                positionY = 0;
            }

            updatePhotoTransform();

        }, {
            passive: false
        });

        // =====================================
        // DOUBLE CLICK ZOOM
        // =====================================

        photoImage.addEventListener('dblclick', function(e) {

            e.preventDefault();

            if (scale > 1) {

                resetPhotoZoom();

            } else {

                scale = 2;

                updatePhotoTransform();

            }

        });

        // =====================================
        // MULAI DRAG FOTO
        // =====================================

        photoImage.addEventListener('mousedown', function(e) {

            if (scale <= 1 || e.button !== 0) return;

            e.preventDefault();

            isDragging = true;

            startX = e.clientX - positionX;
            startY = e.clientY - positionY;

            updatePhotoTransform();

        });

        // =====================================
        // GESER FOTO
        // =====================================

        document.addEventListener('mousemove', function(e) {

            if (!isDragging) return;

            positionX = e.clientX - startX;
            positionY = e.clientY - startY;

            updatePhotoTransform();

        });

        // =====================================
        // SELESAI DRAG
        // =====================================

        document.addEventListener('mouseup', function() {

            if (!isDragging) return;

            isDragging = false;

            updatePhotoTransform();

        });

        // =====================================
        // PINCH ZOOM MOBILE
        // =====================================

        function getTouchDistance(touches) {

            return Math.hypot(
                touches[0].clientX - touches[1].clientX,
                touches[0].clientY - touches[1].clientY
            );

        }

        photoImage.addEventListener('touchstart', function(e) {

            if (e.touches.length === 2) {

                e.preventDefault();

                isDragging = false;

                initialDistance = getTouchDistance(e.touches);
                initialScale = scale;

            } else if (e.touches.length === 1 && scale > 1) {

                isDragging = true;

                startX = e.touches[0].clientX - positionX;
                startY = e.touches[0].clientY - positionY;

            }

        }, {
            passive: false
        });

        photoImage.addEventListener('touchmove', function(e) {

            e.preventDefault();

            if (e.touches.length === 2 && initialDistance > 0) {

                const distance = getTouchDistance(e.touches);

                scale = Math.min(
                    Math.max(
                        initialScale * (distance / initialDistance),
                        minScale
                    ),
                    maxScale
                );

                if (scale === 1) {

                    positionX = 0;
                    positionY = 0;

                }

            } else if (e.touches.length === 1 && isDragging) {

                positionX = e.touches[0].clientX - startX;
                positionY = e.touches[0].clientY - startY;

            }

            updatePhotoTransform();

        }, {
            passive: false
        });

        photoImage.addEventListener('touchend', function() {

            isDragging = false;
            initialDistance = 0;

            updatePhotoTransform();

        });

        photoImage.addEventListener('touchcancel', function() {

            isDragging = false;
            initialDistance = 0;

            updatePhotoTransform();

        });

        document.querySelectorAll('.request-gallery-modal .ratio img').forEach(function(image) {
            const loader = image.closest('.ratio')?.querySelector('.gallery-image-loader');

            if (!loader) return;

            const markLoaded = function() {
                image.classList.add('is-loaded');
                loader.classList.add('is-hidden');
            };

            image.addEventListener('load', markLoaded, {
                once: true
            });
            image.addEventListener('error', function() {
                loader.classList.add('is-hidden');
            }, {
                once: true
            });

            if (image.complete) {
                markLoaded();
            }
        });
    </script>
@endpush


@push('script')
    <script>
        document.addEventListener('click', async function(event) {
            const button = event.target.closest(
                '.detail-pesanan [data-copy]'
            );

            if (!button) return;

            const value = button.getAttribute('data-copy');

            const original = button.innerHTML;

            try {

                await navigator.clipboard.writeText(value);

                button.innerHTML = `
                    <i class="bi bi-check-lg text-success"></i>
                `;

            } catch (error) {

                button.innerHTML = `
                    <i class="bi bi-x-lg text-danger"></i>
                `;

                console.error('Gagal menyalin:', error);

            }

            setTimeout(function() {

                button.innerHTML = original;

            }, 1000);

        });
    </script>
@endpush
