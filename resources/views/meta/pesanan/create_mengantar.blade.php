@extends('meta.layout.index')

@section('content')
    @php
        $oldOrders = old('orders', []);
    @endphp

    <div class="mengantar-page">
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
                    <div class="col-xl-8">
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-body p-3 p-lg-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <h6 class="mb-1 fw-semibold">Detail pesanan & penerima</h6>
                                        <small class="text-muted">Data dari pesanan bisa dikoreksi sebelum dikirim.</small>
                                    </div>
                                    <span class="text-muted small">{{ $orders->count() }} order dipilih</span>
                                </div>

                                <div class="vstack gap-3">
                                    @foreach ($orders as $index => $order)
                                        @php
                                            $address = $order->customer_address;
                                            $products = collect($order->pesanan_per_produk);
                                            $productName = $products
                                                ->map(fn($product) => trim($product->nama_produk . ($product->variasi ? ' - ' . $product->variasi : '')))
                                                ->filter()
                                                ->join(', ');
                                            $quantity = max(1, (int) $products->sum('jumlah'));
                                            $orderInput = $oldOrders[$index] ?? [];
                                        @endphp

                                        @php
                                            $verified = old("orders.$index.verified", $orderInput['verified'] ?? false);
                                        @endphp

                                        <div class="order-card border rounded-3 p-3 {{ $verified ? 'is-verified' : '' }}" data-index="{{ $index }}">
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
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Nama penerima</label>
                                                    <input type="text" class="form-control form-control-sm"
                                                        name="orders[{{ $index }}][receiver_name]"
                                                        value="{{ old("orders.$index.receiver_name", $orderInput['receiver_name'] ?? $order->nama_pembeli) }}"
                                                        required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Nomor HP penerima</label>
                                                    <input type="text" class="form-control form-control-sm"
                                                        name="orders[{{ $index }}][receiver_phone]"
                                                        value="{{ old("orders.$index.receiver_phone", $orderInput['receiver_phone'] ?? ($address?->phone ?? '')) }}"
                                                        placeholder="08xxxxxxxxxx" required>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label small fw-semibold">Alamat lengkap</label>
                                                    <textarea class="form-control form-control-sm" rows="2"
                                                        name="orders[{{ $index }}][receiver_address]" required>{{ old("orders.$index.receiver_address", $orderInput['receiver_address'] ?? ($address?->alamat_lengkap ?? '')) }}</textarea>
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
                                                <div class="col-12">
                                                    <div class="product-preview rounded-3 p-2 small">
                                                        <div class="text-muted mb-1"><i class="bi bi-box me-1"></i>Isi pesanan</div>
                                                        <div class="fw-semibold">{{ $productName ?: 'Produk pesanan' }}</div>
                                                    </div>
                                                </div>
                                            </div>

                                            <hr class="my-3">

                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold">Kurir / ekspedisi</label>
                                                    <select class="form-select form-select-sm" name="orders[{{ $index }}][courier]" required>
                                                        @php $courierValue = old("orders.$index.courier", $orderInput['courier'] ?? ''); @endphp
                                                        <option value="">Pilih kurir</option>
                                                        @foreach (['JNE', 'SiCepat', 'SAP', 'J&T', 'Ninja', 'ID Express', 'Pos Indonesia'] as $courier)
                                                            <option value="{{ $courier }}" {{ $courierValue === $courier ? 'selected' : '' }}>{{ $courier }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold">Layanan</label>
                                                    <input type="text" class="form-control form-control-sm"
                                                        name="orders[{{ $index }}][service]"
                                                        value="{{ old("orders.$index.service", $orderInput['service'] ?? '') }}"
                                                        placeholder="Regular / EZ / Cargo">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold">Jenis paket</label>
                                                    @php $packageValue = old("orders.$index.package_type", $orderInput['package_type'] ?? 'parcel'); @endphp
                                                    <select class="form-select form-select-sm" name="orders[{{ $index }}][package_type]" required>
                                                        <option value="parcel" {{ $packageValue === 'parcel' ? 'selected' : '' }}>Paket</option>
                                                        <option value="document" {{ $packageValue === 'document' ? 'selected' : '' }}>Dokumen</option>
                                                        <option value="other" {{ $packageValue === 'other' ? 'selected' : '' }}>Lainnya</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Nama isi paket</label>
                                                    <input type="text" class="form-control form-control-sm"
                                                        name="orders[{{ $index }}][goods_name]"
                                                        value="{{ old("orders.$index.goods_name", $orderInput['goods_name'] ?? ($productName ?: 'Produk')) }}" required>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-semibold">Jumlah</label>
                                                    <input type="number" min="1" class="form-control form-control-sm"
                                                        name="orders[{{ $index }}][quantity]"
                                                        value="{{ old("orders.$index.quantity", $orderInput['quantity'] ?? $quantity) }}" required>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-semibold">Berat (gram)</label>
                                                    <input type="number" min="1" class="form-control form-control-sm"
                                                        name="orders[{{ $index }}][weight]"
                                                        value="{{ old("orders.$index.weight", $orderInput['weight'] ?? 1000) }}" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold d-block">Pembayaran</label>
                                                    @php $paymentValue = old("orders.$index.payment_type", $orderInput['payment_type'] ?? 'non_cod'); @endphp
                                                    <div class="d-flex gap-3 pt-1">
                                                        <label class="form-check small">
                                                            <input class="form-check-input payment-radio" type="radio"
                                                                name="orders[{{ $index }}][payment_type]" value="cod"
                                                                {{ $paymentValue === 'cod' ? 'checked' : '' }}>
                                                            <span class="form-check-label">COD</span>
                                                        </label>
                                                        <label class="form-check small">
                                                            <input class="form-check-input payment-radio" type="radio"
                                                                name="orders[{{ $index }}][payment_type]" value="non_cod"
                                                                {{ $paymentValue === 'non_cod' ? 'checked' : '' }}>
                                                            <span class="form-check-label">Non-COD</span>
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold">Nilai barang (Rp)</label>
                                                    <input type="number" min="0" class="form-control form-control-sm money-field"
                                                        name="orders[{{ $index }}][goods_value]"
                                                        value="{{ old("orders.$index.goods_value", $orderInput['goods_value'] ?? ($order->total_harga ?? 0)) }}">
                                                </div>
                                                <div class="col-md-4 cod-value-wrap">
                                                    <label class="form-label small fw-semibold">Nilai COD (Rp)</label>
                                                    <input type="number" min="0" class="form-control form-control-sm money-field cod-value"
                                                        name="orders[{{ $index }}][cod_value]"
                                                        value="{{ old("orders.$index.cod_value", $orderInput['cod_value'] ?? ($order->total_harga ?? 0)) }}">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label small fw-semibold">Instruksi pengiriman <span class="text-muted fw-normal">(opsional)</span></label>
                                                    <textarea class="form-control form-control-sm" rows="2"
                                                        name="orders[{{ $index }}][delivery_instruction]"
                                                        placeholder="Contoh: hubungi penerima sebelum mengantar.">{{ old("orders.$index.delivery_instruction", $orderInput['delivery_instruction'] ?? '') }}</textarea>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-check small mb-0">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="orders[{{ $index }}][dangerous_goods]" value="1"
                                                            {{ old("orders.$index.dangerous_goods", $orderInput['dangerous_goods'] ?? false) ? 'checked' : '' }}>
                                                        <span class="form-check-label">Tandai sebagai barang berbahaya / jalur darat</span>
                                                    </label>
                                                </div>
                                            </div>
                                            </div>

                                            <label class="verification-control" title="Kunci field pesanan yang sudah diverifikasi">
                                                <span class="verification-control__check">
                                                    <input class="verified-checkbox" type="checkbox"
                                                        name="orders[{{ $index }}][verified]" value="1"
                                                        {{ $verified ? 'checked' : '' }}>
                                                    <span class="verification-box" aria-hidden="true">
                                                        <i class="bi bi-check-lg"></i>
                                                    </span>
                                                </span>
                                                <span class="verification-copy">
                                                    <strong class="verification-title">{{ $verified ? 'Pesanan sudah diverifikasi' : 'Tandai sudah diverifikasi' }}</strong>
                                                    <small class="verification-description">{{ $verified ? 'Field terkunci dan siap diproses.' : 'Pastikan seluruh data pesanan sudah sesuai.' }}</small>
                                                </span>
                                                <span class="verification-status">{{ $verified ? 'Terverifikasi' : 'Belum diverifikasi' }}</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-4">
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
                                    <div><span>Pesanan aktif</span><strong id="summaryOrders">{{ $orders->count() }}</strong></div>
                                    <div><span>Total item</span><strong id="summaryItems">0</strong></div>
                                    <div><span>Total berat</span><strong><span id="summaryWeight">0</span> gram</strong></div>
                                    <div><span>Pickup</span><strong>{{ \Carbon\Carbon::parse($pickupDate)->format('d/m/Y') }}</strong></div>
                                </div>

                                <div class="alert alert-warning-subtle border-0 small mb-3">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Pastikan nomor HP, alamat, berat, dan nilai COD sudah benar. Data yang berhasil dibuat tidak bisa diedit dari Mengantar.
                                </div>

                                <button type="submit" class="btn btn-primary w-100" id="submitMengantar">
                                    <i class="bi bi-send me-1"></i>
                                    Buat Pesanan di Mengantar
                                </button>
                                <a href="{{ route('meta.kelolaResi', ['proses' => 'pengajuan']) }}" class="btn btn-light w-100 mt-2">
                                    Batal
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        @endif
    </div>
@endsection

@push('styles')
    <style>
        .mengantar-page .card { border-radius: 14px; }
        .order-card { background: #fff; border-width: 2px !important; box-shadow: 0 4px 14px rgba(27, 50, 85, .06); position: relative; transition: opacity .2s, border-color .2s, background-color .2s, box-shadow .2s; }
        .order-card + .order-card { margin-top: .25rem; }
        .order-card.is-verified { background: #f3fbf6; border-color: #198754 !important; box-shadow: 0 4px 14px rgba(25, 135, 84, .1); }
        .order-card.is-removed { display: none; }
        .order-number { width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; background: #e8f0ff; color: #0d6efd; font-size: .8rem; font-weight: 700; }
        .verification-control { position: relative; z-index: 3; display: flex; align-items: center; gap: .75rem; margin-bottom: 1rem; padding: .75rem .9rem; border: 1px solid #dfe6ef; border-radius: 12px; background: #fff; cursor: pointer; transition: border-color .2s, background-color .2s, box-shadow .2s; }
        .verification-control:hover { border-color: #9bb7d8; background: #f4f8fd; }
        .verification-control__check { position: relative; display: inline-flex; width: 24px; height: 24px; flex: 0 0 24px; }
        .verification-control__check input { position: absolute; width: 1px; height: 1px; opacity: 0; }
        .verification-box { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border: 2px solid #9aa9bc; border-radius: 7px; background: #fff; color: #fff; font-size: .9rem; transition: border-color .2s, background-color .2s, transform .2s; }
        .verification-control__check input:focus-visible + .verification-box { outline: 3px solid rgba(13, 110, 253, .2); outline-offset: 2px; }
        .verification-control__check input:checked + .verification-box { border-color: #198754; background: #198754; transform: scale(1.05); }
        .verification-box i { opacity: 0; transform: scale(.6); transition: opacity .15s, transform .15s; }
        .verification-control__check input:checked + .verification-box i { opacity: 1; transform: scale(1); }
        .verification-copy { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: .1rem; }
        .verification-title { color: #26364a; font-size: .88rem; line-height: 1.2; }
        .verification-description { color: #718096; font-size: .75rem; line-height: 1.3; }
        .verification-status { flex: 0 0 auto; border-radius: 999px; padding: .3rem .6rem; background: #e9eef5; color: #64748b; font-size: .7rem; font-weight: 600; white-space: nowrap; }
        .order-card.is-verified .order-fields { position: relative; z-index: 1; opacity: .62; }
        .order-card.is-verified .order-fields::after { content: ''; position: absolute; z-index: 2; inset: 0; border-radius: 10px; background: rgba(255, 255, 255, .38); pointer-events: none; }
        .order-card.is-verified .verification-control { border-color: #9ed1b5; background: #fff; box-shadow: 0 4px 12px rgba(25, 135, 84, .14); }
        .order-card.is-verified .verification-status { background: #d1e7dd; color: #146c43; }
        .product-preview { background: #f7f9fc; }
        .summary-icon { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 10px; background: #e8f0ff; color: #0d6efd; }
        .summary-list { border-top: 1px solid #edf0f5; border-bottom: 1px solid #edf0f5; }
        .summary-list > div { display: flex; justify-content: space-between; gap: 1rem; padding: .6rem 0; border-bottom: 1px dashed #edf0f5; }
        .summary-list > div:last-child { border-bottom: 0; }
        .summary-list span { color: #6c757d; }
        .summary-list strong { text-align: right; }
    </style>
@endpush

@push('scripts')
    <script>
        $(function() {
            const form = $('#mengantarForm');
            if (!form.length) return;

            function refreshSummary() {
                const activeCards = $('.order-card').not('.is-removed');
                let items = 0;
                let weight = 0;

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

            function toggleCodField(card) {
                const isCod = card.find('.payment-radio:checked').val() === 'cod';
                const wrapper = card.find('.cod-value-wrap');
                wrapper.toggleClass('opacity-50', !isCod);
                if (!card.hasClass('is-verified')) {
                    card.find('.cod-value').prop('disabled', !isCod);
                }
            }

            function toggleVerifiedState(card, isVerified) {
                card.toggleClass('is-verified', isVerified);
                card.find('.order-fields :input').prop('disabled', isVerified);
                card.find('.verification-title').text(isVerified
                    ? 'Pesanan sudah diverifikasi'
                    : 'Tandai sudah diverifikasi');
                card.find('.verification-description').text(isVerified
                    ? 'Field terkunci dan siap diproses.'
                    : 'Pastikan seluruh data pesanan sudah sesuai.');
                card.find('.verification-status').text(isVerified
                    ? 'Terverifikasi'
                    : 'Belum diverifikasi');
                if (!isVerified) {
                    toggleCodField(card);
                }
            }

            $('.order-card').each(function() {
                const card = $(this);
                toggleCodField(card);
                toggleVerifiedState(card, card.find('.verified-checkbox').is(':checked'));
            });

            form.on('change input', 'input[name$="[quantity]"], input[name$="[weight]"]', refreshSummary);
            form.on('change', '.payment-radio', function() {
                toggleCodField($(this).closest('.order-card'));
            });
            form.on('change', '.verified-checkbox', function() {
                toggleVerifiedState($(this).closest('.order-card'), this.checked);
            });
            form.on('click', '.remove-order', function() {
                const card = $(this).closest('.order-card');
                card.addClass('is-removed').find(':input').prop('disabled', true);
                refreshSummary();
            });
            form.on('submit', function() {
                // Disabled controls are omitted from a native form submission. Re-enable
                // verified fields just before submit so their current values are retained.
                $('.order-card.is-verified').not('.is-removed').each(function() {
                    $(this).find('.order-fields :input').prop('disabled', false);
                });
                $('#submitMengantar').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Mengirim...');
            });

            refreshSummary();
        });
    </script>
@endpush
