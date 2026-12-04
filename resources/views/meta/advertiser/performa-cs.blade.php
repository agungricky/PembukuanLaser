@extends('meta.layout.index')

@section('content')

    <section class="page active" id="advertiser-performa-cs">

        {{-- HEADER HALAMAN --}}

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">

            <div>

                <h4 class="fw-bold mb-1">
                    Performa CS
                </h4>

                <div class="small text-secondary">
                    Monitoring performa Customer Service META
                </div>

            </div>

            <div class="d-flex align-items-center gap-2">

                <input type="month"
                    class="form-control form-control-sm"
                    id="filterBulan"
                    value="{{ request('bulan', now('Asia/Jakarta')->format('Y-m')) }}"
                    max="{{ now('Asia/Jakarta')->format('Y-m') }}">

                <button type="button"
                    class="btn btn-light btn-sm border"
                    id="btnRefreshPerforma"
                    title="Refresh data"
                    aria-label="Refresh data">

                    <i class="bi bi-arrow-clockwise"></i>

                </button>

            </div>

        </div>

        <div class="performa-card text-center py-4 d-none"
            id="performaLoading">

            <div class="spinner-border spinner-border-sm text-primary"></div>

            <div class="small text-secondary mt-2">
                Memuat data performa...
            </div>

        </div>

        <div class="alert alert-danger small d-none"
            id="performaError"
            role="alert">
        </div>

        <div id="performaContent" class="d-none">

            <div class="performa-notice mb-3 d-none"
                id="performaNotice">

                <i class="bi bi-info-circle"></i>

                <div id="performaNoticeText"></div>

            </div>

            <div class="row g-3 mb-3">

                <div class="col-md-6">

                    <div class="performa-card performa-main-card h-100">

                        <div class="d-flex justify-content-between align-items-center">

                            <span class="performa-label">
                                Total Omzet
                            </span>

                            <div class="performa-icon icon-blue">
                                <i class="bi bi-wallet2"></i>
                            </div>

                        </div>

                        <div class="performa-main-value text-primary"
                            id="totalOmzet">
                            —
                        </div>

                        <div class="performa-caption"
                            id="omzetCaption">
                            —
                        </div>

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="performa-card performa-main-card h-100">

                        <div class="d-flex justify-content-between align-items-center">

                            <span class="performa-label">
                                Estimasi Profit
                            </span>

                            <div class="performa-icon icon-green">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>

                        </div>

                        <div class="performa-main-value"
                            id="totalProfit">
                            —
                        </div>

                        <div class="performa-caption"
                            id="profitCaption">
                            —
                        </div>

                        <div class="performa-caption mt-1">
                            Sebelum biaya ongkir dan POR
                        </div>

                    </div>

                </div>

            </div>

            <div class="row g-3 mb-3">

                {{-- LEAD CS --}}

                <div class="col-6 col-md-4 col-xl-2">

                    <div class="performa-card h-100">

                        <div class="performa-label">
                            Lead CS
                        </div>

                        <div class="performa-kpi-value"
                            id="totalLeadCS">
                            —
                        </div>

                        <div class="performa-caption"
                            id="leadCSCaption">
                            Lead WhatsApp
                        </div>

                    </div>

                </div>

                <div class="col-6 col-md-4 col-xl-2">

                    <div class="performa-card h-100">

                        <div class="performa-label">
                            Lead Ads
                        </div>

                        <div class="performa-kpi-value"
                            id="totalLeadAds">
                            —
                        </div>

                        <div class="performa-caption"
                            id="leadAdsCaption">
                            Meta Ads
                        </div>

                    </div>

                </div>

                <div class="col-6 col-md-4 col-xl-2">

                    <div class="performa-card h-100">

                        <div class="performa-label">
                            Total Order
                        </div>

                        <div class="performa-kpi-value"
                            id="totalOrder">
                            —
                        </div>

                        <div class="performa-caption">
                            Pesanan valid
                        </div>

                    </div>

                </div>

                <div class="col-6 col-md-4 col-xl-2">

                    <div class="performa-card h-100">

                        <div class="performa-label">
                            Total Spend
                        </div>

                        <div class="performa-kpi-value"
                            id="totalSpend">
                            —
                        </div>

                        <div class="performa-caption"
                            id="spendCaption">
                            Biaya iklan
                        </div>

                    </div>

                </div>

                <div class="col-6 col-md-4 col-xl-2">

                    <div class="performa-card h-100">

                        <div class="performa-label">
                            Closing Rate
                        </div>

                        <div class="performa-kpi-value"
                            id="closingRate">
                            —
                        </div>

                        <div class="performa-caption"
                            id="closingCaption">
                            Target 10%
                        </div>

                    </div>

                </div>

                <div class="col-6 col-md-4 col-xl-2">

                    <div class="performa-card h-100">

                        <div class="performa-label">
                            ROAS
                        </div>

                        <div class="performa-kpi-value"
                            id="totalRoas">
                            —
                        </div>

                        <div class="performa-caption">
                            Omzet / Spend
                        </div>

                    </div>

                </div>

            </div>

            <div class="row g-3 mb-3">

                <div class="col-lg-7">

                    <div class="performa-card h-100">

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">

                            <div>

                                <h6 class="performa-title">
                                    Perbandingan Performa CS
                                </h6>

                                <div class="performa-caption">
                                    Evaluasi berdasarkan indikator
                                </div>

                            </div>

                            <select class="form-select form-select-sm w-auto"
                                id="filterIndikator">

                                <option value="omzet">
                                    Omzet
                                </option>

                                <option value="profit">
                                    Estimasi Profit
                                </option>

                                <option value="profit_sebelum_iklan">
                                    Profit Sebelum Iklan
                                </option>

                                <option value="closing_rate">
                                    Closing Rate
                                </option>

                                <option value="lead_cs">
                                    Lead CS
                                </option>

                                <option value="lead_ads">
                                    Lead Ads
                                </option>

                                <option value="total_order">
                                    Total Order
                                </option>

                                <option value="spend">
                                    Spend
                                </option>

                                <option value="cpl_cs">
                                    CPL CS
                                </option>

                                <option value="cpl_ads">
                                    CPL Ads
                                </option>

                                <option value="cpo">
                                    CPO
                                </option>

                                <option value="roas">
                                    ROAS
                                </option>

                            </select>

                        </div>

                        {{-- AREA GRAFIK --}}

                        <div id="grafikPerformaCS"
                            class="performa-chart">
                        </div>

                        <div class="performa-caption mt-3"
                            id="grafikPerformaCaption">
                        </div>

                    </div>

                </div>

                <div class="col-lg-5">

                    <div class="performa-card h-100">

                        <h6 class="performa-title">
                            Lead & Order
                        </h6>

                        <div class="performa-caption mb-3">
                            Perbandingan lead aktual dan pesanan
                        </div>

                        <div class="d-flex gap-3 mb-4">

                            <div class="performa-legend">

                                <span class="legend-dot legend-lead"></span>
                                Lead CS

                            </div>

                            <div class="performa-legend">

                                <span class="legend-dot legend-order"></span>
                                Order

                            </div>

                        </div>

                        <div id="grafikLeadOrder"
                            class="performa-chart">
                        </div>

                    </div>

                </div>

            </div>

            <div class="performa-card mb-3">

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">

                    <div>

                        <h6 class="performa-title">
                            Pencapaian Target Closing
                        </h6>

                        <div class="performa-caption">
                            Target minimum Closing Rate 10%
                        </div>

                    </div>

                    <span class="performa-target-label"
                        id="pencapaianTarget">
                        —
                    </span>

                </div>

                <div class="target-progress mb-3"
                    id="targetProgress">
                </div>

                <div class="row g-2">

                    <div class="col-4">

                        <div class="target-box">

                            <div class="performa-caption">
                                Tercapai
                            </div>

                            <div class="target-value text-success"
                                id="csMencapaiTarget">
                                0 CS
                            </div>

                        </div>

                    </div>

                    <div class="col-4">

                        <div class="target-box">

                            <div class="performa-caption">
                                Belum Tercapai
                            </div>

                            <div class="target-value text-danger"
                                id="csBelumMencapaiTarget">
                                0 CS
                            </div>

                        </div>

                    </div>

                    <div class="col-4">

                        <div class="target-box">

                            <div class="performa-caption">
                                Data Belum Cukup
                            </div>

                            <div class="target-value text-secondary"
                                id="csDataBelumCukup">
                                0 CS
                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <div class="performa-card">

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">

                    <div>

                        <h6 class="performa-title">
                            Ringkasan Performa CS
                        </h6>

                        <div class="performa-caption"
                            id="jumlahCS">
                            0 Customer Service
                        </div>

                    </div>

                    {{-- PENCARIAN CS --}}

                    <div class="input-group input-group-sm performa-search">

                        <span class="input-group-text bg-white">
                            <i class="bi bi-search"></i>
                        </span>

                        <input type="text"
                            class="form-control"
                            id="searchCS"
                            placeholder="Cari nama CS...">

                    </div>

                </div>

                {{-- TABEL --}}

                <div class="table-responsive">

                    <table class="table performa-table align-middle mb-0">

                        <thead>

                            <tr>

                                <th>Customer Service</th>

                                <th class="text-end">Lead CS</th>

                                <th class="text-end">Lead Ads</th>

                                <th class="text-end">Order</th>

                                <th class="text-end">Closing</th>

                                <th class="text-end">Omzet</th>

                                <th class="text-end">Spend</th>

                                <th class="text-end">Profit</th>

                                <th class="text-end">ROAS</th>

                                <th class="text-center">Target</th>
                                
                                <th class="text-center">Aksi</th>
                            </tr>

                        </thead>

                        <tbody id="tablePerformaCS">
                        </tbody>

                    </table>

                </div>

                <div class="performa-caption mt-3">
                    Profit merupakan estimasi sebelum ongkir dan POR.
                    Tanda (—) berarti data belum tersedia
                    atau indikator belum dapat dihitung.
                </div>

            </div>

        </div>

    </section>

@endsection


@push('styles')

    <style>

        #advertiser-performa-cs {

            --performa-blue: #2563eb;
            --performa-green: #059669;
            --performa-red: #dc2626;
            --performa-muted: #64748b;
            --performa-border: #e9edf3;
            --performa-light: #f8fafc;

            color: #172033;
        }

        #advertiser-performa-cs .performa-card {

            background: #ffffff;
            border: 1px solid var(--performa-border);
            border-radius: 12px;
            padding: 17px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .035);
        }

        #advertiser-performa-cs .performa-main-card {
            padding: 22px;
        }

        #advertiser-performa-cs .performa-label {

            font-size: 12px;
            color: var(--performa-muted);
            font-weight: 500;
        }

        #advertiser-performa-cs .performa-main-value {

            font-size: clamp(24px, 3vw, 32px);
            font-weight: 750;
            letter-spacing: -1px;
            margin: 12px 0 7px;
            overflow-wrap: anywhere;
        }

        #advertiser-performa-cs .performa-kpi-value {

            font-size: clamp(17px, 1.5vw, 22px);
            font-weight: 700;
            letter-spacing: -.5px;
            margin: 9px 0 5px;
            overflow-wrap: anywhere;
        }

        #advertiser-performa-cs .performa-caption {

            font-size: 11px;
            color: var(--performa-muted);
        }

        #advertiser-performa-cs .performa-title {

            font-size: 14px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        #advertiser-performa-cs .performa-icon {

            width: 39px;
            height: 39px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 18px;
        }

        #advertiser-performa-cs .icon-blue {

            color: #2563eb;
            background: #eff6ff;
        }

        #advertiser-performa-cs .icon-green {

            color: #059669;
            background: #ecfdf5;
        }

        #advertiser-performa-cs .performa-notice {

            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
        }

        #advertiser-performa-cs .performa-chart {

            min-height: 170px;
        }

        #advertiser-performa-cs .chart-item {

            margin-bottom: 22px;
        }

        #advertiser-performa-cs .chart-item:last-child {

            margin-bottom: 0;
        }

        #advertiser-performa-cs .chart-header {

            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 7px;
            font-size: 12px;
        }

        #advertiser-performa-cs .chart-name {

            font-weight: 600;
        }

        #advertiser-performa-cs .chart-value {

            font-weight: 600;
            text-align: right;
        }

        #advertiser-performa-cs .chart-track {

            position: relative;
            width: 100%;
            height: 25px;
            background: #f1f5f9;
            border-radius: 5px;
            overflow: hidden;
        }

        #advertiser-performa-cs .chart-bar {

            height: 100%;
            background: #2563eb;
            border-radius: 4px;
            transition: width .25s ease;
        }

        #advertiser-performa-cs .bar-green {

            background: #059669;
        }

        #advertiser-performa-cs .bar-red {

            background: #dc2626;
        }

        #advertiser-performa-cs .bar-muted {

            background: #94a3b8;
        }

        #advertiser-performa-cs .chart-zero-line {

            position: absolute;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #64748b;
            z-index: 2;
        }

        #advertiser-performa-cs .chart-target-line {

            position: absolute;
            top: 0;
            bottom: 0;
            border-left: 2px dashed #059669;
            z-index: 2;
        }

        #advertiser-performa-cs .chart-empty {

            min-height: 170px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 12px;
            color: #94a3b8;
        }

        #advertiser-performa-cs .chart-empty i {

            font-size: 28px;
        }

        #advertiser-performa-cs .performa-legend {

            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            color: #64748b;
        }

        #advertiser-performa-cs .legend-dot {

            width: 9px;
            height: 9px;
            border-radius: 3px;
        }

        #advertiser-performa-cs .legend-lead {

            background: #93c5fd;
        }

        #advertiser-performa-cs .legend-order {

            background: #2563eb;
        }

        #advertiser-performa-cs .dual-track {

            background: #f1f5f9;
            height: 12px;
            border-radius: 3px;
            overflow: hidden;
        }

        #advertiser-performa-cs .dual-bar {

            height: 100%;
            border-radius: 3px;
        }

        #advertiser-performa-cs .dual-lead {

            background: #93c5fd;
        }

        #advertiser-performa-cs .dual-order {

            background: #2563eb;
        }

        #advertiser-performa-cs .target-progress {

            display: flex;
            height: 12px;
            overflow: hidden;
            border-radius: 5px;
            background: #f1f5f9;
        }

        #advertiser-performa-cs .target-box {

            background: #f8fafc;
            border-radius: 8px;
            padding: 13px;
        }

        #advertiser-performa-cs .target-value {

            font-size: 20px;
            font-weight: 700;
            margin-top: 4px;
        }

        #advertiser-performa-cs .performa-target-label {

            background: #f1f5f9;
            color: #475569;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }

        #advertiser-performa-cs .performa-search {

            width: 220px;
            max-width: 100%;
        }

        #advertiser-performa-cs .performa-table {

            font-size: 12px;
            white-space: nowrap;
        }

        #advertiser-performa-cs .performa-table thead th {

            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            padding: 13px 10px;
            border-bottom: 1px solid #e9edf3;
        }

        #advertiser-performa-cs .performa-table tbody td {

            padding: 14px 10px;
            border-color: #f1f5f9;
        }

        #advertiser-performa-cs .performa-table tbody tr:hover {

            background: #fafcff;
        }

        #advertiser-performa-cs .cs-avatar {

            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: #eff6ff;
            color: #2563eb;
            font-size: 11px;
            font-weight: 700;
            flex-shrink: 0;
        }

        #advertiser-performa-cs .cs-name {

            font-weight: 650;
            font-size: 12px;
        }

        #advertiser-performa-cs .cs-status {

            font-size: 10px;
            color: #94a3b8;
        }

        #advertiser-performa-cs .target-badge {

            font-size: 10px;
            font-weight: 600;
            padding: 5px 8px;
            border-radius: 5px;
            display: inline-block;
        }

        #advertiser-performa-cs .target-success {

            background: #ecfdf5;
            color: #059669;
        }

        #advertiser-performa-cs .target-danger {

            background: #fef2f2;
            color: #dc2626;
        }

        #advertiser-performa-cs .target-pending {

            background: #f1f5f9;
            color: #64748b;
        }

        #advertiser-performa-cs .btn-detail-cs {

            width: 30px;
            height: 30px;

            display: inline-flex;
            align-items: center;
            justify-content: center;

            background: rgba(37, 99, 235, .05);
            color: #2563eb;

            border: 1px solid rgba(37, 99, 235, .08);
            border-radius: 6px;

            font-size: 13px;
            text-decoration: none;

            transition: all .2s ease;
        }

        #advertiser-performa-cs .btn-detail-cs:hover {

            background: #2563eb;
            color: #ffffff;

        }

    </style>

@endpush


@push('scripts')

    <script>

        $(document).ready(function() {

            const dataUrl = @json(route('advertiser.performa-cs.data'));

            const detailUrl = @json(
                route('advertiser.performa-cs.detail', [
                    'id' => '__ID__'
                ])
            );

            let dataPerforma = [];

            let summaryPerforma = {};

            let activeRequest = null;

            let requestId = 0;

            function tersedia(value) {

                return value !== null
                    && value !== undefined
                    && value !== ''
                    && Number.isFinite(Number(value));

            }


            function formatAngka(value) {

                if (!tersedia(value)) return '—';

                return Number(value).toLocaleString('id-ID', {

                    maximumFractionDigits: 2

                });

            }


            function formatRupiah(value) {

                if (!tersedia(value)) return '—';

                const angka = Number(value);

                return (angka < 0 ? '-Rp' : 'Rp')
                    + Math.abs(angka).toLocaleString('id-ID', {

                        maximumFractionDigits: 2

                    });

            }


            function formatPersen(value) {

                if (!tersedia(value)) return '—';

                return Number(value).toLocaleString('id-ID', {

                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2

                }) + '%';

            }


            function formatRoas(value) {

                if (!tersedia(value)) return '—';

                return Number(value).toLocaleString('id-ID', {

                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2

                }) + 'x';

            }

            function escapeHtml(value) {

                return String(value ?? '').replace(
                    /[&<>"']/g,
                    function(char) {

                        return {

                            '&': '&amp;',
                            '<': '&lt;',
                            '>': '&gt;',
                            '"': '&quot;',
                            "'": '&#39;'

                        }[char];

                    }
                );

            }

            function profitClass(value) {

                if (!tersedia(value)) {

                    return 'text-secondary';

                }

                if (Number(value) < 0) {

                    return 'text-danger';

                }

                return 'text-success';

            }

            function targetBadge(status) {

                if (status === 'tercapai') {

                    return `
                        <span class="target-badge target-success">
                            Tercapai
                        </span>
                    `;

                }

                if (status === 'belum_tercapai') {

                    return `
                        <span class="target-badge target-danger">
                            Belum Tercapai
                        </span>
                    `;

                }

                return `
                    <span class="target-badge target-pending">
                        Data Belum Cukup
                    </span>
                `;

            }

            function chartEmpty(message) {

                return `
                    <div class="chart-empty">
                        <i class="bi bi-bar-chart"></i>
                        <span>${escapeHtml(message)}</span>
                    </div>
                `;

            }

            function loadPerforma() {

                const bulan = $('#filterBulan').val();

                if (!bulan) {

                    return;

                }

                const currentRequest = ++requestId;

                if (activeRequest) {

                    activeRequest.abort();

                }

                $('#performaError').addClass('d-none');

                $('#performaContent').addClass('d-none');

                $('#performaLoading').removeClass('d-none');

                $('#btnRefreshPerforma').prop('disabled', true);

                activeRequest = $.ajax({

                    url: dataUrl,

                    type: 'GET',

                    dataType: 'json',

                    headers: {

                        'Accept': 'application/json'

                    },

                    data: {

                        bulan: bulan

                    },

                    success: function(response) {

                        // ABAIKAN RESPONSE LAMA

                        if (currentRequest !== requestId) {

                            return;

                        }

                        if (
                            !response.success
                            || !response.summary
                            || !Array.isArray(response.data)
                        ) {

                            $('#performaError')
                                .text('Response data tidak valid.')
                                .removeClass('d-none');

                            return;

                        }

                        summaryPerforma = response.summary;

                        dataPerforma = response.data;

                        renderSummary();

                        renderGrafikPerforma();

                        renderLeadOrder();

                        renderTarget();

                        renderTable();

                        $('#performaContent')
                            .removeClass('d-none');

                    },

                    error: function(xhr, status) {

                        if (
                            status === 'abort'
                            || currentRequest !== requestId
                        ) {

                            return;

                        }

                        $('#performaError')
                            .text(
                                xhr.responseJSON?.message
                                || 'Gagal mengambil data performa CS.'
                            )
                            .removeClass('d-none');

                    },

                    complete: function() {

                        if (currentRequest !== requestId) {

                            return;

                        }

                        $('#performaLoading')
                            .addClass('d-none');

                        $('#btnRefreshPerforma')
                            .prop('disabled', false);

                        activeRequest = null;

                    }

                });

            }

            function renderSummary() {

                const s = summaryPerforma;

                $('#totalOmzet')
                    .text(formatRupiah(s.total_omzet));

                $('#omzetCaption')
                    .text(
                        formatAngka(s.total_order)
                        + ' pesanan · '
                        + formatAngka(s.total_cs)
                        + ' CS'
                    );

                $('#totalProfit')
                    .removeClass(
                        'text-success text-danger text-secondary'
                    )
                    .addClass(profitClass(s.total_profit))
                    .text(formatRupiah(s.total_profit));

                $('#profitCaption')
                    .text(
                        'Sebelum iklan dan ongkir: '
                        + formatRupiah(
                            s.total_profit_sebelum_iklan
                        )
                    );

                $('#totalLeadCS')
                    .text(formatAngka(s.total_lead_cs));

                $('#totalLeadAds')
                    .text(formatAngka(s.total_lead_ads));

                $('#totalOrder')
                    .text(formatAngka(s.total_order));

                $('#totalSpend')
                    .text(formatRupiah(s.total_spend));

                $('#leadCSCaption')
                    .text(
                        s.lead_cs_lengkap
                            ? 'Lead WhatsApp'
                            : 'Data belum lengkap'
                    );

                $('#leadAdsCaption')
                    .text(
                        s.lead_ads_lengkap
                            ? 'Meta Ads'
                            : 'Data belum lengkap'
                    );

                $('#spendCaption')
                    .text(
                        s.spend_lengkap
                            ? 'Biaya iklan'
                            : 'Data belum lengkap'
                    );

                let closingClass = 'text-secondary';

                if (tersedia(s.closing_rate)) {

                    closingClass =
                        Number(s.closing_rate) >= Number(s.target_closing)
                            ? 'text-success'
                            : 'text-danger';

                }

                $('#closingRate')
                    .removeClass(
                        'text-success text-danger text-secondary'
                    )
                    .addClass(closingClass)
                    .text(formatPersen(s.closing_rate));

                $('#closingCaption')
                    .text(
                        'Target '
                        + formatAngka(s.target_closing)
                        + '%'
                    );

                $('#totalRoas')
                    .text(formatRoas(s.roas));

                $('#jumlahCS')
                    .text(
                        formatAngka(s.total_cs)
                        + ' Customer Service'
                    );

                let notices = [];

                if (!s.lead_cs_lengkap) {

                    notices.push(
                        'Data Lead CS belum lengkap'
                    );

                }

                if (!s.lead_ads_lengkap) {

                    notices.push(
                        'Data Lead Ads belum lengkap'
                    );

                }

                if (!s.spend_lengkap) {

                    notices.push(
                        'Data Spend belum lengkap'
                    );

                }

                if (!s.omzet_lengkap) {

                    notices.push(
                        'Data omzet belum lengkap'
                    );

                }

                const missingRows = dataPerforma.filter(
                    item => Number(item.total_hari) === 0
                ).length;

                if (missingRows > 0) {

                    notices.push(
                        missingRows
                        + ' CS belum memiliki riwayat lead pada periode ini'
                    );

                }

                if (Number(s.spend_belum_input) > 0) {

                    notices.push(
                        s.spend_belum_input
                        + ' data harian spend belum diinput'
                    );

                }

                if (notices.length > 0) {

                    $('#performaNoticeText')
                        .text(notices.join('. ') + '.');

                    $('#performaNotice')
                        .removeClass('d-none');

                } else {

                    $('#performaNotice')
                        .addClass('d-none');

                }

            }

            function formatIndikator(key, value) {

                const moneyKeys = [

                    'omzet',
                    'profit',
                    'profit_sebelum_iklan',
                    'spend',
                    'cpl_cs',
                    'cpl_ads',
                    'cpo'

                ];

                if (moneyKeys.includes(key)) {

                    return formatRupiah(value);

                }

                if (key === 'closing_rate') {

                    return formatPersen(value);

                }

                if (key === 'roas') {

                    return formatRoas(value);

                }

                return formatAngka(value);

            }

            function nilaiIndikator(item, key) {

                if (
                    key === 'lead_cs'
                    && !item.cs_lengkap
                ) {

                    return null;

                }

                if (
                    key === 'lead_ads'
                    && !item.ads_lengkap
                ) {

                    return null;

                }

                if (
                    key === 'spend'
                    && !item.spend_lengkap
                ) {

                    return null;

                }

                return item[key];

            }

            function renderGrafikPerforma() {

                const key = $('#filterIndikator').val();

                const container = $('#grafikPerformaCS');

                const validData = dataPerforma.filter(item =>

                    tersedia(nilaiIndikator(item, key))

                );

                $('#grafikPerformaCaption').text('');

                if (validData.length === 0) {

                    container.html(
                        chartEmpty('Data indikator belum tersedia.')
                    );

                    return;

                }

                const values = validData.map(item =>

                    Number(nilaiIndikator(item, key))

                );

                const target =
                    key === 'closing_rate'
                        ? Number(summaryPerforma.target_closing || 10)
                        : 0;

                const min = Math.min(0, ...values);

                const max = Math.max(0, target, ...values);

                const range = (max - min) || 1;

                const zeroPosition = ((0 - min) / range) * 100;

                let html = '';

                const sorted = [...dataPerforma].sort((a, b) => {

                    const av = nilaiIndikator(a, key);

                    const bv = nilaiIndikator(b, key);

                    if (!tersedia(av)) {

                        return tersedia(bv) ? 1 : 0;

                    }

                    if (!tersedia(bv)) {

                        return -1;

                    }

                    if (['cpl_cs', 'cpl_ads', 'cpo'].includes(key)) {

                        return Number(av) - Number(bv);

                    }

                    return Number(bv) - Number(av);

                });

                sorted.forEach(item => {

                    const value = nilaiIndikator(item, key);

                    const isValid = tersedia(value);

                    const number = isValid ? Number(value) : 0;

                    const width = Math.abs(number) / range * 100;

                    const left = number < 0

                        ? zeroPosition - width

                        : zeroPosition;

                    let color = '';

                    if (
                        key === 'profit'
                        || key === 'profit_sebelum_iklan'
                    ) {

                        color = number < 0
                            ? 'bar-red'
                            : 'bar-green';

                    }

                    if (key === 'closing_rate') {

                        color = number >= target
                            ? ''
                            : 'bar-muted';

                    }

                    let marker = '';

                    if (min < 0) {

                        marker += `
                            <span class="chart-zero-line"
                                style="left:${zeroPosition}%">
                            </span>
                        `;

                    }

                    if (key === 'closing_rate') {

                        const targetPosition =
                            (target - min) / range * 100;

                        marker += `
                            <span class="chart-target-line"
                                style="left:${Math.min(targetPosition, 99.8)}%">
                            </span>
                        `;

                    }

                    html += `

                        <div class="chart-item">

                            <div class="chart-header">

                                <span class="chart-name">
                                    ${escapeHtml(item.nama_cs)}
                                </span>

                                <span class="chart-value">

                                    ${formatIndikator(key, value)}

                                </span>

                            </div>

                            <div class="chart-track">

                                ${marker}

                                ${isValid ? `
                                    <div class="chart-bar ${color}"
                                        style="
                                            position:absolute;
                                            left:${left}%;
                                            width:${width}%;
                                        ">
                                    </div>
                                ` : ''}

                            </div>

                            ${!isValid ? `
                                <div class="performa-caption mt-1">
                                    Data belum tersedia
                                </div>
                            ` : ''}

                        </div>

                    `;

                });

                container.html(html);

                if (key === 'closing_rate') {

                    $('#grafikPerformaCaption')
                        .text(
                            'Garis hijau putus-putus: target closing '
                            + target
                            + '%'
                        );

                } else if (
                    key === 'profit_sebelum_iklan'
                    || key === 'profit'
                ) {

                    $('#grafikPerformaCaption')
                        .text('Belum memperhitungkan ongkir dan POR.');

                }

            }

            function renderLeadOrder() {

                const container = $('#grafikLeadOrder');

                if (dataPerforma.length === 0) {

                    container.html(
                        chartEmpty('Belum ada data CS.')
                    );

                    return;

                }

                const max = Math.max(

                    1,

                    ...dataPerforma.flatMap(item => [

                        Number(item.lead_cs ?? 0),

                        Number(item.total_order ?? 0)

                    ])

                );

                let html = '';

                dataPerforma.forEach(item => {

                    const leadWidth =
                        Number(item.lead_cs ?? 0) / max * 100;

                    const orderWidth =
                        Number(item.total_order ?? 0) / max * 100;

                    const partialLead =
                        tersedia(item.lead_cs)
                        && !item.cs_lengkap;

                    html += `

                        <div class="chart-item">

                            <div class="chart-name small mb-2">

                                ${escapeHtml(item.nama_cs)}

                            </div>

                            <div class="d-flex justify-content-between performa-caption mb-1">

                                <span>
                                    Lead CS ${partialLead ? '(parsial)' : ''}
                                </span>

                                <strong>
                                    ${formatAngka(item.lead_cs)}
                                </strong>

                            </div>

                            <div class="dual-track mb-2">

                                <div class="dual-bar dual-lead"
                                    style="width:${leadWidth}%">
                                </div>

                            </div>

                            <div class="d-flex justify-content-between performa-caption mb-1">

                                <span>Order</span>

                                <strong>
                                    ${formatAngka(item.total_order)}
                                </strong>

                            </div>

                            <div class="dual-track">

                                <div class="dual-bar dual-order"
                                    style="width:${orderWidth}%">
                                </div>

                            </div>

                        </div>

                    `;

                });

                container.html(html);

            }

            function renderTarget() {

                const s = summaryPerforma;

                const total = Number(s.total_cs || 0);

                const tercapai = Number(
                    s.cs_mencapai_target || 0
                );

                const belum = Number(
                    s.cs_belum_mencapai_target || 0
                );

                const pending = Number(
                    s.cs_data_belum_cukup || 0
                );

                $('#csMencapaiTarget')
                    .text(tercapai + ' CS');

                $('#csBelumMencapaiTarget')
                    .text(belum + ' CS');

                $('#csDataBelumCukup')
                    .text(pending + ' CS');

                $('#pencapaianTarget')
                    .text(
                        'Pencapaian: '
                        + formatPersen(s.pencapaian_target)
                    );

                if (total <= 0) {

                    $('#targetProgress').empty();

                    return;

                }

                $('#targetProgress').html(`

                    <div style="
                        width:${tercapai / total * 100}%;
                        background:#059669;
                    "></div>

                    <div style="
                        width:${belum / total * 100}%;
                        background:#dc2626;
                    "></div>

                    <div style="
                        width:${pending / total * 100}%;
                        background:#cbd5e1;
                    "></div>

                `);

            }

            function renderTable() {

                const keyword = String(
                    $('#searchCS').val() || ''
                ).toLowerCase().trim();

                const rows = dataPerforma.filter(item =>

                    String(item.nama_cs || '')
                        .toLowerCase()
                        .includes(keyword)

                );

                let html = '';

                if (rows.length === 0) {

                    $('#tablePerformaCS').html(`

                        <tr>

                            <td colspan="11"
                                class="text-center text-secondary py-5">

                                Tidak ada data CS.

                            </td>

                        </tr>

                    `);

                    return;

                }

                rows.forEach(item => {

                    const url = detailUrl.replace(
                        '__ID__',
                        encodeURIComponent(item.cs_id)
                    ) + '?bulan=' + encodeURIComponent(
                        $('#filterBulan').val()
                    );

                    const nama = escapeHtml(
                        item.nama_cs || '-'
                    );

                    const initials = escapeHtml(

                        String(item.nama_cs || '-')
                            .substring(0, 2)
                            .toUpperCase()

                    );

                    const closingClass =
                        !tersedia(item.closing_rate)

                            ? 'text-secondary'

                            : Number(item.closing_rate)
                                >= Number(item.target_closing)

                                ? 'text-success'

                                : 'text-danger';

                    html += `

                        <tr>

                            <td>

                                <div class="d-flex align-items-center gap-2">

                                    <div class="cs-avatar">
                                        ${initials}
                                    </div>

                                    <div>

                                        <div class="cs-name">
                                            ${nama}
                                        </div>

                                        <div class="cs-status">
                                            ${item.aktif ? 'Aktif' : 'Nonaktif'}
                                        </div>

                                    </div>

                                </div>

                            </td>

                            <td class="text-end">

                                ${formatAngka(item.lead_cs)}

                                ${tersedia(item.lead_cs)
                                    && !item.cs_lengkap
                                    ? '<div class="cs-status">Parsial</div>'
                                    : ''}

                            </td>

                            <td class="text-end">

                                ${formatAngka(item.lead_ads)}

                                ${tersedia(item.lead_ads)
                                    && !item.ads_lengkap
                                    ? '<div class="cs-status">Parsial</div>'
                                    : ''}

                            </td>

                            <td class="text-end fw-semibold">

                                ${formatAngka(item.total_order)}

                            </td>

                            <td class="text-end fw-semibold ${closingClass}">

                                ${formatPersen(item.closing_rate)}

                            </td>

                            <td class="text-end fw-semibold">

                                ${formatRupiah(item.omzet)}

                            </td>

                            <td class="text-end">

                                ${formatRupiah(item.spend)}

                                ${tersedia(item.spend)
                                    && !item.spend_lengkap
                                    ? '<div class="cs-status">Parsial</div>'
                                    : ''}

                            </td>

                            <td class="text-end fw-semibold ${profitClass(item.profit)}">

                                ${formatRupiah(item.profit)}

                            </td>

                            <td class="text-end">

                                ${formatRoas(item.roas)}

                            </td>

                            <td class="text-center">

                                ${targetBadge(item.status_target)}

                            </td>

                            <td class="text-center">

                                <a href="${escapeHtml(url)}"
                                    class="btn-detail-cs"
                                    title="Detail Performa CS"
                                    aria-label="Detail Performa CS">

                                    <i class="bi bi-arrow-right"></i>

                                </a>

                            </td>

                        </tr>

                    `;

                });

                $('#tablePerformaCS').html(html);

            }

            $('#filterBulan').on('change', function() {

                loadPerforma();

            });

            $('#btnRefreshPerforma').on('click', function() {

                loadPerforma();

            });

            $('#filterIndikator').on('change', function() {

                renderGrafikPerforma();

            });

            $('#searchCS').on('input', function() {

                renderTable();

            });

            loadPerforma();

        });

    </script>

@endpush
