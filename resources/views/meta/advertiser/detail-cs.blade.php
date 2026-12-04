@extends('meta.layout.index')

@section('content')
    <section class="page active" id="advertiser-detail-cs">

        <div class="mb-3">

            <a href="{{ route('advertiser.performa-cs.index', ['bulan' => $bulan]) }}"
                class="btn btn-light btn-sm border"
                id="btnKembali">

                <i class="bi bi-arrow-left me-1"></i>
                Kembali ke Performa CS

            </a>

        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">

            <div>
                <h4 class="fw-bold mb-1">Detail Performa CS</h4>

                <div class="small text-secondary">
                    Monitoring performa individual Customer Service
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">

                <input type="month"
                    class="form-control form-control-sm"
                    id="filterBulan"
                    value="{{ $bulan }}"
                    max="{{ now('Asia/Jakarta')->format('Y-m') }}">

                <button type="button"
                    class="btn btn-light btn-sm border"
                    id="btnRefreshDetail"
                    title="Refresh data"
                    aria-label="Refresh data">

                    <i class="bi bi-arrow-clockwise"></i>

                </button>

            </div>

        </div>

        <div class="detail-card text-center py-5 d-none"
            id="detailLoading">

            <div class="spinner-border spinner-border-sm text-primary"></div>

            <div class="detail-caption mt-2">
                Memuat detail performa...
            </div>

        </div>

        <div class="alert alert-danger small d-none"
            id="detailError"
            role="alert">
        </div>

        <div id="detailContent" class="d-none">

            {{-- IDENTITAS CUSTOMER SERVICE --}}

            <div class="detail-card mb-3">

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">

                    <div class="d-flex align-items-center gap-3">

                        <div class="detail-avatar" id="csAvatar">
                            —
                        </div>

                        <div>

                            <h5 class="fw-bold mb-1" id="namaCS">
                                —
                            </h5>

                            <div class="detail-caption mb-1">
                                Customer Service META
                            </div>

                            <span class="small fw-medium" id="statusCS">
                                —
                            </span>

                        </div>

                    </div>

                    <div class="text-end">

                        <div class="detail-caption">
                            Target Closing
                        </div>

                        <div class="detail-target-value text-primary"
                            id="targetClosing">
                            10%
                        </div>

                    </div>

                </div>

            </div>

            <div class="detail-notice mb-3 d-none"
                id="detailNotice">

                <i class="bi bi-info-circle"></i>

                <div id="detailNoticeText"></div>

            </div>

            <div class="row g-3 mb-3">

                {{-- TOTAL OMZET --}}

                <div class="col-md-6">

                    <div class="detail-card detail-main-card h-100">

                        <div class="d-flex justify-content-between align-items-center">

                            <div class="detail-label">Total Omzet</div>

                            <div class="detail-icon icon-blue">
                                <i class="bi bi-wallet2"></i>
                            </div>

                        </div>

                        <div class="detail-main-value text-primary"
                            id="totalOmzet">
                            —
                        </div>

                        <div class="detail-caption"
                            id="omzetCaption">
                            —
                        </div>

                    </div>

                </div>

                <div class="col-md-6">

                    <div class="detail-card detail-main-card h-100">

                        <div class="d-flex justify-content-between align-items-center">

                            <div class="detail-label">Estimasi Profit</div>

                            <div class="detail-icon icon-green">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>

                        </div>

                        <div class="detail-main-value"
                            id="totalProfit">
                            —
                        </div>

                        <div class="detail-caption"
                            id="profitCaption">
                            —
                        </div>

                        <div class="detail-caption mt-1">
                            Belum termasuk ongkir dan POR
                        </div>

                    </div>

                </div>

            </div>

            <div class="row g-3 mb-3">

                @foreach ([
                    ['label' => 'Lead CS', 'id' => 'totalLeadCS', 'caption' => 'Lead WhatsApp'],
                    ['label' => 'Total Order', 'id' => 'totalOrder', 'caption' => 'Pesanan valid'],
                    ['label' => 'Closing Rate', 'id' => 'closingRate', 'caption' => 'Target minimum 10%'],
                    ['label' => 'Pencapaian Target', 'id' => 'pencapaianTarget', 'caption' => 'Terhadap target closing'],
                ] as $kpi)

                    <div class="col-6 col-lg-3">

                        <div class="detail-card h-100">

                            <div class="detail-label">
                                {{ $kpi['label'] }}
                            </div>

                            <div class="detail-kpi-value"
                                id="{{ $kpi['id'] }}">
                                —
                            </div>

                            <div class="detail-caption">
                                {{ $kpi['caption'] }}
                            </div>

                        </div>

                    </div>

                @endforeach

            </div>

            <div class="detail-card mb-3">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h6 class="detail-title">
                            Pencapaian Target Closing
                        </h6>

                        <div class="detail-caption">
                            Performa closing pada periode terpilih
                        </div>

                    </div>

                    <span class="detail-badge"
                        id="statusTarget">
                        Data Belum Cukup
                    </span>

                </div>

                <div class="closing-progress">

                    <div class="closing-progress-bar"
                        id="closingProgressBar">
                    </div>

                </div>

                <div class="d-flex justify-content-between detail-caption mt-2">

                    <span id="closingAktual">Aktual: —</span>

                    <span>Target: <strong id="closingTargetLabel">10%</strong></span>

                </div>

            </div>

            <div class="detail-card mb-3">

                <h6 class="detail-title">
                    Tren Closing Rate Harian
                </h6>

                <div class="detail-caption mb-3">
                    Perbandingan closing harian terhadap target
                </div>

                <div class="detail-chart"
                    id="grafikClosing">
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3 mt-3">

                    <div class="detail-legend">
                        <span class="legend-line bg-primary"></span>
                        Closing Rate
                    </div>

                    <div class="detail-legend">
                        <span class="legend-dashed"></span>
                        Target Closing
                    </div>

                </div>

            </div>

            <div class="detail-card mb-3">

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

                    <div>

                        <h6 class="detail-title">
                            Tren Omzet & Profit
                        </h6>

                        <div class="detail-caption">
                            Perkembangan keuangan harian
                        </div>

                    </div>

                    <select class="form-select form-select-sm w-auto"
                        id="filterGrafikProfit">

                        <option value="profit_sebelum_iklan">
                            Profit Sebelum Iklan
                        </option>

                        <option value="profit">
                            Profit Setelah Iklan
                        </option>

                    </select>

                </div>

                <div class="detail-chart"
                    id="grafikKeuangan">
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3 mt-3">

                    <div class="detail-legend">

                        <span class="legend-line bg-primary"></span>
                        Omzet

                    </div>

                    <div class="detail-legend">

                        <span class="legend-line"
                            style="background:#059669">
                        </span>

                        <span id="legendProfit">Profit Sebelum Iklan</span>

                    </div>

                </div>

                <div class="detail-caption mt-2"
                    id="grafikKeuanganCaption">
                </div>

            </div>

            <div class="row g-3 mb-3">

                <div class="col-lg-6">

                    <div class="detail-card h-100">

                        <h6 class="detail-title mb-3">
                            Rincian Keuangan
                        </h6>

                        @foreach ([
                            'Total Omzet' => 'rincianOmzet',
                            'COD' => 'rincianCOD',
                            'Non-COD' => 'rincianNonCOD',
                            'DP' => 'rincianDP',
                            'Total HPP' => 'rincianHpp',
                            'Biaya Admin' => 'rincianAdmin',
                            'Biaya Iklan' => 'rincianSpend',
                        ] as $label => $id)

                            <div class="detail-info-row">

                                <span>{{ $label }}</span>

                                <strong id="{{ $id }}">—</strong>

                            </div>

                        @endforeach

                        <div class="detail-finance-result mt-3">

                            <div class="detail-caption">
                                Profit sebelum iklan dan ongkir
                            </div>

                            <div class="fw-bold fs-5"
                                id="rincianProfitSebelumIklan">
                                —
                            </div>

                        </div>

                        <div class="detail-finance-result mt-2">

                            <div class="detail-caption">
                                Estimasi Profit Setelah Iklan
                            </div>

                            <div class="fw-bold fs-5"
                                id="rincianProfit">
                                —
                            </div>

                        </div>

                    </div>

                </div>

                <div class="col-lg-6">

                    <div class="detail-card h-100">

                        <h6 class="detail-title mb-3">
                            Efisiensi Iklan
                        </h6>

                        @foreach ([
                            'Lead Ads' => 'efisiensiLeadAds',
                            'Total Spend' => 'efisiensiSpend',
                            'CPL CS' => 'efisiensiCPLCS',
                            'CPL Ads' => 'efisiensiCPLAds',
                            'CPO' => 'efisiensiCPO',
                            'ROAS' => 'efisiensiROAS',
                            'Profit Margin' => 'efisiensiMargin',
                        ] as $label => $id)

                            <div class="detail-info-row">

                                <span>{{ $label }}</span>

                                <strong id="{{ $id }}">—</strong>

                            </div>

                        @endforeach

                        <div class="detail-caption mt-3">

                            ROAS merupakan perbandingan omzet keseluruhan
                            CS terhadap biaya iklan, bukan atribusi langsung campaign.

                        </div>

                    </div>

                </div>

            </div>

            <div class="row g-3 mb-3">

                @foreach ([
                    ['label' => 'Omzet Tertinggi', 'id' => 'terbaikOmzet', 'date' => 'tanggalTerbaikOmzet', 'icon' => 'bi-wallet2'],
                    ['label' => 'Closing Tertinggi', 'id' => 'terbaikClosing', 'date' => 'tanggalTerbaikClosing', 'icon' => 'bi-trophy'],
                    ['label' => 'Profit Tertinggi', 'id' => 'terbaikProfit', 'date' => 'tanggalTerbaikProfit', 'icon' => 'bi-graph-up-arrow'],
                ] as $item)

                    <div class="col-md-4">

                        <div class="detail-card h-100">

                            <div class="d-flex align-items-center gap-2 mb-2">

                                <i class="bi {{ $item['icon'] }} text-primary"></i>

                                <div class="detail-label">
                                    {{ $item['label'] }}
                                </div>

                            </div>

                            <div class="detail-kpi-value"
                                id="{{ $item['id'] }}">
                                —
                            </div>

                            <div class="detail-caption"
                                id="{{ $item['date'] }}">
                                Belum tersedia
                            </div>

                        </div>

                    </div>

                @endforeach

            </div>

            <div class="detail-card mb-3">

                <h6 class="detail-title">
                    Evaluasi Target Harian
                </h6>

                <div class="detail-caption mb-3">
                    Jumlah hari berdasarkan pencapaian target closing
                </div>

                <div class="daily-progress mb-3"
                    id="dailyTargetProgress">
                </div>

                <div class="row g-2">

                    @foreach ([
                        ['label' => 'Tercapai', 'id' => 'hariMencapaiTarget', 'color' => 'text-success'],
                        ['label' => 'Belum Tercapai', 'id' => 'hariBelumMencapaiTarget', 'color' => 'text-danger'],
                        ['label' => 'Data Belum Cukup', 'id' => 'hariDataBelumCukup', 'color' => 'text-secondary'],
                    ] as $item)

                        <div class="col-4">

                            <div class="detail-summary-box">

                                <div class="detail-caption">
                                    {{ $item['label'] }}
                                </div>

                                <div class="detail-kpi-value {{ $item['color'] }}"
                                    id="{{ $item['id'] }}">
                                    —
                                </div>

                            </div>

                        </div>

                    @endforeach

                </div>

            </div>

            <div class="detail-card mb-3">

                <h6 class="detail-title mb-3">
                    Kelengkapan Data Lead & Spend
                </h6>

                <div class="row g-2">

                    @foreach ([
                        ['label' => 'Data Lengkap', 'id' => 'hariDataLengkap'],
                        ['label' => 'Belum Lengkap', 'id' => 'hariDataBelumLengkap'],
                        ['label' => 'Belum Tersedia', 'id' => 'hariDataBelumTersedia'],
                    ] as $item)

                        <div class="col-4">

                            <div class="detail-summary-box">

                                <div class="detail-caption">
                                    {{ $item['label'] }}
                                </div>

                                <div class="detail-kpi-value"
                                    id="{{ $item['id'] }}">
                                    —
                                </div>

                            </div>

                        </div>

                    @endforeach

                </div>

                <div class="detail-caption mt-3">

                    Tanggal tanpa riwayat lead tidak dianggap sebagai
                    kegagalan mencapai target.

                </div>

            </div>

            <div class="detail-card">

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">

                    <div>

                        <h6 class="detail-title">
                            Riwayat Performa Harian
                        </h6>

                        <div class="detail-caption"
                            id="jumlahRiwayat">
                            —
                        </div>

                    </div>

                    <select class="form-select form-select-sm w-auto"
                        id="filterRiwayat">

                        <option value="all">
                            Semua Tanggal
                        </option>

                        <option value="order">
                            Memiliki Pesanan
                        </option>

                        <option value="lengkap">
                            Data Lengkap
                        </option>

                        <option value="belum_lengkap">
                            Data Belum Lengkap
                        </option>

                        <option value="belum_tersedia">
                            Data Belum Tersedia
                        </option>

                        <option value="tercapai">
                            Target Tercapai
                        </option>

                        <option value="belum_tercapai">
                            Target Belum Tercapai
                        </option>

                    </select>

                </div>

                <div class="table-responsive">

                    <table class="table detail-table align-middle mb-0">

                        <thead>

                            <tr>
                                <th>Tanggal</th>
                                <th class="text-end">Lead CS</th>
                                <th class="text-end">Lead Ads</th>
                                <th class="text-end">Order</th>
                                <th class="text-end">Closing</th>
                                <th class="text-end">Omzet</th>
                                <th class="text-end">Spend</th>
                                <th class="text-end">Profit</th>
                                <th class="text-end">ROAS</th>
                                <th class="text-center">Status Data</th>
                            </tr>

                        </thead>

                        <tbody id="tableRiwayatCS"></tbody>

                    </table>

                </div>

                <div class="detail-caption mt-3">

                    Tanda (—) berarti data belum tersedia atau belum dapat dihitung.
                    Profit belum mencakup ongkir dan POR.

                </div>

            </div>

        </div>

    </section>

@endsection


@push('styles')

    <style>

        #advertiser-detail-cs {
            --detail-blue: #2563eb;
            --detail-green: #059669;
            --detail-red: #dc2626;
            --detail-muted: #64748b;
            --detail-border: #e9edf3;
            color: #172033;
        }

        #advertiser-detail-cs .detail-card {
            background: #ffffff;
            border: 1px solid var(--detail-border);
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .035);
        }

        #advertiser-detail-cs .detail-main-card {
            padding: 22px;
        }

        #advertiser-detail-cs .detail-label {
            color: var(--detail-muted);
            font-size: 12px;
            font-weight: 500;
        }

        #advertiser-detail-cs .detail-caption {
            color: var(--detail-muted);
            font-size: 11px;
        }

        #advertiser-detail-cs .detail-title {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        #advertiser-detail-cs .detail-main-value {
            font-size: clamp(24px, 3vw, 32px);
            font-weight: 750;
            letter-spacing: -1px;
            margin: 12px 0 7px;
            overflow-wrap: anywhere;
        }

        #advertiser-detail-cs .detail-kpi-value {
            font-size: clamp(17px, 2vw, 23px);
            font-weight: 700;
            letter-spacing: -.5px;
            margin: 7px 0 5px;
            overflow-wrap: anywhere;
        }

        #advertiser-detail-cs .detail-target-value {
            font-size: 26px;
            font-weight: 750;
        }

        #advertiser-detail-cs .detail-avatar {
            width: 58px;
            height: 58px;
            background: #eff6ff;
            color: #2563eb;
            font-size: 21px;
            font-weight: 700;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 12px;
        }

        #advertiser-detail-cs .detail-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 18px;
        }

        #advertiser-detail-cs .icon-blue {
            color: #2563eb;
            background: #eff6ff;
        }

        #advertiser-detail-cs .icon-green {
            color: #059669;
            background: #ecfdf5;
        }

        #advertiser-detail-cs .detail-notice {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #64748b;
            border-radius: 8px;
            font-size: 12px;
        }

        #advertiser-detail-cs .closing-progress,
        #advertiser-detail-cs .daily-progress {
            height: 12px;
            background: #f1f5f9;
            border-radius: 5px;
            overflow: hidden;
            display: flex;
        }

        #advertiser-detail-cs .closing-progress-bar {
            width: 0;
            height: 100%;
            border-radius: 5px;
            transition: width .3s ease;
        }

        #advertiser-detail-cs .detail-summary-box {
            padding: 13px;
            border-radius: 8px;
            background: #f8fafc;
        }

        #advertiser-detail-cs .detail-chart {
            width: 100%;
            min-height: 200px;
            overflow-x: auto;
        }

        #advertiser-detail-cs .detail-chart svg {
            display: block;
            width: 100%;
            min-width: 560px;
            height: auto;
        }

        #advertiser-detail-cs .detail-legend {
            display: flex;
            align-items: center;
            gap: 7px;
            color: #64748b;
            font-size: 11px;
        }

        #advertiser-detail-cs .legend-line {
            width: 20px;
            height: 3px;
            border-radius: 2px;
        }

        #advertiser-detail-cs .legend-dashed {
            width: 20px;
            border-top: 2px dashed #059669;
        }

        #advertiser-detail-cs .chart-empty {
            min-height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 9px;
            color: #94a3b8;
            font-size: 12px;
        }

        #advertiser-detail-cs .chart-empty i {
            font-size: 28px;
        }

        #advertiser-detail-cs .detail-info-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 11px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12px;
        }

        #advertiser-detail-cs .detail-info-row span {
            color: #64748b;
        }

        #advertiser-detail-cs .detail-info-row strong {
            font-weight: 600;
            text-align: right;
        }

        #advertiser-detail-cs .detail-finance-result {
            background: #f8fafc;
            border-radius: 8px;
            padding: 14px;
        }

        #advertiser-detail-cs .detail-badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 5px;
            font-size: 10px;
            font-weight: 600;
            background: #f1f5f9;
            color: #64748b;
        }

        #advertiser-detail-cs .badge-success {
            background: #ecfdf5;
            color: #059669;
        }

        #advertiser-detail-cs .badge-danger {
            background: #fef2f2;
            color: #dc2626;
        }

        #advertiser-detail-cs .badge-warning {
            background: #fffbeb;
            color: #b45309;
        }

        #advertiser-detail-cs .detail-table {
            font-size: 12px;
            white-space: nowrap;
        }

        #advertiser-detail-cs .detail-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            padding: 13px 10px;
            border-bottom: 1px solid #e9edf3;
        }

        #advertiser-detail-cs .detail-table tbody td {
            padding: 12px 10px;
            border-color: #f1f5f9;
        }

        #advertiser-detail-cs .detail-table tbody tr:hover {
            background: #fafcff;
        }

    </style>

@endpush


@push('scripts')

    <script>

        $(document).ready(function() {

            const dataUrl = @json(route('advertiser.performa-cs.detail.data', ['id' => $csId]));

            const indexUrl = @json(route('advertiser.performa-cs.index'));

            let summary = {};
            let evaluasi = {};
            let terbaik = {};
            let daily = [];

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

                const number = Number(value);

                return (number < 0 ? '-Rp' : 'Rp')
                    + Math.abs(number).toLocaleString('id-ID', {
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

            function formatTanggal(value) {

                if (!value) return '—';

                const date = new Date(value + 'T00:00:00+07:00');

                if (Number.isNaN(date.getTime())) return '—';

                return date.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    timeZone: 'Asia/Jakarta'
                });

            }

            function escapeHtml(value) {

                return String(value ?? '').replace(
                    /[&<>"']/g,
                    char => ({
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#39;'
                    })[char]
                );

            }

            function profitClass(value) {

                if (!tersedia(value)) return 'text-secondary';

                return Number(value) < 0
                    ? 'text-danger'
                    : 'text-success';

            }

            function closingClass(value, target) {

                if (!tersedia(value)) return 'text-secondary';

                return Number(value) >= Number(target)
                    ? 'text-success'
                    : 'text-danger';

            }

            function setColoredValue(id, value, formatter, color) {

                $(id)
                    .removeClass('text-success text-danger text-secondary')
                    .addClass(color)
                    .text(formatter(value));

            }

            function loadDetail() {

                const bulan = $('#filterBulan').val();

                if (!bulan) return;

                const currentRequest = ++requestId;

                if (activeRequest) {

                    activeRequest.abort();

                }

                $('#detailError').addClass('d-none');

                $('#detailContent').addClass('d-none');

                $('#detailLoading').removeClass('d-none');

                $('#btnRefreshDetail').prop('disabled', true);

                $('#btnKembali').attr(
                    'href',
                    indexUrl + '?bulan=' + encodeURIComponent(bulan)
                );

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

                        if (currentRequest !== requestId) return;

                        if (
                            !response.success
                            || !response.summary
                            || !Array.isArray(response.daily)
                        ) {

                            $('#detailError')
                                .text('Response data tidak valid.')
                                .removeClass('d-none');

                            return;

                        }

                        summary = response.summary;

                        evaluasi = response.evaluasi || {};

                        terbaik = response.terbaik || {};

                        daily = [...response.daily].sort(
                            (a, b) => a.tanggal.localeCompare(b.tanggal)
                        );

                        renderSummary();

                        renderTarget();

                        renderClosingChart();

                        renderFinanceChart();

                        renderFinance();

                        renderBest();

                        renderEvaluation();

                        renderTable();

                        $('#detailContent').removeClass('d-none');

                        const url = new URL(window.location.href);

                        url.searchParams.set('bulan', bulan);

                        window.history.replaceState({}, '', url);

                    },

                    error: function(xhr, status) {

                        if (
                            status === 'abort'
                            || currentRequest !== requestId
                        ) return;

                        $('#detailError')
                            .text(
                                xhr.responseJSON?.message
                                || 'Gagal mengambil detail performa CS.'
                            )
                            .removeClass('d-none');

                    },

                    complete: function() {

                        if (currentRequest !== requestId) return;

                        $('#detailLoading').addClass('d-none');

                        $('#btnRefreshDetail').prop('disabled', false);

                        activeRequest = null;

                    }

                });

            }

            function renderSummary() {

                const s = summary;

                $('#namaCS').text(s.nama_cs || '—');

                $('#csAvatar').text(
                    String(s.nama_cs || '—')
                        .substring(0, 2)
                        .toUpperCase()
                );

                $('#statusCS')
                    .removeClass('text-success text-secondary')
                    .addClass(
                        s.aktif
                            ? 'text-success'
                            : 'text-secondary'
                    )
                    .text(s.aktif ? '● Aktif' : '● Nonaktif');

                $('#targetClosing, #closingTargetLabel')
                    .text(formatAngka(s.target_closing) + '%');

                $('#totalOmzet').text(
                    formatRupiah(s.omzet)
                );

                $('#omzetCaption').text(
                    formatAngka(s.total_order) + ' pesanan'
                );

                setColoredValue(
                    '#totalProfit',
                    s.profit,
                    formatRupiah,
                    profitClass(s.profit)
                );

                $('#profitCaption').text(
                    'Sebelum iklan dan ongkir: '
                    + formatRupiah(s.profit_sebelum_iklan)
                );

                $('#totalLeadCS').text(
                    formatAngka(s.lead_cs)
                    + (
                        tersedia(s.lead_cs) && !s.cs_lengkap
                            ? '*'
                            : ''
                    )
                );

                $('#totalOrder').text(
                    formatAngka(s.total_order)
                );

                setColoredValue(
                    '#closingRate',
                    s.closing_rate,
                    formatPersen,
                    closingClass(s.closing_rate, s.target_closing)
                );

                setColoredValue(
                    '#pencapaianTarget',
                    s.pencapaian_target,
                    formatPersen,
                    closingClass(s.pencapaian_target, 100)
                );

                const notices = [];

                if (!s.cs_lengkap) {

                    notices.push('Data Lead CS belum lengkap');

                }

                if (!s.ads_lengkap) {

                    notices.push('Data Lead Ads belum lengkap');

                }

                if (!s.spend_lengkap) {

                    notices.push('Data Spend belum lengkap');

                }

                if (Number(evaluasi.hari_data_belum_tersedia) > 0) {

                    notices.push(
                        evaluasi.hari_data_belum_tersedia
                        + ' hari belum memiliki riwayat lead'
                    );

                }

                if (Number(s.pembayaran_belum_tersedia) > 0) {

                    notices.push('Data pembayaran belum lengkap');

                }

                if (Number(s.biaya_belum_tersedia) > 0) {

                    notices.push('Data HPP atau admin belum lengkap');

                }

                if (tersedia(s.lead_cs) && !s.cs_lengkap) {

                    notices.push('Tanda (*) menunjukkan data parsial');

                }

                $('#detailNoticeText').text(
                    notices.join('. ') + (notices.length ? '.' : '')
                );

                $('#detailNotice').toggleClass(
                    'd-none',
                    notices.length === 0
                );

            }

            function renderTarget() {

                const s = summary;

                const badge = $('#statusTarget');

                badge.removeClass('badge-success badge-danger');

                let color = '#cbd5e1';

                let status = 'Data Belum Cukup';

                if (s.status_target === 'tercapai') {

                    color = '#059669';

                    status = 'Tercapai';

                    badge.addClass('badge-success');

                } else if (s.status_target === 'belum_tercapai') {

                    color = '#dc2626';

                    status = 'Belum Tercapai';

                    badge.addClass('badge-danger');

                }

                badge.text(status);

                const progress = tersedia(s.pencapaian_target)

                    ? Math.min(
                        100,
                        Math.max(0, Number(s.pencapaian_target))
                    )

                    : 0;

                $('#closingProgressBar').css({

                    width: progress + '%',

                    background: color

                });

                $('#closingAktual').text(
                    'Aktual: ' + formatPersen(s.closing_rate)
                );

            }

            function formatCompact(value) {

                const number = Number(value);

                const abs = Math.abs(number);

                const sign = number < 0 ? '-' : '';

                if (abs >= 1000000000) {

                    return sign
                        + formatAngka(abs / 1000000000)
                        + ' M';

                }

                if (abs >= 1000000) {

                    return sign
                        + formatAngka(abs / 1000000)
                        + ' jt';

                }

                if (abs >= 1000) {

                    return sign
                        + formatAngka(abs / 1000)
                        + ' rb';

                }

                return formatAngka(number);

            }

            function renderLineChart(selector, series, options = {}) {

                const container = $(selector);

                if (!daily.length) {

                    container.html(`
                        <div class="chart-empty">
                            <i class="bi bi-bar-chart"></i>
                            <span>Belum ada data harian.</span>
                        </div>
                    `);

                    return;

                }

                const width = 900;

                const height = 270;

                const padding = {
                    left: 67,
                    right: 24,
                    top: 20,
                    bottom: 38
                };

                const chartWidth =
                    width - padding.left - padding.right;

                const chartHeight =
                    height - padding.top - padding.bottom;

                const values = series.flatMap(item =>

                    daily
                        .map(row => row[item.key])
                        .filter(value => tersedia(value))
                        .map(Number)

                );

                const hasTarget = tersedia(options.target);

                const target = hasTarget
                    ? Number(options.target)
                    : 0;

                let min = Math.min(0, ...values);

                let max = Math.max(0, target, ...values);

                if (max === min) {

                    max = min + 1;

                }

                const range = max - min;

                function getX(index) {

                    if (daily.length === 1) {

                        return padding.left + chartWidth / 2;

                    }

                    return padding.left
                        + (index / (daily.length - 1))
                        * chartWidth;

                }

                function getY(value) {

                    return padding.top
                        + ((max - Number(value)) / range)
                        * chartHeight;

                }

                let svg = `
                    <svg viewBox="0 0 ${width} ${height}"
                        xmlns="http://www.w3.org/2000/svg"
                        role="img"
                        aria-label="${escapeHtml(options.label || 'Grafik performa')}">
                `;

                for (let i = 0; i <= 4; i++) {

                    const value = min + range * i / 4;

                    const y = getY(value);

                    const label = options.percent

                        ? formatAngka(value) + '%'

                        : formatCompact(value);

                    svg += `

                        <line
                            x1="${padding.left}"
                            y1="${y}"
                            x2="${width - padding.right}"
                            y2="${y}"
                            stroke="#e2e8f0"
                            stroke-dasharray="4 4"
                        />

                        <text
                            x="${padding.left - 10}"
                            y="${y + 4}"
                            text-anchor="end"
                            font-size="11"
                            fill="#64748b">

                            ${escapeHtml(label)}

                        </text>

                    `;

                }

                if (min < 0) {

                    svg += `
                        <line
                            x1="${padding.left}"
                            y1="${getY(0)}"
                            x2="${width - padding.right}"
                            y2="${getY(0)}"
                            stroke="#94a3b8"
                            stroke-width="1.2"
                        />
                    `;

                }

                if (hasTarget) {

                    svg += `

                        <line
                            x1="${padding.left}"
                            y1="${getY(target)}"
                            x2="${width - padding.right}"
                            y2="${getY(target)}"
                            stroke="#059669"
                            stroke-width="1.5"
                            stroke-dasharray="6 5"
                        />

                    `;

                }

                daily.forEach((row, index) => {

                    const interval = Math.max(
                        1,
                        Math.ceil(daily.length / 7)
                    );

                    if (
                        index % interval === 0
                        || index === daily.length - 1
                    ) {

                        svg += `

                            <text
                                x="${getX(index)}"
                                y="${height - 12}"
                                text-anchor="middle"
                                font-size="11"
                                fill="#64748b">

                                ${escapeHtml(row.label_tanggal)}

                            </text>

                        `;

                    }

                });

                series.forEach(item => {

                    let path = '';

                    let connected = false;

                    daily.forEach((row, index) => {

                        const value = row[item.key];

                        if (!tersedia(value)) {

                            connected = false;

                            return;

                        }

                        const x = getX(index);

                        const y = getY(value);

                        path += `${connected ? 'L' : 'M'} ${x} ${y} `;

                        connected = true;

                    });

                    if (path) {

                        svg += `

                            <path
                                d="${path}"
                                fill="none"
                                stroke="${item.color}"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />

                        `;

                    }

                    daily.forEach((row, index) => {

                        const value = row[item.key];

                        if (!tersedia(value)) return;

                        const label = options.percent

                            ? formatPersen(value)

                            : formatRupiah(value);

                        svg += `

                            <circle
                                cx="${getX(index)}"
                                cy="${getY(value)}"
                                r="3"
                                fill="${item.color}"
                                stroke="#ffffff"
                                stroke-width="1">

                                <title>

                                    ${escapeHtml(formatTanggal(row.tanggal))}
                                    — ${escapeHtml(item.label)}
                                    : ${escapeHtml(label)}

                                </title>

                            </circle>

                        `;

                    });

                });

                if (values.length === 0) {

                    svg += `

                        <rect
                            x="${width / 2 - 135}"
                            y="${height / 2 - 20}"
                            width="270"
                            height="36"
                            rx="6"
                            fill="#ffffff"
                        />

                        <text
                            x="${width / 2}"
                            y="${height / 2 + 2}"
                            font-size="12"
                            text-anchor="middle"
                            fill="#64748b">

                            Data indikator belum tersedia

                        </text>

                    `;

                }

                svg += '</svg>';

                container.html(svg);

            }

            function renderClosingChart() {

                renderLineChart(

                    '#grafikClosing',

                    [
                        {
                            key: 'closing_rate',
                            color: '#2563eb',
                            label: 'Closing Rate'
                        }
                    ],

                    {
                        percent: true,
                        target: Number(summary.target_closing ?? 10),
                        label: 'Tren Closing Rate Harian'
                    }

                );

            }


            function renderFinanceChart() {

                const profitKey = $('#filterGrafikProfit').val();

                const profitLabel = profitKey === 'profit'

                    ? 'Estimasi Profit Setelah Iklan'

                    : 'Profit Sebelum Iklan';

                $('#legendProfit').text(profitLabel);

                renderLineChart(

                    '#grafikKeuangan',

                    [
                        {
                            key: 'omzet',
                            color: '#2563eb',
                            label: 'Omzet'
                        },

                        {
                            key: profitKey,
                            color: '#059669',
                            label: profitLabel
                        }
                    ],

                    {
                        percent: false,
                        label: 'Tren Omzet dan Profit Harian'
                    }

                );

                const profitAvailable = daily.some(

                    item => tersedia(item[profitKey])

                );

                $('#grafikKeuanganCaption').text(

                    profitAvailable

                        ? 'Profit belum memperhitungkan ongkir dan POR.'

                        : 'Data profit pada indikator ini belum tersedia.'

                );

            }

            function renderFinance() {

                const s = summary;

                const finance = {

                    rincianOmzet: s.omzet,

                    rincianCOD: s.total_cod,

                    rincianNonCOD: s.total_non_cod,

                    rincianDP: s.total_dp,

                    rincianHpp: s.total_hpp,

                    rincianAdmin: s.total_admin,

                    rincianSpend: s.spend,

                    efisiensiSpend: s.spend,

                    efisiensiCPLCS: s.cpl_cs,

                    efisiensiCPLAds: s.cpl_ads,

                    efisiensiCPO: s.cpo

                };

                Object.entries(finance).forEach(([id, value]) => {

                    $('#' + id).text(formatRupiah(value));

                });

                if (tersedia(s.spend) && !s.spend_lengkap) {

                    $('#rincianSpend, #efisiensiSpend')
                        .text(formatRupiah(s.spend) + ' (parsial)');

                }

                setColoredValue(

                    '#rincianProfitSebelumIklan',

                    s.profit_sebelum_iklan,

                    formatRupiah,

                    profitClass(s.profit_sebelum_iklan)

                );

                setColoredValue(

                    '#rincianProfit',

                    s.profit,

                    formatRupiah,

                    profitClass(s.profit)

                );

                $('#efisiensiLeadAds').text(

                    formatAngka(s.lead_ads)
                    + (
                        tersedia(s.lead_ads) && !s.ads_lengkap
                            ? ' (parsial)'
                            : ''
                    )

                );

                $('#efisiensiROAS').text(
                    formatRoas(s.roas)
                );

                $('#efisiensiMargin').text(
                    formatPersen(s.profit_margin)
                );

            }

            function renderBest() {

                const items = [

                    {
                        key: 'omzet',
                        valueId: '#terbaikOmzet',
                        dateId: '#tanggalTerbaikOmzet',
                        formatter: formatRupiah
                    },

                    {
                        key: 'closing_rate',
                        valueId: '#terbaikClosing',
                        dateId: '#tanggalTerbaikClosing',
                        formatter: formatPersen
                    },

                    {
                        key: 'profit',
                        valueId: '#terbaikProfit',
                        dateId: '#tanggalTerbaikProfit',
                        formatter: formatRupiah
                    }

                ];

                items.forEach(item => {

                    const value = terbaik[item.key];

                    $(item.valueId).text(

                        value
                            ? item.formatter(value.nilai)
                            : '—'

                    );

                    $(item.dateId).text(

                        value
                            ? formatTanggal(value.tanggal)
                            : 'Belum tersedia'

                    );

                });

            }

            function renderEvaluation() {

                const e = evaluasi;

                const fields = {

                    hariMencapaiTarget: e.hari_mencapai_target,

                    hariBelumMencapaiTarget: e.hari_belum_mencapai_target,

                    hariDataBelumCukup: e.hari_data_belum_cukup,

                    hariDataLengkap: e.hari_data_lengkap,

                    hariDataBelumLengkap: e.hari_data_belum_lengkap,

                    hariDataBelumTersedia: e.hari_data_belum_tersedia

                };

                Object.entries(fields).forEach(([id, value]) => {

                    $('#' + id).text(
                        formatAngka(value) + ' hari'
                    );

                });

                const total = Number(e.total_hari || 0);

                const tercapai = Number(e.hari_mencapai_target || 0);

                const belum = Number(e.hari_belum_mencapai_target || 0);

                const pending = Number(e.hari_data_belum_cukup || 0);

                if (total <= 0) {

                    $('#dailyTargetProgress').empty();

                    return;

                }

                $('#dailyTargetProgress').html(`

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

            function dataBadge(status) {

                if (status === 'lengkap') {

                    return `
                        <span class="detail-badge badge-success">
                            Lengkap
                        </span>
                    `;

                }

                if (status === 'belum_lengkap') {

                    return `
                        <span class="detail-badge badge-warning">
                            Belum Lengkap
                        </span>
                    `;

                }

                return `
                    <span class="detail-badge">
                        Belum Tersedia
                    </span>
                `;

            }

            function renderTable() {

                const filter = $('#filterRiwayat').val();

                let rows = [...daily];

                if (filter === 'order') {

                    rows = rows.filter(
                        item => Number(item.total_order) > 0
                    );

                } else if (

                    ['lengkap', 'belum_lengkap', 'belum_tersedia']
                        .includes(filter)

                ) {

                    rows = rows.filter(
                        item => item.status_data === filter
                    );

                } else if (

                    ['tercapai', 'belum_tercapai'].includes(filter)

                ) {

                    rows = rows.filter(
                        item => item.status_target === filter
                    );

                }

                rows.sort(
                    (a, b) => b.tanggal.localeCompare(a.tanggal)
                );

                $('#jumlahRiwayat').text(

                    rows.length + ' dari ' + daily.length + ' hari'

                );

                if (!rows.length) {

                    $('#tableRiwayatCS').html(`

                        <tr>

                            <td colspan="10"
                                class="text-center text-secondary py-5">

                                Tidak ada data sesuai filter.

                            </td>

                        </tr>

                    `);

                    return;

                }

                let html = '';

                rows.forEach(item => {

                    html += `

                        <tr>

                            <td class="fw-medium">

                                ${escapeHtml(formatTanggal(item.tanggal))}

                            </td>

                            <td class="text-end">

                                ${formatAngka(item.lead_cs)}

                            </td>

                            <td class="text-end">

                                ${formatAngka(item.lead_ads)}

                            </td>

                            <td class="text-end fw-semibold">

                                ${formatAngka(item.total_order)}

                            </td>

                            <td class="text-end fw-semibold ${closingClass(item.closing_rate, item.target_closing)}">

                                ${formatPersen(item.closing_rate)}

                            </td>

                            <td class="text-end fw-semibold">

                                ${formatRupiah(item.omzet)}

                            </td>

                            <td class="text-end">

                                ${formatRupiah(item.spend)}

                            </td>

                            <td class="text-end fw-semibold ${profitClass(item.profit)}">

                                ${formatRupiah(item.profit)}

                            </td>

                            <td class="text-end">

                                ${formatRoas(item.roas)}

                            </td>

                            <td class="text-center">

                                ${dataBadge(item.status_data)}

                            </td>

                        </tr>

                    `;

                });

                $('#tableRiwayatCS').html(html);

            }

            $('#filterBulan').on('change', function() {

                loadDetail();

            });

            $('#btnRefreshDetail').on('click', function() {

                loadDetail();

            });

            $('#filterGrafikProfit').on('change', function() {

                renderFinanceChart();

            });

            $('#filterRiwayat').on('change', function() {

                renderTable();

            });

            loadDetail();

        });

    </script>

@endpush
