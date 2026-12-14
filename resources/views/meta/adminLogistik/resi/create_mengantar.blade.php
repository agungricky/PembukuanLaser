@extends('meta.layout.index')
@section('content')
    @php
        $oldOrders = old('orders', []);

        $pickupAddressParts = collect([
            data_get($pickupAddress ?? null, 'PICKUP_ADDRESS'),
            data_get($pickupAddress ?? null, 'PICKUP_SUBDISTRICT'),
            data_get($pickupAddress ?? null, 'PICKUP_DISTRICT'),
            data_get($pickupAddress ?? null, 'PICKUP_CITY'),
            data_get($pickupAddress ?? null, 'PICKUP_REGION'),
            data_get($pickupAddress ?? null, 'PICKUP_ZIP'),
        ])
            ->filter(fn($part) => filled($part))
            ->implode(', ');
        $pickupSchedules = collect($pickupSchedules ?? []);
        $adaJadwalPickupAktif = $pickupSchedules->isNotEmpty();
        $selectedPickupScheduleId = old('pickup_schedule_id', data_get($pickupSchedules, '0.id', 'custom'));
        $selectedPickupDays = old('pickup_days', $pickupDays ?? 2);
        $selectedPickupTime = old('pickup_time', $pickupTime ?? '19:00');
        $selectedPickupVolume = old('pickup_volume', 'volumeMotor');
    @endphp

    <div class="mengantar-page">
        {{-- Title --}}
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <a href="{{ route('meta.kelolaResi', ['proses' => 'pengajuan']) }}"
                        class="btn btn-light btn-sm rounded-circle" aria-label="Kembali">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    <h5 class="mb-0 fw-semibold">Create Pesanan Mengantar</h5>
                </div>
                <p class="text-muted small mb-0 ms-5">
                    Lengkapi detail pengiriman sebelum pesanan dikirim ke Mengantar.
                </p>
            </div>

            <div class="d-flex gap-2">
                <span class="badge text-bg-light border px-3 py-2">
                    <i class="bi bi-calendar2-check me-1 text-primary"></i>
                    Pickup
                    <span id="pickupDateBadge">
                        {{ $pickupDate ? \Carbon\Carbon::parse($pickupDate)->translatedFormat('d M Y') : 'Belum tersedia' }}
                    </span>
                </span>
                <span class="badge text-bg-primary px-3 py-2" id="activeOrderBadge">
                    {{ $orders->count() }} pesanan
                </span>
            </div>
        </div>

        @if (session('error'))
            <div class="alert alert-danger d-flex align-items-start gap-2 small" role="alert">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        @if ($orders->isEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <div class="display-6 text-muted mb-3">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <h6 class="fw-semibold">Belum ada pesanan untuk dibuatkan resi</h6>
                    <p class="text-muted small mb-3">
                        Pilih pesanan dari halaman Perlu Resi terlebih dahulu.
                    </p>
                    <a href="{{ route('meta.kelolaResi', ['proses' => 'pengajuan']) }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i>
                        Kembali ke Perlu Resi
                    </a>
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('meta.mengantar.store') }}" id="mengantarForm">
                @csrf

                <div class="row g-3">
                    {{-- Form Dinamis --}}
                    <div class="col-xl-8">
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-body p-3 p-lg-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <h6 class="mb-1 fw-semibold">Detail pesanan & penerima</h6>
                                        <small class="text-muted">Data dari pesanan bisa dikoreksi sebelum dikirim.</small>
                                    </div>
                                    <div class="d-flex flex-column align-items-end gap-1">
                                        <span class="text-muted small">{{ $orders->count() }} order dipilih</span>
                                        <label class="verify-all-control small"
                                            title="Tandai semua order aktif sudah diverifikasi">
                                            <input class="form-check-input mt-0" type="checkbox" id="verifyAllOrders">
                                            <span>Verifikasi semua</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="vstack gap-3">
                                    @foreach ($orders as $index => $order)
                                        @php
                                            $address = $order->customer_address;
                                            $products = collect($order->pesanan_per_produk);
                                            $productName = $products
                                                ->map(
                                                    fn($product) => trim(
                                                        $product->nama_produk .
                                                            ($product->variasi ? ' - ' . $product->variasi : ''),
                                                    ),
                                                )
                                                ->filter()
                                                ->join(', ');
                                            $quantity = max(1, (int) $products->sum('jumlah'));
                                            $orderInput = $oldOrders[$index] ?? [];
                                        @endphp

                                        @php
                                            $verified = old("orders.$index.verified", $orderInput['verified'] ?? false);
                                        @endphp

                                        <div class="order-card border rounded-3 p-3 {{ $verified ? 'is-verified' : '' }}"
                                            data-index="{{ $index }}">

                                            {{-- HeaderCard --}}
                                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="order-number">{{ $index + 1 }}</span>
                                                    <div>
                                                        <div class="fw-semibold">{{ $order->no_pesanan }}</div>
                                                        <small class="text-muted">
                                                            {{ $order->nama_pembeli ?: 'Nama penerima belum diisi' }}
                                                            <span class="mx-1">•</span>
                                                            {{ $quantity }} item
                                                        </small>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-danger remove-order"
                                                    title="Keluarkan dari pengajuan">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </div>
                                            <input type="hidden" name="orders[{{ $index }}][no_pesanan]"
                                                value="{{ $order->no_pesanan }}">
                                            <input type="hidden" class="destination-id"
                                                name="orders[{{ $index }}][destination_id]"
                                                value="{{ old("orders.$index.destination_id", $address?->id_alamat_mengantar) }}">

                                            <div class="order-fields">
                                                {{-- Info Pembeli --}}
                                                <section class="detail-section">
                                                    <div class="detail-section-heading">
                                                        <span class="detail-section-icon">
                                                            <i class="bi bi-person"></i>
                                                        </span>
                                                        <div>
                                                            <div class="detail-section-title">Pembeli</div>
                                                            <small class="detail-section-help">Informasi penerima dan alamat
                                                                tujuan</small>
                                                        </div>
                                                    </div>
                                                    <div class="row g-3">
                                                        {{-- Nama Pembeli --}}
                                                        <div class="col-md-6">
                                                            <label class="form-label small fw-semibold">Nama
                                                                penerima</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_name]"
                                                                value="{{ old("orders.$index.receiver_name", $order->nama_pembeli) }}"
                                                                required>
                                                        </div>

                                                        {{-- No HP --}}
                                                        <div class="col-md-6">
                                                            <label class="form-label small fw-semibold">Nomor HP
                                                                penerima</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_phone]"
                                                                value="{{ old("orders.$index.receiver_phone", $address?->phone) }}"
                                                                placeholder="08xxxxxxxxxx" required>
                                                        </div>

                                                        {{-- Alamat Lengkap --}}
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Alamat
                                                                lengkap</label>
                                                            <textarea class="form-control form-control-sm" rows="1" name="orders[{{ $index }}][receiver_address]"
                                                                required>{{ old("orders.$index.receiver_address", $address?->alamat_lengkap) }}</textarea>
                                                        </div>

                                                        {{-- Provinsi --}}
                                                        <div class="col-12 col-md-4 address-region-field">
                                                            <label class="form-label small fw-semibold text-muted mb-1">Provinsi</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_province]"
                                                                value="{{ old("orders.$index.receiver_province", $address?->provinsi) }}">
                                                        </div>

                                                        {{-- Kabupaten / Kota --}}
                                                        <div class="col-12 col-md-4 address-region-field">
                                                            <label class="form-label small fw-semibold text-muted mb-1">Kabupaten / kota</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_city]"
                                                                value="{{ old("orders.$index.receiver_city", $address?->kabupaten_kota) }}">
                                                        </div>

                                                        {{-- Kecamatan --}}
                                                        <div class="col-12 col-md-4 address-region-field">
                                                            <label class="form-label small fw-semibold text-muted mb-1">Kecamatan</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_district]"
                                                                value="{{ old("orders.$index.receiver_district", $address?->kecamatan) }}">
                                                        </div>

                                                        <div class="w-100 d-none d-md-block address-region-break"></div>

                                                        {{-- Desa / Kelurahan --}}
                                                        <div class="col-12 col-md-8 address-region-field">
                                                            <label class="form-label small fw-semibold text-muted mb-1">Desa / kelurahan</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_subdistrict]"
                                                                value="{{ old("orders.$index.receiver_subdistrict", $address?->desa) }}">
                                                        </div>

                                                        {{-- Kode POS --}}
                                                        <div class="col-12 col-md-4 address-region-field">
                                                            <label class="form-label small fw-semibold text-muted mb-1">Kode pos</label>
                                                            <input type="text" inputmode="numeric" maxlength="5"
                                                                class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][kodepos]"
                                                                value="{{ old("orders.$index.kodepos", $address?->kodepos) }}"
                                                                placeholder="5 digit">
                                                        </div>

                                                        <div class="col-12">
                                                            <small class="text-muted" data-destination-status>
                                                                <i class="bi bi-search me-1"></i>Wilayah tujuan akan dicari
                                                                otomatis dari data alamat.
                                                            </small>
                                                        </div>

                                                    </div>
                                                </section>

                                                {{-- Detail Per Produk --}}
                                                <section class="detail-section">
                                                    <div class="detail-section-heading">
                                                        <span class="detail-section-icon"><i
                                                                class="bi bi-box-seam"></i></span>
                                                        <div>
                                                            <div class="detail-section-title">Pesanan</div>
                                                            <small class="detail-section-help">Detail barang yang akan
                                                                dikirim</small>
                                                        </div>
                                                    </div>

                                                    <div class="row g-3">
                                                        <div class="col-12">
                                                            @forelse ($products as $product)
                                                                <div
                                                                    class="d-flex align-items-center justify-content-between gap-3 py-2 border-bottom">
                                                                    <div class="flex-grow-1">
                                                                        <div class="small fw-semibold text-dark">
                                                                            {{ $product->nama_produk }}
                                                                        </div>
                                                                        <div class="small text-muted mt-1">
                                                                            {{ $product->sku ?? '-' }}
                                                                            &bull;
                                                                            {{ $product->variasi ?? '-' }}
                                                                        </div>
                                                                    </div>
                                                                    <span
                                                                        class="bg-light border rounded-2 px-3 py-1 small fw-semibold text-nowrap">
                                                                        &times; {{ $product->jumlah }}
                                                                    </span>
                                                                </div>
                                                            @empty
                                                                <div class="text-center text-muted small py-3">
                                                                    Tidak ada produk.
                                                                </div>
                                                            @endforelse
                                                        </div>
                                                    </div>
                                                </section>

                                                <section class="detail-section">
                                                    <div class="detail-section-heading">
                                                        <span class="detail-section-icon">
                                                            <i class="bi bi-wallet2"></i>
                                                        </span>
                                                        <div>
                                                            <div class="detail-section-title">Pembayaran &amp; pengiriman
                                                            </div>
                                                            <small class="detail-section-help">Pembayaran, ongkos kirim,
                                                                dan pengantaran</small>
                                                        </div>
                                                    </div>

                                                    <div class="row g-3">
                                                        {{-- Metode Pembayaran --}}
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Pembayaran</label>
                                                            @php $paymentValue = old("orders.$index.payment_type", 'non_cod'); @endphp
                                                            <div class="row g-2">
                                                                <div class="col-6">
                                                                    <input type="radio" class="btn-check payment-radio"
                                                                        id="paymentCod{{ $index }}"
                                                                        name="orders[{{ $index }}][payment_type]"
                                                                        value="cod" @checked($paymentValue === 'cod')>
                                                                    <label
                                                                        class="btn btn-outline-primary payment-option w-100 py-2"
                                                                        for="paymentCod{{ $index }}">
                                                                        <i class="bi bi-cash-coin me-2"></i>COD
                                                                    </label>
                                                                </div>
                                                                <div class="col-6">
                                                                    <input type="radio" class="btn-check payment-radio"
                                                                        id="paymentNonCod{{ $index }}"
                                                                        name="orders[{{ $index }}][payment_type]"
                                                                        value="non_cod" @checked($paymentValue === 'non_cod')>
                                                                    <label
                                                                        class="btn btn-outline-primary payment-option w-100 py-2"
                                                                        for="paymentNonCod{{ $index }}">
                                                                        <i class="bi bi-wallet2 me-2"></i>Non-COD
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        {{-- Nilai Barang --}}
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Nilai barang
                                                                (Rp)</label>
                                                            @php $goodsValue = old("orders.$index.goods_value", $order->total_harga ?? 0); @endphp
                                                            <input type="text" inputmode="numeric"
                                                                class="form-control form-control-sm format-input format-rupiah money-field"
                                                                data-format="rupiah" autocomplete="off"
                                                                value="{{ $goodsValue !== null && $goodsValue !== '' ? 'Rp ' . number_format((float) $goodsValue, 0, ',', '.') : '' }}">
                                                            <input type="hidden" class="format-raw"
                                                                name="orders[{{ $index }}][goods_value]"
                                                                value="{{ $goodsValue }}">
                                                        </div>

                                                        {{-- Berat Paket --}}
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Berat paket</label>
                                                            <div class="input-group input-group-sm">
                                                                @php $weightValue = old("orders.$index.weight", 1); @endphp
                                                                <input type="text" inputmode="decimal"
                                                                    class="form-control format-input format-angka weight-display"
                                                                    data-format="angka" autocomplete="off"
                                                                    value="{{ $weightValue !== null && $weightValue !== '' ? rtrim(rtrim(number_format((float) $weightValue, 3, ',', '.'), '0'), ',') : '' }}"
                                                                    required>
                                                                <input type="hidden" class="format-raw"
                                                                    name="orders[{{ $index }}][weight]"
                                                                    value="{{ $weightValue }}">
                                                                <span class="input-group-text">kg</span>
                                                            </div>
                                                        </div>

                                                        {{-- Jumlah Produk --}}
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Jumlah
                                                                produk</label>
                                                            <div class="input-group input-group-sm">
                                                                @php $quantityValue = max(1, (int) $products->sum('jumlah')); @endphp
                                                                <input type="text" inputmode="numeric"
                                                                    class="form-control bg-light format-input format-angka quantity-display"
                                                                    data-format="angka" autocomplete="off"
                                                                    value="{{ number_format($quantityValue, 0, ',', '.') }}"
                                                                    readonly>
                                                                <input type="hidden" class="format-raw"
                                                                    name="orders[{{ $index }}][quantity]"
                                                                    value="{{ $quantityValue }}">
                                                                <span class="input-group-text">pcs</span>
                                                            </div>
                                                        </div>

                                                        {{-- Nilai COD --}}
                                                        <div
                                                            class="col-12 cod-value-wrap {{ $paymentValue !== 'cod' ? 'd-none' : '' }}">
                                                            <label class="form-label small fw-semibold">Nilai COD
                                                                (Rp)</label>
                                                            <input type="number" min="0"
                                                                class="form-control form-control-sm money-field cod-value"
                                                                name="orders[{{ $index }}][cod_value]"
                                                                value="{{ old("orders.$index.cod_value", $order->total_harga ?? 0) }}"
                                                                @disabled($paymentValue !== 'cod')>
                                                        </div>

                                                        {{-- Pilihan Ekspedisi --}}
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Pilih
                                                                ekspedisi</label>
                                                            @php
                                                                $courierAliases = [
                                                                    'J&T' => 'JT',
                                                                    'J&T Express' => 'JT',
                                                                    'Sap' => 'SAP',
                                                                    'SAP' => 'SAP',
                                                                    'SAP Express' => 'SAP',
                                                                    'SiCepat Express' => 'SiCepat',
                                                                    'ID Express' => 'iDexpress',
                                                                    'ID Express Indonesia' => 'iDexpress',
                                                                    'Pos Indonesia' => 'pos',
                                                                ];
                                                                $courierValue = old(
                                                                    "orders.$index.courier",
                                                                    $order->kurir ?? '',
                                                                );
                                                                $courierValue =
                                                                    $courierAliases[$courierValue] ?? $courierValue;
                                                                $courierOptions = [
                                                                    'JNE' => 'JNE',
                                                                    'SiCepat' => 'SiCepat',
                                                                    'SAP' => 'SAP Express',
                                                                    'iDexpress' => 'ID Express',
                                                                    'JT' => 'J&T',
                                                                    'lion' => 'Lion Parcel',
                                                                    'anteraja' => 'Anteraja',
                                                                    'pos' => 'Pos Indonesia',
                                                                    'spx' => 'SPX Express',
                                                                ];
                                                                $courierLogoUrls = collect($courierOptions)
                                                                    ->mapWithKeys(function ($label, $courier) {
                                                                        $relativePath =
                                                                            'images/courier/' .
                                                                            strtolower($courier) .
                                                                            '.png';
                                                                        $absolutePath = public_path($relativePath);

                                                                        return [
                                                                            $courier =>
                                                                                asset($relativePath) .
                                                                                '?v=' .
                                                                                (is_file($absolutePath)
                                                                                    ? filemtime($absolutePath)
                                                                                    : 1),
                                                                        ];
                                                                    })
                                                                    ->all();
                                                            @endphp

                                                            {{-- Select asli untuk kebutuhan form dan JavaScript --}}
                                                            <select class="courier-select visually-hidden"
                                                                name="orders[{{ $index }}][courier]"
                                                                aria-label="Pilih ekspedisi" required>
                                                                <option value="">Pilih kurir</option>
                                                                @foreach ($courierOptions as $courier => $label)
                                                                    <option value="{{ $courier }}"
                                                                        data-logo="{{ $courierLogoUrls[$courier] }}"
                                                                        @selected($courierValue === $courier)>
                                                                        {{ $label }}
                                                                    </option>
                                                                @endforeach
                                                            </select>

                                                            {{-- Tombol Ekspedisi --}}
                                                            <div class="courier-options d-flex flex-wrap gap-2"></div>

                                                            {{-- Pilihan Layanan --}}
                                                            <div class="courier-service-panel d-none rounded-3 p-3 mt-3">
                                                                <div class="small fw-semibold mb-2 courier-service-title">
                                                                    Pilih layanan ekspedisi
                                                                </div>
                                                                <div
                                                                    class="courier-service-options d-flex flex-wrap gap-2">
                                                                </div>
                                                                <input type="text"
                                                                    class="form-control form-control-sm courier-service-input"
                                                                    name="orders[{{ $index }}][service]"
                                                                    value="{{ old("orders.$index.service") }}"
                                                                    placeholder="Regular / EZ / Cargo">
                                                            </div>
                                                        </div>

                                                        {{-- Instruksi Pengiriman --}}
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">
                                                                Instruksi pengiriman
                                                                <span class="text-muted fw-normal">(opsional)</span>
                                                            </label>
                                                            <textarea class="form-control form-control-sm" rows="2"
                                                                name="orders[{{ $index }}][delivery_instruction]"
                                                                placeholder="Tolong penerima dihubungi sebelum paket diantar.">{{ old("orders.$index.delivery_instruction") }}</textarea>
                                                        </div>

                                                        {{-- Barang Berbahaya --}}
                                                        <div class="col-12">
                                                            <label
                                                                class="d-flex align-items-center gap-3 border rounded-3 bg-light p-3">
                                                                <i
                                                                    class="bi bi-exclamation-triangle-fill text-warning fs-4"></i>
                                                                <span class="flex-grow-1">
                                                                    <span class="d-block small fw-semibold">
                                                                        Tandai sebagai Barang Berbahaya
                                                                    </span>
                                                                    <small class="d-block text-muted">
                                                                        Mengantar akan menampilkan opsi full darat yang tersedia.
                                                                    </small>
                                                                </span>
                                                                <span class="form-check form-switch m-0">
                                                                    <input class="form-check-input" type="checkbox"
                                                                        role="switch"
                                                                        name="orders[{{ $index }}][dangerous_goods]"
                                                                        value="1" @checked(old("orders.$index.dangerous_goods", $order->barang_berbahaya ?? false))>
                                                                </span>
                                                            </label>
                                                        </div>

                                                        {{-- Rincian Pembayaran --}}
                                                        <div class="col-12">
                                                            <div class="shipping-estimate bg-light rounded-3 p-3"
                                                                data-shipping-estimate>
                                                                <div class="small fw-semibold mb-3">
                                                                    Rincian Pembayaran
                                                                </div>
                                                                <div class="small text-muted mb-3"
                                                                    data-shipping-estimate-message>
                                                                    Lengkapi wilayah tujuan dan berat untuk memuat pilihan
                                                                    ekspedisi dari Mengantar.
                                                                </div>
                                                                <div class="shipping-breakdown border-top pt-2"
                                                                    data-shipping-breakdown>
                                                                    <div class="shipping-breakdown-row"
                                                                        data-shipping-breakdown-row="base">
                                                                        <span>Biaya Pengiriman</span>
                                                                        <strong data-shipping-base>Belum dihitung</strong>
                                                                    </div>
                                                                    <div class="shipping-breakdown-row d-none"
                                                                        data-shipping-breakdown-row="discount">
                                                                        <span data-shipping-discount-label>Diskon Pengiriman</span>
                                                                        <strong class="text-danger" data-shipping-discount>-Rp0</strong>
                                                                    </div>
                                                                    <div class="shipping-breakdown-row d-none"
                                                                        data-shipping-breakdown-row="extra-discount">
                                                                        <span data-shipping-extra-discount-label>Extra Discount</span>
                                                                        <strong class="text-danger" data-shipping-extra-discount>-Rp0</strong>
                                                                    </div>
                                                                    <div class="shipping-breakdown-row shipping-breakdown-total">
                                                                        <span>Total Pembayaran</span>
                                                                        <strong class="text-primary text-nowrap"
                                                                            data-shipping-estimate-value>Belum dihitung</strong>
                                                                    </div>
                                                                </div>
                                                                <div class="shipping-saving-message d-none"
                                                                    data-shipping-saving-message role="status">
                                                                    <span aria-hidden="true">🎉</span>
                                                                    <span>Yay, kamu hemat <strong
                                                                            data-shipping-saving-value>Rp0</strong></span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </section>


                                            </div>

                                            <label class="verification-control"
                                                title="Kunci field pesanan yang sudah diverifikasi">
                                                <span class="verification-control__check">
                                                    <input class="verified-checkbox" type="checkbox"
                                                        name="orders[{{ $index }}][verified]" value="1"
                                                        {{ $verified ? 'checked' : '' }}>
                                                    <span class="verification-box" aria-hidden="true">
                                                        <i class="bi bi-check-lg"></i>
                                                    </span>
                                                </span>
                                                <span class="verification-copy">
                                                    <strong
                                                        class="verification-title">{{ $verified ? 'Pesanan sudah diverifikasi' : 'Tandai sudah diverifikasi' }}</strong>
                                                    <small
                                                        class="verification-description">{{ $verified ? 'Field terkunci dan siap diproses.' : 'Pastikan seluruh data pesanan sudah sesuai.' }}</small>
                                                </span>
                                                <span
                                                    class="verification-status">{{ $verified ? 'Terverifikasi' : 'Belum diverifikasi' }}</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Ringkasan --}}
                    <div class="col-xl-4">
                        {{-- Alamat Pickup --}}
                        <div class="card border-0 shadow-sm mb-3 pickup-address-card">
                            <div class="card-body p-3 p-lg-4">
                                <div class="pickup-address-section {{ $pickupAddress ? 'pickup-address-clickable open-pickup-modal' : '' }}"
                                    id="pickupAddressSection"
                                    @if ($pickupAddress) role="button" tabindex="0" data-mode="edit" @endif>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="summary-icon pickup-summary-icon"><i
                                                    class="bi bi-geo-alt-fill"></i></span>
                                            <div>
                                                <h6 class="mb-0 fw-semibold">Alamat Pickup Mengantar</h6>
                                                <small class="text-muted">Lokasi resmi pengambilan paket</small>
                                            </div>
                                        </div>
                                        @if (!$pickupAddress)
                                            <button type="button" class="btn btn-sm pickup-action open-pickup-modal"
                                                data-mode="add">
                                                <i class="bi bi-plus-lg me-1"></i>Tambah alamat
                                            </button>
                                        @endif
                                    </div>

                                    @if ($pickupAddress)
                                        <div class="small fw-semibold mb-1 pickup-address-name">
                                            {{ data_get($pickupAddress, 'PICKUP_NAME', 'Lokasi pickup') }}
                                        </div>
                                        <div class="small text-muted pickup-address-text">
                                            {{ $pickupAddressParts ?: 'Detail alamat belum tersedia.' }}
                                        </div>
                                    @else
                                        <div class="pickup-address-empty small text-muted">
                                            <i class="bi bi-info-circle me-1"></i>
                                            Belum ada alamat pickup yang aktif.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Pengaturan Pickup --}}
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-body p-3 p-lg-4">
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <span class="summary-icon">
                                        <i class="bi bi-sliders"></i>
                                    </span>
                                    <div>
                                        <h6 class="mb-0 fw-semibold">Pengaturan pickup</h6>
                                        <small class="text-muted">Diambil langsung dari data Mengantar</small>
                                    </div>
                                </div>

                                @if ($adaJadwalPickupAktif)
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold" for="pickupScheduleId">Jadwal aktif
                                            Mengantar</label>
                                        <div class="input-group input-group-sm">
                                            <select class="form-select" id="pickupScheduleId" name="pickup_schedule_id">
                                                @foreach ($pickupSchedules as $schedule)
                                                    @php
                                                        $tanggalJadwal = \Carbon\Carbon::parse(
                                                            $schedule['date'],
                                                        )->startOfDay();
                                                        $hariJadwal = max(
                                                            0,
                                                            now('Asia/Jakarta')
                                                                ->startOfDay()
                                                                ->diffInDays($tanggalJadwal, false),
                                                        );
                                                        $labelJadwal =
                                                            $tanggalJadwal->translatedFormat('d M Y') .
                                                            ' • ' .
                                                            $schedule['time'];
                                                    @endphp
                                                    <option value="{{ $schedule['id'] }}"
                                                        data-days="{{ $hariJadwal }}"
                                                        data-time="{{ $schedule['time'] }}"
                                                        {{ (string) $selectedPickupScheduleId === (string) $schedule['id'] ? 'selected' : '' }}>
                                                        {{ $labelJadwal }}
                                                    </option>
                                                @endforeach
                                                <option value="custom"
                                                    {{ $selectedPickupScheduleId === 'custom' ? 'selected' : '' }}>
                                                    Buat jadwal custom
                                                </option>
                                            </select>
                                            <button type="button" class="btn btn-outline-secondary"
                                                id="hapusPilihanPickup" title="Hapus pilihan jadwal aktif">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </div>
                                        <div class="form-text">Pilih jadwal lain atau pilih untuk membuat jadwal custom.
                                        </div>
                                    </div>
                                @endif

                                <div id="formJadwalCustom" @if ($adaJadwalPickupAktif && $selectedPickupScheduleId !== 'custom') class="d-none" @endif>
                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold" for="pickupDays">Jarak
                                                pickup</label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" class="form-control" id="pickupDays"
                                                    min="0" max="30" value="{{ $selectedPickupDays }}"
                                                    @if (!$adaJadwalPickupAktif || $selectedPickupScheduleId === 'custom') name="pickup_days" required @endif
                                                    @disabled($adaJadwalPickupAktif && $selectedPickupScheduleId !== 'custom')>
                                                <span class="input-group-text">hari</span>
                                            </div>
                                            <input type="hidden" id="pickupDaysHidden" name="pickup_days"
                                                value="{{ $selectedPickupDays }}" @disabled(!$adaJadwalPickupAktif || $selectedPickupScheduleId === 'custom') required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold" for="pickupTime">Jam
                                                pickup</label>
                                            <select class="form-select form-select-sm" id="pickupTime"
                                                @disabled($adaJadwalPickupAktif && $selectedPickupScheduleId !== 'custom')
                                                @if (!$adaJadwalPickupAktif || $selectedPickupScheduleId === 'custom') name="pickup_time" @endif>
                                                @foreach (['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'] as $waktu)
                                                    <option value="{{ $waktu }}"
                                                        {{ $selectedPickupTime === $waktu ? 'selected' : '' }}>
                                                        {{ $waktu }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" id="pickupTimeHidden" name="pickup_time"
                                                value="{{ $selectedPickupTime }}" @disabled(!$adaJadwalPickupAktif || $selectedPickupScheduleId === 'custom') required>
                                        </div>
                                    </div>

                                    <div class="form-text mb-3">
                                        Jadwal custom akan dibuat untuk
                                        <span id="jadwalCustomKeterangan">{{ $selectedPickupDays }} hari lagi pukul
                                            {{ $selectedPickupTime }}</span>.
                                    </div>
                                </div>

                                @if ($adaJadwalPickupAktif)
                                    <div id="jadwalAktifKeteranganContainer"
                                        class="alert alert-success d-flex align-items-center gap-3 rounded-3 py-3 px-3 mb-3 {{ $selectedPickupScheduleId === 'custom' ? 'd-none' : '' }}">
                                        <div class="bg-success bg-opacity-10 text-success rounded-3 p-2">
                                            <i class="bi bi-calendar-check fs-4"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="small fw-semibold text-success">Jadwal Pickup Aktif</div>
                                            <div id="jadwalAktifKeterangan" class="fw-bold text-dark">
                                                {{ \Carbon\Carbon::parse($pickupDate)->translatedFormat('d M Y') }}
                                                &bull; {{ $selectedPickupTime }} WIB
                                            </div>
                                            <div class="small text-muted">Menggunakan jadwal penjemputan yang tersedia.
                                            </div>
                                        </div>
                                        <i class="bi bi-check-circle-fill text-success fs-5"></i>
                                    </div>
                                @endif

                                <div>
                                    <label class="form-label small fw-semibold" for="pickupVolume">Jenis kendaraan
                                        pickup</label>
                                    <select class="form-select form-select-sm" id="pickupVolume" name="pickup_volume"
                                        disabled>
                                        @foreach (['volumeMotor' => 'Motor', 'volumeMobil' => 'Mobil', 'volumeTruck' => 'Truk'] as $volume => $label)
                                            <option value="{{ $volume }}"
                                                {{ $volume === 'volumeMotor' ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="pickup_volume" value="volumeMotor">
                                </div>
                            </div>
                        </div>

                        {{-- Ringkasan Pickup --}}
                        <div class="card border-0 shadow-sm sticky-xl-top" style="top: 1rem; z-index: 1;">
                            <div class="card-body p-3 p-lg-4">
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <span class="summary-icon"><i class="bi bi-truck"></i></span>
                                    <div>
                                        <h6 class="mb-0 fw-semibold">Ringkasan pengiriman</h6>
                                        <small class="text-muted">Akan diproses melalui Mengantar</small>
                                    </div>
                                </div>

                                <div class="summary-list small mb-3">
                                    <div><span>Pesanan aktif</span><strong
                                            id="summaryOrders">{{ $orders->count() }}</strong></div>
                                    <div><span>Total item</span><strong id="summaryItems">0</strong></div>
                                    <div><span>Total berat</span><strong><span id="summaryWeight">0</span> kg</strong>
                                    </div>
                                    <div>
                                        <span>Pickup</span><strong id="pickupDateSummary">
                                            {{ $pickupDate ? \Carbon\Carbon::parse($pickupDate)->format('d/m/Y') : 'Belum tersedia' }}
                                        </strong>
                                    </div>
                                </div>

                                <div class="alert alert-warning-subtle border-0 small mb-3">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Pastikan nomor HP, alamat, berat, dan nilai COD sudah benar. Data yang berhasil dibuat
                                    tidak bisa diedit dari Mengantar.
                                </div>

                                <button type="submit" class="btn btn-primary w-100" id="submitMengantar">
                                    <i class="bi bi-send me-1"></i>
                                    Buat Pesanan di Mengantar
                                </button>
                                <a href="{{ route('meta.kelolaResi', ['proses' => 'pengajuan']) }}"
                                    class="btn btn-light w-100 mt-2">
                                    Batal
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            {{-- Modal Alamat Pickup --}}
            <div class="modal fade" id="pickupAddressModal" tabindex="-1" aria-labelledby="pickupAddressModalLabel"
                aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content border-0 shadow">

                        <div class="modal-header">
                            <h5 class="modal-title fw-semibold" id="pickupAddressModalLabel">Tambah alamat pickup</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Tutup"></button>
                        </div>

                        <form id="pickupAddressForm">
                            <div class="modal-body">
                                <div class="alert alert-danger d-none small" id="pickupAddressAlert" role="alert">
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold" for="pickupName">Nama
                                            Perusahaan</label>
                                        <input type="text" class="form-control" id="pickupName" name="PICKUP_NAME"
                                            required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold" for="pickupPic">Nama penanggung
                                            jawab</label>
                                        <input type="text" class="form-control" id="pickupPic" name="PICKUP_PIC"
                                            required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold" for="pickupPicPhone">Nomor HP
                                            penanggung jawab</label>
                                        <input type="text" class="form-control" id="pickupPicPhone"
                                            name="PICKUP_PIC_PHONE" placeholder="08xxxxxxxxxx" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold" for="pickupAddress">Alamat lengkap
                                            pickup</label>
                                        <textarea class="form-control" id="pickupAddress" name="PICKUP_ADDRESS" rows="2" required
                                            placeholder="Nama jalan, nomor rumah, RT/RW, patokan"></textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold" for="pickupLocationSearch">Wilayah
                                            pickup</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="pickupLocationSearch"
                                                placeholder="Cari kota, kecamatan, desa, atau kode pos">
                                            <button type="button" class="btn pickup-action" id="searchPickupLocation">
                                                <i class="bi bi-search me-1"></i>Cari
                                            </button>
                                        </div>
                                        <input type="hidden" id="pickupAutofill" name="PICKUP_AUTOFILL" required>
                                        <div class="form-text" id="pickupLocationHint">
                                            Pilih salah satu hasil pencarian agar wilayah pickup tersimpan.
                                        </div>
                                        <div class="pickup-location-results mt-2" id="pickupLocationResults"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                @if ($pickupAddress)
                                    <button type="button" class="btn btn-outline-danger me-auto"
                                        id="deletePickupAddress">
                                        <i class="bi bi-trash me-1"></i>Hapus alamat
                                    </button>
                                @endif
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary" id="savePickupAddress">
                                    <i class="bi bi-check2 me-1"></i>Simpan alamat
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('styles')
    <link rel="stylesheet"
        href="{{ asset('css/Meta/pengajuan_mengantar.css') }}?v={{ filemtime(public_path('css/Meta/pengajuan_mengantar.css')) }}">
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {
            // Menampilkan pilihan ekspedisi beserta logo
            function tampilkanEkspedisi(card) {
                $(card).find('.courier-options').empty();

                $(card).find('.courier-select option').each(function() {
                    if (!$(this).val()) return;

                    $(card).find('.courier-options').append(
                        $('<button>', {
                            type: 'button',
                            class: 'courier-option'
                        })
                        .attr('data-courier', $(this).val())
                        .toggleClass('active', $(this).is(':selected'))
                        .attr('aria-pressed', $(this).is(':selected'))
                        .prop('disabled', $(this).prop('disabled') ||
                            $(card).find('.courier-select').prop('disabled'))
                        .append(
                            $('<img>', {
                                src: $(this).attr('data-logo') ||
                                    "{{ asset('images/courier') }}/" +
                                    $(this).val().toLowerCase() + '.png',
                                class: 'courier-logo',
                                alt: ''
                            }).on('error', function() {
                                $(this).remove();
                            }),
                            $('<span>').text($(this).text().trim())
                        )
                    );
                });

                $(card).find('.courier-service-title').text(
                    $(card).find('.courier-select').val() ?
                    'Pilih layanan ' + $(card).find('.courier-select option:selected').text().trim() :
                    'Pilih layanan ekspedisi'
                );
            }

            // Memilih ekspedisi
            $(document).on('click', '.courier-option', function() {
                if ($(this).hasClass('active')) return;

                $(this).closest('.order-card').find('.courier-service-panel')
                    .addClass('d-none')
                    .find('.courier-service-options').empty();
                $(this).closest('.order-card').find('.courier-service-input').val('');

                $(this).closest('.order-card').find('.courier-select')
                    .val($(this).attr('data-courier')).trigger('change');
            });

            // Sinkronisasi pilihan ekspedisi
            $(document).on('change', '.courier-select', function() {
                var card = $(this).closest('.order-card');
                tampilkanEkspedisi(card);
                $(card).find('.courier-service-panel').addClass('d-none');
                $(card).find('.courier-service-options').empty();
                $(card).find('.courier-service-input').val('');
            });

            // Menampilkan ekspedisi saat halaman dibuka
            $('.courier-select').each(function() {
                tampilkanEkspedisi($(this).closest('.order-card'));

                new MutationObserver(() => {
                    tampilkanEkspedisi($(this).closest('.order-card'));
                }).observe(this, {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['disabled', 'selected', 'value', 'label']
                });
            });

            // Menampilkan pilihan layanan beserta logo ekspedisi
            window.tampilkanLayananKurir = function(card, layanan) {
                var $card = $(card);
                var $panel = $card.find('.courier-service-panel');
                var adaLayanan = Array.isArray(layanan) && layanan.length > 0;

                $panel.toggleClass('d-none', !adaLayanan);
                $card.find('.courier-service-options').empty();
                $card.find('.courier-service-input').toggleClass('d-none', adaLayanan);

                if (!adaLayanan) return;

                $.each(layanan, function(index, item) {
                    $card.find('.courier-service-options').append(
                        $('<button>', {
                            type: 'button',
                            class: 'courier-service-option'
                        })
                        .attr('data-service', item.value)
                        .toggleClass('active',
                            $card.find('.courier-service-input').val() === item.value)
                        .prop('disabled', $card.find('.courier-service-input').prop('disabled'))
                        .append(
                            $('<i>', {
                                class: 'bi bi-circle service-radio-icon'
                            }),
                            $('<span>').text(item.label),
                            $('<img>', {
                                src: "{{ asset('images/courier') }}/" +
                                    ($card.find('.courier-select').val() || '').toLowerCase() +
                                    '.png',
                                class: 'courier-logo',
                                alt: ''
                            }).on('error', function() {
                                $(this).remove();
                            })
                        )
                    );
                });
            }

            // Memilih layanan
            $(document).on('click', '.courier-service-option', function() {
                $(this).closest('.courier-service-options')
                    .find('.courier-service-option').removeClass('active');

                $(this).addClass('active');

                $(this).closest('.order-card').find('.courier-service-input')
                    .val($(this).attr('data-service')).trigger('change');
            });
        });

        $(document).ready(function() {
            var form = $('#mengantarForm');

            function amankanTeksHtml(value) {
                var characters = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };

                return String(value == null ? '' : value).replace(/[&<>"']/g, function(character) {
                    return characters[character];
                });
            }

            // Simpan Data Alamat Pickup dari Laravel
            $('#pickupAddressForm').data('pickup-address', @json($pickupAddress ?: null));

            // Buka Modal Tambah / Edit Alamat Pickup
            $(document).on('click', '.open-pickup-modal', function() {
                $('#pickupAddressForm').trigger('reset').data('address-id',
                    $(this).data('mode') === 'edit' ?
                    ($('#pickupAddressForm').data('pickup-address') || {})._id || '' :
                    ''
                );

                $('#pickupAddressModalLabel').text(
                    $(this).data('mode') === 'edit' ? 'Edit alamat pickup' : 'Tambah alamat pickup'
                );

                $('#pickupName').val(
                    $(this).data('mode') === 'edit' ? ($('#pickupAddressForm').data('pickup-address') ||
                    {}).PICKUP_NAME || '' : ''
                );
                $('#pickupPic').val(
                    $(this).data('mode') === 'edit' ? ($('#pickupAddressForm').data('pickup-address') ||
                    {}).PICKUP_PIC || '' : ''
                );
                $('#pickupPicPhone').val(
                    $(this).data('mode') === 'edit' ? ($('#pickupAddressForm').data('pickup-address') ||
                    {}).PICKUP_PIC_PHONE || '' : ''
                );
                $('#pickupAddress').val(
                    $(this).data('mode') === 'edit' ? ($('#pickupAddressForm').data('pickup-address') ||
                    {}).PICKUP_ADDRESS || '' : ''
                );
                $('#pickupAutofill').val(
                    $(this).data('mode') === 'edit' ? ($('#pickupAddressForm').data('pickup-address') ||
                    {}).PICKUP_AUTOFILL || '' : ''
                );

                $('#pickupLocationSearch').val(
                    $(this).data('mode') === 'edit' ?
                    $.grep([
                        ($('#pickupAddressForm').data('pickup-address') || {}).PICKUP_SUBDISTRICT,
                        ($('#pickupAddressForm').data('pickup-address') || {}).PICKUP_DISTRICT,
                        ($('#pickupAddressForm').data('pickup-address') || {}).PICKUP_CITY,
                        ($('#pickupAddressForm').data('pickup-address') || {}).PICKUP_REGION,
                        ($('#pickupAddressForm').data('pickup-address') || {}).PICKUP_ZIP
                    ], Boolean).join(', ') :
                    ''
                );

                $('#pickupLocationResults').empty();
                $('#pickupAddressAlert').addClass('d-none').empty();

                $('#pickupLocationHint').text(
                    $('#pickupAddressForm').data('address-id') ?
                    'Wilayah tersimpan. Cari ulang jika ingin mengubah wilayah pickup.' :
                    'Pilih salah satu hasil pencarian agar wilayah pickup tersimpan.'
                );

                if ($('#pickupAddressModal').length) {
                    bootstrap.Modal.getOrCreateInstance($('#pickupAddressModal')[0]).show();
                }
            });

            // Simpan / Update Alamat Pickup
            $('#pickupAddressForm').on('submit', function(e) {
                e.preventDefault();

                $('#savePickupAddress').prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...'
                );

                $('#pickupAddressAlert').addClass('d-none').empty();

                $.ajax({
                    url: $('#pickupAddressForm').data('address-id') ?
                        "{{ route('meta.mengantar.pickupAddress.update', ['id' => '__ID__']) }}"
                        .replace('__ID__', encodeURIComponent($('#pickupAddressForm').data(
                            'address-id'))) : "{{ route('meta.mengantar.pickupAddress.store') }}",
                    type: $('#pickupAddressForm').data('address-id') ? 'PUT' : 'POST',
                    data: $('#pickupAddressForm').serialize(),
                    dataType: 'json',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(data) {
                        if (data.success === false) {
                            Swal.fire('Gagal!', data.message || 'Alamat pickup gagal disimpan.',
                                'error');
                            return;
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: $('#pickupAddressForm').data('address-id') ?
                                'Alamat pickup berhasil diperbarui.' :
                                'Alamat pickup berhasil ditambahkan.',
                            confirmButtonText: 'OK',
                            allowOutsideClick: false,
                            allowEscapeKey: false
                        }).then(function() {
                            window.location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire(
                            'Gagal!',
                            (xhr.responseJSON && xhr.responseJSON.message) ||
                            'Alamat pickup gagal disimpan.',
                            'error'
                        );
                    },
                    complete: function() {
                        $('#savePickupAddress').prop('disabled', false).html(
                            '<i class="bi bi-check2 me-1"></i>Simpan alamat'
                        );
                    }
                });
            });

            // Hapus Alamat Pickup
            $('#deletePickupAddress').on('click', function() {
                if (!$('#pickupAddressForm').data('address-id')) return;

                Swal.fire({
                    icon: 'warning',
                    title: 'Hapus alamat pickup?',
                    text: 'Tindakan ini tidak dapat dibatalkan.',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    $('#deletePickupAddress').prop('disabled', true).html(
                        '<span class="spinner-border spinner-border-sm me-1"></span>Menghapus...'
                    );

                    $.ajax({
                        url: "{{ route('meta.mengantar.pickupAddress.destroy', ['id' => '__ID__']) }}"
                            .replace('__ID__', encodeURIComponent($('#pickupAddressForm')
                                .data('address-id'))),
                        type: 'DELETE',
                        dataType: 'json',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(data) {
                            if (data.success === false) {
                                Swal.fire('Gagal!', data.message ||
                                    'Alamat pickup gagal dihapus.', 'error');
                                return;
                            }

                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: 'Alamat pickup berhasil dihapus.',
                                confirmButtonText: 'OK',
                                allowOutsideClick: false,
                                allowEscapeKey: false
                            }).then(function() {
                                window.location.reload();
                            });
                        },
                        error: function(xhr) {
                            Swal.fire(
                                'Gagal!',
                                (xhr.responseJSON && xhr.responseJSON.message) ||
                                'Alamat pickup gagal dihapus.',
                                'error'
                            );
                        },
                        complete: function() {
                            $('#deletePickupAddress').prop('disabled', false).html(
                                '<i class="bi bi-trash me-1"></i>Hapus alamat'
                            );
                        }
                    });
                });
            });

            function alertSearchPickup(message) {
                $('#pickupAddressAlert').text(message).removeClass('d-none');
            }

            // Search Alamat pickup
            $('#searchPickupLocation').on('click', function() {
                var button = $(this);
                var keyword = $.trim($('#pickupLocationSearch').val());

                if (keyword.length < 3) {
                    alertSearchPickup('Masukkan minimal 3 karakter untuk mencari wilayah.');
                    return;
                }

                button.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span>Mencari...');
                $('#pickupAddressAlert').addClass('d-none').empty();
                $('#pickupLocationResults').html(
                    '<div class="small text-muted">Memuat hasil pencarian...</div>');

                $.ajax({
                    url: "{{ route('meta.mengantar.pickupAddress.search') }}",
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        keyword: keyword
                    },
                    success: function(response) {
                        var results = $.isArray(response.data) ? response.data : [];
                        if (!results.length) {
                            $('#pickupLocationResults').html(`
                                <div class="alert alert-warning text-center fw-bold py-3 mb-0">
                                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                                    Maaf wilayah pickup tidak ditemukan!
                                </div>
                            `);
                            return;
                        }

                        $('#pickupLocationResults').html($.map(results, function(item) {
                            var label = item.fullAddress || [
                                item.PROVINCE_NAME,
                                item.CITY_NAME,
                                item.DISTRICT_NAME,
                                item.SUBDISTRICT_NAME
                            ].filter(Boolean).join(', ');
                            var zip = item.ZIP_CODE ? 'Kode pos ' + item.ZIP_CODE :
                                '';

                            return '<button type="button" class="pickup-location-result" data-id="' +
                                amankanTeksHtml(item._id) + '" data-label="' +
                                amankanTeksHtml(label) + '">' +
                                '<span>' + amankanTeksHtml(label) + '</span>' +
                                '<small>' + amankanTeksHtml(zip) +
                                '</small></button>';
                        }).join(''));
                    },
                    error: function(xhr) {
                        var message = xhr.responseJSON && xhr.responseJSON.message ?
                            xhr.responseJSON.message : 'Gagal mencari wilayah pickup.';
                        alertSearchPickup(message);
                        $('#pickupLocationResults').empty();
                    },
                    complete: function() {
                        button.prop('disabled', false).html(
                            '<i class="bi bi-search me-1"></i>Cari');
                    }
                });
            });

            // Menyimpan Alamat yang dipilih
            $(document).on('click', '.pickup-location-result', function() {
                var result = $(this);
                $('#pickupAutofill').val(result.data('id'));
                $('#pickupLocationSearch').val(result.data('label'));
                $('#pickupLocationHint').text('Wilayah terpilih dan siap disimpan.');
                $('#pickupLocationResults').empty();
                $('#pickupAddressAlert').addClass('d-none').empty();
            });

            function perbaruiTanggalPickup() {
                var days = Number($('#pickupDays').val());
                if (!Number.isInteger(days) || days < 0) {
                    $('#pickupDateBadge, #pickupDateSummary').text('Belum tersedia');
                    return;
                }

                var date = new Date();
                date.setHours(12, 0, 0, 0);
                date.setDate(date.getDate() + days);

                var displayDate = date.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });
                $('#pickupDateBadge, #pickupDateSummary').text(displayDate);
                $('#jadwalCustomKeterangan').text(
                    days + ' hari lagi pukul ' + ($('#pickupTime').val() || '19:00')
                );
            }

            function aturJadwalPickup() {
                var $schedule = $('#pickupScheduleId');
                if (!$schedule.length) {
                    perbaruiTanggalPickup();
                    return;
                }

                var isCustom = $schedule.val() === 'custom';
                var $option = $schedule.find('option:selected');
                var days = isCustom ? 2 : Number($option.data('days'));
                var time = isCustom ? '19:00' : $option.data('time');

                $('#formJadwalCustom').toggleClass('d-none', !isCustom);
                $('#jadwalAktifKeteranganContainer').toggleClass('d-none', isCustom);
                if (!isCustom) {
                    $('#jadwalAktifKeterangan').text($.trim($option.text()));
                }

                $('#pickupDays')
                    .val(days)
                    .prop('disabled', !isCustom)
                    .attr('name', isCustom ? 'pickup_days' : null);
                $('#pickupDaysHidden')
                    .val(days)
                    .prop('disabled', isCustom);

                $('#pickupTime')
                    .val(time)
                    .prop('disabled', !isCustom)
                    .attr('name', isCustom ? 'pickup_time' : null);
                $('#pickupTimeHidden')
                    .val(time)
                    .prop('disabled', isCustom);

                perbaruiTanggalPickup();
            }

            $('#pickupDays').on('input change', perbaruiTanggalPickup);
            $('#pickupScheduleId').on('change', aturJadwalPickup);
            $('#hapusPilihanPickup').on('click', function() {
                $('#pickupScheduleId').val('custom').trigger('change');
            });

            if ($('#pickupScheduleId').length) {
                aturJadwalPickup();
            } else {
                perbaruiTanggalPickup();
            }

            if (!form.length) return;
            // Perbarui ringkasan (berat dan jumlah item tanpa reload)
            function perbaruiRingkasan() {
                var activeCards = $('.order-card').not('.is-removed');
                var items = 0;
                var weight = 0;

                activeCards.each(function() {
                    items += Number($(this).find('input[name$="[quantity]"]').val()) || 0;
                    weight += Number($(this).find('input[name$="[weight]"]').val()) || 0;
                });

                $('#summaryOrders').text(activeCards.length);
                $('#activeOrderBadge').text(activeCards.length + ' pesanan');
                $('#summaryItems').text(items);
                $('#summaryWeight').text(weight.toLocaleString('id-ID'));
                $('#submitMengantar').prop('disabled', activeCards.length === 0);
            }

            // Menagtur tampilan Field jenis pembayaran
            function kolompembayaran(card) {
                var $card = $(card);
                var isCod = $card.find('.payment-radio:checked').val() === 'cod';
                $card.find('.cod-value-wrap').toggleClass('opacity-50', !isCod);
                if (!$card.hasClass('is-verified')) {
                    $card.find('.cod-value').prop('disabled', !isCod);
                }
            }

            function formatRupiah(value) {
                return 'Rp' + Number(value || 0).toLocaleString('id-ID');
            }

            function kosongkanRincianPembayaran($estimate) {
                var $breakdown = $estimate.find('[data-shipping-breakdown]');
                $breakdown.find('[data-shipping-breakdown-row="base"] strong').text('Belum dihitung');
                $breakdown.find('[data-shipping-breakdown-row="discount"], [data-shipping-breakdown-row="extra-discount"]')
                    .addClass('d-none');
                $breakdown.find('[data-shipping-estimate-value]').text('Belum dihitung');
                $estimate.find('[data-shipping-saving-message]').addClass('d-none');
            }

            function tampilkanRincianPembayaran($estimate, layanan) {
                var persentaseDiskon = Number(layanan.discountPercent ?? 0);
                var persentaseTambahan = Number(layanan.discountExtraPercent ?? 0);
                var hargaNormal = Number(layanan.price ?? layanan.estimatedPrice ?? 0);
                var diskon = layanan.discount !== undefined && layanan.discount !== null ?
                    Number(layanan.discount) : hargaNormal * persentaseDiskon / 100;
                var diskonTambahan = layanan.discountExtra !== undefined && layanan.discountExtra !== null ?
                    Number(layanan.discountExtra) : hargaNormal * persentaseTambahan / 100;
                var total = Number(layanan.estimatedSpecialPrice ?? layanan.estimatedPrice ??
                    hargaNormal - diskon - diskonTambahan);
                var $breakdown = $estimate.find('[data-shipping-breakdown]');

                $breakdown.find('[data-shipping-base]').text(formatRupiah(hargaNormal));
                $breakdown.find('[data-shipping-estimate-value]').text(formatRupiah(total));

                $breakdown.find('[data-shipping-discount-label]').text(
                    (persentaseDiskon ? persentaseDiskon + '% ' : '') + 'Diskon Pengiriman'
                );
                $breakdown.find('[data-shipping-discount]').text('-' + formatRupiah(diskon));
                $breakdown.find('[data-shipping-breakdown-row="discount"]')
                    .toggleClass('d-none', diskon <= 0);

                $breakdown.find('[data-shipping-extra-discount-label]').text(
                    (persentaseTambahan ? persentaseTambahan + '% ' : '') + 'Extra Discount'
                );
                $breakdown.find('[data-shipping-extra-discount]').text('-' + formatRupiah(diskonTambahan));
                $breakdown.find('[data-shipping-breakdown-row="extra-discount"]')
                    .toggleClass('d-none', diskonTambahan <= 0);

                var totalHemat = Math.max(0, diskon + diskonTambahan);
                $estimate.find('[data-shipping-saving-value]').text(formatRupiah(totalHemat));
                $estimate.find('[data-shipping-saving-message]').toggleClass('d-none', totalHemat <= 0);
            }

            function sinkronkanInputFormat(input) {
                var $input = $(input);
                var inputValue = String($input.val() || '');
                var rawValue;
                var formattedValue;

                if ($input.hasClass('weight-display')) {
                    var normalizedValue = inputValue.replace(',', '.').replace(/[^\d.]/g, '');
                    var decimalParts = normalizedValue.split('.');
                    normalizedValue = decimalParts.shift() + (decimalParts.length ? '.' + decimalParts.join('') :
                        '');
                    var berat = Number.parseFloat(normalizedValue);
                    var sedangMengetikDesimal = /[.,]$/.test(inputValue);

                    rawValue = Number.isFinite(berat) ? String(berat) : '';
                    formattedValue = Number.isFinite(berat) ?
                        berat.toLocaleString('id-ID', {
                            maximumFractionDigits: 3
                        }) :
                        '';

                    if (sedangMengetikDesimal && formattedValue.indexOf(',') === -1) {
                        formattedValue += ',';
                    }
                } else {
                    rawValue = inputValue.replace(/\D/g, '');
                    formattedValue = rawValue ? Number(rawValue).toLocaleString('id-ID') : '';
                }

                if ($input.data('format') === 'rupiah' && formattedValue) {
                    formattedValue = 'Rp ' + formattedValue;
                }

                $input.siblings('.format-raw').val(rawValue);
                $input.val(formattedValue);
            }

            function namaKurir(kode) {
                return {
                    JNE: 'JNE',
                    JT: 'J&T',
                    SiCepat: 'SiCepat',
                    Sap: 'SAP',
                    SAP: 'SAP Express',
                    iDexpress: 'ID Express',
                    lion: 'Lion Parcel',
                    anteraja: 'AnterAja',
                    pos: 'Pos Indonesia',
                    spx: 'SPX Express'
                } [kode] || kode;
            }

            function kodeDasarKurir(kode) {
                if (/^sicepat/i.test(kode)) return 'SiCepat';
                if (/^idexpress/i.test(kode)) return 'iDexpress';
                return kode === 'Sap' ? 'SAP' : kode;
            }

            function ambilDataEkspedisi(data, kode) {
                if (!data) return null;
                if (data[kode]) return data[kode];
                if (kode === 'SAP' && data.Sap) return data.Sap;
                if (kode === 'Sap' && data.SAP) return data.SAP;
                return null;
            }

            function namaLayanan(kode) {
                return {
                    JNE: 'Reguler',
                    JNECargo: 'JNE Cargo',
                    SiCepat: 'Reguler',
                    SiCepatCargo: 'SiCepat Cargo',
                    SAPLite: 'SAP Lite',
                    SAP: 'Reguler',
                    SapCargo: 'SAP Cargo',
                    iDexpress: 'Reguler',
                    iDexpressCargo: 'ID Express Cargo',
                    JT: 'Reguler',
                    JTEco: 'J&T Economy'
                } [kode] || kode;
            }

            function normalisasiWilayah(value) {
                return String(value || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
            }

            function nilaiWilayah($card, namaField) {
                return $.trim($card.find('input[name$="[' + namaField + ']"]').val() || '');
            }

            function cariWilayahTujuan(card, selesai) {
                var $card = $(card);
                var $estimate = $card.find('[data-shipping-estimate]');
                var destinationId = $card.find('.destination-id').val();

                if (destinationId) {
                    selesai(destinationId);
                    return;
                }

                var keyword = [
                    nilaiWilayah($card, 'receiver_province'),
                    nilaiWilayah($card, 'receiver_city'),
                    nilaiWilayah($card, 'receiver_district'),
                    nilaiWilayah($card, 'receiver_subdistrict'),
                    nilaiWilayah($card, 'kodepos')
                ].filter(Boolean).join(' ');

                if (keyword.length < 3) {
                    selesai(null);
                    return;
                }

                $estimate.data('wilayah-request', true);
                $.ajax({
                    url: "{{ route('api.mengantar.cariAlamat') }}",
                    type: 'GET',
                    dataType: 'json',
                    headers: {
                        'Accept': 'application/json'
                    },
                    data: {
                        keyword: keyword
                    },
                    success: function(response) {
                        var hasil = $.isArray(response.data) ? response.data : [];
                        var provinsi = normalisasiWilayah(nilaiWilayah($card, 'receiver_province'));
                        var kota = normalisasiWilayah(nilaiWilayah($card, 'receiver_city'));
                        var kecamatan = normalisasiWilayah(nilaiWilayah($card, 'receiver_district'));
                        var desa = normalisasiWilayah(nilaiWilayah($card, 'receiver_subdistrict'));
                        var kodepos = normalisasiWilayah(nilaiWilayah($card, 'kodepos'));

                        var cocok = hasil.find(function(item) {
                            return (!provinsi || normalisasiWilayah(item.PROVINCE_NAME) ===
                                    provinsi) &&
                                (!kota || normalisasiWilayah(item.CITY_NAME) === kota) &&
                                (!kecamatan || normalisasiWilayah(item.DISTRICT_NAME) ===
                                    kecamatan) &&
                                (!desa || normalisasiWilayah(item.SUBDISTRICT_NAME) === desa) &&
                                (!kodepos || normalisasiWilayah(item.ZIP_CODE) === kodepos);
                        });

                        if (!cocok && hasil.length === 1) {
                            cocok = hasil[0];
                        }

                        var id = cocok && cocok._id ? cocok._id : null;
                        if (id) {
                            $card.find('.destination-id').val(id);
                            $card.find('[data-destination-status]')
                                .text('Wilayah tujuan terhubung ke Mengantar.')
                                .removeClass('text-danger text-muted')
                                .addClass('text-success');
                        }

                        selesai(id);
                    },
                    error: function() {
                        selesai(null);
                    },
                    complete: function() {
                        $estimate.removeData('wilayah-request');
                    }
                });
            }

            function perbaruiEstimasiOngkosKirim(card) {
                var $card = $(card);
                var $estimate = $card.find('[data-shipping-estimate]');
                var $value = $estimate.find('[data-shipping-estimate-value]');
                var $message = $estimate.find('[data-shipping-estimate-message]');
                var destinationId = $card.find('.destination-id').val();
                var weightKg = Number($card.find('input[name$="[weight]"]').val());
                var courier = $card.find('.courier-select').val();
                var isDangerous = $card.find('input[name$="[dangerous_goods]"]').is(':checked');

                if (!destinationId) {
                    if ($estimate.data('wilayah-request')) return;

                    kosongkanRincianPembayaran($estimate);
                    $value.text('Mencari wilayah...').removeClass('text-success').addClass('text-muted');
                    $message.text('Mencocokkan alamat penerima dengan wilayah Mengantar...');
                    cariWilayahTujuan($card, function(id) {
                        if (id) {
                            perbaruiEstimasiOngkosKirim($card);
                            return;
                        }

                        $value.text('Belum dihitung').removeClass('text-success').addClass('text-muted');
                        $message.text(
                            'Wilayah tujuan belum ditemukan. Periksa provinsi, kota, kecamatan, desa, dan kode pos.'
                        );
                    });
                    return;
                }

                if (!weightKg || weightKg <= 0) {
                    kosongkanRincianPembayaran($estimate);
                    $value.text('Belum dihitung').removeClass('text-success').addClass('text-muted');
                    $message.text('Masukkan berat paket untuk memuat pilihan ekspedisi dari Mengantar.');
                    return;
                }

                var requestId = ($estimate.data('request-id') || 0) + 1;
                $estimate.data('request-id', requestId);
                $value.text('Menghitung...').removeClass('text-success').addClass('text-muted');
                $message.text(isDangerous ?
                    'Mengambil tarif full darat dari Mengantar...' :
                    'Mengambil tarif dari Mengantar...');
                if (window.tampilkanLayananKurir) {
                    window.tampilkanLayananKurir($card, []);
                }

                $.ajax({
                    url: "{{ route('api.mengantar.ekspedisi') }}",
                    type: 'GET',
                    dataType: 'json',
                    headers: {
                        'Accept': 'application/json'
                    },
                    data: {
                        destination_id: destinationId,
                        weight: Math.max(weightKg, 1)
                    },
                    success: function(response) {
                        if (requestId !== $estimate.data('request-id')) return;

                        var layanan = ambilDataEkspedisi(response.data, courier);
                        var isCod = $card.find('.payment-radio:checked').val() === 'cod';
                        var pilihanKurir = [];
                        var indeksKurir = {};
                        Object.entries(response.data || {}).forEach(function(entry) {
                            var kodeResponse = entry[0];
                            var item = entry[1];
                            var kodeKurir = kodeDasarKurir(kodeResponse);

                            if (isDangerous && !['SiCepat', 'iDexpress'].includes(kodeKurir)) {
                                return;
                            }

                            if (!isDangerous && /(Cargo|Eco|Lite)$/i.test(kodeResponse)) {
                                return;
                            }

                            if (!item || item.unsupported || (isCod && item.unsupported_cod)) {
                                return;
                            }

                            var indeks = indeksKurir[kodeKurir];
                            if (indeks === undefined) {
                                indeksKurir[kodeKurir] = pilihanKurir.length;
                                pilihanKurir.push([kodeKurir, item, kodeResponse]);
                            } else if (kodeResponse === kodeKurir) {
                                pilihanKurir[indeks] = [kodeKurir, item, kodeResponse];
                            }
                        });
                        var $courier = $card.find('.courier-select');

                        var pilihanSaatIni = courier;
                        $courier.empty().append('<option value="">Pilih kurir</option>');
                        pilihanKurir.forEach(function(entry) {
                            var kode = entry[0];
                            var item = entry[1];
                            var tarif = item.estimatedSpecialPrice ?? item.estimatedPrice ??
                                item.price;
                            var label = namaKurir(kode) + (tarif !== undefined && tarif !==
                                null ?
                                ' - ' + formatRupiah(tarif) : '');
                            $('<option>', {
                                value: kode,
                                text: label,
                                selected: kode === pilihanSaatIni
                            }).appendTo($courier);
                        });

                        if (!$courier.val() && pilihanKurir.length) {
                            $courier.val(pilihanKurir[0][0] === 'Sap' ? 'SAP' : pilihanKurir[0][0]);
                        }

                        if ($courier.val() !== courier) {
                            perbaruiEstimasiOngkosKirim($card);
                            return;
                        }

                        if (!courier) {
                            if (window.tampilkanLayananKurir) {
                                window.tampilkanLayananKurir($card, []);
                            }
                            kosongkanRincianPembayaran($estimate);
                            $value.text('Tidak tersedia').removeClass('text-success').addClass(
                                'text-muted');
                            $message.text(isDangerous ?
                                'Mengantar belum mengembalikan ekspedisi full darat yang tersedia untuk tujuan ini.' :
                                'Mengantar belum mengembalikan ekspedisi untuk tujuan ini.');
                            return;
                        }

                        layanan = ambilDataEkspedisi(response.data, courier);
                        if (!layanan && isDangerous) {
                            var pilihanKurirAktif = pilihanKurir.find(function(entry) {
                                return entry[0] === courier;
                            });
                            layanan = pilihanKurirAktif ? pilihanKurirAktif[1] : null;
                        }
                        var awalanKurir = String(courier || '').toLowerCase();
                        var opsiLayanan = Object.entries(response.data || {})
                            .filter(function(entry) {
                                var kodeLayanan = entry[0];
                                var itemLayanan = entry[1];

                                return kodeLayanan.toLowerCase() !== awalanKurir &&
                                    kodeLayanan.toLowerCase().indexOf(awalanKurir) === 0 &&
                                    itemLayanan && !itemLayanan.unsupported &&
                                    !(isCod && itemLayanan.unsupported_cod);
                            })
                            .map(function(entry) {
                                return {
                                    value: entry[0],
                                    label: namaLayanan(entry[0])
                                };
                            });

                        if (window.tampilkanLayananKurir) {
                            window.tampilkanLayananKurir($card, opsiLayanan);
                        }

                        if (!layanan || layanan.unsupported || (isCod && layanan.unsupported_cod)) {
                            kosongkanRincianPembayaran($estimate);
                            $value.text('Tidak tersedia').removeClass('text-success').addClass(
                                'text-muted');
                            $message.text(
                                'Layanan ini tidak tersedia untuk wilayah tujuan atau metode COD.');
                            return;
                        }

                        var harga = layanan.estimatedSpecialPrice ?? layanan.estimatedPrice ?? layanan
                            .price;
                        if (harga === undefined || harga === null) {
                            kosongkanRincianPembayaran($estimate);
                            $value.text('Tidak tersedia').removeClass('text-success').addClass(
                                'text-muted');
                            $message.text('Mengantar tidak mengembalikan tarif untuk kurir ini.');
                            return;
                        }

                        tampilkanRincianPembayaran($estimate, layanan);
                        $value.text(formatRupiah(harga)).removeClass('text-muted').addClass(
                            'text-success');
                        $message.text(
                            'Estimasi setelah diskon. Perkiraan waktu: ' + (layanan.estimatedDate ||
                                '-')
                        );
                    },
                    error: function(xhr) {
                        if (requestId !== $estimate.data('request-id')) return;
                        if (window.tampilkanLayananKurir) {
                            window.tampilkanLayananKurir($card, []);
                        }
                        kosongkanRincianPembayaran($estimate);
                        $value.text('Gagal dihitung').removeClass('text-success').addClass(
                            'text-danger');
                        $message.text(
                            (xhr.responseJSON && xhr.responseJSON.message) ||
                            'Gagal mengambil ongkos kirim dari Mengantar.'
                        );
                    }
                });
            }

            function statusVerifikasi(card, isVerified) {
                var $card = $(card);
                isVerified = !!isVerified;
                $card.toggleClass('is-verified', isVerified);
                $card.find('.order-fields :input').prop('disabled', isVerified);
                $card.find('.verification-title').text(
                    isVerified ? 'Pesanan sudah diverifikasi' : 'Tandai sudah diverifikasi'
                );
                $card.find('.verification-description').text(
                    isVerified ? 'Field terkunci dan siap diproses.' :
                    'Pastikan seluruh data pesanan sudah sesuai.'
                );
                $card.find('.verification-status').text(
                    isVerified ? 'Terverifikasi' : 'Belum diverifikasi'
                );
                if (!isVerified) {
                    kolompembayaran($card);
                }
            }

            function perbaruiStatusVerifikasiSemua() {
                var $activeCards = $('.order-card:not(.is-removed)');
                var total = $activeCards.length;
                var verified = $activeCards.has('.verified-checkbox:checked').length;

                $('#verifyAllOrders').prop({
                    checked: total > 0 && verified === total,
                    indeterminate: verified > 0 && verified < total
                });
            }

            $('.order-card:not(.is-removed)').each(function() {
                var $card = $(this);
                var isVerified = $card.find('.verified-checkbox').prop('checked');
                statusVerifikasi($card, isVerified);
                kolompembayaran($card);
                perbaruiEstimasiOngkosKirim($card);
            });
            perbaruiStatusVerifikasiSemua();

            var $form = $(form);
            $form.on('change input', 'input[name$="[quantity]"], input[name$="[weight]"]', perbaruiRingkasan);
            $form.on('input change', '.format-input', function() {
                var $input = $(this);
                var card = $input.closest('.order-card');

                sinkronkanInputFormat(this);
                perbaruiRingkasan();

                if ($input.hasClass('weight-display')) {
                    clearTimeout($(card).data('estimate-timeout'));
                    $(card).data('estimate-timeout', setTimeout(function() {
                        perbaruiEstimasiOngkosKirim(card);
                    }, 350));
                }
            });
            $form.on('blur', '.weight-display', function() {
                var $input = $(this);
                var berat = Number($input.siblings('.format-raw').val());

                if (!Number.isFinite(berat) || berat < 1) {
                    $input.val('1');
                    $input.siblings('.format-raw').val('1');
                    perbaruiRingkasan();
                    perbaruiEstimasiOngkosKirim($input.closest('.order-card'));
                }
            });
            $form.on('change', '.payment-radio', function() {
                var card = $(this).closest('.order-card');
                kolompembayaran(card);
                perbaruiEstimasiOngkosKirim(card);
            });

            $form.on('change', 'input[name$="[dangerous_goods]"]', function() {
                var card = $(this).closest('.order-card');
                var isDangerous = $(this).is(':checked');

                $(card).find('[data-shipping-estimate-message]').text(isDangerous ?
                    'Mengambil tarif full darat dari Mengantar untuk SiCepat dan ID Express...' :
                    'Mengambil tarif dari Mengantar...');
                perbaruiEstimasiOngkosKirim(card);
            });

            $form.on('input change', '.courier-select, input[name$="[weight]"], .destination-id', function() {
                var card = $(this).closest('.order-card');
                clearTimeout($(card).data('estimate-timeout'));
                $(card).data('estimate-timeout', setTimeout(function() {
                    perbaruiEstimasiOngkosKirim(card);
                }, 350));
            });

            $form.on('input change',
                'input[name$="[receiver_province]"], input[name$="[receiver_city]"], input[name$="[receiver_district]"], input[name$="[receiver_subdistrict]"], input[name$="[kodepos]"]',
                function() {
                    var card = $(this).closest('.order-card');
                    $(card).find('.destination-id').val('');
                    clearTimeout($(card).data('estimate-timeout'));
                    $(card).data('estimate-timeout', setTimeout(function() {
                        perbaruiEstimasiOngkosKirim(card);
                    }, 500));
                }
            );

            $form.on('change', '.verified-checkbox', function() {
                var $card = $(this).closest('.order-card');
                statusVerifikasi($card, $(this).prop('checked'));
                perbaruiStatusVerifikasiSemua();
            });

            $form.on('change', '#verifyAllOrders', function() {
                var isVerified = $(this).prop('checked');
                $('.order-card:not(.is-removed)').each(function() {
                    var $card = $(this);
                    $card.find('.verified-checkbox').prop('checked', isVerified);
                    statusVerifikasi($card, isVerified);
                });
                perbaruiStatusVerifikasiSemua();
            });

            $form.on('click', '.remove-order', function() {
                var $card = $(this).closest('.order-card');
                $card.addClass('is-removed').find(':input').prop('disabled', true);
                perbaruiRingkasan();
                perbaruiStatusVerifikasiSemua();
            });

            $form.on('submit', function() {
                $('.order-card.is-verified:not(.is-removed)').each(function() {
                    $(this).find('.order-fields :input').prop('disabled', false);
                });

                $('#submitMengantar')
                    .prop('disabled', true)
                    .html('<span class="spinner-border spinner-border-sm me-1"></span>Mengirim...');
            });

            perbaruiRingkasan();
        });
    </script>
@endpush
