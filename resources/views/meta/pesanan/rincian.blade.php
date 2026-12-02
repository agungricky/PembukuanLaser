@extends('meta.layout.index')
@section('content')
    <div class="detail-pesanan">
        <div class="detail-heading">
            <div class="detail-heading-left">
                <a href="{{ route('meta.pesanan', 'all') }}" class="detail-btn detail-btn-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Kembali
                </a>
                <h4 class="detail-title">
                    Rincian Pesanan
                </h4>
                <div class="detail-actions">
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
                </div>
            </div>
            <span class="detail-status status-proses">
                PROSES
            </span>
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
                        $alamat = $pembeli->address;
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
                                                                                                                    L23 5"
                                            stroke="#0866ff" stroke-width="6" stroke-linecap="round"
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

                                        <strong>
                                            {{ Str::upper($pembayaran->jenis_transaksi ?? '-') }}
                                        </strong>

                                        <i class="bi bi-caret-down-fill small text-secondary"></i>

                                    </button>

                                    {{-- BUKTI BAYAR --}}
                                    @if (!empty($pembayaran->bukti_bayar))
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
                                    {{-- HEADER --}}
                                    <div class="d-flex align-items-center gap-2 mb-3 text-secondary">
                                        <i class="bi bi-geo-alt"></i>
                                        <span class="small fw-semibold">RINCIAN ALAMAT</span>
                                        <button type="button" class="detail-copy ms-auto"
                                            data-copy="{{ $alamat->alamatLengkap ?? '' }}" data-tooltip="Copy Text"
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
                                                    {{ $alamat->namaProvinsi ?? '-' }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="text-secondary ps-0">Kabupaten / Kota</td>
                                                <td class="text-end pe-0">
                                                    {{ $alamat->namaKabupatenKota ?? '-' }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="text-secondary ps-0">Kecamatan</td>
                                                <td class="text-end pe-0">
                                                    {{ $alamat->namaKecamatan ?? '-' }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="text-secondary ps-0">Desa / Kelurahan</td>
                                                <td class="text-end pe-0">
                                                    {{ $alamat->namaDesa ?? '-' }}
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
                                            {{ $alamat->alamatLengkap ?? '-' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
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

                        <span class="text-danger">
                            -Rp45.000
                        </span>

                    </div>

                    <div class="detail-finance-row">

                        <span>Biaya Iklan</span>

                        <span class="text-danger">
                            -Rp20.000
                        </span>

                    </div>

                    <div class="detail-finance-row">

                        <span>Ongkir</span>

                        <span class="text-danger">
                            -Rp10.000
                        </span>

                    </div>

                    <div class="detail-finance-row">

                        <span>DP</span>

                        <strong>Rp50.000</strong>

                    </div>

                    <div class="detail-finance-row finance-total">

                        <span>Sisa Pembayaran</span>

                        <strong class="text-primary">
                            Rp100.000
                        </strong>

                    </div>

                    {{-- LABA DAN MARGIN --}}
                    <div class="finance-summary">

                        <div class="finance-box">

                            <span>Laba Bersih</span>

                            <strong class="text-success">
                                Rp75.000
                            </strong>

                        </div>

                        <div class="finance-box">

                            <span>Margin</span>

                            <strong class="text-success">
                                50,00%
                            </strong>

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

                            <th width="70" class="text-center">
                                QTY
                            </th>

                            <th width="110" class="text-end">
                                HPP
                            </th>

                            <th width="110" class="text-end">
                                HARGA
                            </th>

                            <th width="130" class="text-end">
                                SUBTOTAL
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <tr>

                            <td>1</td>

                            <td>

                                <span class="detail-sku">
                                    GKA001C
                                </span>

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

                                <span class="detail-qty">
                                    1
                                </span>

                            </td>

                            <td class="text-end">
                                Rp45.000
                            </td>

                            <td class="text-end">
                                Rp150.000
                            </td>

                            <td class="text-end fw-semibold">
                                Rp150.000
                            </td>

                        </tr>

                    </tbody>

                    <tfoot>

                        <tr>

                            <td colspan="6" class="text-end">

                                TOTAL PENJUALAN

                            </td>

                            <td class="text-end text-success">
                                Rp150.000
                            </td>

                        </tr>

                    </tfoot>

                </table>

            </div>

        </div>

        <div class="row g-3 align-items-start">

            {{-- =====================================
         DETAIL PRODUK
    ====================================== --}}

            <div class="col-12 col-lg-6">

                <div class="detail-card product-section-card">

                    {{-- HEADER --}}
                    <div class="detail-card-header product-section-header">
                        <i class="bi bi-box-seam"></i>
                        <span>Detail Produk</span>

                        <span class="ms-auto text-secondary fw-normal" style="font-size: 12px;">
                            3 Item
                        </span>
                    </div>

                    <div class="detail-card-body p-2">

                        {{-- =====================================
                     PRODUK 01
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
        aria-labelledby="requestProduk1Label" aria-hidden="true" data-bs-backdrop="static"
        data-bs-keyboard="false">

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
@endsection


@push('styles')
    <style>
        /* =========================
                                                                                                                                                                               CONTAINER
                                                                                                                                                                            ========================= */

        .detail-pesanan {
            --detail-primary: #2563eb;
            --detail-border: #e2e8f0;
            --detail-muted: #64748b;
            --detail-text: #1e293b;

            display: flex;
            flex-direction: column;
            gap: 12px;

            width: 100%;
            max-width: 100%;
            min-width: 0;

            color: var(--detail-text);
            font-size: 12px;
        }

        .detail-pesanan * {
            box-sizing: border-box;
        }


        /* =========================
                                                                                                                                                                               HEADER HALAMAN
                                                                                                                                                                            ========================= */

        .detail-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 2px;
        }

        .detail-heading-left,
        .detail-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .detail-title {
            font-size: 18px;
            font-weight: 600;
            margin: 0 4px;
        }


        /* =========================
                                                                                                                                                                               BUTTON
                                                                                                                                                                            ========================= */

        .detail-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;

            min-height: 30px;
            padding: 5px 10px;

            border: 1px solid transparent;
            border-radius: 5px;

            font-size: 11px;
            font-weight: 500;
            text-decoration: none;
            white-space: nowrap;

            cursor: pointer;
            transition: background .15s ease;
        }

        .detail-btn-primary {
            background: #2563eb;
            color: #fff;
        }

        .detail-btn-primary:hover {
            background: #1d4ed8;
            color: #fff;
        }

        .detail-btn-secondary {
            background: #fff;
            border-color: var(--detail-border);
            color: #475569;
        }

        .detail-btn-secondary:hover {
            background: #f8fafc;
            color: #2563eb;
        }

        .detail-btn-warning {
            background: #fffbeb;
            border-color: #fde68a;
            color: #92400e;
        }

        .detail-btn-warning:hover {
            background: #fef3c7;
        }


        /* =========================
                                                                                                                                                                               STATUS
                                                                                                                                                                            ========================= */

        .detail-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;

            min-width: 100px;
            min-height: 28px;
            padding: 5px 12px;

            border-radius: 5px;

            font-size: 11px;
            font-weight: 600;
        }

        .detail-pesanan .status-proses {
            background: #fef3c7;
            border: 1px solid #fde68a;
            color: #92400e;
        }

        .detail-pesanan .status-kirim {
            background: #dbeafe;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
        }

        .detail-pesanan .status-selesai {
            background: #dcfce7;
            border: 1px solid #bbf7d0;
            color: #15803d;
        }

        .detail-pesanan .status-batal {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }


        /* =========================
                                                                                                                                                                               CARD
                                                                                                                                                                            ========================= */

        .detail-card {
            width: 100%;
            min-width: 0;

            background: #fff;
            border: 1px solid var(--detail-border);
            border-radius: 7px;
        }

        .detail-card-header {
            display: flex;
            align-items: center;
            gap: 8px;

            min-height: 38px;
            padding: 10px 14px;

            border-bottom: 1px solid var(--detail-border);

            font-size: 13px;
            font-weight: 600;
        }

        .detail-card-header i {
            font-size: 15px;
            color: var(--detail-primary);
        }

        .product-section-card {
            overflow: hidden;
        }

        .product-section-header {
            background: linear-gradient(105deg, #dbeafe 0%, #eff6ff 45%, #ffffff 100%);
            border-bottom-color: #bfdbfe;
            color: #1d4ed8;
        }

        .product-section-header i,
        .product-section-header span,
        .product-section-header .detail-muted,
        .product-section-header .text-secondary {
            color: #2563eb !important;
        }

        .detail-card-body {
            padding: 12px 14px;
        }

        .detail-muted {
            color: var(--detail-muted);
            font-size: 11px;
            font-weight: 400;
        }


        /* =========================
                                                                                                                                                                               GRID UTAMA
                                                                                                                                                                            ========================= */

        .detail-main-grid {
            display: grid;
            grid-template-columns:
                minmax(0, 2fr) minmax(0, 1fr);

            gap: 12px;
            align-items: stretch;
        }

        .detail-info-grid {
            display: grid;
            grid-template-columns:
                minmax(0, 1fr) minmax(0, 1fr);

            gap: 16px;
        }


        /* =========================
                                                                                                                                                                               INFORMASI PESANAN
                                                                                                                                                                            ========================= */

        .detail-info-row {
            display: grid;
            grid-template-columns: 40% minmax(0, 1fr);
            align-items: center;
            gap: 6px;

            min-height: 32px;
            padding: 6px 0;

            border-bottom: 1px solid #edf1f5;
        }

        .detail-info-row:last-child {
            border-bottom: 0;
        }

        .detail-label {
            color: var(--detail-muted);
            font-size: 12px;
        }

        .detail-value {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;

            min-width: 0;

            font-size: 12px;
            overflow-wrap: anywhere;
        }

        .detail-value strong {
            font-weight: 600;
            color: #1e293b;
        }

        .detail-value i {
            color: var(--detail-muted);
        }


        /* =========================
                                                                                                                                                                               COPY BUTTON
                                                                                                                                                                            ========================= */

        .detail-copy {
            display: inline-flex;
            align-items: center;
            justify-content: center;

            width: 25px;
            height: 25px;
            flex-shrink: 0;
            padding: 0;

            background: #f8fafc;
            border: 1px solid var(--detail-border);
            border-radius: 4px;

            font-size: 11px;
            color: #64748b;

            cursor: pointer;
        }

        .detail-copy:hover {
            background: #eff6ff;
            color: #2563eb;
            border-color: #bfdbfe;
        }


        /* =========================
                                                                                                                                                                               BADGE
                                                                                                                                                                            ========================= */

        .detail-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;

            padding: 4px 7px;

            border-radius: 4px;

            font-size: 10px;
            font-weight: 600;
        }

        .detail-badge i {
            color: inherit;
        }

        .badge-blue {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-success {
            background: #dcfce7;
            color: #15803d;
        }

        .detail-courier {
            display: inline-flex;
            align-items: center;
            gap: 5px;

            color: #e60012;
            font-weight: 700;
            font-style: italic;
        }


        /* =========================
                                                                                                                                                                               KEUANGAN
                                                                                                                                                                            ========================= */

        .detail-finance-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;

            min-height: 28px;
            padding: 5px 0;

            font-size: 12px;
        }

        .detail-finance-row strong {
            font-weight: 600;
        }

        .finance-total {
            margin-top: 5px;
            padding: 9px 0;

            border-top: 1px solid var(--detail-border);
            border-bottom: 1px solid var(--detail-border);

            font-weight: 600;
        }

        .finance-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));

            gap: 7px;
            margin-top: 12px;
        }

        .finance-box {
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 6px;

            min-width: 0;
            min-height: 60px;
            padding: 9px;

            background: #fff;
            border: 1px solid var(--detail-border);
            border-radius: 5px;
        }

        .finance-box span {
            color: var(--detail-muted);
            font-size: 10px;
        }

        .finance-box strong {
            font-size: 12px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }


        /* =========================
                                                                                                                                                                               ALAMAT PENGIRIMAN
                                                                                                                                                                            ========================= */

        .detail-address {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .detail-address-icon {
            display: flex;
            align-items: center;
            justify-content: center;

            width: 36px;
            height: 36px;
            flex-shrink: 0;

            background: #eff6ff;
            color: #2563eb;
            border-radius: 6px;
            font-size: 17px;
        }

        .detail-address-content {
            flex: 1;
            min-width: 0;
        }

        .detail-address-name {
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .detail-address-text {
            font-size: 12px;
            color: var(--detail-muted);
            line-height: 1.6;
            overflow-wrap: anywhere;
        }


        /* =========================
                                                                                                                                                                               PROSES PESANAN
                                                                                                                                                                            ========================= */

        .order-steps {
            display: flex;
            align-items: stretch;
            gap: 4px;
            width: 100%;
        }

        .order-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;

            flex: 1;
            min-width: 0;
            min-height: 48px;
            padding: 7px 15px;

            background: #f1f5f9;
            color: #94a3b8;

            clip-path: polygon(0 0,
                    calc(100% - 10px) 0,
                    100% 50%,
                    calc(100% - 10px) 100%,
                    0 100%,
                    10px 50%);
        }

        .order-step:first-child {
            clip-path: polygon(0 0,
                    calc(100% - 10px) 0,
                    100% 50%,
                    calc(100% - 10px) 100%,
                    0 100%);
        }

        .step-title {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;

            font-size: 10px;
            font-weight: 700;
            text-align: center;
        }

        .step-description {
            font-size: 10px;
            font-weight: 400;
            text-align: center;
        }

        .step-completed {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .step-completed .step-description {
            color: #475569;
        }

        .step-current {
            background: #2563eb;
            color: #fff;
        }


        /* =========================
                                                                                                                                                                               TABEL PRODUK
                                                                                                                                                                            ========================= */

        .detail-product-wrapper {
            width: 100%;
            min-width: 0;
        }

        .detail-product-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .detail-product-table th {
            background: #f8fafc;

            padding: 10px 12px;

            border-bottom: 1px solid var(--detail-border);

            color: #475569;
            font-size: 10px;
            font-weight: 700;
            text-align: left;
        }

        .detail-product-table td {
            padding: 12px;

            border-bottom: 1px solid #edf1f5;

            font-size: 12px;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .detail-product-name {
            color: #1e293b;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.5;
        }

        .detail-product-subtitle {
            color: var(--detail-muted);
            font-size: 11px;
            margin-top: 3px;
        }

        .detail-sku {
            display: inline-block;
            padding: 4px 6px;

            background: #f8fafc;
            border: 1px solid var(--detail-border);
            border-radius: 4px;

            font-size: 10px;
            font-weight: 600;
        }

        .detail-qty {
            display: inline-flex;
            align-items: center;
            justify-content: center;

            min-width: 23px;
            min-height: 23px;

            background: #f1f5f9;
            border-radius: 4px;

            color: #475569;
            font-size: 11px;
            font-weight: 600;
        }

        .detail-product-table tfoot td {
            padding: 10px 12px;

            background: #f8fafc;
            border-bottom: 0;

            font-size: 11px;
            font-weight: 700;
        }


        /* =========================
                                                                                                                                                                               CATATAN
                                                                                                                                                                            ========================= */

        .detail-note {
            padding: 12px;

            background: #f8fafc;
            border: 1px solid var(--detail-border);
            border-radius: 5px;

            color: var(--detail-muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .detail-copy {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;

            width: 25px;
            height: 25px;
            padding: 0;

            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;

            color: #64748b;
            font-size: 12px;
            cursor: pointer;

            transition: all .15s ease;
        }

        .detail-copy:hover {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #2563eb;
        }

        /* TOOLTIP */
        .detail-copy::after {
            content: attr(data-tooltip);
            position: absolute;

            bottom: calc(100% + 7px);
            left: 50%;
            transform: translateX(-50%);

            padding: 5px 9px;
            border-radius: 4px;

            background: #1e293b;
            color: #fff;

            font-size: 10px;
            font-weight: 500;
            white-space: nowrap;

            opacity: 0;
            visibility: hidden;
            pointer-events: none;

            transition: opacity .15s ease;
            z-index: 100;
        }

        /* TAMPILKAN TOOLTIP */
        .detail-copy:hover::after,
        .detail-copy:focus-visible::after,
        .detail-copy.copied::after {
            opacity: 1;
            visibility: visible;
        }

        /* BERHASIL COPY */
        .detail-copy.copied {
            background: #f0fdf4;
            border-color: #86efac;
            color: #16a34a;
        }

        .detail-copy.copied::after {
            background: #16a34a;
            color: #fff;
        }

        /* =========================
                                                                                                                           DOKUMENTASI PESANAN
                                                                                                                        ========================= */

        .documentation-section {
            padding: 12px 0;
            border-bottom: 1px solid var(--detail-border);
        }

        .documentation-section:first-child {
            padding-top: 0;
        }

        .documentation-section:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }

        /* HEADER */

        .documentation-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 10px;
        }

        .documentation-title {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
        }

        .documentation-title i {
            font-size: 14px;
            color: #64748b;
        }

        .documentation-count {
            padding: 3px 8px;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            background: #f8fafc;
            color: #64748b;
            font-size: 10px;
        }

        /* GALERI FOTO */

        .documentation-photos {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        /* THUMBNAIL FOTO */

        .documentation-photo {
            position: relative;
            display: block;
            width: 100px;
            height: 100px;
            padding: 0;
            overflow: hidden;

            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 5px;

            cursor: zoom-in;
            transition: border-color .2s ease;
        }

        .documentation-photo img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .2s ease;
        }

        .documentation-photo:hover {
            border-color: #2563eb;
        }

        .documentation-photo:hover img {
            transform: scale(1.05);
        }

        /* ICON ZOOM */

        .documentation-zoom {
            position: absolute;
            inset: 0;

            display: flex;
            align-items: center;
            justify-content: center;

            background: rgba(15, 23, 42, .35);
            color: #fff;
            font-size: 20px;

            opacity: 0;
            transition: opacity .2s ease;
        }

        .documentation-photo:hover .documentation-zoom,
        .documentation-photo:focus-visible .documentation-zoom {
            opacity: 1;
        }

        /* NOMOR FOTO */

        .documentation-number {
            position: absolute;
            bottom: 5px;
            right: 5px;

            padding: 2px 6px;
            border-radius: 3px;

            background: rgba(15, 23, 42, .65);
            color: #fff;
            font-size: 10px;
        }

        /* JIKA FOTO KOSONG */

        .documentation-empty {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;

            width: 100%;
            min-height: 65px;
            padding: 12px;

            background: #f8fafc;
            border: 1px dashed #e2e8f0;
            border-radius: 5px;

            font-size: 11px;
            color: #94a3b8;
        }

        .documentation-empty i {
            font-size: 18px;
        }

        /* =========================
                           BUKTI REQUEST & KOMPLAIN
                        ========================= */

        .reqfoto-panel {
            border: 1px solid #bfdbfe;
            background: linear-gradient(145deg, #eff6ff 0%, #e0ecff 100%) !important;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .65);
        }

        .reqfoto-panel-heading {
            display: flex;
            align-items: center;
            gap: 4px;
            letter-spacing: .15px;
        }

        .reqfoto-panel-heading i {
            font-size: 13px;
        }

        .reqfoto-count {
            margin-left: auto;
            padding: 2px 6px;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            background: rgba(255, 255, 255, .7);
            color: #2563eb;
            font-size: 9px;
            font-weight: 700;
        }

        .reqfoto-thumb,
        .reqfoto-more {
            width: 38px !important;
            height: 42px !important;
            transition: transform .18s ease, box-shadow .18s ease, opacity .18s ease;
        }

        .reqfoto-thumb {
            cursor: zoom-in;
            border: 1px solid rgba(37, 99, 235, .18);
        }

        .reqfoto-thumb:hover,
        .reqfoto-more:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(37, 99, 235, .2);
        }

        .reqfoto-more {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(145deg, #2563eb, #1d4ed8) !important;
            font-size: 11px !important;
            font-weight: 700;
        }

        .reqfoto-more:hover {
            background: linear-gradient(145deg, #1d4ed8, #1e40af) !important;
        }

        .complaint-card {
            overflow: hidden;
        }

        .complaint-header {
            background: linear-gradient(90deg, #fff7f7 0%, #fff 75%);
        }

        .complaint-header>i {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: #fee2e2;
        }

        .complaint-count {
            padding: 5px 9px;
            border: 1px solid #fecaca;
            border-radius: 999px;
            font-size: 10px;
        }

        .complaint-summary {
            background: linear-gradient(135deg, #fff7f7 0%, #fff 100%);
            box-shadow: 0 4px 12px rgba(185, 28, 28, .05);
        }

        .complaint-cover,
        .complaint-thumb,
        .complaint-video-thumb img {
            border: 1px solid #fecaca;
            cursor: zoom-in;
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .complaint-cover:hover,
        .complaint-thumb:hover,
        .complaint-video-thumb:hover img {
            transform: translateY(-2px);
            box-shadow: 0 5px 12px rgba(185, 28, 28, .18);
        }

        .complaint-cover {
            width: 110px;
            height: 100px;
        }

        .complaint-summary-copy {
            min-width: 0;
            font-size: 12px;
        }

        .complaint-summary-title {
            color: #991b1b;
        }

        .complaint-summary-description {
            color: #475569;
            line-height: 1.55;
        }

        .complaint-summary-date {
            font-size: 11px;
        }

        .complaint-detail-button {
            border-radius: 999px;
            font-size: 11px !important;
            font-weight: 600;
        }

        .complaint-attachments {
            padding-top: 2px;
        }

        .complaint-attachments-title {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #334155;
            font-size: 12px;
        }

        .complaint-attachments-title::before {
            content: '\f4a5';
            font-family: 'bootstrap-icons';
            color: #ef4444;
            font-size: 14px;
        }

        .complaint-thumb,
        .complaint-video-thumb img {
            width: 64px !important;
            height: 64px !important;
            object-fit: cover;
        }

        .complaint-video-thumb {
            display: block;
            border-radius: 8px;
            overflow: hidden;
        }

        /* =========================
                           POPUP BUKTI TERPUSAT
                        ========================= */

        .photo-preview-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 999999;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(15, 23, 42, .52);
            overflow: auto;
            touch-action: none;
        }

        .photo-preview-dialog {
            display: flex;
            flex-direction: column;
            width: min(880px, calc(100vw - 32px));
            max-height: calc(100vh - 48px);
            overflow: hidden;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 18px 45px rgba(15, 23, 42, .2);
        }

        .photo-preview-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 16px;
            border-bottom: 1px solid #e5e7eb;
            color: #1f2937;
        }

        .photo-preview-heading {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .photo-preview-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            flex-shrink: 0;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            background: #f8fafc;
            color: #475569;
            font-size: 15px;
        }

        .photo-preview-title {
            font-size: 13px;
            font-weight: 600;
        }

        .photo-preview-subtitle {
            margin-top: 2px;
            color: #64748b;
            font-size: 10px;
        }

        .photo-preview-close,
        .evidence-close-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex-shrink: 0;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background: #fff;
            color: #334155;
            font-size: 11px;
            font-weight: 600;
            transition: background .15s ease, color .15s ease, border-color .15s ease;
        }

        .photo-preview-close {
            min-height: 32px;
            padding: 5px 10px;
        }

        .photo-preview-close:hover {
            border-color: #94a3b8;
            background: #f8fafc;
            color: #1f2937;
        }

        .photo-preview-stage {
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            min-height: 260px;
            max-height: calc(100vh - 112px);
            padding: 18px;
            overflow: hidden;
            background: #f8fafc;
        }

        .photo-preview-loader,
        .gallery-image-loader {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #2563eb;
            font-size: 11px;
        }

        .photo-preview-loader {
            position: absolute;
            inset: 0;
            z-index: 1;
        }

        .photo-preview-loader.is-hidden,
        .gallery-image-loader.is-hidden {
            display: none;
        }

        #photoPreviewImage {
            display: block;
            max-width: 100%;
            max-height: calc(100vh - 148px);
            width: auto;
            height: auto;
            object-fit: contain;
            cursor: zoom-in;
            user-select: none;
            touch-action: none;
            transform-origin: center center;
            will-change: transform;
            opacity: 0;
            transition: opacity .18s ease;
        }

        #photoPreviewImage.is-loaded {
            opacity: 1;
        }

        .evidence-modal-content {
            overflow: hidden;
            border: 1px solid #e5e7eb !important;
            border-radius: 8px !important;
            box-shadow: 0 16px 40px rgba(15, 23, 42, .16);
        }

        .evidence-modal-header {
            border-bottom: 1px solid #e5e7eb;
            background: #fff;
        }

        .evidence-modal-header .fw-semibold {
            color: #1f2937;
        }

        .evidence-close-button {
            min-height: 30px;
            padding: 5px 10px;
        }

        .evidence-close-button:hover {
            border-color: #94a3b8;
            background: #f1f5f9;
            color: #0f172a;
        }

        .evidence-modal-body {
            max-height: min(70vh, 560px);
            overflow-y: auto;
        }

        .evidence-modal-body img {
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .evidence-modal-body img:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 12px rgba(15, 23, 42, .12);
        }

        .request-gallery-modal .modal-dialog {
            width: calc(100% - 32px);
            max-width: 760px;
            min-height: auto;
            margin: 0 auto;
        }

        .request-gallery-modal.modal {
            position: fixed !important;
            inset: 0 !important;
            width: 100vw !important;
            max-width: none !important;
            height: 100vh !important;
            max-height: none !important;
            margin: 0 !important;
            overflow: hidden !important;
            background: transparent !important;
            box-shadow: none !important;
            border: 0 !important;
            border-radius: 0 !important;
        }

        .request-gallery-modal.modal.show {
            display: grid !important;
            place-items: center;
            padding: 16px !important;
        }

        .request-gallery-modal.modal.show > .modal-dialog {
            display: block;
            width: min(760px, calc(100vw - 32px));
            max-width: 760px;
            height: auto !important;
            min-height: 0;
            max-height: calc(100vh - 32px);
            margin: 0 !important;
        }

        .request-gallery-modal .modal-content {
            max-height: calc(100vh - 32px);
            overflow: hidden;
        }

        .request-gallery-modal .modal-body {
            max-height: calc(100vh - 130px);
            overflow-y: auto;
        }

        .request-gallery-modal .evidence-modal-content {
            border-color: #bfdbfe !important;
            background: #eff6ff;
        }

        .request-gallery-modal .evidence-modal-header {
            background: linear-gradient(105deg, #dbeafe 0%, #eff6ff 46%, #fff 100%);
            border-bottom-color: #bfdbfe;
        }

        .request-gallery-modal .evidence-modal-header .fw-semibold {
            color: #1d4ed8;
        }

        .request-gallery-modal .evidence-modal-body {
            background: linear-gradient(180deg, #eff6ff 0%, #f8fafc 100%);
        }

        .request-gallery-modal .evidence-modal-body .ratio {
            position: relative;
            overflow: hidden;
            padding: 3px;
            border: 1px solid #bfdbfe;
            border-radius: 7px;
            background: rgba(255, 255, 255, .72);
        }

        .request-gallery-modal .evidence-modal-body .ratio img {
            border: 0 !important;
            border-radius: 5px !important;
            opacity: 0;
            transition: opacity .18s ease;
        }

        .request-gallery-modal .evidence-modal-body .ratio img.is-loaded {
            opacity: 1;
        }

        .request-gallery-modal .gallery-image-loader {
            position: absolute;
            inset: 0;
            z-index: 1;
            background: rgba(248, 250, 252, .88);
        }

        .video-preview-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 280px;
            gap: 8px;
            border: 1px dashed #d1d5db;
            border-radius: 6px;
            background: #f8fafc;
            color: #475569;
        }

        .video-preview-placeholder i {
            font-size: 38px;
            color: #64748b;
        }

        .video-preview-placeholder span {
            font-size: 14px;
            font-weight: 600;
        }

        .video-preview-placeholder small {
            color: #64748b;
            font-size: 11px;
        }

        .complaint-modal-content {
            border-color: #e5e7eb !important;
        }

        .complaint-modal-header {
            background: #fff;
        }

        .complaint-modal-header .fw-semibold {
            color: #1f2937;
        }

        .complaint-modal-body {
            line-height: 1.55;
        }

        /* PREVIEW MODAL */

        .document-preview-image {
            display: block;
            max-width: 100%;
            max-height: 75vh;
            object-fit: contain;
            margin: auto;
        }

        /* RESPONSIVE */

        @media (max-width: 768px) {
            .documentation-photo {
                width: 80px;
                height: 80px;
            }

            .documentation-photos {
                gap: 6px;
            }
        }

        /* =========================
                                                                                                                                                                               RESPONSIVE
                                                                                                                                                                            ========================= */

        @media (max-width: 1200px) {

            .detail-main-grid {
                grid-template-columns: minmax(0, 1fr);
            }

        }

        @media (max-width: 768px) {

            .detail-heading-left {
                width: 100%;
            }

            .detail-title {
                font-size: 16px;
            }

            .detail-actions {
                width: 100%;
            }

            .detail-info-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 8px;
            }

            .detail-card-body {
                padding: 10px;
            }

            .order-steps {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 6px;
            }

            .order-step,
            .order-step:first-child {
                clip-path: none;
                border-radius: 5px;
            }

            .finance-box {
                padding: 7px;
            }

            .detail-product-table thead {
                display: none;
            }

            .detail-product-table,
            .detail-product-table tbody {
                display: block;
                width: 100%;
            }

            .detail-product-table tbody tr {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 4px;
                padding: 10px;
                border-bottom: 1px solid var(--detail-border);
            }

            .detail-product-table tbody td {
                padding: 5px;
                border: 0;
            }

            .detail-product-table tbody td:nth-child(3) {
                grid-column: 1 / -1;
            }

            .detail-product-table tbody td:nth-child(4)::before {
                content: "Qty: ";
            }

            .detail-product-table tbody td:nth-child(5)::before {
                content: "HPP: ";
            }

            .detail-product-table tbody td:nth-child(6)::before {
                content: "Harga: ";
            }

            .detail-product-table tbody td:nth-child(7)::before {
                content: "Subtotal: ";
            }

            .detail-product-table tfoot {
                display: block;
            }

            .detail-product-table tfoot tr {
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
        }

        .detail-value .deadline-badge {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            min-width: 115px;
            padding: 5px 14px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.5px;
            line-height: 1.5;
            border-radius: 3px;
            transform: skewX(-15deg);
            white-space: nowrap;
        }

        .detail-value .deadline-badge>span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transform: skewX(15deg);
            color: inherit !important;
        }

        .detail-value .deadline-badge i {
            font-size: 12px;
            color: inherit !important;
        }
    </style>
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

            image.addEventListener('load', markLoaded, { once: true });
            image.addEventListener('error', function() {
                loader.classList.add('is-hidden');
            }, { once: true });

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
