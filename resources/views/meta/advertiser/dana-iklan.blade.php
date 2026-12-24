@extends('meta.layout.index')

@section('content')

    <section class="page active" id="advertiser-dana-iklan">

        {{-- HEADER HALAMAN --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">

            <div>
                <h4 class="fw-bold mb-1">Dana Iklan</h4>

                <div class="small text-secondary">
                    Monitoring saldo dan penggunaan dana iklan META
                </div>
            </div>

            {{-- FILTER BULAN --}}
            <div class="d-flex align-items-center gap-2">

                <input type="month"
                    class="form-control form-control-sm"
                    id="filterBulan"
                    value="{{ now('Asia/Jakarta')->format('Y-m') }}"
                    max="{{ now('Asia/Jakarta')->format('Y-m') }}">

                <button type="button"
                    class="btn btn-light btn-sm border"
                    id="refreshDana"
                    title="Refresh Data">

                    <i class="bi bi-arrow-clockwise"></i>

                </button>

            </div>

        </div>

        <div class="card dana-panel saldo-panel mb-3">

            <div class="card-body p-4">

                <div class="d-flex align-items-center justify-content-between">

                    <div>

                        <div class="dana-label">
                            Estimasi Saldo Iklan
                        </div>

                        <div class="saldo-value" id="saldoAkhir">
                            —
                        </div>

                        <div class="small text-secondary mt-2">
                            Saldo awal + Top Up - Spend
                        </div>

                    </div>

                    <div class="saldo-icon">
                        <i class="bi bi-wallet2"></i>
                    </div>

                </div>

            </div>

        </div>

        <div class="row g-3 mb-3">

            {{-- SALDO AWAL --}}
            <div class="col-md-4">

                <div class="card dana-panel h-100">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">

                            <span class="dana-label">
                                Saldo Awal
                            </span>

                            <div class="dana-icon bg-secondary-subtle text-secondary">
                                <i class="bi bi-wallet"></i>
                            </div>

                        </div>

                        <div class="dana-value" id="saldoAwal">
                            —
                        </div>

                        <div class="dana-caption">
                            Saldo sebelum bulan terpilih
                        </div>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="card dana-panel h-100">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">

                            <span class="dana-label">
                                Total Top Up
                            </span>

                            <div class="dana-icon bg-success-subtle text-success">
                                <i class="bi bi-arrow-down-left"></i>
                            </div>

                        </div>

                        <div class="dana-value text-success"
                            id="totalTopup">
                            —
                        </div>

                        <div class="dana-caption">
                            Total dana masuk bulan ini
                        </div>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="card dana-panel h-100">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">

                            <span class="dana-label">
                                Total Spend
                            </span>

                            <div class="dana-icon bg-danger-subtle text-danger">
                                <i class="bi bi-arrow-up-right"></i>
                            </div>

                        </div>

                        <div class="dana-value text-danger"
                            id="totalSpend">
                            —
                        </div>

                        <div class="dana-caption">
                            Biaya iklan yang sudah tercatat
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="alert alert-warning small py-2 px-3 d-none"
            id="spendWarning">

            <i class="bi bi-exclamation-triangle me-1"></i>

            <span id="spendWarningText"></span>

        </div>

        <div class="card dana-panel mb-3">

            <div class="card-body">

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">

                    <div>

                        <div class="fw-semibold">
                            Dana Masuk & Penggunaan Iklan
                        </div>

                        <div class="small text-secondary">
                            Perbandingan transaksi harian
                        </div>

                    </div>

                    {{-- LEGENDA GRAFIK --}}
                    <div class="d-flex align-items-center gap-3 small">

                        <span>
                            <i class="bi bi-square-fill text-primary me-1"></i>
                            Top Up
                        </span>

                        <span>
                            <i class="bi bi-square-fill text-warning me-1"></i>
                            Spend
                        </span>

                    </div>

                </div>


                {{-- AREA GRAFIK --}}
                <div class="chart-scroll">

                    <div class="transaction-chart"
                        id="transactionChart">

                        <div class="text-secondary small">
                            Memuat data grafik...
                        </div>

                    </div>

                </div>

                <div class="small text-secondary mt-3">

                    <i class="bi bi-info-circle me-1"></i>

                    Tanda (—) menunjukkan spend belum tercatat.

                </div>

            </div>

        </div>

        <div class="card dana-panel">

            <div class="card-body">

                {{-- HEADER TABEL --}}
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">

                    <div>

                        <div class="fw-semibold">
                            Riwayat Top Up
                        </div>

                        <div class="small text-secondary">
                            Pencatatan dana masuk iklan META
                        </div>

                    </div>

                    <button type="button"
                        class="btn btn-primary btn-sm"
                        id="addTopup"
                        disabled>

                        <i class="bi bi-plus-lg me-1"></i>
                        Tambah Top Up

                    </button>

                </div>

                <div class="table-responsive">

                    <table class="table align-middle dana-table mb-0">

                        <thead>

                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Nominal</th>
                                <th>Catatan</th>
                                <th>Dicatat Oleh</th>
                                <th>Bukti</th>
                                <th>Aksi</th>
                            </tr>

                        </thead>

                        <tbody id="topupRows">

                            <tr>

                                <td colspan="7"
                                    class="text-center text-secondary py-5">

                                    Memuat data...

                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </section>

    <div class="modal fade dana-modal"
        id="topupModal"
        tabindex="-1"
        aria-labelledby="topupModalTitle"
        aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content border-0 shadow">

                <form id="topupForm"
                    enctype="multipart/form-data">

                    @csrf

                    <input type="hidden" id="topupId">

                    {{-- HEADER MODAL --}}
                    <div class="modal-header">

                        <h6 class="modal-title fw-semibold"
                            id="topupModalTitle">

                            Tambah Top Up

                        </h6>

                        <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Tutup">
                        </button>

                    </div>

                    <div class="modal-body">

                        {{-- TANGGAL TOP UP --}}
                        <div class="mb-3">

                            <label for="topupTanggal"
                                class="form-label small fw-semibold">

                                Tanggal Top Up

                            </label>

                            <input type="date"
                                class="form-control form-control-sm"
                                name="tanggal"
                                id="topupTanggal"
                                max="{{ now('Asia/Jakarta')->format('Y-m-d') }}"
                                required>

                        </div>


                        {{-- NOMINAL TOP UP --}}
                        <div class="mb-3">

                            <label for="topupNominal"
                                class="form-label small fw-semibold">

                                Nominal Top Up

                            </label>

                            <div class="input-group input-group-sm">

                                <span class="input-group-text">
                                    Rp
                                </span>

                                <input type="text"
                                    class="form-control"
                                    name="nominal"
                                    id="topupNominal"
                                    inputmode="decimal"
                                    placeholder="Contoh: 1.000.000"
                                    required>

                            </div>

                        </div>

                        <div class="mb-3">

                            <label for="topupCatatan"
                                class="form-label small fw-semibold">

                                Catatan

                            </label>

                            <textarea
                                class="form-control form-control-sm"
                                name="catatan"
                                id="topupCatatan"
                                rows="3"
                                maxlength="255"
                                placeholder="Catatan tambahan (opsional)"></textarea>

                        </div>

                        <div class="mb-3">

                            <label for="topupBukti"
                                class="form-label small fw-semibold">

                                Bukti Top Up

                            </label>

                            <input type="file"
                                class="form-control form-control-sm"
                                name="bukti"
                                id="topupBukti"
                                accept="image/jpeg,image/png,image/webp">

                            <div class="form-text">

                                JPG, JPEG, PNG, WEBP.
                                Maksimal 5 MB.

                            </div>

                        </div>

                        <div class="d-none text-center"
                            id="previewWrapper">

                            <img src=""
                                id="previewBukti"
                                class="bukti-preview"
                                alt="Preview bukti top up">

                        </div>

                        <div class="small text-secondary d-none mt-2"
                            id="buktiLamaInfo">

                            Kosongkan upload jika tidak ingin
                            mengganti bukti sebelumnya.

                        </div>

                    </div>


                    {{-- FOOTER MODAL --}}
                    <div class="modal-footer">

                        <button type="button"
                            class="btn btn-light btn-sm border"
                            data-bs-dismiss="modal">

                            Batal

                        </button>

                        <button type="submit"
                            class="btn btn-primary btn-sm"
                            id="saveTopup">

                            <i class="bi bi-floppy me-1"></i>
                            Simpan Data

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <div class="modal fade dana-modal"
        id="buktiModal"
        tabindex="-1"
        aria-labelledby="buktiModalTitle"
        aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered">

            <div class="modal-content border-0 shadow">

                <div class="modal-header">

                    <h6 class="modal-title fw-semibold"
                        id="buktiModalTitle">
                        Bukti Top Up
                    </h6>

                    <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Tutup">
                    </button>

                </div>

                <div class="modal-body text-center">

                    <img src=""
                        id="buktiImage"
                        class="img-fluid rounded"
                        alt="Bukti top up"
                        style="max-height: 70vh; object-fit: contain;">

                </div>

            </div>

        </div>

    </div>

@endsection


@push('styles')

    <style>
        #advertiser-dana-iklan .dana-panel {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;

            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.025);
        }

        #advertiser-dana-iklan .saldo-panel {
            border-left: 4px solid #2563eb;
        }

        #advertiser-dana-iklan .dana-label {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
        }

        #advertiser-dana-iklan .saldo-value {
            font-size: clamp(24px, 4vw, 34px);
            font-weight: 750;

            color: #2563eb;

            margin-top: 8px;
            letter-spacing: -0.8px;
            overflow-wrap: anywhere;
        }

        #advertiser-dana-iklan .dana-value {
            font-size: clamp(18px, 2vw, 25px);
            font-weight: 750;

            color: #1e293b;

            margin-top: 12px;
            letter-spacing: -0.5px;
            overflow-wrap: anywhere;
        }

        #advertiser-dana-iklan .dana-caption {
            margin-top: 5px;
            font-size: 11px;
            color: #94a3b8;
        }

        #advertiser-dana-iklan .dana-icon,
        #advertiser-dana-iklan .saldo-icon {
            display: flex;
            align-items: center;
            justify-content: center;

            width: 36px;
            height: 36px;

            border-radius: 8px;
            font-size: 16px;
            flex-shrink: 0;
        }

        #advertiser-dana-iklan .saldo-icon {
            width: 60px;
            height: 60px;

            background: #eff6ff;
            color: #2563eb;

            font-size: 28px;
        }

        #advertiser-dana-iklan .chart-scroll {
            overflow-x: auto;
            padding-bottom: 8px;
        }

        #advertiser-dana-iklan .transaction-chart {
            display: flex;
            align-items: flex-end;

            gap: 12px;
            min-height: 210px;
            min-width: max-content;

            padding: 0 10px;
        }

        #advertiser-dana-iklan .chart-day {
            display: flex;
            flex-direction: column;
            align-items: center;

            min-width: 30px;
            flex: 1;
        }

        #advertiser-dana-iklan .chart-bars {
            display: flex;
            align-items: flex-end;
            justify-content: center;

            width: 100%;
            height: 180px;

            gap: 4px;

            border-bottom: 1px solid #e2e8f0;
        }

        #advertiser-dana-iklan .chart-bar {
            width: 12px;
            border-radius: 4px 4px 0 0;
        }

        #advertiser-dana-iklan .bar-topup {
            background: #2563eb;
        }

        #advertiser-dana-iklan .bar-spend {
            background: #f59e0b;
        }

        #advertiser-dana-iklan .bar-missing {
            color: #94a3b8;
            font-size: 12px;
        }

        #advertiser-dana-iklan .chart-date {
            color: #64748b;

            font-size: 10px;
            margin-top: 8px;
        }

        #advertiser-dana-iklan .dana-table {
            font-size: 12px;
            white-space: nowrap;
        }

        #advertiser-dana-iklan .dana-table th {
            padding: 12px;

            background: #f8fafc;
            color: #64748b;

            font-size: 11px;
            font-weight: 600;

            border-bottom: 1px solid #e2e8f0;
        }

        #advertiser-dana-iklan .dana-table td {
            padding: 12px;
            border-color: #edf2f7;
        }

        #advertiser-dana-iklan .catatan-cell {
            max-width: 280px;

            white-space: normal;
            overflow-wrap: anywhere;
        }

        #advertiser-dana-iklan .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;

            width: 29px;
            height: 29px;

            padding: 0;

            font-size: 12px;
            border-radius: 6px;
        }

        .dana-modal.modal {
            position: fixed;

            width: 100%;
            max-width: none;
            height: 100%;

            padding: 0;

            background: transparent;
            border-radius: 0;

            overflow-x: hidden;
            overflow-y: auto;
        }

        .dana-modal .modal-content {
            border-radius: 12px;
        }

        .dana-modal .modal-header,
        .dana-modal .modal-footer {
            padding: 12px 16px;
        }

        .dana-modal .modal-body {
            padding: 18px;
        }

        .dana-modal .bukti-preview {
            max-width: 100%;
            max-height: 220px;

            object-fit: contain;

            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

    </style>

@endpush


@push('scripts')

    <script>
        $(document).ready(function() {

            const endpoints = {

                data: @json(route('advertiser.dana-iklan.data')),

                store: @json(route('advertiser.dana-iklan.store')),

                update: @json(route('advertiser.dana-iklan.update', ['id' => '__ID__'])),

                destroy: @json(route('advertiser.dana-iklan.destroy', ['id' => '__ID__'])),

                bukti: @json(route('advertiser.dana-iklan.bukti', ['id' => '__ID__'])),

            };

            const today = @json(now('Asia/Jakarta')->format('Y-m-d'));

            const csrfToken = $('#topupForm input[name="_token"]').val();

            let topupData = [];
            let activeRequest = null;
            let requestVersion = 0;
            let isSaving = false;
            let isDeleting = false;
            let previewUrl = null;
            let existingBukti = null;

            const topupModal = bootstrap.Modal.getOrCreateInstance(
                document.getElementById('topupModal')
            );

            const buktiModal = bootstrap.Modal.getOrCreateInstance(
                document.getElementById('buktiModal')
            );

            function numberFormat(value) {

                return Number(value ?? 0).toLocaleString('id-ID', {
                    maximumFractionDigits: 2
                });

            }

            function rupiah(value) {

                return 'Rp ' + numberFormat(value);

            }

            function parseNominal(value) {

                return String(value ?? '')
                    .replace(/\./g, '')
                    .replace(',', '.')
                    .trim();

            }

            function formatDate(value) {

                if (!value) return '—';

                const date = new Date(
                    value.substring(0, 10) + 'T00:00:00'
                );

                return date.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });

            }

            function escapeHtml(value) {

                return $('<div>')
                    .text(value ?? '')
                    .html()
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');

            }

            function routeUrl(url, id) {

                return url.replace('__ID__', encodeURIComponent(id));

            }

            function showError(message) {

                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: message
                });

            }

            function getError(xhr) {

                if (xhr.responseJSON?.errors) {

                    return Object.values(
                        xhr.responseJSON.errors
                    ).flat()[0];

                }

                return xhr.responseJSON?.message
                    ?? 'Terjadi kesalahan pada sistem.';

            }

            function showSuccess(message) {

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: message,
                    timer: 1500,
                    showConfirmButton: false
                });

            }

            function renderSummary(summary) {

                const saldo = Number(summary.saldo_akhir ?? 0);

                $('#saldoAkhir')
                    .text(rupiah(saldo))
                    .toggleClass('text-danger', saldo < 0);

                $('#saldoAwal').text(
                    rupiah(summary.saldo_awal)
                );

                $('#totalTopup').text(
                    rupiah(summary.total_topup)
                );

                $('#totalSpend').text(
                    rupiah(summary.total_spend)
                );


                // PERINGATAN SPEND BELUM INPUT

                const pending = Number(
                    summary.spend_belum_input ?? 0
                );

                $('#spendWarning').toggleClass(
                    'd-none',
                    pending === 0
                );

                $('#spendWarningText').text(
                    `Terdapat ${pending} data spend yang belum diinput. `
                    + 'Estimasi saldo dapat berubah.'
                );

            }

            function renderChart(data) {

                if (!data.length) {

                    $('#transactionChart').html(`
                        <div class="text-secondary small py-5">
                            Tidak ada data transaksi.
                        </div>
                    `);

                    return;

                }

                // NILAI MAKSIMUM UNTUK SKALA GRAFIK

                const maxValue = Math.max(
                    1,
                    ...data.flatMap(item => [
                        Number(item.topup ?? 0),
                        Number(item.spend ?? 0)
                    ])
                );

                const bars = data.map(function(item) {

                    const topup = Number(item.topup ?? 0);

                    const spend = Number(item.spend ?? 0);

                    const topupHeight = topup > 0
                        ? Math.max(topup / maxValue * 165, 2)
                        : 2;

                    const spendHeight = spend > 0
                        ? Math.max(spend / maxValue * 165, 2)
                        : 2;

                    const tanggal = escapeHtml(
                        item.tanggal.substring(8, 10)
                    );

                    return `
                        <div class="chart-day">

                            <div class="chart-bars">

                                <div class="chart-bar bar-topup"
                                    style="height:${topupHeight}px"
                                    title="Top Up: ${rupiah(topup)}">
                                </div>

                                ${item.spend === null

                                    ? `
                                        <span class="bar-missing"
                                            title="Spend belum tercatat">
                                            —
                                        </span>
                                    `

                                    : `
                                        <div class="chart-bar bar-spend"
                                            style="height:${spendHeight}px"
                                            title="Spend: ${rupiah(spend)}">
                                        </div>
                                    `
                                }

                            </div>

                            <div class="chart-date">
                                ${tanggal}
                            </div>

                        </div>
                    `;

                });

                $('#transactionChart').html(
                    bars.join('')
                );

            }

            function renderTopups(data) {

                if (!data.length) {

                    $('#topupRows').html(`
                        <tr>

                            <td colspan="7"
                                class="text-center text-secondary py-5">

                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>

                                Belum ada riwayat top up.

                            </td>

                        </tr>
                    `);

                    return;

                }

                const rows = data.map(function(item, index) {

                    const id = Number(item.id);

                    return `
                        <tr>

                            <td class="text-secondary">
                                ${index + 1}
                            </td>

                            <td>
                                ${formatDate(item.tanggal)}
                            </td>

                            <td class="fw-semibold text-success">
                                ${rupiah(item.nominal)}
                            </td>

                            <td class="catatan-cell">
                                ${escapeHtml(item.catatan || '—')}
                            </td>

                            <td>
                                ${escapeHtml(item.created_by?.name ?? '—')}
                            </td>

                            <td>

                                ${item.bukti

                                    ? `
                                        <button type="button"
                                            class="btn btn-light border btn-sm action-btn btn-bukti"
                                            data-id="${id}"
                                            title="Lihat Bukti">

                                            <i class="bi bi-image text-primary"></i>

                                        </button>
                                    `

                                    : '—'
                                }

                            </td>

                            <td>

                                <div class="d-flex gap-2">

                                    <button type="button"
                                        class="btn btn-light border action-btn btn-edit-topup"
                                        data-id="${id}"
                                        title="Edit Top Up">

                                        <i class="bi bi-pencil text-primary"></i>

                                    </button>

                                    <button type="button"
                                        class="btn btn-light border action-btn btn-delete-topup"
                                        data-id="${id}"
                                        title="Hapus Top Up">

                                        <i class="bi bi-trash text-danger"></i>

                                    </button>

                                </div>

                            </td>

                        </tr>
                    `;

                });

                $('#topupRows').html(rows.join(''));

            }

            function resetSummary() {

                $('#saldoAkhir, #saldoAwal, #totalTopup, #totalSpend')
                    .text('—');

                $('#saldoAkhir').removeClass('text-danger');

                $('#spendWarning').addClass('d-none');

            }

            function loadData() {

                const bulan = $('#filterBulan').val();

                const version = ++requestVersion;

                if (activeRequest) {

                    activeRequest.abort();

                }

                resetSummary();

                topupData = [];

                $('#addTopup').prop('disabled', true);

                if (!bulan || bulan > today.substring(0, 7)) {

                    $('#topupRows').html(`
                        <tr>
                            <td colspan="7"
                                class="text-center text-secondary py-4">
                                Pilih periode yang valid.
                            </td>
                        </tr>
                    `);

                    $('#transactionChart').empty();

                    return;

                }

                $('#topupRows').html(`
                    <tr>

                        <td colspan="7"
                            class="text-center py-5 text-secondary">

                            <div class="spinner-border spinner-border-sm me-2"></div>

                            Memuat data...

                        </td>

                    </tr>
                `);

                $('#transactionChart').html(`
                    <div class="small text-secondary">
                        Memuat grafik...
                    </div>
                `);

                activeRequest = $.ajax({

                    url: endpoints.data,

                    method: 'GET',

                    dataType: 'json',

                    data: {
                        bulan: bulan
                    },

                    success: function(response) {

                        if (version !== requestVersion) return;

                        topupData = response.topups ?? [];

                        renderSummary(response.summary ?? {});

                        renderChart(response.transactions ?? []);

                        renderTopups(topupData);

                        $('#addTopup').prop('disabled', false);

                    },

                    error: function(xhr, status) {

                        if (
                            status === 'abort'
                            || version !== requestVersion
                        ) return;

                        $('#topupRows').html(`
                            <tr>
                                <td colspan="7"
                                    class="text-center text-danger py-5">

                                    Gagal mengambil data dana iklan.

                                </td>
                            </tr>
                        `);

                        $('#transactionChart').html(`
                            <div class="small text-danger">
                                Gagal memuat grafik.
                            </div>
                        `);

                    },

                    complete: function() {

                        if (version !== requestVersion) return;

                        activeRequest = null;

                    }

                });

            }

            $('#topupNominal').on('input', function() {

                let value = $(this).val()
                    .replace(/[^\d,]/g, '');

                let parts = value.split(',');

                let integer = parts[0];

                const decimal = parts.slice(1)
                    .join('')
                    .substring(0, 2);

                integer = integer.replace(/^0+(?=\d)/, '');

                integer = integer.replace(
                    /\B(?=(\d{3})+(?!\d))/g,
                    '.'
                );

                $(this).val(
                    integer
                    + (parts.length > 1 ? ',' + decimal : '')
                );

            });

            function clearPreviewUrl() {

                if (previewUrl) {

                    URL.revokeObjectURL(previewUrl);

                    previewUrl = null;

                }

            }

            function showPreview(url) {

                $('#previewBukti').attr('src', url || '');

                $('#previewWrapper').toggleClass(
                    'd-none',
                    !url
                );

            }

            function resetForm() {

                $('#topupForm')[0].reset();

                $('#topupId').val('');

                existingBukti = null;

                clearPreviewUrl();

                showPreview(null);

                $('#buktiLamaInfo').addClass('d-none');

            }

            $('#addTopup').on('click', function() {

                if (isSaving || isDeleting) return;

                resetForm();

                $('#topupModalTitle').text(
                    'Tambah Top Up'
                );

                const bulan = $('#filterBulan').val();

                // Gunakan tanggal hari ini jika bulan berjalan.
                // Jika bulan lampau, gunakan tanggal pertama.

                const tanggal = bulan === today.substring(0, 7)
                    ? today
                    : bulan + '-01';

                $('#topupTanggal').val(tanggal);

                topupModal.show();

            });

            $(document).on('click', '.btn-edit-topup', function() {

                if (isSaving || isDeleting) return;

                const id = Number($(this).data('id'));

                const item = topupData.find(
                    row => Number(row.id) === id
                );

                if (!item) return;

                resetForm();

                $('#topupModalTitle').text(
                    'Edit Top Up'
                );

                $('#topupId').val(item.id);

                $('#topupTanggal').val(
                    item.tanggal.substring(0, 10)
                );

                $('#topupNominal').val(
                    numberFormat(item.nominal)
                );

                $('#topupCatatan').val(
                    item.catatan ?? ''
                );

                // TAMPILKAN BUKTI LAMA

                if (item.bukti) {

                    existingBukti = routeUrl(
                        endpoints.bukti,
                        item.id
                    );

                    showPreview(existingBukti);

                    $('#buktiLamaInfo').removeClass('d-none');

                }

                topupModal.show();

            });

            $('#topupBukti').on('change', function() {

                clearPreviewUrl();

                const file = this.files[0];

                if (!file) {

                    showPreview(existingBukti);

                    return;

                }

                const allowedTypes = [
                    'image/jpeg',
                    'image/png',
                    'image/webp'
                ];

                if (!allowedTypes.includes(file.type)) {

                    $(this).val('');

                    showPreview(existingBukti);

                    showError(
                        'Format file harus JPG, JPEG, PNG, atau WEBP.'
                    );

                    return;

                }

                if (file.size > 5 * 1024 * 1024) {

                    $(this).val('');

                    showPreview(existingBukti);

                    showError(
                        'Ukuran bukti maksimal 5 MB.'
                    );

                    return;

                }

                previewUrl = URL.createObjectURL(file);

                showPreview(previewUrl);

            });

            $('#topupForm').on('submit', function(event) {

                event.preventDefault();

                if (isSaving || isDeleting) return;

                const id = $('#topupId').val();

                const tanggal = $('#topupTanggal').val();

                const nominal = parseNominal(
                    $('#topupNominal').val()
                );

                if (!tanggal || tanggal > today) {

                    showError('Tanggal top up tidak valid.');

                    return;

                }

                if (
                    !/^\d+(\.\d{1,2})?$/.test(nominal)
                    || Number(nominal) < 1
                    || Number(nominal) > 9999999999999.99
                ) {

                    showError('Nominal top up tidak valid.');

                    return;

                }

                const formData = new FormData(this);

                formData.set('nominal', nominal);

                let url = endpoints.store;

                // METHOD SPOOFING UNTUK UPDATE MULTIPART

                if (id) {

                    url = routeUrl(endpoints.update, id);

                    formData.append('_method', 'PUT');

                }

                isSaving = true;

                $('#topupForm :input')
                    .prop('disabled', true);

                $('#saveTopup').html(`
                    <span class="spinner-border spinner-border-sm me-1"></span>
                    Menyimpan...
                `);

                $.ajax({

                    url: url,

                    method: 'POST',

                    data: formData,

                    processData: false,

                    contentType: false,

                    dataType: 'json',

                    headers: {

                        'X-CSRF-TOKEN': csrfToken,

                        'Accept': 'application/json'

                    },

                    success: function(response) {

                        isSaving = false;

                        topupModal.hide();

                        // Tampilkan bulan sesuai tanggal top up

                        $('#filterBulan').val(
                            tanggal.substring(0, 7)
                        );

                        loadData();

                        showSuccess(response.message);

                    },

                    error: function(xhr) {

                        showError(getError(xhr));

                    },

                    complete: function() {

                        isSaving = false;

                        $('#topupForm :input')
                            .prop('disabled', false);

                        $('#saveTopup').html(`
                            <i class="bi bi-floppy me-1"></i>
                            Simpan Data
                        `);

                    }

                });

            });

            $(document).on('click', '.btn-delete-topup', function() {

                if (isSaving || isDeleting) return;

                const id = Number($(this).data('id'));

                const item = topupData.find(
                    row => Number(row.id) === id
                );

                if (!item) return;

                isDeleting = true;

                Swal.fire({

                    icon: 'warning',

                    title: 'Hapus Top Up?',

                    text: `Top up sebesar ${rupiah(item.nominal)} akan dihapus dari perhitungan saldo.`,

                    showCancelButton: true,

                    confirmButtonColor: '#dc2626',

                    confirmButtonText: 'Ya, Hapus',

                    cancelButtonText: 'Batal'

                }).then(function(result) {

                    if (!result.isConfirmed) {

                        isDeleting = false;

                        return;

                    }

                    $.ajax({

                        url: routeUrl(endpoints.destroy, id),

                        method: 'DELETE',

                        dataType: 'json',

                        headers: {

                            'X-CSRF-TOKEN': csrfToken,

                            'Accept': 'application/json'

                        },

                        success: function(response) {

                            showSuccess(response.message);

                            loadData();

                        },

                        error: function(xhr) {

                            showError(getError(xhr));

                        },

                        complete: function() {

                            isDeleting = false;

                        }

                    });

                });

            });

            $(document).on('click', '.btn-bukti', function() {

                const id = Number($(this).data('id'));

                $('#buktiImage').attr(
                    'src',
                    routeUrl(endpoints.bukti, id)
                );

                buktiModal.show();

            });

            $('#topupModal').on('hide.bs.modal', function(event) {

                // Jangan tutup modal selama proses penyimpanan

                if (isSaving) {

                    event.preventDefault();

                }

            });

            $('#topupModal').on('hidden.bs.modal', function() {

                resetForm();

            });

            $('#buktiModal').on('hidden.bs.modal', function() {

                $('#buktiImage').attr('src', '');

            });

            $('#filterBulan').on('change', function() {

                loadData();

            });

            $('#refreshDana').on('click', function() {

                loadData();

            });

            loadData();

        });
    </script>

@endpush
