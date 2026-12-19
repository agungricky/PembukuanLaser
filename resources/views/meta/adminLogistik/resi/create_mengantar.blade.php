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

        {{-- Jika Tidak ada pesanan yang perlu dibuatkan resi --}}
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
            <form method="POST" action="{{ route('meta.mengantar.store') }}" id="mengantarForm" novalidate>
                @csrf

                <div class="row g-3">
                    {{-- Kolom Kiri --}}
                    <div class="col-xl-8">
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-body p-3 p-lg-4">
                                {{-- Header --}}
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

                                {{-- Form Dinamis --}}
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
                                            $quantity = (int) $products->sum('jumlah');
                                            $orderInput = $oldOrders[$index] ?? [];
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

                                            <div>
                                                <input type="hidden" name="orders[{{ $index }}][no_pesanan]"
                                                    value="{{ $order->no_pesanan }}">
                                                <input type="hidden" class="destination-id"
                                                    name="orders[{{ $index }}][destination_id]"
                                                    value="{{ old("orders.$index.destination_id", $address?->id_alamat_mengantar) }}">
                                            </div>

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
                                                            <label
                                                                class="form-label small fw-semibold text-muted mb-1">Provinsi</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_province]"
                                                                value="{{ old("orders.$index.receiver_province", $address?->provinsi) }}">
                                                        </div>

                                                        {{-- Kabupaten / Kota --}}
                                                        <div class="col-12 col-md-4 address-region-field">
                                                            <label
                                                                class="form-label small fw-semibold text-muted mb-1">Kabupaten
                                                                / kota</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_city]"
                                                                value="{{ old("orders.$index.receiver_city", $address?->kabupaten_kota) }}">
                                                        </div>

                                                        {{-- Kecamatan --}}
                                                        <div class="col-12 col-md-4 address-region-field">
                                                            <label
                                                                class="form-label small fw-semibold text-muted mb-1">Kecamatan</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_district]"
                                                                value="{{ old("orders.$index.receiver_district", $address?->kecamatan) }}">
                                                        </div>

                                                        <div class="w-100 d-none d-md-block address-region-break"></div>

                                                        {{-- Desa / Kelurahan --}}
                                                        <div class="col-12 col-md-8 address-region-field">
                                                            <label
                                                                class="form-label small fw-semibold text-muted mb-1">Desa /
                                                                kelurahan</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_subdistrict]"
                                                                value="{{ old("orders.$index.receiver_subdistrict", $address?->desa) }}">
                                                        </div>

                                                        {{-- Kode POS --}}
                                                        <div class="col-12 col-md-4 address-region-field">
                                                            <label
                                                                class="form-label small fw-semibold text-muted mb-1">Kode
                                                                pos</label>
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

                                                {{-- Pembayaran dan Pengiriman --}}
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
                                                            @php
                                                                $jenisTransaksi = data_get(
                                                                    $order->toArray(),
                                                                    'bukti_pembayaran.jenis_transaksi',
                                                                );

                                                                $paymentValue = old(
                                                                    "orders.$index.payment_type",
                                                                    $jenisTransaksi,
                                                                );
                                                                $paymentValue = in_array(
                                                                    $paymentValue,
                                                                    ['cod', 'dp'],
                                                                    true,
                                                                )
                                                                    ? 'cod'
                                                                    : (in_array(
                                                                        $paymentValue,
                                                                        ['non_cod', 'non-cod', 'por'],
                                                                        true,
                                                                    )
                                                                        ? 'non_cod'
                                                                        : $paymentValue);
                                                            @endphp
                                                            <div class="row g-2">
                                                                <div class="col-6">
                                                                    <input type="radio" class="btn-check payment-radio"
                                                                        id="paymentCod{{ $index }}"
                                                                        name="orders[{{ $index }}][payment_type]"
                                                                        value="cod" @checked($paymentValue === 'cod')
                                                                        required>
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
                                                                        value="non_cod" @checked($paymentValue === 'non_cod')
                                                                        required>
                                                                    <label
                                                                        class="btn btn-outline-primary payment-option w-100 py-2"
                                                                        for="paymentNonCod{{ $index }}">
                                                                        <i class="bi bi-wallet2 me-2"></i>Non-COD
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        {{-- Nilai Barang / Nilai COD --}}
                                                        <div class="col-md-4 payment-value-wrap"
                                                            data-goods-name="orders[{{ $index }}][goods_value]"
                                                            data-cod-name="orders[{{ $index }}][cod_value]">
                                                            <label
                                                                class="form-label small fw-semibold payment-value-label">
                                                                {{ $paymentValue === 'cod' ? 'Nilai COD' : 'Nilai barang' }}
                                                                (Rp)
                                                            </label>
                                                            @php
                                                                // Ambil data bukti pembayaran
                                                                $buktiPembayaran = data_get(
                                                                    $order->toArray(),
                                                                    'bukti_pembayaran',
                                                                    [],
                                                                );

                                                                // Ambil jenis transaksi
                                                                $jenisTransaksi = data_get(
                                                                    $buktiPembayaran,
                                                                    'jenis_transaksi',
                                                                );

                                                                // Ambil nominal berdasarkan jenis transaksi
                                                                $nominalPembayaran = in_array(
                                                                    $jenisTransaksi,
                                                                    ['cod', 'non_cod', 'dp', 'por'],
                                                                    true,
                                                                )
                                                                    ? data_get($buktiPembayaran, $jenisTransaksi, 0)
                                                                    : 0;

                                                                // Tentukan field berdasarkan metode pembayaran Mengantar
                                                                $paymentField =
                                                                    $paymentValue === 'cod'
                                                                        ? 'cod_value'
                                                                        : 'goods_value';
                                                                $paymentAmount = old(
                                                                    "orders.$index.$paymentField",
                                                                    $nominalPembayaran,
                                                                );
                                                            @endphp
                                                            <input type="text" inputmode="numeric"
                                                                class="form-control form-control-sm format-input format-rupiah money-field payment-value-display"
                                                                data-format="rupiah" autocomplete="off"
                                                                value="{{ $paymentAmount !== null && $paymentAmount !== '' ? 'Rp ' . number_format((float) $paymentAmount, 0, ',', '.') : '' }}">
                                                            <input type="hidden" class="format-raw payment-value-raw"
                                                                name="orders[{{ $index }}][{{ $paymentField }}]"
                                                                value="{{ $paymentAmount }}">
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
                                                                @php $quantityValue = $quantity; @endphp
                                                                <input type="text" inputmode="numeric"
                                                                    class="form-control bg-light format-input format-angka quantity-display"
                                                                    data-format="angka" autocomplete="off"
                                                                    value="{{ number_format($quantityValue, 0, ',', '.') }}"
                                                                    readonly>
                                                                <input type="hidden" class="format-raw"
                                                                    name="orders[{{ $index }}][quantity]"
                                                                    value="{{ $quantityValue }}">
                                                                <span class="input-group-text">Qty</span>
                                                            </div>
                                                        </div>

                                                        {{-- Pilihan Ekspedisi --}}
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Pilih
                                                                ekspedisi</label>
                                                            @php
                                                                $courierAliases = [
                                                                    'J&T' => 'JT',
                                                                    'J&T Express' => 'JT',
                                                                    'JNT' => 'JT',
                                                                    'JNT Express' => 'JT',
                                                                    'Sap' => 'SAP',
                                                                    'SAP Express' => 'SAP',
                                                                    'SiCepat Express' => 'SiCepat',
                                                                    'ID Express' => 'iDexpress',
                                                                    'ID Express Indonesia' => 'iDexpress',
                                                                    'Pos Indonesia' => 'pos',
                                                                ];

                                                                $courierValue = old(
                                                                    "orders.$index.courier",
                                                                    $order->kurir ?: 'JNE',
                                                                );
                                                                $courierValue =
                                                                    $courierAliases[$courierValue] ?? $courierValue;
                                                                if (
                                                                    in_array(
                                                                        strtolower(trim((string) $courierValue)),
                                                                        ['jnt', 'jnt express', 'j&t', 'j&t express'],
                                                                        true,
                                                                    )
                                                                ) {
                                                                    $courierValue = 'JT';
                                                                }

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

                                                                $courierLogoUrls = [];
                                                                foreach ($courierOptions as $courier => $label) {
                                                                    $relativePath =
                                                                        'images/courier/' .
                                                                        strtolower($courier) .
                                                                        '.png';
                                                                    $absolutePath = public_path($relativePath);
                                                                    $version = is_file($absolutePath)
                                                                        ? filemtime($absolutePath)
                                                                        : 1;
                                                                    $courierLogoUrls[$courier] =
                                                                        asset($relativePath) . '?v=' . $version;
                                                                }
                                                            @endphp

                                                            <select class="courier-select visually-hidden"
                                                                name="orders[{{ $index }}][courier]"
                                                                aria-label="Pilih ekspedisi" required
                                                                data-initial-courier="{{ $courierValue }}">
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
                                                            <div class="courier-service-panel d-none rounded-3 p-3 mt-3">
                                                                <div class="small fw-semibold mb-2 courier-service-title">
                                                                    Pilih layanan ekspedisi
                                                                </div>
                                                                <div
                                                                    class="courier-service-options d-flex flex-wrap gap-2">
                                                                </div>
                                                                <input type="text"
                                                                    class="form-control form-control-sm courier-service-input"
                                                                    readonly name="orders[{{ $index }}][service]"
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
                                                            <textarea class="form-control form-control-sm" rows="1"
                                                                name="orders[{{ $index }}][delivery_instruction]"
                                                                placeholder="Tolong penerima dihubungi sebelum paket diantar.">{{ old("orders.$index.delivery_instruction", 'HUBUNGI CUSTOMER SEBELUM KIRIM.') }}</textarea>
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
                                                                        Mengantar akan menampilkan opsi full darat yang
                                                                        tersedia.
                                                                    </small>
                                                                </span>
                                                                <span class="form-check form-switch m-0">
                                                                    <input type="hidden"
                                                                        name="orders[{{ $index }}][dangerous_goods]"
                                                                        value="0">
                                                                    <input class="form-check-input dangerous-goods-toggle"
                                                                        type="checkbox" role="switch"
                                                                        name="orders[{{ $index }}][dangerous_goods]"
                                                                        value="1" disabled>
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
                                                                        <span data-shipping-discount-label>Diskon
                                                                            Pengiriman</span>
                                                                        <strong class="text-danger"
                                                                            data-shipping-discount>-Rp0</strong>
                                                                    </div>
                                                                    <div class="shipping-breakdown-row d-none"
                                                                        data-shipping-breakdown-row="extra-discount">
                                                                        <span data-shipping-extra-discount-label>Extra
                                                                            Discount</span>
                                                                        <strong class="text-danger"
                                                                            data-shipping-extra-discount>-Rp0</strong>
                                                                    </div>
                                                                    <div class="shipping-breakdown-row d-none"
                                                                        data-shipping-breakdown-row="adjustment">
                                                                        <span>Penyesuaian tarif API</span>
                                                                        <strong data-shipping-adjustment>Rp0</strong>
                                                                    </div>
                                                                    <div class="shipping-breakdown-row d-none"
                                                                        data-shipping-breakdown-row="cod-fee">
                                                                        <span>Biaya COD (informasi API)</span>
                                                                        <strong data-shipping-cod-fee>Rp0</strong>
                                                                    </div>
                                                                    <div class="shipping-breakdown-row d-none"
                                                                        data-shipping-breakdown-row="cod-ppn">
                                                                        <span>PPN COD (11% biaya COD)</span>
                                                                        <strong data-shipping-cod-ppn>Rp0</strong>
                                                                    </div>
                                                                    <div
                                                                        class="shipping-breakdown-row shipping-breakdown-total">
                                                                        <span>Estimasi Ongkir</span>
                                                                        <strong class="text-primary text-nowrap"
                                                                            data-shipping-estimate-value>Belum
                                                                            dihitung</strong>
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

                    {{-- Kolom Kanan --}}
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
                const $card = $(card);
                const $select = $card.find('.courier-select');
                const $options = $card.find('.courier-options');
                const $title = $card.find('.courier-service-title');

                // Kosongkan pilihan ekspedisi
                $options.empty();

                // Buat tombol setiap ekspedisi
                $select.find('option').each(function() {
                    const $option = $(this);
                    const courier = $option.val();
                    const label = $option.text().trim();
                    const selected = $option.is(':selected');
                    const disabled = $option.prop('disabled');

                    // Ekspedisi yang tidak tersedia/disabled tidak perlu ditampilkan.
                    if (!courier || disabled) return;

                    // URL logo ekspedisi
                    const logo = $option.attr('data-logo') ||
                        "{{ asset('images/courier') }}/" + courier.toLowerCase() + '.png';

                    // Buat tombol ekspedisi
                    const $button = $('<button>', {
                        type: 'button',
                        class: 'courier-option',
                        'data-courier': courier,
                        'aria-pressed': selected,
                        disabled: disabled
                    }).toggleClass('active', selected);
                    $button.attr('title', $option.attr('data-reason') || label);

                    const $image = $('<img>', {
                        src: logo,
                        class: 'courier-logo',
                        alt: ''
                    }).on('error', function() {
                        $(this).remove();
                    });
                    $button.append($image, $('<span>').text(label));
                    $options.append($button);
                });

                const selectedCourier = $select.find('option:selected').attr('data-courier-label') ||
                    $select.find('option:selected').text().trim();
                const title = $select.val() ? 'Pilih layanan ' + selectedCourier : 'Pilih layanan ekspedisi';
                $title.text(title);
            }

            // Memilih ekspedisi
            $(document).on('click', '.courier-option', function() {
                const $button = $(this);
                if ($button.hasClass('active') || $button.prop('disabled')) return;
                const $card = $button.closest('.order-card');
                $card.find('.courier-service-input').val('');
                $card.find('.courier-select').val($button.attr('data-courier')).trigger('change');
            });

            // Sinkronisasi tampilan tombol dengan select asli
            $(document).on('change', '.courier-select', function() {
                tampilkanEkspedisi($(this).closest('.order-card'));
            });

            // Menampilkan ekspedisi saat halaman dibuka
            $('.courier-select').each(function() {
                const $card = $(this).closest('.order-card');
                tampilkanEkspedisi($card);
                const observer = new MutationObserver(() => {
                    tampilkanEkspedisi($card);
                });

                observer.observe(this, {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['disabled', 'selected', 'value', 'label', 'data-reason']
                });
            });

            // Menampilkan layanan Reguler, Lite, Cargo, dan layanan lain dari API
            window.tampilkanLayananKurir = function(card, layanan, pertahankanPilihan = false) {
                const $card = $(card);
                const $panel = $card.find('.courier-service-panel');
                const $options = $card.find('.courier-service-options');
                const $serviceInput = $card.find('.courier-service-input');
                const $select = $card.find('.courier-select');
                const daftar = Array.isArray(layanan) ? layanan : [];
                const tersedia = daftar.filter(item => item && item.available);
                $panel.toggleClass('d-none', daftar.length === 0);
                $options.empty();
                $serviceInput.addClass('d-none');
                if (!daftar.length) {
                    if (!pertahankanPilihan) $serviceInput.val('');
                    return;
                }
                let selectedService = String($serviceInput.val() || '');
                if (!tersedia.some(item => item.value === selectedService)) {
                    selectedService = tersedia[0]?.value || '';
                }
                $serviceInput.val(selectedService);
                const courier = $select.val() || '';
                const logo = $select.find('option:selected').attr('data-logo') ||
                    "{{ asset('images/courier') }}/" + courier.toLowerCase() + '.png';
                daftar.forEach(function(item) {
                    const selected = selectedService === item.value;
                    const $button = $('<button>', {
                        type: 'button',
                        class: 'courier-service-option',
                        'data-service': item.value,
                        'aria-pressed': String(selected),
                        disabled: !item.available || $serviceInput.prop('disabled'),
                        title: item.reason || item.label
                    }).toggleClass('active', selected);
                    const $icon = $('<i>', {
                        class: 'bi bi-circle service-radio-icon'
                    });
                    const $label = $('<span>').text(item.label + (item.available ?
                        ' - Rp' + Number(item.total).toLocaleString('id-ID') : ' - ' + item
                        .reason));
                    const $image = $('<img>', {
                            class: 'courier-logo',
                            alt: ''
                        })
                        .on('error', function() {
                            $(this).remove();
                        }).attr('src', logo);
                    $button.append($icon, $label, $image);
                    $options.append($button);
                });
            };

            // Memilih layanan ekspedisi
            $(document).on('click', '.courier-service-option', function() {
                const $button = $(this);
                if ($button.prop('disabled')) return;
                const $card = $button.closest('.order-card');
                const $options = $button.closest('.courier-service-options');
                const $serviceInput = $card.find('.courier-service-input');
                const service = $button.attr('data-service');

                // Reset status aktif seluruh pilihan layanan
                $options.find('.courier-service-option').removeClass('active').attr('aria-pressed',
                    'false');

                // Aktifkan layanan yang dipilih
                $button.addClass('active').attr('aria-pressed', 'true');

                // Simpan layanan yang dipilih
                $serviceInput.val(service).trigger('change');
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
                    ($('#pickupAddressForm').data('pickup-address') || {})._id || '' : ''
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
                var days = isCustom ? Number(@json($selectedPickupDays)) : Number($option.data('days'));
                var time = isCustom ? @json($selectedPickupTime) : $option.data('time');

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

            $('#pickupDays, #pickupTime').on('input change', perbaruiTanggalPickup);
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
            // Perbarui ringkasan pengiriman
            function perbaruiRingkasan() {
                const $activeCards = $('.order-card:not(.is-removed)');
                let totalItems = 0;
                let totalWeight = 0;

                // Ambil pesanan yang sudah diverifikasi
                const $verifiedCards = $activeCards.filter(function() {
                    const $card = $(this);
                    return $card.find('.verified-checkbox').is(':checked') &&
                        $card.hasClass('is-verified') &&
                        $card.data('shipping-valid') === true;
                });

                // Hitung jumlah produk dan berat pesanan terverifikasi
                $verifiedCards.each(function() {
                    const $card = $(this);
                    totalItems += Number($card.find('input[name$="[quantity]"]').val()) || 0;
                    totalWeight += Number($card.find('input[name$="[weight]"]').val()) || 0;
                });

                // Perbarui ringkasan pengiriman
                $('#summaryOrders').text($verifiedCards.length);
                $('#activeOrderBadge').text($activeCards.length + ' pesanan');
                $('#summaryItems').text(totalItems);
                $('#summaryWeight').text(totalWeight.toLocaleString('id-ID'));

                // Aktifkan tombol jika minimal satu pesanan sudah diverifikasi
                $('#submitMengantar').prop('disabled',
                    $verifiedCards.length === 0 ||
                    Boolean($('#mengantarForm').data('sending')) ||
                    Boolean($('#mengantarForm').data('submitted'))
                );
            }

            // Menagtur tampilan Field jenis pembayaran
            function kolompembayaran(card) {
                var $card = $(card);
                var isCod = $card.find('.payment-radio:checked').val() === 'cod';
                var $paymentValue = $card.find('.payment-value-wrap');
                var $rawValue = $paymentValue.find('.payment-value-raw');
                $paymentValue.find('.payment-value-label').text(isCod ? 'Nilai COD (Rp)' : 'Nilai barang (Rp)');
                $rawValue.attr('name', isCod ? $paymentValue.data('cod-name') : $paymentValue.data('goods-name'));
            }

            function inisialisasiPilihanKurir(card) {
                var $card = $(card);
                var $courier = $card.find('.courier-select');

                if ($card.data('courier-payment-state')) return;

                var metodeAktif = $card.find('.payment-radio:checked').val() || 'non_cod';
                var kurirAwal = $courier.attr('data-initial-courier') || $courier.val() || '';
                var pilihanPerMetode = {
                    cod: '',
                    non_cod: kurirAwal
                };

                // Jika halaman memang dibuka dalam mode COD, pertahankan nilai yang sudah ada.
                if (metodeAktif === 'cod') {
                    pilihanPerMetode.cod = $courier.val() || '';
                }

                $card.data('courier-payment-state', pilihanPerMetode);
                const logos = {};
                $courier.find('option[data-logo]').each(function() {
                    logos[this.value] = $(this).attr('data-logo');
                });
                $card.data('courier-logos', logos);
                $card.data('active-payment-type', metodeAktif);
                // Jika sudah ada kurir dari database, jangan biarkan API menggantinya
                // dengan kurir pertama yang biasanya JNE.
                $card.data('courier-auto-select', !kurirAwal);
            }

            function simpanPilihanKurir(card) {
                var $card = $(card);
                inisialisasiPilihanKurir($card);

                var metodeAktif = $card.data('active-payment-type');
                var pilihanPerMetode = $card.data('courier-payment-state');
                pilihanPerMetode[metodeAktif] = $card.find('.courier-select').val() || '';
            }

            function sinkronkanKurirDenganPembayaran(card) {
                var $card = $(card);
                inisialisasiPilihanKurir($card);

                var metodeSebelumnya = $card.data('active-payment-type');
                var metodeBerikutnya = $card.find('.payment-radio:checked').val() || 'non_cod';
                var pilihanPerMetode = $card.data('courier-payment-state');

                if (metodeSebelumnya !== metodeBerikutnya) {
                    simpanPilihanKurir($card);
                }

                var kurirDatabase = $card.find('.courier-select').attr('data-initial-courier') || '';
                var kurirBerikutnya = metodeBerikutnya === 'non_cod' ?
                    (pilihanPerMetode[metodeBerikutnya] || kurirDatabase || '') :
                    (pilihanPerMetode[metodeBerikutnya] || '');
                $card.data('active-payment-type', metodeBerikutnya);
                // COD yang baru dipilih harus tetap kosong sampai pengguna memilih kurir.
                $card.data('courier-auto-select', metodeBerikutnya === 'non_cod' && !kurirBerikutnya);

                var $courier = $card.find('.courier-select');
                var adaKurirBerikutnya = $courier.find('option').filter(function() {
                    return $(this).val() === kurirBerikutnya;
                }).length > 0;

                // Kurir JT bisa hilang dari daftar saat COD karena tidak mendukung COD.
                // Tambahkan kembali opsi database agar dapat dipilih ketika kembali ke Non-COD.
                if (kurirBerikutnya && !adaKurirBerikutnya) {
                    $('<option>', {
                        value: kurirBerikutnya,
                        text: namaKurir(kurirBerikutnya)
                    }).appendTo($courier);
                }

                $card.find('.courier-service-input').val('');
                // Simpan tujuan pilihan walaupun option lama masih disabled dari mode pembayaran sebelumnya.
                $card.data('courier-requested', kurirBerikutnya);
                $courier.val(kurirBerikutnya);
            }

            function formatRupiah(value) {
                return 'Rp' + Number(value || 0).toLocaleString('id-ID');
            }

            function kosongkanRincianPembayaran($estimate) {
                const $breakdown = $estimate.find('[data-shipping-breakdown]');
                $breakdown.find('[data-shipping-base], [data-shipping-estimate-value]').text('Belum dihitung');
                $breakdown.find(
                    '[data-shipping-breakdown-row="discount"], [data-shipping-breakdown-row="extra-discount"], [data-shipping-breakdown-row="adjustment"], [data-shipping-breakdown-row="cod-fee"], [data-shipping-breakdown-row="cod-ppn"]'
                ).addClass('d-none');
                $estimate.find('[data-shipping-saving-message]').addClass('d-none');
            }

            // Normalisasi tarif: utamakan field Cargo pada layanan Cargo.
            function normalisasiTarif(kode, item) {
                const cargo = /Cargo$/i.test(kode);
                const angka = (...values) => {
                    for (const value of values) {
                        if (value === null || value === undefined || value === '') continue;
                        const n = Number(value);
                        if (Number.isFinite(n) && n >= 0) return n;
                    }
                    return null;
                };
                const base = cargo ? angka(item.cargoEstimatedPrice, item.cargoPrice, item.price) :
                    angka(item.estimatedPrice, item.price);
                const discountPercent = angka(cargo ? item.cargoDiscountPercent : item.discountPercent) ?? 0;
                const extraPercent = angka(cargo ? item.cargoDiscountExtraPercent : item.discountExtraPercent) ?? 0;
                const discount = angka(cargo ? item.cargoDiscount : item.discount) ?? (base ?? 0) *
                    discountPercent / 100;
                const extra = angka(cargo ? item.cargoDiscountExtra : item.discountExtra) ?? (base ?? 0) *
                    extraPercent / 100;
                // Jangan menebak total bila tarif final API tidak ada.
                const total = cargo ? angka(item.cargoEstimatedSpecialPrice, item.cargoEstimatedPrice, item
                        .cargoPrice) :
                    angka(item.estimatedSpecialPrice, item.estimatedPrice, item.price);
                const codFee = angka(item.codFee);
                const codPpn = angka(
                    item.codFeePpn,
                    item.codPpn,
                    item.codFeeVat,
                    item.codVat,
                    item.codFeeTax,
                    item.codTax,
                ) ?? (codFee === null ? null : Math.ceil(codFee * 11 / 100));
                return {
                    base,
                    discount,
                    extra,
                    discountPercent,
                    extraPercent,
                    total,
                    codFee,
                    codPpn,
                    eta: (cargo ? item.estimate_delivery_cargo : item.estimate_delivery) || item.estimatedDate ||
                        '-'
                };
            }

            function tampilkanRincianPembayaran($estimate, layanan, isCod) {
                const {
                    base,
                    discount,
                    extra,
                    discountPercent,
                    extraPercent,
                    total,
                    codFee,
                    codPpn
                } = layanan;
                const $breakdown = $estimate.find('[data-shipping-breakdown]');
                $breakdown.find('[data-shipping-base]').text(formatRupiah(base ?? total));
                $breakdown.find('[data-shipping-estimate-value]').text(formatRupiah(total));
                $breakdown.find('[data-shipping-discount-label]').text((discountPercent ? discountPercent + '% ' :
                    '') + 'Diskon Pengiriman');
                $breakdown.find('[data-shipping-discount]').text('-' + formatRupiah(discount));
                $breakdown.find('[data-shipping-breakdown-row="discount"]').toggleClass('d-none', discount <= 0);
                $breakdown.find('[data-shipping-extra-discount-label]').text((extraPercent ? extraPercent + '% ' :
                    '') + 'Extra Discount');
                $breakdown.find('[data-shipping-extra-discount]').text('-' + formatRupiah(extra));
                $breakdown.find('[data-shipping-breakdown-row="extra-discount"]').toggleClass('d-none', extra <= 0);
                const adjustment = total - ((base ?? total) - discount - extra);
                $breakdown.find('[data-shipping-adjustment]').text((adjustment < 0 ? '-' : '+') + formatRupiah(Math
                    .abs(adjustment)));
                $breakdown.find('[data-shipping-breakdown-row="adjustment"]').toggleClass('d-none', Math.abs(
                    adjustment) < 0.01);
                // COD fee ditampilkan sebagai informasi, tidak dijumlahkan lagi tanpa kepastian kontrak API.
                $breakdown.find('[data-shipping-cod-fee]').text(codFee === null ? 'Belum tersedia' : formatRupiah(
                    codFee));
                $breakdown.find('[data-shipping-breakdown-row="cod-fee"]').toggleClass('d-none', !isCod);
                $breakdown.find('[data-shipping-cod-ppn]').text(codPpn === null ? 'Belum tersedia' : formatRupiah(
                    codPpn));
                $breakdown.find('[data-shipping-breakdown-row="cod-ppn"]')
                    .toggleClass('d-none', !isCod || codPpn === null);
                const totalHemat = Math.max(0, (base ?? total) - total);
                $estimate.find('[data-shipping-saving-value]').text(formatRupiah(totalHemat));
                $estimate.find('[data-shipping-saving-message]').toggleClass('d-none', totalHemat <= 0);
            }

            function sinkronkanInputFormat(input) {
                var $input = $(input);
                var inputValue = String($input.val() || '');
                var rawValue;
                var formattedValue;

                if ($input.hasClass('weight-display')) {
                    var normalizedValue = (inputValue.includes(',') ? inputValue.replace(/\./g, '').replace(',',
                        '.') : inputValue).replace(/[^\d.]/g, '');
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

            // Kelompok ekspedisi berdasarkan key layanan API (bukan sekadar prefix).
            const kelompokKurir = {
                JNE: ['JNE', 'JNECargo'],
                SiCepat: ['SiCepat', 'SiCepatCargo'],
                SAP: ['SAP', 'SAPLite', 'SapCargo'],
                iDexpress: ['iDexpress', 'iDexpressCargo'],
                JT: ['JT', 'JTEco'],
                lion: ['lion'],
                anteraja: ['anteraja'],
                pos: ['pos'],
                spx: ['spx']
            };

            function kodeDasarKurir(kode) {
                const key = String(kode || '').trim().toLowerCase();
                if (/^(jnt|j&t)(?:\s*express)?$/i.test(key)) return 'JT';
                return Object.keys(kelompokKurir).find(courier =>
                    kelompokKurir[courier].some(service => service.toLowerCase() === key)) || kode;
            }

            function alasanLayanan(kode, item, weight, payment, isDangerous, tarif) {
                if (!item) return 'Tidak ada data dari API';
                if (item.unsupported === true) return 'Wilayah/layanan tidak tersedia';
                if (item.unsupportedPickup === true || item.unsupportedOriginSicepat === true || item
                    .unsupportedOriginSpx === true) return 'Pickup tidak tersedia';
                if (isDangerous && !['SiCepat', 'iDexpress'].includes(kodeDasarKurir(kode)))
                    return 'Full darat tidak tersedia';
                if (!['cod', 'non_cod'].includes(payment)) return 'Pilih pembayaran dahulu';
                if (payment === 'cod') {
                    if (item.unsupported_cod === true || item.coverage_cod === false) return 'Tidak mendukung COD';
                    // Kebijakan aman: flag COD hilang tidak otomatis dianggap mendukung.
                    if (item.unsupported_cod !== false && item.coverage_cod !== true)
                        return 'COD belum terverifikasi';
                }
                const minimumWeightCargo = Number(item.minimumWeightCargo);
                if (Number.isFinite(minimumWeightCargo) && minimumWeightCargo > weight) {
                    return 'Minimal ' + minimumWeightCargo + ' kg';
                }
                if (!Number.isFinite(tarif.total) || tarif.total <= 0) return 'Tarif tidak tersedia';
                return '';
            }

            function kelompokkanLayanan(data, weight, payment, isDangerous) {
                const hasil = {};
                Object.keys(kelompokKurir).forEach(kurir => {
                    hasil[kurir] = [];
                });
                Object.entries(data || {}).forEach(([kode, item]) => {
                    if (!item || typeof item !== 'object') return;
                    const kurir = kodeDasarKurir(kode);
                    if (!Object.prototype.hasOwnProperty.call(hasil, kurir)) return;
                    const tarif = normalisasiTarif(kode, item);
                    const reason = alasanLayanan(kode, item, weight, payment, isDangerous, tarif);
                    hasil[kurir].push({
                        value: kode,
                        label: namaLayanan(kode),
                        ...tarif,
                        reason,
                        available: !reason
                    });
                });
                Object.entries(hasil).forEach(([kurir, daftar]) => {
                    daftar.sort((a, b) => Number(b.value.toLowerCase() === kurir.toLowerCase()) - Number(a
                        .value.toLowerCase() === kurir.toLowerCase()));
                });
                return hasil;
            }

            function ambilDataEkspedisi(data, kode) {
                if (!data) return null;
                if (data[kode]) return data[kode];
                if (kode === 'SAP' && data.Sap) return data.Sap;
                if (kode === 'Sap' && data.SAP) return data.SAP;
                if (kode === 'JT') {
                    return data.JNT || data['J&T'] || data['J&T Express'] || data['JNT Express'] || null;
                }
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
                    JTEco: 'J&T Economy',
                    lion: 'Reguler',
                    anteraja: 'Reguler',
                    pos: 'Reguler',
                    spx: 'Reguler'
                } [kode] || kode;
            }

            function normalisasiWilayah(value) {
                return String(value || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
            }

            function nilaiWilayah($card, namaField) {
                return $.trim($card.find('input[name$="[' + namaField + ']"]').val() || '');
            }

            function cariWilayahTujuan(card, selesai, masihAktif = () => true) {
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
                const request = $.ajax({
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
                        if (!masihAktif()) return;
                        var hasil = $.isArray(response.data) ? response.data : [];
                        var provinsi = normalisasiWilayah(nilaiWilayah($card, 'receiver_province'));
                        var kota = normalisasiWilayah(nilaiWilayah($card, 'receiver_city'));
                        var kecamatan = normalisasiWilayah(nilaiWilayah($card, 'receiver_district'));
                        var desa = normalisasiWilayah(nilaiWilayah($card, 'receiver_subdistrict'));
                        var kodepos = normalisasiWilayah(nilaiWilayah($card, 'kodepos'));

                        var cocok = hasil.filter(function(item) {
                            return (!provinsi || normalisasiWilayah(item.PROVINCE_NAME) ===
                                    provinsi) &&
                                (!kota || normalisasiWilayah(item.CITY_NAME) === kota) &&
                                (!kecamatan || normalisasiWilayah(item.DISTRICT_NAME) ===
                                    kecamatan) &&
                                (!desa || normalisasiWilayah(item.SUBDISTRICT_NAME) === desa) &&
                                (!kodepos || normalisasiWilayah(item.ZIP_CODE) === kodepos);
                        });

                        // Jangan memilih wilayah berbeda hanya karena pencarian mengembalikan satu hasil.
                        var id = cocok.length === 1 && cocok[0]._id ? cocok[0]._id : null;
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
                        if (masihAktif()) selesai(null);
                    },
                    complete: function() {
                        if (masihAktif()) $estimate.removeData('wilayah-request');
                    }
                });
                return request;
            }

            // Batalkan respons lama ketika alamat, berat, pembayaran atau kurir berubah.
            function batalkanEstimasi(card) {
                const $card = $(card);
                const $estimate = $card.find('[data-shipping-estimate]');
                $estimate.data('request-id', ($estimate.data('request-id') || 0) + 1);
                $estimate.removeData('wilayah-request');
                $card.data('shipping-valid', false).removeData('shipping-groups');
                ['shipping-xhr', 'address-xhr'].forEach(key => {
                    const xhr = $card.data(key);
                    if (xhr && xhr.readyState !== 4) xhr.abort();
                    $card.removeData(key);
                });
                kosongkanRincianPembayaran($estimate);
                window.tampilkanLayananKurir($card, [], true);
                perbaruiRingkasan();
            }

            function jadwalkanEstimasi(card, delay = 350) {
                const $card = $(card);
                clearTimeout($card.data('estimate-timeout'));
                batalkanEstimasi($card);
                $card.data('estimate-timeout', setTimeout(() => perbaruiEstimasiOngkosKirim($card), delay));
            }

            function perbaruiTarifLayanan(card) {
                const $card = $(card);
                const $estimate = $card.find('[data-shipping-estimate]');
                const $value = $estimate.find('[data-shipping-estimate-value]');
                const $message = $estimate.find('[data-shipping-estimate-message]');
                const kurir = $card.find('.courier-select').val();
                const service = $card.find('.courier-service-input').val();
                const groups = $card.data('shipping-groups') || {};
                const layanan = (groups[kurir] || []).find(item => item.value === service && item.available);
                $card.data('shipping-valid', Boolean(layanan));
                if (!layanan) {
                    kosongkanRincianPembayaran($estimate);
                    $value.text('Belum dihitung').removeClass('text-success text-danger').addClass('text-muted');
                    $message.text(Object.values(groups).some(daftar => daftar.some(item => item.available)) ?
                        'Silakan pilih ekspedisi dan layanan yang tersedia.' :
                        'Tidak ada layanan yang memenuhi syarat pengiriman.');
                    perbaruiRingkasan();
                    return;
                }
                const isCod = $card.find('.payment-radio:checked').val() === 'cod';
                tampilkanRincianPembayaran($estimate, layanan, isCod);
                $value.removeClass('text-muted text-danger').addClass('text-success');
                $message.text(namaKurir(kurir) + ' - ' + layanan.label + '. Estimasi: ' + layanan.eta +
                    (isCod ? '. Biaya COD ditampilkan sebagai informasi API.' : ''));
                perbaruiRingkasan();
            }

            function tampilkanHasilEkspedisi(card, data, weight, payment, isDangerous) {
                const $card = $(card);
                const $courier = $card.find('.courier-select');
                const pilihanSaatIni = $card.data('courier-requested') ?? ($courier.val() || '');
                $card.removeData('courier-requested');
                const logos = $card.data('courier-logos') || {};
                const groups = kelompokkanLayanan(data, weight, payment, isDangerous);
                $card.data('shipping-groups', groups);
                $courier.empty().append(new Option('Pilih kurir', ''));
                // Hanya tampilkan ekspedisi yang mempunyai minimal satu layanan valid.
                Object.entries(groups).forEach(([kode, daftar]) => {
                    const tersedia = daftar.filter(item => item.available);
                    if (!tersedia.length) return;

                    const label = namaKurir(kode);
                    const harga = Math.min(...tersedia.map(item => item.total));
                    const text = label + ' - mulai ' + formatRupiah(harga);
                    const $option = $('<option>', {
                            value: kode,
                            text: text
                        })
                        .attr('data-courier-label', label);
                    if (logos[kode]) $option.attr('data-logo', logos[kode]);
                    $courier.append($option);
                });
                const kurirValid = kode => (groups[kode] || []).some(item => item.available);
                let pilihan = kurirValid(pilihanSaatIni) ? pilihanSaatIni : '';
                if (!pilihan && !pilihanSaatIni && $card.data('courier-auto-select') !== false) {
                    pilihan = Object.keys(groups).find(kurirValid) || '';
                }
                $courier.val(pilihan);
                if (!pilihan) $card.find('.courier-service-input').val('');
                // Observer akan menyelaraskan tombol ekspedisi; tidak memicu change berulang.
                window.tampilkanLayananKurir($card, groups[pilihan] || []);
                if (pilihan) simpanPilihanKurir($card);
                perbaruiTarifLayanan($card);
                if (pilihanSaatIni && !pilihan) {
                    $card.find('[data-shipping-estimate-message]').text(
                        'Ekspedisi sebelumnya tidak tersedia untuk kondisi pengiriman ini. Pilih ekspedisi lain.'
                    );
                }
            }

            function perbaruiEstimasiOngkosKirim(card) {
                const $card = $(card);
                if ($card.hasClass('is-removed')) return;
                clearTimeout($card.data('estimate-timeout'));
                batalkanEstimasi($card);
                const $estimate = $card.find('[data-shipping-estimate]');
                const $value = $estimate.find('[data-shipping-estimate-value]');
                const $message = $estimate.find('[data-shipping-estimate-message]');
                const requestId = $estimate.data('request-id');
                const masihAktif = () => requestId === $estimate.data('request-id') && !$card.hasClass(
                    'is-removed');
                const destinationId = $card.find('.destination-id').val();
                const weightKg = Number($card.find('input[name$="[weight]"]').val());
                const payment = $card.find('.payment-radio:checked').val() || '';
                const isDangerous = $card.find('.dangerous-goods-toggle').is(':checked');
                if (!destinationId) {
                    $value.text('Mencari wilayah...');
                    $message.text('Mencocokkan alamat penerima dengan wilayah Mengantar...');
                    const xhr = cariWilayahTujuan($card, function(id) {
                        if (!masihAktif()) return;
                        if (id) {
                            perbaruiEstimasiOngkosKirim($card);
                            return;
                        }
                        $card.find('[data-destination-status]').text(
                            'Wilayah belum terverifikasi. Periksa alamat.').removeClass(
                            'text-success text-muted').addClass('text-danger');
                        $value.text('Belum dihitung');
                        $message.text(
                            'Wilayah tujuan belum ditemukan atau hasil pencarian ambigu. Periksa alamat.'
                        );
                    }, masihAktif);
                    if (xhr) $card.data('address-xhr', xhr);
                    return;
                }
                $card.find('[data-destination-status]').text('Wilayah tujuan terhubung ke Mengantar.').removeClass(
                    'text-danger text-muted').addClass('text-success');
                if (!Number.isFinite(weightKg) || weightKg <= 0) {
                    $value.text('Belum dihitung');
                    $message.text('Masukkan berat paket yang valid.');
                    return;
                }
                if (!['cod', 'non_cod'].includes(payment)) {
                    $message.text('Pilih metode pembayaran terlebih dahulu.');
                    return;
                }
                const requestWeight = Math.max(weightKg, 1);
                // Pertahankan kontrak route lama: destination_id dan weight.
                const cacheKey = destinationId + '|' + requestWeight;
                const cache = $card.data('shipping-cache');
                $value.text('Menghitung...').removeClass('text-success text-danger').addClass('text-muted');
                $message.text(isDangerous ? 'Mengambil tarif full darat dari Mengantar...' :
                    'Mengambil tarif dari Mengantar...');
                const selesai = data => {
                    if (masihAktif()) tampilkanHasilEkspedisi($card, data, weightKg, payment, isDangerous);
                };
                if (cache && cache.key === cacheKey && Date.now() - cache.time < 60000) {
                    selesai(cache.data);
                    return;
                }
                const xhr = $.ajax({
                    url: "{{ route('api.mengantar.ekspedisi') }}",
                    type: 'GET',
                    dataType: 'json',
                    headers: {
                        'Accept': 'application/json'
                    },
                    data: {
                        destination_id: destinationId,
                        weight: requestWeight
                    },
                    success: function(response) {
                        if (!masihAktif()) return;
                        if (!response || response.success === false || !response.data || typeof response
                            .data !== 'object' || Array.isArray(response.data)) {
                            $value.text('Gagal dihitung');
                            $message.text(response?.message || 'Response tarif Mengantar tidak valid.');
                            return;
                        }
                        $card.data('shipping-cache', {
                            key: cacheKey,
                            data: response.data,
                            time: Date.now()
                        });
                        selesai(response.data);
                    },
                    error: function(xhr, status) {
                        if (!masihAktif() || status === 'abort') return;
                        $value.text('Gagal dihitung').removeClass('text-success text-muted').addClass(
                            'text-danger');
                        $message.text(xhr.responseJSON?.message ||
                            'Gagal mengambil ongkos kirim dari Mengantar.');
                    }
                });
                $card.data('shipping-xhr', xhr);
            }

            function kesalahanVerifikasi(card) {
                const $card = $(card);
                const field = key => $card.find('[name$="[' + key + ']"]').val();
                if (!String(field('receiver_name') || '').trim()) return 'Nama penerima belum diisi.';
                if (!String(field('receiver_phone') || '').trim()) return 'Nomor HP penerima belum diisi.';
                if (!String(field('receiver_address') || '').trim()) return 'Alamat lengkap belum diisi.';
                if (!$card.find('.destination-id').val()) return 'Wilayah tujuan belum terverifikasi.';
                if (!Number.isFinite(Number(field('weight'))) || Number(field('weight')) <= 0)
                    return 'Berat paket tidak valid.';
                if (!Number.isInteger(Number(field('quantity'))) || Number(field('quantity')) < 1)
                    return 'Jumlah produk tidak valid.';
                const payment = $card.find('.payment-radio:checked').val();
                if (!['cod', 'non_cod'].includes(payment)) return 'Pilih metode pembayaran.';
                const amountField = payment === 'cod' ? 'cod_value' : 'goods_value';
                const amountLabel = payment === 'cod' ? 'Nilai COD' : 'Nilai barang';
                if (field(amountField) === '' || field(amountField) == null || !Number.isFinite(Number(field(
                        amountField))) || Number(field(amountField)) <= 0) return amountLabel + ' belum valid.';
                const kurir = $card.find('.courier-select').val();
                const service = $card.find('.courier-service-input').val();
                const groups = $card.data('shipping-groups') || {};
                const layananKurir = groups[kurir] || [];
                let layananTerpilih = layananKurir.find(item => item.value === service && item.available);
                // Jika nilai layanan lama/kosong tidak lagi cocok dengan kode API,
                // gunakan layanan valid pertama tanpa meminta pengguna mengulang aksi.
                if (!layananTerpilih) {
                    layananTerpilih = layananKurir.find(item => item.available);
                    if (layananTerpilih) {
                        $card.find('.courier-service-input').val(layananTerpilih.value);
                    }
                }
                if (!layananTerpilih)
                    return 'Layanan ekspedisi belum valid.';
                return '';
            }

            function nomorPesanan(card) {
                return $(card).find('input[name$="[no_pesanan]"]').val() || 'Nomor pesanan tidak diketahui';
            }

            function statusVerifikasi(card, isVerified) {
                const $card = $(card);
                const error = isVerified ? kesalahanVerifikasi($card) : '';
                isVerified = Boolean(isVerified && !error);
                $card.find('.verified-checkbox').prop('checked', isVerified);
                $card.toggleClass('is-verified', isVerified);
                // Hanya field pesanan dikunci. Status tombol layanan dihitung ulang sesuai ketersediaan.
                $card.find('.order-fields :input').prop('disabled', isVerified);
                $card.find('.dangerous-goods-toggle').prop('disabled', true);
                if (!isVerified) kolompembayaran($card);
                const groups = $card.data('shipping-groups') || {};
                const kurir = $card.find('.courier-select').val();
                window.tampilkanLayananKurir($card, groups[kurir] || [], true);
                $card.find('.verification-title').text(isVerified ? 'Pesanan sudah diverifikasi' :
                    'Tandai sudah diverifikasi');
                $card.find('.verification-description').text(error || (isVerified ?
                    'Field terkunci dan siap diproses.' : 'Pastikan seluruh data pesanan sudah sesuai.'));
                $card.find('.verification-status').text(isVerified ? 'Terverifikasi' : 'Belum diverifikasi');
                perbaruiRingkasan();
                return error;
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
                inisialisasiPilihanKurir($card);
                // Tarif harus dimuat ulang sebelum verifikasi setelah reload/validasi gagal.
                statusVerifikasi($card, false);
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
                    jadwalkanEstimasi(card);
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
                sinkronkanKurirDenganPembayaran(card);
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
                if ($(this).hasClass('courier-select')) {
                    $(card).removeData('courier-requested');
                    simpanPilihanKurir(card);
                }
                jadwalkanEstimasi(card);
            });

            $form.on('input change',
                'input[name$="[receiver_province]"], input[name$="[receiver_city]"], input[name$="[receiver_district]"], input[name$="[receiver_subdistrict]"], input[name$="[kodepos]"]',
                function() {
                    var card = $(this).closest('.order-card');
                    $(card).find('.destination-id').val('');
                    $(card).find('[data-destination-status]').text('Mencari ulang wilayah tujuan...')
                        .removeClass('text-success text-danger').addClass('text-muted');
                    jadwalkanEstimasi(card, 500);
                }
            );

            $form.on('change', '.courier-service-input', function() {
                perbaruiTarifLayanan($(this).closest('.order-card'));
            });

            $form.on('change', '.verified-checkbox', function() {
                var $card = $(this).closest('.order-card');
                const error = statusVerifikasi($card, $(this).prop('checked'));
                if (error) Swal.fire('Belum bisa diverifikasi', nomorPesanan($card) + ': ' + error,
                    'warning');
                perbaruiStatusVerifikasiSemua();
            });

            $form.on('change', '#verifyAllOrders', function() {
                const isVerified = $(this).prop('checked');
                const gagal = [];
                $('.order-card:not(.is-removed)').each(function() {
                    const $card = $(this);
                    const error = statusVerifikasi($card, isVerified);
                    if (error) {
                        gagal.push({
                            nomor: nomorPesanan($card),
                            error: error
                        });
                    }
                });
                perbaruiStatusVerifikasiSemua();
                if (gagal.length) {
                    const daftarGagal = gagal.map(item =>
                        '<li><strong>' + amankanTeksHtml(item.nomor) + '</strong>: ' +
                        amankanTeksHtml(item.error) + '</li>'
                    ).join('');
                    Swal.fire({
                        icon: 'warning',
                        title: 'Verifikasi belum lengkap',
                        html: '<div class="small text-start" style="font-size: 0.75rem;"><p class="mb-2">Pesanan berikut masih memiliki data pengiriman yang belum valid:</p><ul class="mb-0">' +
                            daftarGagal + '</ul></div>'
                    });
                }
            });

            $form.on('click', '.remove-order', function() {
                var $card = $(this).closest('.order-card');
                clearTimeout($card.data('estimate-timeout'));
                $card.addClass('is-removed');
                batalkanEstimasi($card);
                $card.find(':input').prop('disabled', true);
                perbaruiRingkasan();
                perbaruiStatusVerifikasiSemua();
            });

            // Mengambil data pesanan yang sudah diverifikasi
            function ambilPesananTerverifikasi() {
                const orders = [];
                const $cards = $('.order-card:not(.is-removed)');

                $cards.each(function() {
                    const $card = $(this);

                    // Lewati pesanan yang belum diverifikasi atau tidak valid
                    if (!$card.find('.verified-checkbox').is(':checked')) return;
                    if (!$card.hasClass('is-verified')) return;
                    if (!$card.data('shipping-valid')) return;

                    // Mengambil nilai berdasarkan nama field
                    const field = key => $card.find('[name$="[' + key + ']"]').val();
                    const payment = $card.find('.payment-radio:checked').val();

                    const order = {
                        no_pesanan: field('no_pesanan'),
                        receiver_name: field('receiver_name'),
                        receiver_phone: field('receiver_phone'),
                        receiver_address: field('receiver_address'),
                        receiver_province: field('receiver_province'),
                        receiver_city: field('receiver_city'),
                        receiver_district: field('receiver_district'),
                        receiver_subdistrict: field('receiver_subdistrict'),
                        kodepos: field('kodepos'),
                        destination_id: field('destination_id'),
                        payment_type: payment,
                        courier: field('courier'),
                        service: field('service'),
                        weight: Number(field('weight')),
                        quantity: Number(field('quantity')),
                        delivery_instruction: field('delivery_instruction'),
                        dangerous_goods: $card.find('.dangerous-goods-toggle').is(':checked') ? 1 : 0,
                        verified: 1
                    };

                    if (payment === 'cod') {
                        order.cod_value = Number(field('cod_value'));
                    } else {
                        order.goods_value = Number(field('goods_value'));
                    }

                    orders.push(order);
                });

                return orders;
            }

            // Mengirim pesanan terverifikasi melalui AJAX
            // Membuat pesanan di Mengantar
            $form.on('submit', async function(e) {
                e.preventDefault();

                if ($form.data('sending') || $form.data('submitted')) return;

                const $button = $('#submitMengantar');
                const orders = ambilPesananTerverifikasi();
                const $cards = $('.order-card:not(.is-removed)')
                    .has('.verified-checkbox:checked');

                // Pastikan terdapat pesanan terverifikasi
                if (!orders.length) {
                    Swal.fire('Peringatan', 'Belum ada pesanan yang diverifikasi.', 'warning');
                    return;
                }

                // Validasi ulang pesanan
                let pesan = '';

                $cards.each(function() {
                    const $card = $(this);
                    pesan = kesalahanVerifikasi($card);

                    if (!$card.hasClass('is-verified')) {
                        pesan = 'Pesanan belum diverifikasi.';
                    }

                    if (pesan) return false;
                });

                if (pesan || orders.length !== $cards.length) {
                    Swal.fire('Pengajuan belum siap', pesan || 'Data pesanan belum valid.', 'warning');
                    return;
                }

                // Batasi satu pesanan selama pengujian
                if (orders.length !== 1) {
                    Swal.fire('Peringatan', 'Pilih satu pesanan untuk pengujian.', 'warning');
                    return;
                }

                // Siapkan data pengiriman
                const payload = {
                    pickup_address_id: @json(data_get($pickupAddress ?? null, '_id')),
                    pickup_schedule_id: $('#pickupScheduleId').val() || 'custom',
                    pickup_days: Number($('#pickupDays').val()),
                    pickup_time: $('#pickupTime').val(),
                    pickup_volume: $('#pickupVolume').val(),
                    orders: orders
                };

                // Validasi alamat dan jadwal pickup
                if (!payload.pickup_address_id) {
                    Swal.fire('Peringatan', 'Alamat pickup belum tersedia.', 'warning');
                    return;
                }

                if (payload.pickup_schedule_id === 'custom') {
                    Swal.fire('Peringatan', 'Gunakan jadwal pickup aktif untuk pengujian.', 'warning');
                    return;
                }

                // Konfirmasi sebelum membuat pesanan
                $form.data('sending', true);

                const confirmation = await Swal.fire({
                    title: 'Buat Pesanan Mengantar?',
                    text: orders.length + ' pesanan akan dikirim ke sandbox Mengantar.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Buat Pesanan!',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    allowOutsideClick: false
                });

                if (!confirmation.isConfirmed) {
                    $form.data('sending', false);
                    return;
                }

                // Kirim pesanan ke Controller
                $.ajax({
                    url: "{{ route('meta.mengantar.createOrder') }}",
                    type: 'POST',
                    contentType: 'application/json',
                    dataType: 'json',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $form.find('[name="_token"]').val()
                    },
                    data: JSON.stringify(payload),
                    beforeSend: function() {
                        $form.data('submitted', true);

                        $button.prop('disabled', true).html(
                            '<span class="spinner-border spinner-border-sm me-1"></span>Membuat pesanan...'
                        );

                        Swal.fire({
                            title: 'Memproses pesanan',
                            text: 'Mengirim data ke Mengantar.',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: function() {
                                Swal.showLoading();
                            }
                        });
                    },
                    success: function(response) {
                        const hasil = response.response?.data?.[0];

                        // Periksa keberhasilan pembuatan pesanan
                        if (!response.success || !hasil?.cnote_no) {
                            Swal.fire(
                                'Periksa Pengajuan',
                                response.response?.message ||
                                response.message ||
                                'Status pesanan belum dapat dipastikan.',
                                'warning'
                            );
                            return;
                        }

                        // Tampilkan hasil pembuatan pesanan
                        console.log('Hasil Create Order:', {
                            no_pesanan: response.no_pesanan,
                            order_id: hasil.ORDER_ID,
                            resi: hasil.cnote_no,
                            status: hasil.status,
                            isPaid: hasil.isPaid
                        });

                        Swal.fire({
                            icon: hasil.isPaid === false ? 'warning' : 'success',
                            title: 'Pesanan Tercatat',
                            text: 'Nomor Resi: ' + hasil.cnote_no +
                                (hasil.isPaid === false ?
                                    ' — Pembayaran belum selesai.' : ''),
                            confirmButtonText: 'OK',
                            allowOutsideClick: false
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Pengajuan Bermasalah',
                            text: (xhr.responseJSON?.message ||
                                    'Terjadi kesalahan pada server.') +
                                ' Periksa status pesanan sebelum mengajukan ulang.'
                        });
                    },
                    complete: function() {
                        $form.data('sending', false);

                        // Tetap kunci tombol untuk mencegah pengajuan ganda
                        $button.prop('disabled', true).html(
                            '<i class="bi bi-info-circle me-1"></i>Periksa Hasil Pengajuan'
                        );
                    }
                });
            });

            perbaruiRingkasan();
        });
    </script>
@endpush
