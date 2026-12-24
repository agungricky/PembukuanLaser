
@extends('meta.layout.index')

@section('content')
    {{-- HALAMAN DASHBOARD ADVERTISER --}}
    <section class="page active" id="advertiser-dashboard">

        {{-- HEADER DAN FILTER BULAN --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Dashboard Advertiser</h4>
                <div class="small text-secondary">Monitoring performa bisnis META</div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <input type="month" class="form-control form-control-sm w-auto"
                    id="filterBulan"
                    value="{{ now('Asia/Jakarta')->format('Y-m') }}"
                    max="{{ now('Asia/Jakarta')->format('Y-m') }}">
                <button type="button" class="btn btn-light btn-sm border"
                    id="btnRefreshDashboard" title="Refresh data" aria-label="Refresh data">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
        </div>

        {{-- LOADING DAN ERROR --}}
        <div class="ads-card text-center py-5 d-none" id="dashboardLoading">
            <div class="spinner-border spinner-border-sm text-primary"></div>
            <div class="ads-caption mt-2">Memuat dashboard...</div>
        </div>
        <div class="alert alert-danger small d-none" id="dashboardError" role="alert"></div>

        {{-- KONTEN UTAMA --}}
        <div id="dashboardContent" class="d-none">

            {{-- KPI UTAMA OMZET DAN PROFIT --}}
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="ads-card ads-main-card h-100">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="ads-label">Total Omzet</div>
                            <div class="ads-icon icon-blue">
                                <i class="bi bi-wallet2"></i>
                            </div>
                        </div>
                        <div class="ads-main-value text-primary" id="totalOmzet">—</div>
                        <div class="ads-caption" id="omzetCaption">—</div>
                        <div class="ads-comparison mt-2" id="omzetComparison"></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="ads-card ads-main-card h-100">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="ads-label">Estimasi Profit</div>
                            <div class="ads-icon icon-green">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>
                        </div>
                        <div class="ads-main-value" id="totalProfit">—</div>
                        <div class="ads-caption" id="profitCaption">—</div>
                        <div class="ads-comparison mt-2" id="profitComparison"></div>
                    </div>
                </div>
            </div>

            {{-- KPI OPERASIONAL DAN EFISIENSI --}}
            <div class="row g-3 mb-3">
                @foreach ([
                    ['label' => 'Lead CS', 'id' => 'totalLeadCS', 'caption' => 'leadCSCaption', 'icon' => 'bi-whatsapp'],
                    ['label' => 'Lead Ads', 'id' => 'totalLeadAds', 'caption' => 'leadAdsCaption', 'icon' => 'bi-megaphone'],
                    ['label' => 'Total Order', 'id' => 'totalOrder', 'caption' => 'orderCaption', 'icon' => 'bi-bag-check'],
                    ['label' => 'Total Spend', 'id' => 'totalSpend', 'caption' => 'spendCaption', 'icon' => 'bi-cash-stack'],
                    ['label' => 'Closing Rate', 'id' => 'closingRate', 'caption' => 'closingCaption', 'icon' => 'bi-percent'],
                    ['label' => 'ROAS', 'id' => 'totalRoas', 'caption' => 'roasCaption', 'icon' => 'bi-bar-chart-line'],
                ] as $item)
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="ads-card h-100">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <span class="ads-label">{{ $item['label'] }}</span>
                                <i class="bi {{ $item['icon'] }} text-secondary"></i>
                            </div>
                            <div class="ads-kpi-value" id="{{ $item['id'] }}">—</div>
                            <div class="ads-caption" id="{{ $item['caption'] }}">—</div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- INFORMASI KELENGKAPAN DATA --}}
            <div class="ads-notice mb-3 d-none" id="dashboardNotice">
                <i class="bi bi-info-circle"></i>
                <div id="dashboardNoticeText"></div>
            </div>

            {{-- MONITORING OPERASIONAL DAN DANA IKLAN --}}
            <div class="row g-3 mb-3">

                {{-- MONITORING INPUT HARIAN --}}
                <div class="col-lg-7">
                    <div class="ads-card h-100">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h6 class="ads-title">Monitoring Input Harian</h6>
                                <div class="ads-caption">Status input aktual hari ini dan kemarin</div>
                            </div>
                            <a href="{{ route('advertiser.lead.index') }}" class="ads-link">
                                Lead & Spend <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table ads-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Keterangan</th>
                                        <th class="text-center" id="labelKemarin">Kemarin</th>
                                        <th class="text-center" id="labelHariIni">Hari Ini</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ([
                                        ['label' => 'Total CS', 'id' => 'monitorTotalCS'],
                                        ['label' => 'Lead CS belum input', 'id' => 'monitorLeadCS'],
                                        ['label' => 'Lead Ads & Spend belum lengkap', 'id' => 'monitorLeadAds'],
                                        ['label' => 'Data lengkap', 'id' => 'monitorLengkap'],
                                    ] as $item)
                                        <tr>
                                            <td>{{ $item['label'] }}</td>
                                            <td class="text-center" id="{{ $item['id'] }}Kemarin">—</td>
                                            <td class="text-center" id="{{ $item['id'] }}HariIni">—</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="ads-caption mt-3">
                            Monitoring input harian menggunakan tanggal aktual,
                            tidak mengikuti filter bulan laporan.
                        </div>
                    </div>
                </div>

                {{-- ESTIMASI SALDO DANA IKLAN --}}
                <div class="col-lg-5">
                    <div class="ads-card h-100">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <h6 class="ads-title">Dana Iklan</h6>
                                <div class="ads-caption">Estimasi saldo akhir periode</div>
                            </div>
                            <div class="ads-icon icon-blue">
                                <i class="bi bi-wallet2"></i>
                            </div>
                        </div>
                        <div class="ads-main-value text-primary" id="saldoIklan">—</div>
                        <div class="row g-2 mt-2">
                            @foreach ([
                                ['label' => 'Saldo Awal', 'id' => 'saldoAwal'],
                                ['label' => 'Topup', 'id' => 'totalTopup'],
                                ['label' => 'Spend Tercatat', 'id' => 'spendTercatat'],
                            ] as $item)
                                <div class="col-4">
                                    <div class="ads-mini-card">
                                        <div class="ads-caption">{{ $item['label'] }}</div>
                                        <div class="ads-mini-value" id="{{ $item['id'] }}">—</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="ads-caption mt-3" id="saldoCaption">—</div>
                        <div class="d-flex justify-content-end mt-3">
                            <a href="{{ route('advertiser.dana-iklan.index') }}" class="ads-link">
                                Kelola Dana Iklan <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- GRAFIK TREN KEUANGAN --}}
            <div class="ads-card mb-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h6 class="ads-title">Tren Keuangan Harian</h6>
                        <div class="ads-caption">Perkembangan omzet, profit, dan biaya iklan</div>
                    </div>
                    <select class="form-select form-select-sm w-auto" id="filterGrafikProfit">
                        <option value="profit">Profit Setelah Iklan</option>
                        <option value="profit_sebelum_iklan">Profit Sebelum Iklan</option>
                    </select>
                </div>
                <div class="ads-chart" id="grafikKeuangan"></div>
                <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
                    <div class="ads-legend">
                        <span style="background:#2563eb"></span> Omzet
                    </div>
                    <div class="ads-legend">
                        <span style="background:#059669"></span>
                        <span class="legend-text" id="legendProfit">Profit</span>
                    </div>
                    <div class="ads-legend">
                        <span style="background:#f59e0b"></span> Spend
                    </div>
                </div>
                <div class="ads-caption mt-2" id="grafikCaption"></div>
                <div class="d-flex justify-content-end mt-3">
                    <a href="{{ route('advertiser.ringkasan.index') }}" class="ads-link" id="linkRingkasan">
                        Lihat Ringkasan META <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            {{-- EFISIENSI IKLAN --}}
            <div class="row g-3 mb-3">
                @foreach ([
                    ['label' => 'CPL CS', 'id' => 'totalCPLCS', 'caption' => 'Biaya per lead WhatsApp'],
                    ['label' => 'CPL Ads', 'id' => 'totalCPLAds', 'caption' => 'Biaya per lead Meta Ads'],
                    ['label' => 'CPO', 'id' => 'totalCPO', 'caption' => 'Biaya iklan per order'],
                    ['label' => 'Profit Margin', 'id' => 'profitMargin', 'caption' => 'Estimasi profit / omzet'],
                ] as $item)
                    <div class="col-6 col-lg-3">
                        <div class="ads-card h-100">
                            <div class="ads-label">{{ $item['label'] }}</div>
                            <div class="ads-kpi-value" id="{{ $item['id'] }}">—</div>
                            <div class="ads-caption">{{ $item['caption'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- PENCAPAIAN TARGET CUSTOMER SERVICE --}}
            <div class="ads-card mb-3">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h6 class="ads-title">Pencapaian Target CS</h6>
                        <div class="ads-caption" id="targetClosingCaption">Target Closing Rate 10%</div>
                    </div>
                    <div class="ads-caption fw-semibold" id="pencapaianTarget">—</div>
                </div>
                <div class="ads-progress mb-3" id="targetProgress"></div>
                <div class="row g-2">
                    @foreach ([
                        ['label' => 'Tercapai', 'id' => 'csTercapai', 'color' => 'text-success'],
                        ['label' => 'Belum Tercapai', 'id' => 'csBelumTercapai', 'color' => 'text-danger'],
                        ['label' => 'Data Belum Cukup', 'id' => 'csDataBelumCukup', 'color' => 'text-secondary'],
                    ] as $item)
                        <div class="col-4">
                            <div class="ads-mini-card">
                                <div class="ads-caption">{{ $item['label'] }}</div>
                                <div class="ads-kpi-value {{ $item['color'] }}"
                                    id="{{ $item['id'] }}">—</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- PERFORMA CUSTOMER SERVICE --}}
            <div class="ads-card mb-3">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h6 class="ads-title">Performa Customer Service</h6>
                        <div class="ads-caption" id="jumlahCS">—</div>
                    </div>
                    <a href="{{ route('advertiser.performa-cs.index') }}"
                        class="ads-link" id="linkPerformaCS">
                        Lihat Semua <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table ads-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Customer Service</th>
                                <th class="text-end">Lead CS</th>
                                <th class="text-end">Order</th>
                                <th class="text-end">Closing</th>
                                <th class="text-end">Omzet</th>
                                <th class="text-end">Spend</th>
                                <th class="text-end">Profit</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tablePerformaCS"></tbody>
                    </table>
                </div>
            </div>

            {{-- PRODUK TERLARIS DAN PRODUK TERBAIK --}}
            <div class="row g-3 mb-3">
                <div class="col-lg-7">
                    <div class="ads-card h-100">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h6 class="ads-title">5 Produk Terlaris</h6>
                                <div class="ads-caption">Berdasarkan nilai penjualan produk</div>
                            </div>
                            <a href="{{ route('advertiser.performa-produk.index') }}" class="ads-link">
                                Lihat Semua <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                        <div id="grafikProdukTerlaris"></div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="ads-card h-100">
                        <h6 class="ads-title mb-3">Ringkasan Produk</h6>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="ads-mini-card">
                                    <div class="ads-caption">Jenis Produk</div>
                                    <div class="ads-kpi-value" id="totalProduk">—</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="ads-mini-card">
                                    <div class="ads-caption">Qty Terjual</div>
                                    <div class="ads-kpi-value" id="totalQty">—</div>
                                </div>
                            </div>
                        </div>
                        <div id="produkTerbaik"></div>
                        <div class="ads-caption mt-3">
                            Laba kotor produk belum dikurangi admin, ongkir, POR, dan iklan.
                        </div>
                    </div>
                </div>
            </div>

            {{-- CATATAN PERHITUNGAN --}}
            <div class="ads-caption px-1">
                Estimasi profit belum mencakup ongkir dan POR.
                ROAS menggunakan keseluruhan omzet META, bukan atribusi langsung campaign.
                Tanda (—) berarti data belum tersedia atau belum dapat dihitung.
            </div>
        </div>
    </section>
@endsection

@push('styles')
    <style>
        /* KONFIGURASI HALAMAN */
        #advertiser-dashboard {
            --ads-blue: #2563eb;
            --ads-green: #059669;
            --ads-muted: #64748b;
            --ads-border: #e9edf3;
            color: #172033;
        }

        /* CARD DAN TYPOGRAPHY */
        #advertiser-dashboard .ads-card {
            background: #fff;
            border: 1px solid var(--ads-border);
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .035);
        }
        #advertiser-dashboard .ads-main-card { padding: 22px; }
        #advertiser-dashboard .ads-title {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        #advertiser-dashboard .ads-label {
            font-size: 12px;
            font-weight: 500;
            color: var(--ads-muted);
        }
        #advertiser-dashboard .ads-caption {
            font-size: 11px;
            color: var(--ads-muted);
        }
        #advertiser-dashboard .ads-main-value {
            font-size: clamp(24px, 3vw, 32px);
            font-weight: 750;
            letter-spacing: -1px;
            margin: 10px 0 6px;
            overflow-wrap: anywhere;
        }
        #advertiser-dashboard .ads-kpi-value {
            font-size: clamp(17px, 2vw, 23px);
            font-weight: 700;
            letter-spacing: -.4px;
            margin: 8px 0 5px;
            overflow-wrap: anywhere;
        }
        #advertiser-dashboard .ads-comparison {
            font-size: 11px;
            font-weight: 500;
        }

        /* ICON DAN LINK */
        #advertiser-dashboard .ads-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 18px;
            flex-shrink: 0;
        }
        #advertiser-dashboard .icon-blue {
            background: #eff6ff;
            color: #2563eb;
        }
        #advertiser-dashboard .icon-green {
            background: #ecfdf5;
            color: #059669;
        }
        #advertiser-dashboard .ads-link {
            color: #2563eb;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }
        #advertiser-dashboard .ads-link:hover { text-decoration: underline; }

        /* INFORMASI KELENGKAPAN DATA */
        #advertiser-dashboard .ads-notice {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #f8fafc;
            color: #64748b;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 15px;
            font-size: 12px;
        }

        /* MINI CARD DAN SALDO IKLAN */
        #advertiser-dashboard .ads-mini-card {
            background: #f8fafc;
            padding: 12px;
            border-radius: 8px;
            height: 100%;
        }
        #advertiser-dashboard .ads-mini-value {
            font-size: 13px;
            font-weight: 650;
            margin-top: 5px;
            overflow-wrap: anywhere;
        }

        /* GRAFIK KEUANGAN */
        #advertiser-dashboard .ads-chart {
            width: 100%;
            min-height: 190px;
            overflow-x: auto;
        }
        #advertiser-dashboard .ads-chart svg {
            width: 100%;
            min-width: 560px;
            height: auto;
            display: block;
        }
        #advertiser-dashboard .ads-legend {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #64748b;
            font-size: 11px;
        }
        #advertiser-dashboard .ads-legend > span:not(.legend-text) {
            width: 18px;
            height: 3px;
            border-radius: 3px;
        }
        #advertiser-dashboard .ads-empty {
            min-height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 9px;
            color: #94a3b8;
            font-size: 12px;
            text-align: center;
        }
        #advertiser-dashboard .ads-empty i { font-size: 28px; }

        /* PROGRESS TARGET */
        #advertiser-dashboard .ads-progress {
            height: 12px;
            display: flex;
            background: #f1f5f9;
            border-radius: 5px;
            overflow: hidden;
        }

        /* TABEL */
        #advertiser-dashboard .ads-table {
            font-size: 12px;
            white-space: nowrap;
        }
        #advertiser-dashboard .ads-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            padding: 12px 10px;
            border-bottom: 1px solid #e9edf3;
        }
        #advertiser-dashboard .ads-table tbody td {
            padding: 12px 10px;
            border-color: #f1f5f9;
        }
        #advertiser-dashboard .ads-avatar {
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eff6ff;
            color: #2563eb;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            flex-shrink: 0;
        }
        #advertiser-dashboard .ads-detail-btn {
            width: 28px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(37, 99, 235, .05);
            color: #2563eb;
            border-radius: 6px;
            text-decoration: none;
        }
        #advertiser-dashboard .ads-detail-btn:hover {
            background: #2563eb;
            color: #fff;
        }

        /* GRAFIK PRODUK */
        #advertiser-dashboard .produk-item { margin-bottom: 16px; }
        #advertiser-dashboard .produk-item:last-child { margin-bottom: 0; }
        #advertiser-dashboard .produk-track {
            height: 19px;
            background: #f1f5f9;
            border-radius: 4px;
            overflow: hidden;
        }
        #advertiser-dashboard .produk-bar {
            height: 100%;
            background: #2563eb;
            border-radius: 4px;
        }
        #advertiser-dashboard .produk-best-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 13px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        #advertiser-dashboard .produk-best-row:last-child { border-bottom: 0; }
        #advertiser-dashboard .produk-name {
            font-size: 12px;
            font-weight: 650;
            overflow-wrap: anywhere;
        }
    </style>
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {
            // KONFIGURASI ENDPOINT
            const dataUrl = @json(route('advertiser.dashboard.data'));
            const detailUrl = @json(route('advertiser.performa-cs.detail', ['id' => '__ID__']));
            const performaCSUrl = @json(route('advertiser.performa-cs.index'));
            const ringkasanUrl = @json(route('advertiser.ringkasan.index'));

            let dashboard = {};
            let summary = {};
            let daily = [];
            let activeRequest = null;
            let requestId = 0;

            // VALIDASI DAN FORMAT ANGKA
            function tersedia(value) {
                return value !== null && value !== undefined
                    && value !== '' && Number.isFinite(Number(value));
            }

            function formatAngka(value) {
                return tersedia(value)
                    ? Number(value).toLocaleString('id-ID', { maximumFractionDigits: 2 })
                    : '—';
            }

            function formatRupiah(value) {
                if (!tersedia(value)) return '—';
                const number = Number(value);
                return (number < 0 ? '-Rp' : 'Rp') + Math.abs(number)
                    .toLocaleString('id-ID', { maximumFractionDigits: 2 });
            }

            function formatPersen(value) {
                return tersedia(value)
                    ? Number(value).toLocaleString('id-ID', {
                        minimumFractionDigits: 2, maximumFractionDigits: 2
                    }) + '%'
                    : '—';
            }

            function formatRoas(value) {
                return tersedia(value) ? formatAngka(value) + 'x' : '—';
            }

            function formatCompact(value) {
                if (!tersedia(value)) return '—';
                const number = Number(value), abs = Math.abs(number);
                if (abs >= 1000000000) return formatAngka(number / 1000000000) + ' M';
                if (abs >= 1000000) return formatAngka(number / 1000000) + ' jt';
                if (abs >= 1000) return formatAngka(number / 1000) + ' rb';
                return formatAngka(number);
            }

            // FORMAT TANGGAL DAN BULAN
            function formatTanggal(value) {
                if (!value) return '—';
                const date = new Date(value + 'T00:00:00+07:00');
                if (Number.isNaN(date.getTime())) return '—';
                return date.toLocaleDateString('id-ID', {
                    day: '2-digit', month: 'short', year: 'numeric',
                    timeZone: 'Asia/Jakarta'
                });
            }

            function formatBulan(value) {
                if (!value) return '—';
                const date = new Date(value + '-01T00:00:00+07:00');
                if (Number.isNaN(date.getTime())) return '—';
                return date.toLocaleDateString('id-ID', {
                    month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta'
                });
            }

            // ESCAPE HTML
            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, char => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;',
                    '"': '&quot;', "'": '&#39;'
                })[char]);
            }

            // WARNA PROFIT DAN CLOSING
            function profitClass(value) {
                if (!tersedia(value)) return 'text-secondary';
                return Number(value) < 0 ? 'text-danger' : 'text-success';
            }

            function closingClass(value, target) {
                if (!tersedia(value)) return 'text-secondary';
                return Number(value) >= Number(target) ? 'text-success' : 'text-danger';
            }

            function setColoredValue(selector, value, formatter, color) {
                $(selector).removeClass('text-success text-danger text-secondary')
                    .addClass(color).text(formatter(value));
            }

            // TAMPILAN DATA KOSONG
            function emptyState(message, icon = 'bi-bar-chart') {
                return `<div class="ads-empty">
                    <i class="bi ${icon}"></i>
                    <span>${escapeHtml(message)}</span>
                </div>`;
            }

            // LOAD DATA DASHBOARD
            function loadDashboard() {
                const bulan = $('#filterBulan').val();
                if (!bulan) return;

                const currentRequest = ++requestId;
                if (activeRequest) activeRequest.abort();

                $('#dashboardError, #dashboardContent').addClass('d-none');
                $('#dashboardLoading').removeClass('d-none');
                $('#btnRefreshDashboard').prop('disabled', true);

                activeRequest = $.ajax({
                    url: dataUrl,
                    type: 'GET',
                    dataType: 'json',
                    headers: { 'Accept': 'application/json' },
                    data: { bulan: bulan },
                    success: function(response) {
                        if (currentRequest !== requestId) return;

                        if (!response.success || !response.summary
                            || !Array.isArray(response.daily)
                            || !Array.isArray(response.performa_cs)
                            || !Array.isArray(response.produk_terlaris)) {
                            $('#dashboardError').text('Response dashboard tidak valid.')
                                .removeClass('d-none');
                            return;
                        }

                        dashboard = response;
                        summary = response.summary;
                        daily = [...response.daily].sort((a, b) =>
                            a.tanggal.localeCompare(b.tanggal));

                        // DEFAULT GRAFIK SESUAI KETERSEDIAAN PROFIT
                        if (daily.some(item => tersedia(item.profit))) {
                            $('#filterGrafikProfit').val('profit');
                        } else {
                            $('#filterGrafikProfit').val('profit_sebelum_iklan');
                        }

                        // UPDATE LINK MENU SESUAI PERIODE
                        const query = '?bulan=' + encodeURIComponent(bulan);
                        $('#linkPerformaCS').attr('href', performaCSUrl + query);
                        $('#linkRingkasan').attr('href', ringkasanUrl + query);

                        // RENDER SELURUH KONTEN
                        renderSummary();
                        renderMonitoring();
                        renderDanaIklan();
                        renderFinanceChart();
                        renderTarget();
                        renderPerformaCS();
                        renderProduk();

                        $('#dashboardContent').removeClass('d-none');
                    },
                    error: function(xhr, status) {
                        if (currentRequest !== requestId || status === 'abort') return;
                        $('#dashboardError').text(
                            xhr.responseJSON?.message || 'Gagal memuat dashboard.'
                        ).removeClass('d-none');
                    },
                    complete: function() {
                        if (currentRequest !== requestId) return;
                        $('#dashboardLoading').addClass('d-none');
                        $('#btnRefreshDashboard').prop('disabled', false);
                        activeRequest = null;
                    }
                });
            }

            // RENDER PERBANDINGAN BULANAN
            function renderComparison(selector, key) {
                const comparison = dashboard.comparison || {};
                const item = comparison.data?.[key];
                const container = $(selector);

                container.removeClass('text-success text-danger text-secondary');

                if (!item || !tersedia(item.selisih)) {
                    container.addClass('text-secondary')
                        .text('Data pembanding belum tersedia');
                    return;
                }

                const difference = Number(item.selisih);
                const sign = difference > 0 ? '+' : '';
                let color = 'text-secondary';

                // BULAN BERJALAN TIDAK DINILAI SEBAGAI HASIL FINAL
                if (!comparison.bulan_berjalan) {
                    if (difference > 0) color = 'text-success';
                    if (difference < 0) color = 'text-danger';
                }

                const percent = tersedia(item.persentase)
                    ? (Number(item.persentase) > 0 ? '+' : '')
                        + formatPersen(item.persentase) + ' · '
                    : '';

                container.addClass(color).text(
                    percent + sign + formatRupiah(difference)
                    + ' vs ' + formatBulan(comparison.bulan_sebelumnya)
                    + (comparison.bulan_berjalan ? ' (sementara)' : '')
                );
            }

            // RENDER KPI UTAMA
            function renderSummary() {
                const s = summary;
                const m = dashboard.monitoring || {};

                $('#totalOmzet').text(formatRupiah(s.total_omzet));
                $('#omzetCaption').text(
                    formatAngka(s.total_order) + ' pesanan · '
                    + formatAngka(s.total_cs) + ' CS'
                );

                setColoredValue('#totalProfit', s.total_profit,
                    formatRupiah, profitClass(s.total_profit));

                $('#profitCaption').text(
                    'Sebelum iklan dan ongkir: '
                    + formatRupiah(s.total_profit_sebelum_iklan)
                );

                renderComparison('#omzetComparison', 'total_omzet');
                renderComparison('#profitComparison', 'total_profit');

                // KPI LEAD, ORDER DAN SPEND
                $('#totalLeadCS').text(formatAngka(s.total_lead_cs));
                $('#totalLeadAds').text(formatAngka(s.total_lead_ads));
                $('#totalOrder').text(formatAngka(s.total_order));
                $('#totalSpend').text(formatRupiah(s.total_spend));

                $('#leadCSCaption').text(s.lead_cs_lengkap
                    ? 'Lead WhatsApp' : 'Data belum lengkap');
                $('#leadAdsCaption').text(s.lead_ads_lengkap
                    ? 'Meta Ads' : 'Data belum lengkap');
                $('#spendCaption').text(s.spend_lengkap
                    ? 'Biaya iklan' : 'Data belum lengkap');
                $('#orderCaption').text('Pesanan valid');

                // KPI CLOSING DAN EFISIENSI
                setColoredValue('#closingRate', s.closing_rate,
                    formatPersen, closingClass(s.closing_rate, s.target_closing));

                $('#closingCaption').text('Target ' + formatAngka(s.target_closing) + '%');
                $('#totalRoas').text(formatRoas(s.roas));
                $('#roasCaption').text('Omzet / Spend');
                $('#totalCPLCS').text(formatRupiah(s.cpl_cs));
                $('#totalCPLAds').text(formatRupiah(s.cpl_ads));
                $('#totalCPO').text(formatRupiah(s.cpo));

                setColoredValue('#profitMargin', s.profit_margin,
                    formatPersen, profitClass(s.profit_margin));

                // INFORMASI KELENGKAPAN DATA BULANAN
                const notices = [];

                if (!s.omzet_lengkap) notices.push('Data omzet belum lengkap');
                if (!s.lead_cs_lengkap) notices.push('Lead CS belum lengkap');
                if (!s.lead_ads_lengkap) notices.push('Lead Ads belum lengkap');
                if (!s.spend_lengkap) notices.push('Spend belum lengkap');

                if (Number(m.cs_belum_input) > 0) {
                    notices.push(m.cs_belum_input + ' input Lead CS tertunda');
                }
                if (Number(m.spend_belum_input) > 0) {
                    notices.push(m.spend_belum_input + ' input Spend belum tersedia');
                }
                if (Number(m.hari_tanpa_lead) > 0) {
                    notices.push(m.hari_tanpa_lead + ' hari tanpa riwayat lead');
                }
                if (dashboard.comparison?.bulan_berjalan) {
                    notices.push('Perbandingan bulan berjalan menggunakan total sementara');
                }

                $('#dashboardNoticeText').text(
                    notices.join('. ') + (notices.length ? '.' : '')
                );
                $('#dashboardNotice').toggleClass('d-none', notices.length === 0);
            }

            // RENDER MONITORING INPUT HARIAN
            function renderMonitoring() {
                $('#labelHariIni').text(formatTanggal(dashboard.hari_ini));
                $('#labelKemarin').text(formatTanggal(dashboard.kemarin));

                const fields = [
                    { key: 'total_cs', id: 'monitorTotalCS', pending: false },
                    { key: 'cs_belum_input', id: 'monitorLeadCS', pending: true },
                    { key: 'ads_belum_input', id: 'monitorLeadAds', pending: true },
                    { key: 'data_lengkap', id: 'monitorLengkap', pending: false }
                ];

                [
                    { suffix: 'HariIni', data: dashboard.lead_hari_ini || {} },
                    { suffix: 'Kemarin', data: dashboard.lead_kemarin || {} }
                ].forEach(period => {
                    fields.forEach(field => {
                        const value = period.data[field.key];
                        const hasRows = Number(period.data.total_cs) > 0;
                        let color = 'text-secondary';

                        // TIDAK ADA BARIS LEAD BUKAN BERARTI SEMUA SUDAH INPUT
                        if (!hasRows && field.key !== 'total_cs') {
                            $('#' + field.id + period.suffix)
                                .removeClass('text-warning text-success text-secondary')
                                .addClass('text-secondary').text('—');
                            return;
                        }

                        if (field.pending && tersedia(value)) {
                            color = Number(value) > 0 ? 'text-warning' : 'text-success';
                        }

                        $('#' + field.id + period.suffix)
                            .removeClass('text-warning text-success text-secondary')
                            .addClass(color).text(formatAngka(value) + ' CS');
                    });
                });
            }

            // RENDER DANA IKLAN
            function renderDanaIklan() {
                const dana = dashboard.dana_iklan || {};
                const monitoring = dashboard.monitoring || {};

                $('#saldoIklan')
                    .removeClass('text-primary text-danger')
                    .addClass(Number(dana.saldo_akhir) < 0 ? 'text-danger' : 'text-primary')
                    .text(formatRupiah(dana.saldo_akhir));

                $('#saldoAwal').text(formatRupiah(dana.saldo_awal));
                $('#totalTopup').text(formatRupiah(dana.total_topup));
                $('#spendTercatat').text(formatRupiah(dana.total_spend));

                const notices = ['Saldo berdasarkan topup dikurangi spend tercatat.'];

                if (Number(dana.spend_belum_input) > 0) {
                    notices.push(dana.spend_belum_input + ' spend belum diinput.');
                }
                if (!monitoring.spend_lengkap || Number(monitoring.hari_tanpa_lead) > 0) {
                    notices.push('Saldo masih sementara karena riwayat spend belum lengkap.');
                }
                if (tersedia(dana.saldo_akhir) && Number(dana.saldo_akhir) < 0) {
                    notices.push('Saldo negatif, periksa pencatatan dana iklan.');
                }

                notices.push('Kelengkapan spend periode sebelumnya belum diverifikasi.');

                $('#saldoCaption').text(notices.join(' '));
            }

            // RENDER GRAFIK TREN KEUANGAN
            function renderFinanceChart() {
                const container = $('#grafikKeuangan');

                if (!daily.length) {
                    container.html(emptyState('Belum ada data harian.'));
                    $('#grafikCaption').text('');
                    return;
                }

                const profitKey = $('#filterGrafikProfit').val();
                const profitLabel = profitKey === 'profit'
                    ? 'Estimasi Profit' : 'Profit Sebelum Iklan';

                $('#legendProfit').text(profitLabel);

                const series = [
                    { key: 'omzet', label: 'Omzet', color: '#2563eb' },
                    { key: profitKey, label: profitLabel, color: '#059669' },
                    { key: 'spend', label: 'Spend', color: '#f59e0b' }
                ];

                // SPEND PARSIAL TIDAK DIGAMBAR SEBAGAI BIAYA FINAL
                function getValue(row, key) {
                    if (key === 'spend' && !row.spend_lengkap) return null;
                    return row[key];
                }

                const values = series.flatMap(item => daily
                    .map(row => getValue(row, item.key))
                    .filter(tersedia).map(Number));

                if (!values.length) {
                    container.html(emptyState('Data keuangan belum tersedia.'));
                    $('#grafikCaption').text('');
                    return;
                }

                const width = 1000, height = 280;
                const padding = { left: 70, right: 25, top: 20, bottom: 38 };
                const chartWidth = width - padding.left - padding.right;
                const chartHeight = height - padding.top - padding.bottom;
                const min = Math.min(0, ...values);
                let max = Math.max(0, ...values);
                if (min === max) max = min + 1;

                const range = max - min;
                const getX = index => daily.length === 1
                    ? padding.left + chartWidth / 2
                    : padding.left + index / (daily.length - 1) * chartWidth;
                const getY = value => padding.top
                    + (max - Number(value)) / range * chartHeight;

                let svg = `<svg viewBox="0 0 ${width} ${height}"
                    xmlns="http://www.w3.org/2000/svg"
                    role="img" aria-label="Tren keuangan harian META">`;

                // GRID DAN LABEL SUMBU Y
                for (let i = 0; i <= 4; i++) {
                    const value = min + range * i / 4;
                    const y = getY(value);

                    svg += `<line x1="${padding.left}" x2="${width - padding.right}"
                        y1="${y}" y2="${y}" stroke="#e2e8f0" stroke-dasharray="4 4"/>
                        <text x="${padding.left - 10}" y="${y + 4}"
                            text-anchor="end" font-size="11" fill="#64748b">
                            ${formatCompact(value)}
                        </text>`;
                }

                // GARIS NOL UNTUK NILAI NEGATIF
                if (min < 0) {
                    svg += `<line x1="${padding.left}" x2="${width - padding.right}"
                        y1="${getY(0)}" y2="${getY(0)}" stroke="#94a3b8"/>`;
                }

                // LABEL TANGGAL
                const interval = Math.max(1, Math.ceil(daily.length / 8));
                daily.forEach((row, index) => {
                    if (index % interval === 0 || index === daily.length - 1) {
                        svg += `<text x="${getX(index)}" y="${height - 12}"
                            text-anchor="middle" font-size="11" fill="#64748b">
                            ${escapeHtml(row.label_tanggal)}
                        </text>`;
                    }
                });

                // GARIS DAN TITIK DATA
                series.forEach(item => {
                    let path = '', connected = false;

                    daily.forEach((row, index) => {
                        const value = getValue(row, item.key);

                        // PUTUS GARIS JIKA DATA NULL
                        if (!tersedia(value)) {
                            connected = false;
                            return;
                        }

                        path += `${connected ? 'L' : 'M'} ${getX(index)} ${getY(value)} `;
                        connected = true;
                    });

                    if (path) {
                        svg += `<path d="${path}" fill="none" stroke="${item.color}"
                            stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>`;
                    }

                    daily.forEach((row, index) => {
                        const value = getValue(row, item.key);
                        if (!tersedia(value)) return;

                        svg += `<circle cx="${getX(index)}" cy="${getY(value)}"
                            r="3" fill="${item.color}" stroke="#fff" stroke-width="1">
                            <title>${escapeHtml(formatTanggal(row.tanggal))}
                                - ${escapeHtml(item.label)}: ${formatRupiah(value)}</title>
                        </circle>`;
                    });
                });

                svg += '</svg>';
                container.html(svg);

                // INFORMASI GRAFIK
                const notices = ['Profit belum mencakup ongkir dan POR.'];

                if (!daily.some(row => tersedia(getValue(row, 'spend')))) {
                    notices.push('Spend belum tersedia.');
                }
                if (!daily.some(row => tersedia(row[profitKey]))) {
                    notices.push('Indikator profit belum tersedia.');
                }
                if (daily.every(row => tersedia(row.omzet) && Number(row.omzet) === 0)) {
                    notices.push('Belum ada omzet pada periode ini.');
                }

                $('#grafikCaption').text(notices.join(' '));
            }

            // RENDER PENCAPAIAN TARGET CS
            function renderTarget() {
                const s = summary;
                const total = Number(s.total_cs || 0);
                const tercapai = Number(s.cs_mencapai_target || 0);
                const belum = Number(s.cs_belum_mencapai_target || 0);
                const pending = Number(s.cs_data_belum_cukup || 0);

                $('#csTercapai').text(tercapai + ' CS');
                $('#csBelumTercapai').text(belum + ' CS');
                $('#csDataBelumCukup').text(pending + ' CS');

                $('#targetClosingCaption').text(
                    'Target Closing Rate ' + formatAngka(s.target_closing) + '%'
                );
                $('#pencapaianTarget').text(
                    'Pencapaian: ' + formatPersen(s.pencapaian_target)
                );

                if (total <= 0) {
                    $('#targetProgress').empty();
                    return;
                }

                $('#targetProgress').html(`
                    <div style="width:${tercapai / total * 100}%;background:#059669"></div>
                    <div style="width:${belum / total * 100}%;background:#dc2626"></div>
                    <div style="width:${pending / total * 100}%;background:#cbd5e1"></div>
                `);
            }

            // RENDER TABEL PERFORMA CS
            function renderPerformaCS() {
                const rows = dashboard.performa_cs || [];

                $('#jumlahCS').text(
                    rows.length + ' Customer Service pada periode terpilih'
                );

                if (!rows.length) {
                    $('#tablePerformaCS').html(`<tr>
                        <td colspan="8" class="text-center text-secondary py-4">
                            Belum ada data Customer Service.
                        </td>
                    </tr>`);
                    return;
                }

                let html = '';
                rows.forEach(item => {
                    const name = escapeHtml(item.nama_cs || '-');
                    const initials = escapeHtml(
                        String(item.nama_cs || '-').slice(0, 2).toUpperCase()
                    );
                    const url = detailUrl.replace('__ID__', encodeURIComponent(item.cs_id))
                        + '?bulan=' + encodeURIComponent(dashboard.bulan);

                    html += `<tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="ads-avatar">${initials}</div>
                                <div>
                                    <div class="fw-semibold">${name}</div>
                                    <div class="ads-caption">${item.aktif ? 'Aktif' : 'Nonaktif'}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-end">
                            ${formatAngka(item.lead_cs)}
                            ${tersedia(item.lead_cs) && !item.cs_lengkap
                                ? '<div class="ads-caption">Parsial</div>' : ''}
                        </td>
                        <td class="text-end fw-semibold">${formatAngka(item.total_order)}</td>
                        <td class="text-end ${closingClass(item.closing_rate, item.target_closing)}">
                            ${formatPersen(item.closing_rate)}
                        </td>
                        <td class="text-end fw-semibold text-primary">${formatRupiah(item.omzet)}</td>
                        <td class="text-end">
                            ${formatRupiah(item.spend)}
                            ${tersedia(item.spend) && !item.spend_lengkap
                                ? '<div class="ads-caption">Parsial</div>' : ''}
                        </td>
                        <td class="text-end fw-semibold ${profitClass(item.profit)}">
                            ${formatRupiah(item.profit)}
                        </td>
                        <td class="text-center">
                            <a href="${escapeHtml(url)}" class="ads-detail-btn"
                                title="Detail Performa CS" aria-label="Detail Performa CS">
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </td>
                    </tr>`;
                });

                $('#tablePerformaCS').html(html);
            }

            // RENDER PRODUK TERLARIS
            function renderProduk() {
                const produk = dashboard.summary_produk || {};
                const terbaik = dashboard.produk_terbaik || {};
                const rows = dashboard.produk_terlaris || [];

                $('#totalProduk').text(formatAngka(produk.total_produk));
                $('#totalQty').text(formatAngka(produk.total_qty));

                // GRAFIK LIMA PRODUK TERLARIS
                const validRows = rows.filter(item =>
                    tersedia(item.total_penjualan) && Number(item.total_penjualan) > 0
                );

                if (!validRows.length) {
                    $('#grafikProdukTerlaris').html(
                        emptyState('Belum ada penjualan produk bernilai positif.', 'bi-box-seam')
                    );
                } else {
                    const max = Math.max(...validRows.map(item => Number(item.total_penjualan)));
                    let html = '';

                    validRows.forEach(item => {
                        const width = Number(item.total_penjualan) / max * 100;

                        html += `<div class="produk-item">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <div class="produk-name">${escapeHtml(item.nama_produk)}</div>
                                <div class="small fw-semibold">${formatRupiah(item.total_penjualan)}</div>
                            </div>
                            <div class="produk-track">
                                <div class="produk-bar" style="width:${width}%"></div>
                            </div>
                            <div class="ads-caption mt-1">
                                ${formatAngka(item.total_qty)} pcs ·
                                Kontribusi ${formatPersen(item.kontribusi)}
                            </div>
                        </div>`;
                    });

                    $('#grafikProdukTerlaris').html(html);
                }

                // PRODUK TERBAIK BERDASARKAN INDIKATOR
                const bestItems = [
                    {
                        label: 'Penjualan Tertinggi',
                        data: terbaik.penjualan,
                        key: 'total_penjualan',
                        formatter: formatRupiah,
                        icon: 'bi-wallet2'
                    },
                    {
                        label: 'Qty Tertinggi',
                        data: terbaik.qty,
                        key: 'total_qty',
                        formatter: value => formatAngka(value) + ' pcs',
                        icon: 'bi-box-seam'
                    },
                    {
                        label: 'Laba Kotor Tertinggi',
                        data: terbaik.laba_kotor,
                        key: 'laba_kotor',
                        formatter: formatRupiah,
                        icon: 'bi-graph-up-arrow'
                    }
                ];

                let bestHtml = '';
                bestItems.forEach(item => {
                    bestHtml += `<div class="produk-best-row">
                        <div class="ads-icon icon-blue">
                            <i class="bi ${item.icon}"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="ads-caption">${item.label}</div>
                            <div class="produk-name">
                                ${escapeHtml(item.data?.nama_produk || 'Belum tersedia')}
                            </div>
                            <div class="small fw-semibold mt-1">
                                ${item.data ? item.formatter(item.data[item.key]) : '—'}
                            </div>
                        </div>
                    </div>`;
                });

                $('#produkTerbaik').html(bestHtml);
            }

            // EVENT FILTER DAN REFRESH
            $('#filterBulan').on('change', loadDashboard);
            $('#btnRefreshDashboard').on('click', loadDashboard);
            $('#filterGrafikProfit').on('change', renderFinanceChart);

            // LOAD DATA PERTAMA KALI
            loadDashboard();
        });
    </script>
@endpush
