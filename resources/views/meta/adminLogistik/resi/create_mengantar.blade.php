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
                    Pickup {{ \Carbon\Carbon::parse($pickupDate)->translatedFormat('d M Y') }}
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
                    <div class="display-6 text-muted mb-3"><i class="bi bi-box-seam"></i></div>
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

                                            <div class="order-fields">
                                                <section class="detail-section">
                                                    <div class="detail-section-heading">
                                                        <span class="detail-section-icon"><i
                                                                class="bi bi-person"></i></span>
                                                        <div>
                                                            <div class="detail-section-title">Pembeli</div>
                                                            <small class="detail-section-help">Informasi penerima dan alamat
                                                                tujuan</small>
                                                        </div>
                                                    </div>
                                                    <div class="row g-3">
                                                        <div class="col-md-6">
                                                            <label class="form-label small fw-semibold">Nama
                                                                penerima</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_name]"
                                                                value="{{ old("orders.$index.receiver_name", $orderInput['receiver_name'] ?? $order->nama_pembeli) }}"
                                                                required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label small fw-semibold">Nomor HP
                                                                penerima</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_phone]"
                                                                value="{{ old("orders.$index.receiver_phone", $orderInput['receiver_phone'] ?? ($address?->phone ?? '')) }}"
                                                                placeholder="08xxxxxxxxxx" required>
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Alamat
                                                                lengkap</label>
                                                            <textarea class="form-control form-control-sm" rows="2" name="orders[{{ $index }}][receiver_address]"
                                                                required>{{ old("orders.$index.receiver_address", $orderInput['receiver_address'] ?? ($address?->alamat_lengkap ?? '')) }}</textarea>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small">Provinsi</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_province]"
                                                                value="{{ old("orders.$index.receiver_province", $orderInput['receiver_province'] ?? ($address?->provinsi ?? '')) }}">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small">Kabupaten / kota</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_city]"
                                                                value="{{ old("orders.$index.receiver_city", $orderInput['receiver_city'] ?? ($address?->kabupaten_kota ?? '')) }}">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small">Kecamatan</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_district]"
                                                                value="{{ old("orders.$index.receiver_district", $orderInput['receiver_district'] ?? ($address?->kecamatan ?? '')) }}">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small">Kode pos</label>
                                                            <input type="text" inputmode="numeric" maxlength="5"
                                                                class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][receiver_zip]"
                                                                value="{{ old("orders.$index.receiver_zip", $orderInput['receiver_zip'] ?? '') }}"
                                                                placeholder="5 digit">
                                                        </div>
                                                    </div>
                                                </section>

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
                                                            <div class="product-preview rounded-3 p-2 small">
                                                                <div class="text-muted mb-1"><i
                                                                        class="bi bi-box me-1"></i>Produk dari pesanan
                                                                </div>
                                                                <div class="fw-semibold">
                                                                    {{ $productName ?: 'Produk pesanan' }}</div>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Jenis paket</label>
                                                            @php $packageValue = old("orders.$index.package_type", $orderInput['package_type'] ?? 'parcel'); @endphp
                                                            <select class="form-select form-select-sm"
                                                                name="orders[{{ $index }}][package_type]" required>
                                                                <option value="parcel"
                                                                    {{ $packageValue === 'parcel' ? 'selected' : '' }}>
                                                                    Paket
                                                                </option>
                                                                <option value="document"
                                                                    {{ $packageValue === 'document' ? 'selected' : '' }}>
                                                                    Dokumen</option>
                                                                <option value="other"
                                                                    {{ $packageValue === 'other' ? 'selected' : '' }}>
                                                                    Lainnya
                                                                </option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label small fw-semibold">Nama isi
                                                                paket</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][goods_name]"
                                                                value="{{ old("orders.$index.goods_name", $orderInput['goods_name'] ?? ($productName ?: 'Produk')) }}"
                                                                required>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Jumlah</label>
                                                            <input type="number" min="1"
                                                                class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][quantity]"
                                                                value="{{ old("orders.$index.quantity", $orderInput['quantity'] ?? $quantity) }}"
                                                                required>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Berat
                                                                (gram)</label>
                                                            <input type="number" min="1"
                                                                class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][weight]"
                                                                value="{{ old("orders.$index.weight", $orderInput['weight'] ?? 1000) }}"
                                                                required>
                                                        </div>
                                                    </div>
                                                </section>

                                                <section class="detail-section">
                                                    <div class="detail-section-heading">
                                                        <span class="detail-section-icon"><i
                                                                class="bi bi-wallet2"></i></span>
                                                        <div>
                                                            <div class="detail-section-title">Pembayaran</div>
                                                            <small class="detail-section-help">Metode dan nilai
                                                                transaksi</small>
                                                        </div>
                                                    </div>
                                                    <div class="row g-3">
                                                        <div class="col-md-4">
                                                            <label
                                                                class="form-label small fw-semibold d-block">Pembayaran</label>
                                                            @php $paymentValue = old("orders.$index.payment_type", $orderInput['payment_type'] ?? 'non_cod'); @endphp
                                                            <div class="d-flex gap-3 pt-1">
                                                                <label class="form-check small">
                                                                    <input class="form-check-input payment-radio"
                                                                        type="radio"
                                                                        name="orders[{{ $index }}][payment_type]"
                                                                        value="cod"
                                                                        {{ $paymentValue === 'cod' ? 'checked' : '' }}>
                                                                    <span class="form-check-label">COD</span>
                                                                </label>
                                                                <label class="form-check small">
                                                                    <input class="form-check-input payment-radio"
                                                                        type="radio"
                                                                        name="orders[{{ $index }}][payment_type]"
                                                                        value="non_cod"
                                                                        {{ $paymentValue === 'non_cod' ? 'checked' : '' }}>
                                                                    <span class="form-check-label">Non-COD</span>
                                                                </label>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Nilai barang
                                                                (Rp)</label>
                                                            <input type="number" min="0"
                                                                class="form-control form-control-sm money-field"
                                                                name="orders[{{ $index }}][goods_value]"
                                                                value="{{ old("orders.$index.goods_value", $orderInput['goods_value'] ?? ($order->total_harga ?? 0)) }}">
                                                        </div>
                                                        <div class="col-md-4 cod-value-wrap">
                                                            <label class="form-label small fw-semibold">Nilai COD
                                                                (Rp)</label>
                                                            <input type="number" min="0"
                                                                class="form-control form-control-sm money-field cod-value"
                                                                name="orders[{{ $index }}][cod_value]"
                                                                value="{{ old("orders.$index.cod_value", $orderInput['cod_value'] ?? ($order->total_harga ?? 0)) }}">
                                                        </div>
                                                    </div>
                                                </section>

                                                <section class="detail-section">
                                                    <div class="detail-section-heading">
                                                        <span class="detail-section-icon"><i
                                                                class="bi bi-truck"></i></span>
                                                        <div>
                                                            <div class="detail-section-title">Pengiriman</div>
                                                            <small class="detail-section-help">Kurir dan instruksi
                                                                pengantaran</small>
                                                        </div>
                                                    </div>
                                                    <div class="row g-3">
                                                        <div class="col-md-6">
                                                            <label class="form-label small fw-semibold">Kurir /
                                                                ekspedisi</label>
                                                            <select class="form-select form-select-sm"
                                                                name="orders[{{ $index }}][courier]" required>
                                                                @php $courierValue = old("orders.$index.courier", $orderInput['courier'] ?? ''); @endphp
                                                                <option value="">Pilih kurir</option>
                                                                @foreach (['JNE', 'SiCepat', 'SAP', 'J&T', 'Ninja', 'ID Express', 'Pos Indonesia'] as $courier)
                                                                    <option value="{{ $courier }}"
                                                                        {{ $courierValue === $courier ? 'selected' : '' }}>
                                                                        {{ $courier }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label small fw-semibold">Layanan</label>
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="orders[{{ $index }}][service]"
                                                                value="{{ old("orders.$index.service", $orderInput['service'] ?? '') }}"
                                                                placeholder="Regular / EZ / Cargo">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label small fw-semibold">Instruksi
                                                                pengiriman
                                                                <span
                                                                    class="text-muted fw-normal">(opsional)</span></label>
                                                            <textarea class="form-control form-control-sm" rows="2"
                                                                name="orders[{{ $index }}][delivery_instruction]"
                                                                placeholder="Contoh: hubungi penerima sebelum mengantar.">{{ old("orders.$index.delivery_instruction", $orderInput['delivery_instruction'] ?? '') }}</textarea>
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-check small mb-0">
                                                                <input class="form-check-input" type="checkbox"
                                                                    name="orders[{{ $index }}][dangerous_goods]"
                                                                    value="1"
                                                                    {{ old("orders.$index.dangerous_goods", $orderInput['dangerous_goods'] ?? false) ? 'checked' : '' }}>
                                                                <span class="form-check-label">Tandai sebagai barang
                                                                    berbahaya
                                                                    / jalur darat</span>
                                                            </label>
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
                                    <div><span>Total berat</span><strong><span id="summaryWeight">0</span> gram</strong>
                                    </div>
                                    <div>
                                        <span>Pickup</span><strong>{{ \Carbon\Carbon::parse($pickupDate)->format('d/m/Y') }}</strong>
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
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold" for="pickupName">Nama toko /
                                            gudang</label>
                                        <input type="text" class="form-control" id="pickupName" name="PICKUP_NAME"
                                            required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold" for="pickupPic">Nama penanggung
                                            jawab</label>
                                        <input type="text" class="form-control" id="pickupPic" name="PICKUP_PIC"
                                            required>
                                    </div>
                                    <div class="col-md-6">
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
    <link rel="stylesheet" href="{{ asset('css/Meta/pengajuan_mengantar.css') }}">
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {
            var form = $('#mengantarForm');
            var pickupModalElement = document.getElementById('pickupAddressModal');
            var pickupModal = pickupModalElement ? bootstrap.Modal.getOrCreateInstance(pickupModalElement) : null;
            var pickupAddressForm = $('#pickupAddressForm');
            var pickupAddressBaseUrl = @json(url('/meta/mengantar/alamat-pickup'));
            var pickupAddressData = @json($pickupAddress ?: null);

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

            // Mengisi Field Edit / Add Alamat Pickup
            $(document).on('click', '.open-pickup-modal', function() {
                var mode = $(this).data('mode');
                var address = {};
                pickupAddressForm[0].reset();

                if (mode === 'edit') {
                    address = pickupAddressData || {};
                    $('#pickupAddressModalLabel').text('Edit alamat pickup');
                } else {
                    $('#pickupAddressModalLabel').text('Tambah alamat pickup');
                }

                pickupAddressForm.data('address-id', address._id || '');
                $('#pickupName').val(address.PICKUP_NAME || '');
                $('#pickupPic').val(address.PICKUP_PIC || '');
                $('#pickupPicPhone').val(address.PICKUP_PIC_PHONE || '');
                $('#pickupAddress').val(address.PICKUP_ADDRESS || '');
                $('#pickupAutofill').val(address.PICKUP_AUTOFILL || '');
                $('#pickupLocationSearch').val([
                    address.PICKUP_SUBDISTRICT,
                    address.PICKUP_DISTRICT,
                    address.PICKUP_CITY,
                    address.PICKUP_REGION,
                    address.PICKUP_ZIP
                ].filter(Boolean).join(', '));

                $('#pickupLocationResults').empty();
                $('#pickupAddressAlert').addClass('d-none').empty();

                if (address.PICKUP_AUTOFILL) {
                    $('#pickupLocationHint').text(
                        'Wilayah tersimpan. Cari ulang jika ingin mengubah wilayah pickup.');
                } else {
                    $('#pickupLocationHint').text(
                        'Pilih salah satu hasil pencarian agar wilayah pickup tersimpan.');
                }

                if (pickupModal) pickupModal.show();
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

            // Submit Alamat
            pickupAddressForm.on('submit', function(event) {
                event.preventDefault();
                var addressId = pickupAddressForm.data('address-id');
                var saveButton = $('#savePickupAddress');
                var payload = {};

                $.each(pickupAddressForm.serializeArray(), function(index, field) {
                    payload[field.name] = field.value;
                });

                saveButton.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...');
                $('#pickupAddressAlert').addClass('d-none').empty();

                $.ajax({
                    url: addressId ?
                        "{{ route('meta.mengantar.pickupAddress.update', ['id' => '__ID__']) }}"
                        .replace('__ID__', encodeURIComponent(addressId)) :
                        "{{ route('meta.mengantar.pickupAddress.store') }}",
                    type: addressId ? 'PUT' : 'POST',
                    data: JSON.stringify(payload),
                    contentType: 'application/json; charset=UTF-8',
                    dataType: 'json',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(data) {
                        if (data.success === false) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: data.message || 'Alamat pickup gagal disimpan.',
                                confirmButtonText: 'OK'
                            });
                            return;
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: addressId ? 'Alamat pickup berhasil diperbarui.' :
                                'Alamat pickup berhasil ditambahkan.',
                            confirmButtonText: 'OK',
                            allowOutsideClick: false,
                            allowEscapeKey: false
                        }).then(function() {
                            window.location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: xhr.responseJSON?.message ||
                                'Alamat pickup gagal disimpan.',
                            confirmButtonText: 'OK'
                        });
                    },
                    complete: function() {
                        saveButton.prop('disabled', false).html(
                            '<i class="bi bi-check2 me-1"></i>Simpan alamat');
                    }
                });
            });

            // Hapus Alamat Pickup
            $('#deletePickupAddress').on('click', function() {
                var addressId = pickupAddressForm.data('address-id');
                var button = $(this);
                if (!addressId) return;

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
                    button.prop('disabled', true).html(
                        '<span class="spinner-border spinner-border-sm me-1"></span>Menghapus...'
                    );

                    $.ajax({
                        url: "{{ route('meta.mengantar.pickupAddress.destroy', ['id' => '__ID__']) }}"
                            .replace('__ID__', encodeURIComponent(addressId)),
                        type: 'DELETE',
                        dataType: 'json',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(data) {
                            if (data.success === false) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: data.message ||
                                        'Alamat pickup gagal dihapus.'
                                });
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
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: xhr.responseJSON?.message ||
                                    'Alamat pickup gagal dihapus.'
                            });
                        },
                        complete: function() {
                            button.prop('disabled', false).html(
                                '<i class="bi bi-trash me-1"></i>Hapus alamat');
                        }
                    });
                });
            });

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

            function aturStatusVerifikasi(card, isVerified) {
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
                var activeCards = $('.order-card').not('.is-removed');
                var total = activeCards.length;
                var verified = activeCards.filter(function() {
                    return $(this).find('.verified-checkbox').is(':checked');
                }).length;
                var verifyAll = $('#verifyAllOrders');

                verifyAll.prop('checked', total > 0 && verified === total);
                verifyAll.prop('indeterminate', verified > 0 && verified < total);
            }

            $('.order-card').each(function() {
                var card = $(this);
                kolompembayaran(card);
                aturStatusVerifikasi(card, card.find('.verified-checkbox').is(':checked'));
            });
            perbaruiStatusVerifikasiSemua();

            form.on('change input', 'input[name$="[quantity]"], input[name$="[weight]"]', perbaruiRingkasan);
            form.on('change', '.payment-radio', function() {
                kolompembayaran($(this).closest('.order-card'));
            });
            form.on('change', '.verified-checkbox', function() {
                aturStatusVerifikasi($(this).closest('.order-card'), this.checked);
                perbaruiStatusVerifikasiSemua();
            });
            form.on('change', '#verifyAllOrders', function() {
                var isVerified = this.checked;

                $('.order-card').not('.is-removed').each(function() {
                    var card = $(this);
                    card.find('.verified-checkbox').prop('checked', isVerified);
                    aturStatusVerifikasi(card, isVerified);
                });
                perbaruiStatusVerifikasiSemua();
            });
            form.on('click', '.remove-order', function() {
                var card = $(this).closest('.order-card');
                card.addClass('is-removed').find(':input').prop('disabled', true);
                perbaruiRingkasan();
                perbaruiStatusVerifikasiSemua();
            });
            form.on('submit', function() {
                // Disabled controls are omitted from a native form submission. Re-enable
                // verified fields just before submit so their current values are retained.
                $('.order-card.is-verified').not('.is-removed').each(function() {
                    $(this).find('.order-fields :input').prop('disabled', false);
                });
                $('#submitMengantar').prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span>Mengirim...');
            });

            perbaruiRingkasan();
        });
    </script>
@endpush
