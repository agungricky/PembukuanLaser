@extends('meta.layout.index')

@section('content')

    <section class="page active" id="advertiser-lead">

        {{-- HEADER HALAMAN --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">

            <div>
                <h4 class="fw-bold mb-1">Lead & Spend</h4>

                <div class="text-secondary small">
                    Pencatatan dan monitoring iklan harian
                </div>
            </div>

            {{-- FILTER TANGGAL --}}
            <div class="d-flex align-items-center gap-2">

                <button type="button"
                    class="btn btn-sm btn-light border"
                    id="prevDate">
                    <i class="bi bi-chevron-left"></i>
                </button>

                <input type="date"
                    class="form-control form-control-sm"
                    id="tanggal"
                    value="{{ now('Asia/Jakarta')->subDay()->format('Y-m-d') }}"
                    max="{{ now('Asia/Jakarta')->format('Y-m-d') }}">

                <button type="button"
                    class="btn btn-sm btn-light border"
                    id="nextDate">
                    <i class="bi bi-chevron-right"></i>
                </button>

                <button type="button"
                    class="btn btn-sm btn-light border"
                    id="refreshData"
                    title="Refresh Data">

                    <i class="bi bi-arrow-clockwise"></i>

                </button>

            </div>

        </div>

        <div class="row g-3 mb-3">

            {{-- TOTAL LEAD CS --}}
            <div class="col-6 col-xl-3">

                <div class="card lead-metric h-100">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">

                            <span class="metric-label">
                                Total Lead CS
                            </span>

                            <div class="metric-icon bg-primary-subtle text-primary">
                                <i class="bi bi-headset"></i>
                            </div>

                        </div>

                        <div class="metric-value" id="totalLeadCS">
                            —
                        </div>

                        <div class="metric-caption">
                            Lead aktual WhatsApp
                        </div>

                    </div>

                </div>

            </div>

            <div class="col-6 col-xl-3">

                <div class="card lead-metric h-100">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">

                            <span class="metric-label">
                                Total Lead Ads
                            </span>

                            <div class="metric-icon bg-info-subtle text-info">
                                <i class="bi bi-megaphone"></i>
                            </div>

                        </div>

                        <div class="metric-value" id="totalLeadAds">
                            —
                        </div>

                        <div class="metric-caption">
                            Berdasarkan Meta Ads
                        </div>

                    </div>

                </div>

            </div>

            <div class="col-6 col-xl-3">

                <div class="card lead-metric h-100">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">

                            <span class="metric-label">
                                Total Spend
                            </span>

                            <div class="metric-icon bg-warning-subtle text-warning">
                                <i class="bi bi-wallet2"></i>
                            </div>

                        </div>

                        <div class="metric-value" id="totalSpend">
                            —
                        </div>

                        <div class="metric-caption">
                            Penggunaan dana iklan
                        </div>

                    </div>

                </div>

            </div>

            <div class="col-6 col-xl-3">

                <div class="card lead-metric h-100">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">

                            <span class="metric-label">
                                CPL Ads
                            </span>

                            <div class="metric-icon bg-success-subtle text-success">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>

                        </div>

                        <div class="metric-value" id="totalCPL">
                            —
                        </div>

                        <div class="metric-caption">
                            Biaya per lead iklan
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="card lead-panel mb-3">

            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>
                        <div class="fw-semibold">
                            Kelengkapan Input
                        </div>

                        <div class="text-secondary small">
                            Monitoring pengisian data harian
                        </div>
                    </div>

                    <span class="small fw-semibold text-primary"
                        id="completeLabel">
                        —
                    </span>

                </div>

                {{-- PROGRESS BAR --}}
                <div class="progress lead-progress mb-3">

                    <div class="progress-bar bg-success"
                        id="completeProgress"
                        role="progressbar"
                        aria-label="Kelengkapan input"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="0"
                        style="width: 0%">
                    </div>

                </div>

                <div class="d-flex flex-wrap gap-3 small">

                    <span class="text-success">
                        <i class="bi bi-check-circle me-1"></i>

                        <span id="completeCount">0</span>
                        Lengkap
                    </span>

                    <span class="text-warning">
                        <i class="bi bi-clock me-1"></i>

                        <span id="pendingCS">0</span>
                        CS belum input
                    </span>

                    <span class="text-danger">
                        <i class="bi bi-exclamation-circle me-1"></i>

                        <span id="pendingAds">0</span>
                        Ads belum input
                    </span>

                </div>

            </div>

        </div>

        <div class="card lead-panel">

            <div class="card-header bg-white border-bottom pt-3 px-3 pb-0">

                <ul class="nav nav-tabs lead-tabs"
                    id="leadTabs"
                    role="tablist">

                    <li class="nav-item">

                        <button class="nav-link active"
                            id="input-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#input-panel"
                            type="button"
                            role="tab">

                            <i class="bi bi-pencil-square me-1"></i>
                            Input Harian

                        </button>

                    </li>

                    <li class="nav-item">

                        <button class="nav-link"
                            id="history-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#history-panel"
                            type="button"
                            role="tab">

                            <i class="bi bi-clock-history me-1"></i>
                            Riwayat

                        </button>

                    </li>

                </ul>

            </div>


            <div class="tab-content">

                <div class="tab-pane fade show active"
                    id="input-panel"
                    role="tabpanel">

                    <div class="card-body">

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">

                            <div>

                                <div class="fw-semibold">
                                    Input Lead & Spend
                                </div>

                                <div class="text-secondary small"
                                    id="selectedDateLabel">
                                    —
                                </div>

                            </div>

                            <span class="badge bg-light text-secondary border"
                                id="totalCS">
                                0 CS
                            </span>

                        </div>

                        <form id="leadForm">

                            @csrf

                            <div class="table-responsive">

                                <table class="table align-middle lead-table mb-0">

                                    <thead>

                                        <tr>
                                            <th>No</th>
                                            <th>Customer Service</th>
                                            <th>Lead CS</th>
                                            <th>Lead Ads</th>
                                            <th>Spend (Rp)</th>
                                            <th>CPL Ads</th>
                                            <th>Status</th>
                                        </tr>

                                    </thead>

                                    <tbody id="leadRows">

                                        <tr>
                                            <td colspan="7"
                                                class="text-center text-secondary py-5">

                                                Memuat data...

                                            </td>
                                        </tr>

                                    </tbody>

                                </table>

                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">

                                <div class="small text-secondary">

                                    <i class="bi bi-info-circle me-1"></i>

                                    Isi 0 apabila tidak ada lead atau spend.

                                </div>

                                <button type="submit"
                                    class="btn btn-primary btn-sm px-3 py-2"
                                    id="saveLead"
                                    disabled>

                                    <i class="bi bi-floppy me-1"></i>
                                    Simpan Data

                                </button>

                            </div>

                        </form>

                    </div>

                </div>

                <div class="tab-pane fade"
                    id="history-panel"
                    role="tabpanel">

                    <div class="card-body">

                        {{-- FILTER RIWAYAT --}}
                        <div class="row g-2 mb-3">

                            <div class="col-sm-4 col-lg-3">

                                <label class="form-label small fw-semibold">
                                    Periode
                                </label>

                                <input type="month"
                                    class="form-control form-control-sm"
                                    id="historyMonth"
                                    value="{{ now('Asia/Jakarta')->format('Y-m') }}"
                                    max="{{ now('Asia/Jakarta')->format('Y-m') }}">

                            </div>

                            <div class="col-sm-4 col-lg-3">

                                <label class="form-label small fw-semibold">
                                    Customer Service
                                </label>

                                <select class="form-select form-select-sm"
                                    id="historyCS">

                                    <option value="">
                                        Semua CS
                                    </option>

                                </select>

                            </div>

                            <div class="col-sm-4 col-lg-3 d-flex align-items-end">

                                <button type="button"
                                    class="btn btn-primary btn-sm px-3"
                                    id="filterHistory">

                                    <i class="bi bi-search me-1"></i>
                                    Tampilkan

                                </button>

                            </div>

                        </div>


                        {{-- TABEL RIWAYAT --}}
                        <div class="table-responsive">

                            <table class="table align-middle lead-table mb-0">

                                <thead>

                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Customer Service</th>
                                        <th>Lead CS</th>
                                        <th>Lead Ads</th>
                                        <th>Spend</th>
                                        <th>CPL Ads</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>

                                </thead>

                                <tbody id="historyRows">

                                    <tr>

                                        <td colspan="8"
                                            class="text-center py-5 text-secondary">

                                            Belum ada data.

                                        </td>

                                    </tr>

                                </tbody>

                            </table>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>

@endsection


@push('styles')

    <style>

        #advertiser-lead .lead-metric,
        #advertiser-lead .lead-panel {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.025);
        }

        #advertiser-lead .metric-label {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
        }

        #advertiser-lead .metric-icon {
            display: flex;
            align-items: center;
            justify-content: center;

            width: 34px;
            height: 34px;

            border-radius: 8px;

            font-size: 16px;
            flex-shrink: 0;
        }

        #advertiser-lead .metric-value {
            margin-top: 10px;

            font-size: clamp(18px, 2vw, 26px);
            font-weight: 750;

            color: #1e293b;

            letter-spacing: -0.6px;
            overflow-wrap: anywhere;
        }

        #advertiser-lead .metric-caption {
            margin-top: 5px;

            font-size: 11px;
            color: #94a3b8;
        }

        #advertiser-lead .lead-progress {
            height: 7px;
            background: #e2e8f0;
            border-radius: 20px;
        }

        #advertiser-lead .lead-tabs {
            gap: 15px;
            border-bottom: none;
        }

        #advertiser-lead .lead-tabs .nav-link {
            padding: 10px 5px;

            border: 0;
            border-bottom: 2px solid transparent;
            border-radius: 0;

            background: transparent;
            color: #64748b;

            font-size: 13px;
            font-weight: 500;
        }

        #advertiser-lead .lead-tabs .nav-link.active {
            color: #2563eb;
            border-bottom-color: #2563eb;
            font-weight: 600;
        }

        #advertiser-lead .lead-table {
            font-size: 12px;
            white-space: nowrap;
        }

        #advertiser-lead .lead-table thead th {
            background: #f8fafc;

            color: #64748b;
            font-size: 11px;
            font-weight: 600;

            padding: 12px;

            border-bottom: 1px solid #e2e8f0;
        }

        #advertiser-lead .lead-table tbody td {
            padding: 13px 12px;
            border-color: #edf2f7;
        }

        #advertiser-lead .cs-avatar {
            display: flex;
            align-items: center;
            justify-content: center;

            width: 34px;
            height: 34px;

            background: #eff6ff;
            color: #2563eb;

            border-radius: 8px;

            font-size: 11px;
            font-weight: 700;

            flex-shrink: 0;
        }

        #advertiser-lead .lead-input {
            width: 100px;
            min-width: 85px;
            font-size: 12px;
        }

        #advertiser-lead .spend-input {
            width: 155px;
            min-width: 130px;
            font-size: 12px;
        }

        #advertiser-lead .readonly-lead {
            display: inline-block;

            min-width: 65px;

            padding: 6px 10px;

            background: #f1f5f9;
            color: #475569;

            border-radius: 5px;
            text-align: center;
        }

        #advertiser-lead .status-label {
            display: inline-flex;
            align-items: center;

            gap: 4px;
            padding: 5px 8px;

            border-radius: 5px;

            font-size: 10px;
            font-weight: 600;
        }

        #advertiser-lead .status-complete {
            background: #ecfdf5;
            color: #059669;
        }

        #advertiser-lead .status-pending {
            background: #fff7ed;
            color: #c2410c;
        }

        #advertiser-lead .status-empty {
            background: #f1f5f9;
            color: #64748b;
        }

        @media (max-width: 576px) {

            #advertiser-lead .metric-icon {
                width: 28px;
                height: 28px;
                font-size: 13px;
            }

            #advertiser-lead .metric-label {
                font-size: 11px;
            }

        }

    </style>

@endpush


@push('scripts')

    <script>
        $(document).ready(function() {

            const endpoints = {
                data: @json(route('advertiser.lead.data')),
                store: @json(route('advertiser.lead.store')),
                history: @json(route('advertiser.lead.riwayat'))
            };

            const today = @json(now('Asia/Jakarta')->format('Y-m-d'));

            let currentData = [];
            let loadedDate = null;
            let dailyRequest = null;
            let historyRequest = null;
            let dailyVersion = 0;
            let historyVersion = 0;
            let isSaving = false;
            let isLoading = false;

            function numberFormat(value) {

                return Number(value ?? 0).toLocaleString('id-ID');

            }

            function rupiah(value) {

                return 'Rp ' + Number(value ?? 0).toLocaleString('id-ID', {
                    maximumFractionDigits: 2
                });

            }

            function formatDate(value) {

                if (!value) return '—';

                const date = new Date(value.substring(0, 10) + 'T00:00:00');

                return date.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'long',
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

            function hasValue(value) {

                return value !== null
                    && value !== undefined
                    && value !== '';

            }

            function getStatus(item) {

                const csComplete = hasValue(item.lead_cs);

                const adsComplete = hasValue(item.lead_ads)
                    && hasValue(item.spend);

                if (csComplete && adsComplete) {

                    return `
                        <span class="status-label status-complete">
                            <i class="bi bi-check-circle"></i>
                            Lengkap
                        </span>
                    `;

                }

                if (csComplete && !adsComplete) {

                    return `
                        <span class="status-label status-pending">
                            Menunggu Ads
                        </span>
                    `;

                }

                if (!csComplete && adsComplete) {

                    return `
                        <span class="status-label status-pending">
                            Menunggu CS
                        </span>
                    `;

                }

                return `
                    <span class="status-label status-empty">
                        Belum Input
                    </span>
                `;

            }

            function calculateCPL(lead, spend) {

                if (
                    !hasValue(lead)
                    || !hasValue(spend)
                    || Number(lead) <= 0
                ) {

                    return '—';

                }

                return rupiah(Number(spend) / Number(lead));

            }

            function updateControls() {

                $('#tanggal, #prevDate, #refreshData')
                    .prop('disabled', isSaving);

                $('#nextDate').prop(
                    'disabled',
                    isSaving || $('#tanggal').val() >= today
                );

                $('#saveLead').prop(
                    'disabled',
                    isSaving
                    || isLoading
                    || !currentData.length
                    || loadedDate !== $('#tanggal').val()
                );

            }

            function renderSummary(summary) {

                const totalCS = Number(summary.total_cs ?? 0);
                const complete = Number(summary.data_lengkap ?? 0);

                const percentage = totalCS > 0
                    ? complete / totalCS * 100
                    : 0;

                $('#totalLeadCS').text(
                    summary.cs_sudah_input > 0
                        ? numberFormat(summary.total_lead_cs)
                        : '—'
                );

                $('#totalLeadAds').text(
                    summary.ads_sudah_input > 0
                        ? numberFormat(summary.total_lead_ads)
                        : '—'
                );

                $('#totalSpend').text(
                    summary.ads_sudah_input > 0
                        ? rupiah(summary.total_spend)
                        : '—'
                );

                $('#totalCPL').text(
                    calculateCPL(
                        summary.total_lead_ads,
                        summary.total_spend
                    )
                );

                $('#totalCS').text(totalCS + ' CS');

                $('#completeLabel').text(
                    complete + ' dari ' + totalCS + ' CS'
                );

                $('#completeCount').text(complete);

                $('#pendingCS').text(
                    summary.cs_belum_input ?? 0
                );

                $('#pendingAds').text(
                    summary.ads_belum_input ?? 0
                );

                $('#completeProgress')
                    .css('width', percentage + '%')
                    .attr('aria-valuenow', percentage);

            }

            function renderDailyRows(data) {

                if (!data.length) {

                    $('#leadRows').html(`
                        <tr>
                            <td colspan="7"
                                class="text-center py-5 text-secondary">

                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>

                                Tidak ada data CS pada tanggal ini.

                            </td>
                        </tr>
                    `);

                    return;

                }

                const rows = data.map(function(item, index) {

                    const name = escapeHtml(
                        item.cs?.name ?? 'CS tidak tersedia'
                    );

                    const initial = escapeHtml(
                        (item.cs?.name ?? 'CS')
                            .substring(0, 2)
                            .toUpperCase()
                    );

                    const leadCS = hasValue(item.lead_cs)
                        ? numberFormat(item.lead_cs)
                        : 'Belum input';

                    return `
                        <tr data-cs-id="${Number(item.cs_id)}">

                            <td class="text-secondary">
                                ${index + 1}
                            </td>

                            <td>

                                <div class="d-flex align-items-center gap-2">

                                    <div class="cs-avatar">
                                        ${initial}
                                    </div>

                                    <div>

                                        <div class="fw-semibold">
                                            ${name}
                                        </div>

                                        ${item.cs?.aktif === false
                                            ? '<small class="text-secondary">Nonaktif</small>'
                                            : ''
                                        }

                                    </div>

                                </div>

                            </td>

                            <td>

                                <span class="readonly-lead">
                                    ${leadCS}
                                </span>

                            </td>

                            <td>

                                <input type="number"
                                    class="form-control form-control-sm lead-input"
                                    min="0"
                                    max="4294967295"
                                    step="1"
                                    placeholder="—"
                                    value="${escapeHtml(item.lead_ads ?? '')}">

                            </td>

                            <td>

                                <input type="text"
                                    class="form-control form-control-sm spend-input"
                                    inputmode="decimal"
                                    placeholder="—"
                                    value="${hasValue(item.spend)
                                        ? numberFormat(item.spend)
                                        : ''
                                    }">

                            </td>

                            <td class="cpl-value fw-medium">

                                ${calculateCPL(
                                    item.lead_ads,
                                    item.spend
                                )}

                            </td>

                            <td>
                                ${getStatus(item)}
                            </td>

                        </tr>
                    `;

                });

                $('#leadRows').html(rows.join(''));

            }

            function loadDaily() {

                const tanggal = $('#tanggal').val();

                if (!tanggal || tanggal > today || isSaving) {
                    return;
                }

                const version = ++dailyVersion;

                if (dailyRequest) {
                    dailyRequest.abort();
                }

                loadedDate = null;
                currentData = [];
                isLoading = true;

                updateControls();

                $('#selectedDateLabel').text(
                    formatDate(tanggal)
                );

                renderSummary({});

                $('#leadRows').html(`
                    <tr>
                        <td colspan="7"
                            class="text-center py-5 text-secondary">

                            <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                            Memuat data...

                        </td>
                    </tr>
                `);

                dailyRequest = $.ajax({

                    url: endpoints.data,

                    method: 'GET',

                    dataType: 'json',

                    data: {
                        tanggal: tanggal
                    },

                    success: function(response) {

                        if (version !== dailyVersion) return;

                        currentData = response.data ?? [];

                        loadedDate = tanggal;

                        renderSummary(response.summary ?? {});

                        renderDailyRows(currentData);

                    },

                    error: function(xhr, status) {

                        if (
                            status === 'abort'
                            || version !== dailyVersion
                        ) return;

                        $('#leadRows').html(`
                            <tr>
                                <td colspan="7"
                                    class="text-center py-5 text-danger">

                                    Gagal mengambil data lead.

                                </td>
                            </tr>
                        `);

                    },

                    complete: function() {

                        if (version !== dailyVersion) return;

                        isLoading = false;
                        dailyRequest = null;

                        updateControls();

                    }

                });

            }

            function parseSpend(value) {

                return String(value)
                    .replace(/\./g, '')
                    .replace(',', '.')
                    .trim();

            }

            $(document).on('input', '.spend-input', function() {

                let value = $(this).val()
                    .replace(/[^\d,]/g, '');

                let parts = value.split(',');

                let integer = parts[0];

                let decimal = parts.slice(1)
                    .join('')
                    .substring(0, 2);

                integer = integer.replace(/^0+(?=\d)/, '');

                integer = integer.replace(
                    /\B(?=(\d{3})+(?!\d))/g,
                    '.'
                );

                $(this).val(
                    integer + (parts.length > 1 ? ',' + decimal : '')
                );

            });

            $(document).on(
                'input',
                '.lead-input, .spend-input',
                function() {

                    const row = $(this).closest('tr');

                    const lead = row.find('.lead-input').val();

                    const spend = parseSpend(
                        row.find('.spend-input').val()
                    );

                    row.find('.cpl-value').text(
                        calculateCPL(lead, spend)
                    );

                }
            );

            function notifyError(message) {

                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: message
                });

            }

            $('#leadForm').on('submit', function(event) {

                event.preventDefault();

                if (
                    isSaving
                    || isLoading
                    || loadedDate !== $('#tanggal').val()
                ) return;

                const data = [];

                let valid = true;

                $('#leadRows tr[data-cs-id]').each(function() {

                    const row = $(this);

                    const csId = Number(row.data('cs-id'));

                    const leadAds = row.find('.lead-input').val();

                    const spend = parseSpend(
                        row.find('.spend-input').val()
                    );

                    // Lewati CS yang kedua kolomnya belum diisi
                    if (leadAds === '' && spend === '') {

                        return;

                    }

                    // Validasi kedua kolom harus lengkap
                    if (
                        leadAds === ''
                        || spend === ''
                        || !Number.isInteger(Number(leadAds))
                        || Number(leadAds) < 0
                        || Number(leadAds) > 4294967295
                        || !/^\d+(\.\d{1,2})?$/.test(spend)
                        || Number(spend) > 9999999999999.99
                    ) {

                        valid = false;

                        return false;

                    }

                    data.push({
                        cs_id: csId,
                        lead_ads: Number(leadAds),
                        spend: spend
                    });

                });

                if (!valid) {

                    notifyError(
                        'Lead Ads dan Spend harus diisi dengan angka yang valid.'
                    );

                    return;

                }

                if (!data.length) {

                    Swal.fire({
                        icon: 'warning',
                        title: 'Belum ada input',
                        text: 'Silakan isi Lead Ads dan Spend terlebih dahulu.'
                    });

                    return;

                }

                const tanggal = loadedDate;

                const button = $('#saveLead');

                isSaving = true;

                updateControls();

                $('#leadRows input').prop('disabled', true);

                button.html(`
                    <span class="spinner-border spinner-border-sm me-1"></span>
                    Menyimpan...
                `);

                $.ajax({

                    url: endpoints.store,

                    method: 'POST',

                    contentType: 'application/json',

                    dataType: 'json',

                    headers: {
                        'X-CSRF-TOKEN': $('#leadForm input[name="_token"]').val(),
                        'Accept': 'application/json'
                    },

                    data: JSON.stringify({
                        tanggal: tanggal,
                        data: data
                    }),

                    success: function(response) {

                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        });

                    },

                    error: function(xhr) {

                        let message = xhr.responseJSON?.message
                            ?? 'Terjadi kesalahan saat menyimpan data.';

                        if (xhr.responseJSON?.errors) {

                            message = Object.values(
                                xhr.responseJSON.errors
                            ).flat()[0] ?? message;

                        }

                        notifyError(message);

                    },

                    complete: function(xhr) {

                        isSaving = false;

                        $('#leadRows input').prop('disabled', false);

                        button.html(`
                            <i class="bi bi-floppy me-1"></i>
                            Simpan Data
                        `);

                        updateControls();

                        // Refresh hanya jika penyimpanan berhasil
                        if (xhr.status >= 200 && xhr.status < 300) {

                            loadDaily();

                            if ($('#history-tab').hasClass('active')) {
                                loadHistory();
                            }

                        }

                    }

                });

            });

            $('#tanggal').on('change', function() {

                loadDaily();

            });

            $('#refreshData').on('click', function() {

                loadDaily();

            });

            function changeDate(days) {

                if (isSaving) return;

                const selected = $('#tanggal').val();

                if (!selected) return;

                const date = new Date(selected + 'T12:00:00');

                date.setDate(date.getDate() + days);

                const year = date.getFullYear();

                const month = String(
                    date.getMonth() + 1
                ).padStart(2, '0');

                const day = String(
                    date.getDate()
                ).padStart(2, '0');

                const result = `${year}-${month}-${day}`;

                if (result > today) return;

                $('#tanggal').val(result).trigger('change');

            }

            $('#prevDate').on('click', function() {

                changeDate(-1);

            });

            $('#nextDate').on('click', function() {

                changeDate(1);

            });

            function renderHistoryCS(data) {

                const selected = $('#historyCS').val();

                const csList = new Map();

                data.forEach(function(item) {

                    csList.set(
                        Number(item.cs_id),
                        item.cs?.name ?? 'CS tidak tersedia'
                    );

                });

                let options = '<option value="">Semua CS</option>';

                csList.forEach(function(name, id) {

                    options += `
                        <option value="${id}">
                            ${escapeHtml(name)}
                        </option>
                    `;

                });

                $('#historyCS').html(options);

                if (csList.has(Number(selected))) {

                    $('#historyCS').val(selected);

                }

            }

            function renderHistory(data) {

                if (!data.length) {

                    $('#historyRows').html(`
                        <tr>

                            <td colspan="8"
                                class="text-center text-secondary py-5">

                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>

                                Tidak ada riwayat pada periode ini.

                            </td>

                        </tr>
                    `);

                    return;

                }

                const rows = data.map(function(item) {

                    return `
                        <tr>

                            <td>
                                ${formatDate(item.tanggal)}
                            </td>

                            <td class="fw-semibold">
                                ${escapeHtml(item.cs?.name ?? '—')}
                            </td>

                            <td>
                                ${hasValue(item.lead_cs)
                                    ? numberFormat(item.lead_cs)
                                    : '—'
                                }
                            </td>

                            <td>
                                ${hasValue(item.lead_ads)
                                    ? numberFormat(item.lead_ads)
                                    : '—'
                                }
                            </td>

                            <td>
                                ${hasValue(item.spend)
                                    ? rupiah(item.spend)
                                    : '—'
                                }
                            </td>

                            <td>
                                ${calculateCPL(
                                    item.lead_ads,
                                    item.spend
                                )}
                            </td>

                            <td>
                                ${getStatus(item)}
                            </td>

                            <td>

                                <button type="button"
                                    class="btn btn-sm btn-light border edit-history"
                                    data-tanggal="${escapeHtml(item.tanggal.substring(0, 10))}"
                                    title="Edit Data">

                                    <i class="bi bi-pencil"></i>

                                </button>

                            </td>

                        </tr>
                    `;

                });

                $('#historyRows').html(rows.join(''));

            }

            function loadHistory(resetCS = false) {

                const bulan = $('#historyMonth').val();

                if (!bulan) return;

                const selectedCS = resetCS
                    ? ''
                    : $('#historyCS').val();

                const version = ++historyVersion;

                if (historyRequest) {
                    historyRequest.abort();
                }

                $('#historyRows').html(`
                    <tr>

                        <td colspan="8"
                            class="text-center text-secondary py-5">

                            <div class="spinner-border spinner-border-sm me-2"></div>

                            Memuat riwayat...

                        </td>

                    </tr>
                `);

                // Ambil seluruh data bulan untuk mempertahankan
                // pilihan CS aktif maupun CS nonaktif pada riwayat

                historyRequest = $.ajax({

                    url: endpoints.history,

                    method: 'GET',

                    dataType: 'json',

                    data: {
                        bulan: bulan
                    },

                    success: function(response) {

                        if (version !== historyVersion) return;

                        const data = response.data ?? [];

                        if (resetCS) {
                            $('#historyCS').val('');
                        }

                        renderHistoryCS(data);

                        const filtered = selectedCS
                            ? data.filter(function(item) {
                                return Number(item.cs_id)
                                    === Number(selectedCS);
                            })
                            : data;

                        renderHistory(filtered);

                    },

                    error: function(xhr, status) {

                        if (
                            status === 'abort'
                            || version !== historyVersion
                        ) return;

                        $('#historyRows').html(`
                            <tr>

                                <td colspan="8"
                                    class="text-center text-danger py-5">

                                    Gagal mengambil riwayat.

                                </td>

                            </tr>
                        `);

                    },

                    complete: function() {

                        if (version !== historyVersion) return;

                        historyRequest = null;

                    }

                });

            }


            // =====================================
            // EVENT TAB DAN FILTER RIWAYAT
            // =====================================

            $('#history-tab').on('shown.bs.tab', function() {

                loadHistory();

            });

            $('#filterHistory').on('click', function() {

                loadHistory();

            });

            $('#historyMonth').on('change', function() {

                loadHistory(true);

            });

            $('#historyCS').on('change', function() {

                loadHistory();

            });


            // =====================================
            // EDIT DATA DARI RIWAYAT
            // =====================================

            $(document).on('click', '.edit-history', function() {

                if (isSaving) return;

                const tanggal = $(this).data('tanggal');

                $('#tanggal').val(tanggal);

                bootstrap.Tab.getOrCreateInstance(
                    document.getElementById('input-tab')
                ).show();

                loadDaily();

            });
            loadDaily();

        });
    </script>

@endpush
