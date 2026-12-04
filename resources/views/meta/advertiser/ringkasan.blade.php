@extends('meta.layout.index')

@section('content')
    {{-- HALAMAN RINGKASAN KEUANGAN META --}}
    <section class="page active" id="advertiser-ringkasan">

        {{-- HEADER HALAMAN DAN FILTER --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Ringkasan META</h4>
                <div class="small text-secondary">Laporan keuangan dan performa bulanan META</div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <input type="month" class="form-control form-control-sm w-auto"
                    id="filterBulan"
                    vvalue="{{ request('bulan', now('Asia/Jakarta')->format('Y-m')) }}"
                    max="{{ now('Asia/Jakarta')->format('Y-m') }}">
                <button type="button" class="btn btn-light btn-sm border"
                    id="btnRefreshRingkasan" title="Refresh data" aria-label="Refresh data">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
        </div>

        {{-- LOADING DAN ERROR --}}
        <div class="ringkasan-card text-center py-5 d-none" id="ringkasanLoading">
            <div class="spinner-border spinner-border-sm text-primary"></div>
            <div class="ringkasan-caption mt-2">Memuat ringkasan META...</div>
        </div>
        <div class="alert alert-danger small d-none" id="ringkasanError" role="alert"></div>

        {{-- KONTEN UTAMA --}}
        <div id="ringkasanContent" class="d-none">

            {{-- INFORMASI KELENGKAPAN DATA --}}
            <div class="ringkasan-notice mb-3 d-none" id="ringkasanNotice">
                <i class="bi bi-info-circle"></i>
                <div id="ringkasanNoticeText"></div>
            </div>

            {{-- KPI UTAMA OMZET DAN PROFIT --}}
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="ringkasan-card main-card h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="ringkasan-label">Total Omzet</div>
                            <div class="ringkasan-icon icon-blue">
                                <i class="bi bi-wallet2"></i>
                            </div>
                        </div>
                        <div class="main-value text-primary" id="totalOmzet">—</div>
                        <div class="ringkasan-caption" id="omzetCaption">—</div>
                        <div class="comparison-caption mt-2" id="omzetComparison"></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="ringkasan-card main-card h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="ringkasan-label">Estimasi Profit</div>
                            <div class="ringkasan-icon icon-green">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>
                        </div>
                        <div class="main-value" id="totalProfit">—</div>
                        <div class="ringkasan-caption" id="profitCaption">—</div>
                        <div class="comparison-caption mt-2" id="profitComparison"></div>
                    </div>
                </div>
            </div>

            {{-- KPI KEUANGAN --}}
            <div class="row g-3 mb-3">
                @foreach ([
                    ['label' => 'Total HPP', 'id' => 'totalHpp', 'caption' => 'rasioHpp'],
                    ['label' => 'Biaya Admin', 'id' => 'totalAdmin', 'caption' => 'rasioAdmin'],
                    ['label' => 'Total Spend', 'id' => 'totalSpend', 'caption' => 'rasioSpend'],
                    ['label' => 'Profit Margin', 'id' => 'profitMargin', 'caption' => 'marginCaption'],
                ] as $item)
                    <div class="col-6 col-lg-3">
                        <div class="ringkasan-card h-100">
                            <div class="ringkasan-label">{{ $item['label'] }}</div>
                            <div class="kpi-value" id="{{ $item['id'] }}">—</div>
                            <div class="ringkasan-caption" id="{{ $item['caption'] }}">—</div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- GRAFIK TREN KEUANGAN HARIAN --}}
            <div class="ringkasan-card mb-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h6 class="ringkasan-title">Tren Keuangan Harian</h6>
                        <div class="ringkasan-caption">Perkembangan omzet, profit, dan biaya iklan</div>
                    </div>
                    <select class="form-select form-select-sm w-auto" id="filterGrafikProfit">
                        <option value="profit_sebelum_iklan">Profit Sebelum Iklan</option>
                        <option value="profit">Profit Setelah Iklan</option>
                    </select>
                </div>
                <div class="ringkasan-chart" id="grafikKeuangan"></div>
                <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
                    <div class="chart-legend">
                        <span style="background:#2563eb"></span> Omzet
                    </div>
                    <div class="chart-legend">
                        <span style="background:#059669"></span>
                        <div id="legendProfit">Profit Sebelum Iklan</div>
                    </div>
                    <div class="chart-legend">
                        <span style="background:#f59e0b"></span> Spend
                    </div>
                </div>
                <div class="ringkasan-caption mt-2" id="grafikCaption"></div>
            </div>

            {{-- KOMPOSISI BIAYA DAN PEMBAYARAN --}}
            <div class="row g-3 mb-3">
                <div class="col-lg-6">
                    <div class="ringkasan-card h-100">
                        <h6 class="ringkasan-title">Komposisi Biaya Tercatat</h6>
                        <div class="ringkasan-caption mb-3">Distribusi HPP, admin, dan biaya iklan</div>
                        <div id="grafikKomposisiBiaya"></div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="ringkasan-card h-100">
                        <h6 class="ringkasan-title">Komposisi Pembayaran</h6>
                        <div class="ringkasan-caption mb-3">Distribusi COD, Non-COD, dan DP</div>
                        <div id="grafikKomposisiPembayaran"></div>
                    </div>
                </div>
            </div>

            {{-- RINCIAN KEUANGAN DAN EFISIENSI --}}
            <div class="row g-3 mb-3">
                <div class="col-lg-6">
                    <div class="ringkasan-card h-100">
                        <h6 class="ringkasan-title mb-3">Rincian Keuangan</h6>
                        @foreach ([
                            'Total Omzet' => 'rincianOmzet',
                            'Harga Pokok Penjualan' => 'rincianHpp',
                            'Biaya Admin' => 'rincianAdmin',
                            'Biaya Iklan' => 'rincianSpend',
                            'Total Biaya Tercatat' => 'rincianBiayaTercatat',
                            'Total HPP, Admin & Iklan' => 'rincianTotalBiaya',
                        ] as $label => $id)
                            <div class="finance-row">
                                <span>{{ $label }}</span>
                                <strong id="{{ $id }}">—</strong>
                            </div>
                        @endforeach
                        <div class="finance-result mt-3">
                            <div class="ringkasan-caption">Profit sebelum iklan dan ongkir</div>
                            <div class="fw-bold fs-5" id="rincianProfitAwal">—</div>
                        </div>
                        <div class="finance-result mt-2">
                            <div class="ringkasan-caption">Estimasi Profit Setelah Iklan</div>
                            <div class="fw-bold fs-5" id="rincianProfit">—</div>
                        </div>
                        <div class="ringkasan-caption mt-3">
                            Profit belum memperhitungkan ongkir dan POR.
                            Topup dana iklan tidak dihitung kembali sebagai biaya.
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="ringkasan-card h-100">
                        <h6 class="ringkasan-title mb-3">Efisiensi Iklan & Penjualan</h6>
                        @foreach ([
                            'Total Lead CS' => 'efisiensiLeadCS',
                            'Total Lead Ads' => 'efisiensiLeadAds',
                            'Total Order' => 'efisiensiOrder',
                            'Closing Rate' => 'efisiensiClosing',
                            'CPL CS' => 'efisiensiCPLCS',
                            'CPL Ads' => 'efisiensiCPLAds',
                            'CPO' => 'efisiensiCPO',
                            'ROAS' => 'efisiensiROAS',
                            'Rata-rata Nilai Order' => 'efisiensiAOV',
                        ] as $label => $id)
                            <div class="finance-row">
                                <span>{{ $label }}</span>
                                <strong id="{{ $id }}">—</strong>
                            </div>
                        @endforeach
                        <div class="ringkasan-caption mt-3">
                            ROAS dihitung dari keseluruhan omzet META terhadap spend,
                            bukan atribusi langsung per campaign.
                        </div>
                    </div>
                </div>
            </div>

            {{-- KONTRIBUSI CUSTOMER SERVICE --}}
            <div class="ringkasan-card mb-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h6 class="ringkasan-title">Kontribusi Performa CS</h6>
                        <div class="ringkasan-caption">Perbandingan kontribusi masing-masing CS</div>
                    </div>
                    <select class="form-select form-select-sm w-auto" id="filterKontribusi">
                        <option value="omzet">Omzet</option>
                        <option value="profit">Estimasi Profit</option>
                        <option value="profit_sebelum_iklan">Profit Sebelum Iklan</option>
                        <option value="spend">Spend</option>
                        <option value="total_order">Total Order</option>
                        <option value="closing_rate">Closing Rate</option>
                        <option value="roas">ROAS</option>
                    </select>
                </div>
                <div id="grafikKontribusiCS"></div>
            </div>

            {{-- PERFORMA HARIAN TERBAIK --}}
            <div class="row g-3 mb-3">
                @foreach ([
                    ['label' => 'Omzet Tertinggi', 'id' => 'terbaikOmzet', 'date' => 'tanggalTerbaikOmzet', 'icon' => 'bi-wallet2'],
                    ['label' => 'Profit Tertinggi', 'id' => 'terbaikProfit', 'date' => 'tanggalTerbaikProfit', 'icon' => 'bi-graph-up-arrow'],
                    ['label' => 'Closing Tertinggi', 'id' => 'terbaikClosing', 'date' => 'tanggalTerbaikClosing', 'icon' => 'bi-trophy'],
                ] as $item)
                    <div class="col-md-4">
                        <div class="ringkasan-card h-100">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi {{ $item['icon'] }} text-primary"></i>
                                <span class="ringkasan-label">{{ $item['label'] }}</span>
                            </div>
                            <div class="kpi-value" id="{{ $item['id'] }}">—</div>
                            <div class="ringkasan-caption" id="{{ $item['date'] }}">—</div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- PERBANDINGAN BULANAN --}}
            <div class="ringkasan-card mb-3">
                <h6 class="ringkasan-title">Perbandingan Bulanan</h6>
                <div class="ringkasan-caption mb-3" id="comparisonPeriode">—</div>
                <div class="ringkasan-notice mb-3 d-none" id="comparisonNotice">
                    <i class="bi bi-info-circle"></i>
                    <div id="comparisonNoticeText"></div>
                </div>
                <div class="table-responsive">
                    <table class="table ringkasan-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Indikator</th>
                                <th class="text-end" id="labelBulanSebelumnya">Bulan Sebelumnya</th>
                                <th class="text-end" id="labelBulanSekarang">Bulan Terpilih</th>
                                <th class="text-end">Selisih</th>
                                <th class="text-end">Perubahan</th>
                            </tr>
                        </thead>
                        <tbody id="tableComparison"></tbody>
                    </table>
                </div>
            </div>

            {{-- RIWAYAT PERFORMA HARIAN --}}
            <div class="ringkasan-card">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h6 class="ringkasan-title">Riwayat Performa Harian</h6>
                        <div class="ringkasan-caption" id="jumlahRiwayat">—</div>
                    </div>
                    <select class="form-select form-select-sm w-auto" id="filterRiwayat">
                        <option value="all">Semua Tanggal</option>
                        <option value="order">Memiliki Pesanan</option>
                        <option value="spend">Memiliki Spend</option>
                        <option value="lengkap">Lead & Spend Lengkap</option>
                        <option value="belum_lengkap">Lead & Spend Belum Lengkap</option>
                    </select>
                </div>
                <div class="table-responsive">
                    <table class="table ringkasan-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th class="text-end">Lead CS</th>
                                <th class="text-end">Order</th>
                                <th class="text-end">Omzet</th>
                                <th class="text-end">HPP</th>
                                <th class="text-end">Admin</th>
                                <th class="text-end">Spend</th>
                                <th class="text-end">Profit Awal</th>
                                <th class="text-end">Profit</th>
                                <th class="text-end">Closing</th>
                                <th class="text-end">ROAS</th>
                            </tr>
                        </thead>
                        <tbody id="tableRiwayat"></tbody>
                    </table>
                </div>
                <div class="ringkasan-caption mt-3">
                    Tanda (—) berarti data belum tersedia atau indikator belum dapat dihitung.
                    Profit awal merupakan profit sebelum iklan, ongkir, dan POR.
                </div>
            </div>
        </div>
    </section>
@endsection

@push('styles')
    <style>
        /* KONFIGURASI HALAMAN */
        #advertiser-ringkasan {
            --ringkasan-blue: #2563eb;
            --ringkasan-green: #059669;
            --ringkasan-muted: #64748b;
            --ringkasan-border: #e9edf3;
            color: #172033;
        }

        /* CARD DAN TYPOGRAPHY */
        #advertiser-ringkasan .ringkasan-card {
            background: #fff;
            border: 1px solid var(--ringkasan-border);
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .035);
        }
        #advertiser-ringkasan .main-card { padding: 22px; }
        #advertiser-ringkasan .ringkasan-title {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        #advertiser-ringkasan .ringkasan-label {
            font-size: 12px;
            font-weight: 500;
            color: var(--ringkasan-muted);
        }
        #advertiser-ringkasan .ringkasan-caption {
            font-size: 11px;
            color: var(--ringkasan-muted);
        }
        #advertiser-ringkasan .main-value {
            font-size: clamp(24px, 3vw, 32px);
            font-weight: 750;
            letter-spacing: -1px;
            margin: 12px 0 7px;
            overflow-wrap: anywhere;
        }
        #advertiser-ringkasan .kpi-value {
            font-size: clamp(17px, 2vw, 23px);
            font-weight: 700;
            margin: 8px 0 5px;
            overflow-wrap: anywhere;
        }

        /* ICON KPI */
        #advertiser-ringkasan .ringkasan-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        #advertiser-ringkasan .icon-blue {
            color: #2563eb;
            background: #eff6ff;
        }
        #advertiser-ringkasan .icon-green {
            color: #059669;
            background: #ecfdf5;
        }

        /* INFORMASI DAN PERBANDINGAN */
        #advertiser-ringkasan .ringkasan-notice {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 15px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            color: #64748b;
            font-size: 12px;
        }
        #advertiser-ringkasan .comparison-caption {
            font-size: 11px;
            font-weight: 500;
        }

        /* GRAFIK GARIS */
        #advertiser-ringkasan .ringkasan-chart {
            min-height: 200px;
            width: 100%;
            overflow-x: auto;
        }
        #advertiser-ringkasan .ringkasan-chart svg {
            width: 100%;
            min-width: 560px;
            height: auto;
            display: block;
        }
        #advertiser-ringkasan .chart-legend {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            color: #64748b;
        }
        #advertiser-ringkasan .chart-legend > span {
            width: 18px;
            height: 3px;
            border-radius: 3px;
        }
        #advertiser-ringkasan .chart-empty {
            min-height: 170px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 8px;
            color: #94a3b8;
            text-align: center;
            font-size: 12px;
        }
        #advertiser-ringkasan .chart-empty i { font-size: 27px; }

        /* GRAFIK DONUT */
        #advertiser-ringkasan .donut-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 18px;
        }
        #advertiser-ringkasan .donut-wrapper svg {
            width: 185px;
            max-width: 100%;
        }
        #advertiser-ringkasan .donut-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12px;
        }
        #advertiser-ringkasan .legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 3px;
            flex-shrink: 0;
        }

        /* RINCIAN KEUANGAN */
        #advertiser-ringkasan .finance-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 11px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12px;
        }
        #advertiser-ringkasan .finance-row span { color: #64748b; }
        #advertiser-ringkasan .finance-row strong {
            font-weight: 600;
            text-align: right;
        }
        #advertiser-ringkasan .finance-result {
            background: #f8fafc;
            border-radius: 8px;
            padding: 14px;
        }

        /* GRAFIK KONTRIBUSI CS */
        #advertiser-ringkasan .chart-item { margin-bottom: 18px; }
        #advertiser-ringkasan .chart-item:last-child { margin-bottom: 0; }
        #advertiser-ringkasan .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 7px;
        }
        #advertiser-ringkasan .chart-track {
            position: relative;
            height: 24px;
            background: #f1f5f9;
            border-radius: 5px;
            overflow: hidden;
        }
        #advertiser-ringkasan .chart-bar {
            position: absolute;
            height: 100%;
            border-radius: 4px;
            transition: width .25s ease;
        }
        #advertiser-ringkasan .chart-zero {
            position: absolute;
            width: 1px;
            top: 0;
            bottom: 0;
            background: #64748b;
            z-index: 2;
        }

        /* TABEL */
        #advertiser-ringkasan .ringkasan-table {
            font-size: 12px;
            white-space: nowrap;
        }
        #advertiser-ringkasan .ringkasan-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            padding: 13px 10px;
            border-bottom: 1px solid #e9edf3;
        }
        #advertiser-ringkasan .ringkasan-table tbody td {
            padding: 12px 10px;
            border-color: #f1f5f9;
        }
        #advertiser-ringkasan .ringkasan-table tbody tr:hover {
            background: #fafcff;
        }
    </style>
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {

            // KONFIGURASI ENDPOINT DAN STATE
            const dataUrl = @json(route('advertiser.ringkasan.data'));
            const comparisonUrl = @json(route('advertiser.ringkasan.comparison'));

            let summary = {};
            let daily = [];
            let kontribusiCS = [];
            let komposisiBiaya = [];
            let komposisiPembayaran = [];
            let terbaik = {};
            let comparison = {};
            let activeRequests = [];
            let requestId = 0;

            // VALIDASI DAN FORMAT ANGKA
            function tersedia(value) {
                return value !== null && value !== undefined
                    && value !== '' && Number.isFinite(Number(value));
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
                return (number < 0 ? '-Rp' : 'Rp') +
                    Math.abs(number).toLocaleString('id-ID', {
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
                return formatAngka(value) + 'x';
            }

            function formatCompact(value) {
                if (!tersedia(value)) return '—';
                const number = Number(value);
                const abs = Math.abs(number);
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

            // WARNA PROFIT
            function profitClass(value) {
                if (!tersedia(value)) return 'text-secondary';
                return Number(value) < 0 ? 'text-danger' : 'text-success';
            }

            function setProfit(selector, value, formatter = formatRupiah) {
                $(selector).removeClass('text-success text-danger text-secondary')
                    .addClass(profitClass(value)).text(formatter(value));
            }

            // TAMPILAN GRAFIK KOSONG
            function chartEmpty(message) {
                return `<div class="chart-empty">
                    <i class="bi bi-bar-chart"></i>
                    <span>${escapeHtml(message)}</span>
                </div>`;
            }

            // REQUEST JSON
            function requestData(url, bulan) {
                return $.ajax({
                    url: url, type: 'GET', dataType: 'json',
                    headers: { 'Accept': 'application/json' },
                    data: { bulan: bulan }
                });
            }

            // LOAD RINGKASAN DAN PERBANDINGAN
            function loadRingkasan() {
                const bulan = $('#filterBulan').val();
                if (!bulan) return;
                const currentRequest = ++requestId;

                // BATALKAN REQUEST LAMA
                activeRequests.forEach(request => request.abort());
                activeRequests = [];

                $('#ringkasanError, #ringkasanContent').addClass('d-none');
                $('#ringkasanLoading').removeClass('d-none');
                $('#btnRefreshRingkasan').prop('disabled', true);

                const reqSummary = requestData(dataUrl, bulan);
                const reqComparison = requestData(comparisonUrl, bulan);
                activeRequests = [reqSummary, reqComparison];

                $.when(reqSummary, reqComparison)
                    .done(function(summaryResult, comparisonResult) {
                        if (currentRequest !== requestId) return;
                        const response = summaryResult[0];
                        const comp = comparisonResult[0];

                        if (!response.success || !response.summary
                            || !Array.isArray(response.daily)) {
                            $('#ringkasanError').text('Response ringkasan tidak valid.')
                                .removeClass('d-none');
                            return;
                        }

                        summary = response.summary;
                        daily = [...response.daily].sort((a, b) =>
                            a.tanggal.localeCompare(b.tanggal));
                        kontribusiCS = response.kontribusi_cs || [];
                        komposisiBiaya = response.komposisi_biaya || [];
                        komposisiPembayaran = response.komposisi_pembayaran || [];
                        terbaik = response.terbaik || {};
                        comparison = comp.success ? comp : {};

                        // RENDER SELURUH KONTEN
                        renderSummary();
                        renderFinance();
                        renderFinanceChart();
                        renderComposition();
                        renderKontribusiCS();
                        renderTerbaik();
                        renderComparison();
                        renderRiwayat();

                        $('#ringkasanContent').removeClass('d-none');
                    })
                    .fail(function(xhr, status) {
                        if (currentRequest !== requestId || status === 'abort') return;
                        $('#ringkasanError').text(
                            xhr.responseJSON?.message || 'Gagal memuat ringkasan META.'
                        ).removeClass('d-none');
                    })
                    .always(function() {
                        if (currentRequest !== requestId) return;
                        $('#ringkasanLoading').addClass('d-none');
                        $('#btnRefreshRingkasan').prop('disabled', false);
                    });
            }

            // FORMAT INDIKATOR
            function formatIndikator(key, value) {
                if (!tersedia(value)) return '—';

                const percentKeys = ['closing_rate', 'profit_margin'];
                const numberKeys = ['total_order', 'total_lead_cs', 'total_lead_ads'];

                if (percentKeys.includes(key)) return formatPersen(value);
                if (numberKeys.includes(key)) return formatAngka(value);
                if (key === 'roas') return formatRoas(value);
                return formatRupiah(value);
            }

            // FORMAT SELISIH
            function formatSelisih(key, value) {
                if (!tersedia(value)) return '—';
                const number = Number(value);
                const sign = number > 0 ? '+' : '';

                if (['closing_rate', 'profit_margin'].includes(key)) {
                    return sign + formatAngka(number) + ' pp';
                }
                return sign + formatIndikator(key, number);
            }

            // INFORMASI PERBANDINGAN KPI
            function renderKpiComparison(selector, key) {
                const item = comparison.data?.[key];
                const container = $(selector);
                container.removeClass('text-success text-danger text-secondary');

                if (!item || !tersedia(item.selisih)) {
                    container.addClass('text-secondary').text('Data pembanding belum tersedia');
                    return;
                }

                const value = Number(item.selisih);
                const percent = tersedia(item.persentase)
                    ? (Number(item.persentase) > 0 ? '+' : '') + formatPersen(item.persentase)
                    : 'Persentase tidak tersedia';

                // BULAN BERJALAN TIDAK DINILAI SEBAGAI HASIL FINAL
                let color = 'text-secondary';
                if (!comparison.bulan_berjalan) {
                    if (value > 0) color = 'text-success';
                    if (value < 0) color = 'text-danger';
                }

                container.addClass(color).text(
                    percent + ' (' + formatSelisih(key, value) + ') vs '
                    + formatBulan(comparison.bulan_sebelumnya)
                    + (comparison.bulan_berjalan ? ' — sementara' : '')
                );
            }

            // RENDER KPI UTAMA
            function renderSummary() {
                const s = summary;

                $('#totalOmzet').text(formatRupiah(s.total_omzet));
                $('#omzetCaption').text(
                    formatAngka(s.total_order) + ' pesanan · ' + formatAngka(s.total_cs) + ' CS'
                );

                setProfit('#totalProfit', s.total_profit);
                $('#profitCaption').text(
                    'Sebelum iklan dan ongkir: ' + formatRupiah(s.total_profit_sebelum_iklan)
                );

                $('#totalHpp').text(formatRupiah(s.total_hpp));
                $('#totalAdmin').text(formatRupiah(s.total_admin));
                $('#totalSpend').text(formatRupiah(s.total_spend));
                setProfit('#profitMargin', s.profit_margin, formatPersen);

                $('#rasioHpp').text(formatPersen(s.rasio_hpp) + ' dari omzet');
                $('#rasioAdmin').text(formatPersen(s.rasio_admin) + ' dari omzet');
                $('#rasioSpend').text(s.spend_lengkap
                    ? formatPersen(s.rasio_spend) + ' dari omzet'
                    : 'Data spend belum lengkap');
                $('#marginCaption').text('Estimasi profit / omzet');

                renderKpiComparison('#omzetComparison', 'total_omzet');
                renderKpiComparison('#profitComparison', 'total_profit');

                // INFORMASI KELENGKAPAN DATA
                const notices = [];
                if (!s.omzet_lengkap) notices.push('Data omzet belum lengkap');
                if (!s.lead_cs_lengkap) notices.push('Data Lead CS belum lengkap');
                if (!s.lead_ads_lengkap) notices.push('Data Lead Ads belum lengkap');
                if (!s.spend_lengkap) notices.push('Data Spend belum lengkap');
                if (!s.profit_lengkap) notices.push('Estimasi profit belum dapat dihitung');

                const missingDays = daily.filter(item => Number(item.total_cs) === 0).length;
                if (missingDays > 0) {
                    notices.push(missingDays + ' hari belum memiliki baris lead');
                }
                if (Number(s.spend_belum_input) > 0) {
                    notices.push(s.spend_belum_input + ' data harian spend belum diinput');
                }

                // VALIDASI TOTAL HARIAN DENGAN RINGKASAN BULANAN
                const omzetHarianLengkap = daily.every(item => tersedia(item.omzet));
                if (omzetHarianLengkap && tersedia(s.total_omzet)) {
                    const totalHarian = daily.reduce((sum, item) => sum + Number(item.omzet), 0);
                    if (Math.abs(totalHarian - Number(s.total_omzet)) > .01) {
                        notices.push('Terdapat selisih antara omzet harian dan ringkasan bulanan');
                    }
                }

                $('#ringkasanNoticeText').text(notices.join('. ') + (notices.length ? '.' : ''));
                $('#ringkasanNotice').toggleClass('d-none', notices.length === 0);
            }

            // RENDER RINCIAN KEUANGAN
            function renderFinance() {
                const s = summary;
                const values = {
                    rincianOmzet: s.total_omzet,
                    rincianHpp: s.total_hpp,
                    rincianAdmin: s.total_admin,
                    rincianSpend: s.total_spend,
                    rincianBiayaTercatat: s.total_biaya_tercatat,
                    rincianTotalBiaya: s.total_biaya,
                    efisiensiCPLCS: s.cpl_cs,
                    efisiensiCPLAds: s.cpl_ads,
                    efisiensiCPO: s.cpo,
                    efisiensiAOV: s.rata_rata_order
                };

                Object.entries(values).forEach(([id, value]) => {
                    $('#' + id).text(formatRupiah(value));
                });

                setProfit('#rincianProfitAwal', s.total_profit_sebelum_iklan);
                setProfit('#rincianProfit', s.total_profit);

                // PENANDA DATA PARSIAL
                $('#efisiensiLeadCS').text(formatAngka(s.total_lead_cs)
                    + (tersedia(s.total_lead_cs) && !s.lead_cs_lengkap ? ' (parsial)' : ''));
                $('#efisiensiLeadAds').text(formatAngka(s.total_lead_ads)
                    + (tersedia(s.total_lead_ads) && !s.lead_ads_lengkap ? ' (parsial)' : ''));

                if (tersedia(s.total_spend) && !s.spend_lengkap) {
                    $('#totalSpend, #rincianSpend').text(formatRupiah(s.total_spend) + '*');
                }

                $('#efisiensiOrder').text(formatAngka(s.total_order));
                $('#efisiensiClosing').text(formatPersen(s.closing_rate));
                $('#efisiensiROAS').text(formatRoas(s.roas));
            }

            // RENDER GRAFIK GARIS KEUANGAN
            function renderFinanceChart() {
                if (!daily.length) {
                    $('#grafikKeuangan').html(chartEmpty('Belum ada data harian.'));
                    $('#grafikCaption').text('');
                    return;
                }

                const profitKey = $('#filterGrafikProfit').val();
                const profitLabel = profitKey === 'profit'
                    ? 'Estimasi Profit Setelah Iklan' : 'Profit Sebelum Iklan';

                $('#legendProfit').text(profitLabel);

                const series = [
                    { key: 'omzet', label: 'Omzet', color: '#2563eb' },
                    { key: profitKey, label: profitLabel, color: '#059669' },
                    { key: 'spend', label: 'Spend', color: '#f59e0b' }
                ];

                // SPEND PARSIAL TIDAK DIGAMBAR SEBAGAI SPEND FINAL
                function getValue(row, key) {
                    if (key === 'spend' && !row.spend_lengkap) return null;
                    return row[key];
                }

                const values = series.flatMap(item => daily
                    .map(row => getValue(row, item.key))
                    .filter(tersedia).map(Number));

                if (!values.length) {
                    $('#grafikKeuangan').html(chartEmpty('Data keuangan belum tersedia.'));
                    $('#grafikCaption').text('');
                    return;
                }

                const width = 1000, height = 290;
                const padding = { left: 70, right: 25, top: 20, bottom: 40 };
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

                // GARIS GRID DAN SUMBU Y
                for (let i = 0; i <= 4; i++) {
                    const value = min + range * i / 4;
                    const y = getY(value);
                    svg += `
                        <line x1="${padding.left}" x2="${width - padding.right}"
                            y1="${y}" y2="${y}" stroke="#e2e8f0" stroke-dasharray="4 4"/>
                        <text x="${padding.left - 10}" y="${y + 4}"
                            text-anchor="end" font-size="11" fill="#64748b">
                            ${formatCompact(value)}
                        </text>`;
                }

                // GARIS NOL UNTUK PROFIT NEGATIF
                if (min < 0) {
                    svg += `<line x1="${padding.left}" x2="${width - padding.right}"
                        y1="${getY(0)}" y2="${getY(0)}" stroke="#94a3b8"/>`;
                }

                // LABEL TANGGAL
                daily.forEach((row, index) => {
                    const interval = Math.max(1, Math.ceil(daily.length / 8));
                    if (index % interval === 0 || index === daily.length - 1) {
                        svg += `<text x="${getX(index)}" y="${height - 13}"
                            font-size="11" text-anchor="middle" fill="#64748b">
                            ${escapeHtml(row.label_tanggal)}
                        </text>`;
                    }
                });

                // GARIS DAN TITIK DATA
                series.forEach(item => {
                    let path = '', connected = false;

                    daily.forEach((row, index) => {
                        const value = getValue(row, item.key);

                        // NULL TIDAK DIANGGAP NOL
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
                                - ${item.label}: ${formatRupiah(value)}</title>
                        </circle>`;
                    });
                });

                svg += '</svg>';
                $('#grafikKeuangan').html(svg);

                const notices = ['Profit belum mencakup ongkir dan POR.'];
                if (!daily.some(item => tersedia(getValue(item, 'spend')))) {
                    notices.push('Spend belum tersedia.');
                }
                if (!daily.some(item => tersedia(item[profitKey]))) {
                    notices.push('Indikator profit terpilih belum tersedia.');
                }
                $('#grafikCaption').text(notices.join(' '));
            }

            // RENDER GRAFIK DONUT
            function renderDonut(selector, rows, total, colors, centerLabel) {
                const container = $(selector);
                const totalValid = tersedia(total) && Number(total) > 0;
                const hasNegative = rows.some(item =>
                    tersedia(item.nominal) && Number(item.nominal) < 0);

                let circles = '', legends = '', offset = 0;
                const recordedTotal = rows.reduce((sum, item) =>
                    sum + (tersedia(item.nominal) ? Number(item.nominal) : 0), 0);

                const chartValid = totalValid && !hasNegative
                    && Math.abs(recordedTotal - Number(total)) < .02;

                rows.forEach((item, index) => {
                    const color = colors[index % colors.length];
                    if (chartValid && tersedia(item.nominal) && Number(item.nominal) > 0) {
                        const percent = Number(item.nominal) / Number(total) * 100;
                        circles += `<circle cx="80" cy="80" r="57" fill="none"
                            stroke="${color}" stroke-width="23" pathLength="100"
                            stroke-dasharray="${percent} ${Math.max(0, 100 - percent)}"
                            stroke-dashoffset="${-offset}" transform="rotate(-90 80 80)">
                            <title>${escapeHtml(item.label)}: ${formatPersen(percent)}</title>
                        </circle>`;
                        offset += percent;
                    }

                    const incomplete = item.lengkap === false;
                    legends += `<div class="donut-row">
                        <div class="d-flex align-items-center gap-2">
                            <span class="legend-dot" style="background:${color}"></span>
                            <div>
                                <div>${escapeHtml(item.label)}</div>
                                <div class="ringkasan-caption">
                                    ${formatPersen(item.persentase)}
                                    ${incomplete ? ' · Belum lengkap' : ''}
                                </div>
                            </div>
                        </div>
                        <strong>${formatRupiah(item.nominal)}</strong>
                    </div>`;
                });

                const donut = chartValid ? `
                    <div class="donut-wrapper">
                        <svg viewBox="0 0 160 160" role="img"
                            aria-label="${escapeHtml(centerLabel)}">
                            <circle cx="80" cy="80" r="57" fill="none"
                                stroke="#f1f5f9" stroke-width="23"/>
                            ${circles}
                            <text x="80" y="77" text-anchor="middle" font-size="20"
                                font-weight="700" fill="#172033">
                                ${formatCompact(total)}
                            </text>
                            <text x="80" y="94" text-anchor="middle" font-size="10"
                                fill="#64748b">${escapeHtml(centerLabel)}</text>
                        </svg>
                    </div>` : chartEmpty('Komposisi belum dapat ditampilkan.');

                container.html(donut + legends);
            }

            // RENDER KOMPOSISI BIAYA DAN PEMBAYARAN
            function renderComposition() {
                renderDonut(
                    '#grafikKomposisiBiaya', komposisiBiaya,
                    summary.total_biaya_tercatat,
                    ['#2563eb', '#f59e0b', '#0d9488'],
                    'Biaya tercatat'
                );

                renderDonut(
                    '#grafikKomposisiPembayaran', komposisiPembayaran,
                    summary.total_omzet,
                    ['#2563eb', '#0d9488', '#8b5cf6'],
                    'Total omzet'
                );
            }

            // RENDER KONTRIBUSI CUSTOMER SERVICE
            function renderKontribusiCS() {
                const key = $('#filterKontribusi').val();

                function getValue(item) {
                    if (key === 'spend' && !item.spend_lengkap) return null;
                    return item[key];
                }

                const rows = [...kontribusiCS].sort((a, b) => {
                    if (!tersedia(getValue(a))) return tersedia(getValue(b)) ? 1 : 0;
                    if (!tersedia(getValue(b))) return -1;
                    return Number(getValue(b)) - Number(getValue(a));
                });

                const values = rows.map(getValue).filter(tersedia).map(Number);

                if (!values.length) {
                    $('#grafikKontribusiCS').html(chartEmpty('Data indikator belum tersedia.'));
                    return;
                }

                // SKALA MENDUKUNG PROFIT NEGATIF
                const min = Math.min(0, ...values);
                const max = Math.max(0, ...values);
                const range = (max - min) || 1;
                const zero = (0 - min) / range * 100;

                let html = '';
                rows.forEach(item => {
                    const value = getValue(item);
                    const number = tersedia(value) ? Number(value) : 0;
                    const width = Math.abs(number) / range * 100;
                    const left = number < 0 ? zero - width : zero;
                    const isProfit = ['profit', 'profit_sebelum_iklan'].includes(key);
                    const color = number < 0 ? '#dc2626'
                        : isProfit ? '#059669' : '#2563eb';

                    html += `<div class="chart-item">
                        <div class="chart-header">
                            <span>${escapeHtml(item.nama_cs)}</span>
                            <span>${formatIndikator(key, value)}</span>
                        </div>
                        <div class="chart-track">
                            ${min < 0 ? `<span class="chart-zero" style="left:${zero}%"></span>` : ''}
                            ${tersedia(value) ? `<div class="chart-bar"
                                style="left:${left}%;width:${width}%;background:${color}">
                            </div>` : ''}
                        </div>
                        ${key === 'omzet' ? `<div class="ringkasan-caption mt-1">
                            ${formatPersen(item.kontribusi_omzet)} dari total omzet
                        </div>` : ''}
                    </div>`;
                });

                $('#grafikKontribusiCS').html(html);
            }

            // RENDER PERFORMA HARIAN TERBAIK
            function renderTerbaik() {
                const fields = [
                    { key: 'omzet', id: '#terbaikOmzet', date: '#tanggalTerbaikOmzet' },
                    { key: 'profit', id: '#terbaikProfit', date: '#tanggalTerbaikProfit' },
                    { key: 'closing_rate', id: '#terbaikClosing', date: '#tanggalTerbaikClosing' }
                ];

                fields.forEach(item => {
                    const data = terbaik[item.key];
                    $(item.id).text(data ? formatIndikator(item.key, data[item.key]) : '—');
                    $(item.date).text(data ? formatTanggal(data.tanggal) : 'Belum tersedia');
                });
            }

            // RENDER PERBANDINGAN BULANAN
            function renderComparison() {
                const fields = {
                    total_omzet: 'Total Omzet',
                    total_profit: 'Estimasi Profit',
                    total_profit_sebelum_iklan: 'Profit Sebelum Iklan',
                    total_hpp: 'Total HPP',
                    total_admin: 'Biaya Admin',
                    total_spend: 'Biaya Iklan',
                    total_order: 'Total Order',
                    total_lead_cs: 'Lead CS',
                    total_lead_ads: 'Lead Ads',
                    closing_rate: 'Closing Rate',
                    profit_margin: 'Profit Margin',
                    cpl_cs: 'CPL CS',
                    cpl_ads: 'CPL Ads',
                    cpo: 'CPO',
                    roas: 'ROAS'
                };

                $('#labelBulanSebelumnya').text(formatBulan(comparison.bulan_sebelumnya));
                $('#labelBulanSekarang').text(formatBulan(comparison.bulan_sekarang));

                $('#comparisonPeriode').text(
                    formatBulan(comparison.bulan_sekarang) + ' dibandingkan '
                    + formatBulan(comparison.bulan_sebelumnya)
                );

                // PERINGATAN BULAN BERJALAN
                $('#comparisonNotice').toggleClass('d-none', !comparison.bulan_berjalan);
                $('#comparisonNoticeText').text(
                    'Bulan terpilih masih berjalan. Perbandingan menggunakan total sementara '
                    + 'terhadap satu bulan penuh sebelumnya, bukan jumlah hari yang setara.'
                );

                if (!comparison.data) {
                    $('#tableComparison').html(`<tr>
                        <td colspan="5" class="text-center text-secondary py-4">
                            Data perbandingan belum tersedia.
                        </td>
                    </tr>`);
                    return;
                }

                let html = '';
                Object.entries(fields).forEach(([key, label]) => {
                    const item = comparison.data[key] || {};
                    const value = tersedia(item.selisih) ? Number(item.selisih) : null;
                    let color = 'text-secondary';

                    // BIAYA TIDAK OTOMATIS DINILAI BAIK ATAU BURUK
                    const costKeys = ['total_hpp', 'total_admin', 'total_spend'];
                    const lowerIsBetter = ['cpl_cs', 'cpl_ads', 'cpo'].includes(key);

                    if (!comparison.bulan_berjalan && value !== null && !costKeys.includes(key)) {
                        if (value > 0) color = lowerIsBetter ? 'text-danger' : 'text-success';
                        if (value < 0) color = lowerIsBetter ? 'text-success' : 'text-danger';
                    }

                    const percent = tersedia(item.persentase)
                        ? (Number(item.persentase) > 0 ? '+' : '') + formatPersen(item.persentase)
                        : '—';

                    const icon = value === null || value === 0 ? ''
                        : value > 0 ? '<i class="bi bi-arrow-up-short"></i>'
                        : '<i class="bi bi-arrow-down-short"></i>';

                    html += `<tr>
                        <td class="fw-medium">${label}</td>
                        <td class="text-end">${formatIndikator(key, item.sebelumnya)}</td>
                        <td class="text-end fw-semibold">${formatIndikator(key, item.sekarang)}</td>
                        <td class="text-end ${color}">${formatSelisih(key, item.selisih)}</td>
                        <td class="text-end fw-semibold ${color}">${icon}${percent}</td>
                    </tr>`;
                });

                $('#tableComparison').html(html);
            }

            // RENDER RIWAYAT PERFORMA HARIAN
            function renderRiwayat() {
                const filter = $('#filterRiwayat').val();
                let rows = [...daily];

                // FILTER RIWAYAT HARIAN
                if (filter === 'order') {
                    rows = rows.filter(item => Number(item.total_order) > 0);
                } else if (filter === 'spend') {
                    rows = rows.filter(item => tersedia(item.spend) && Number(item.spend) > 0);
                } else if (filter === 'lengkap') {
                    rows = rows.filter(item =>
                        item.cs_lengkap && item.ads_lengkap && item.spend_lengkap);
                } else if (filter === 'belum_lengkap') {
                    rows = rows.filter(item =>
                        !item.cs_lengkap || !item.ads_lengkap || !item.spend_lengkap);
                }

                rows.sort((a, b) => b.tanggal.localeCompare(a.tanggal));
                $('#jumlahRiwayat').text(rows.length + ' dari ' + daily.length + ' hari');

                if (!rows.length) {
                    $('#tableRiwayat').html(`<tr>
                        <td colspan="11" class="text-center text-secondary py-5">
                            Tidak ada data sesuai filter.
                        </td>
                    </tr>`);
                    return;
                }

                let html = '';
                rows.forEach(item => {
                    let closingColor = 'text-secondary';
                    if (tersedia(item.closing_rate)) {
                        closingColor = Number(item.closing_rate) >= Number(item.target_closing)
                            ? 'text-success' : 'text-danger';
                    }

                    html += `<tr>
                        <td class="fw-medium">${escapeHtml(formatTanggal(item.tanggal))}</td>
                        <td class="text-end">
                            ${formatAngka(item.lead_cs)}
                            ${tersedia(item.lead_cs) && !item.cs_lengkap
                                ? '<div class="ringkasan-caption">Parsial</div>' : ''}
                        </td>
                        <td class="text-end">${formatAngka(item.total_order)}</td>
                        <td class="text-end fw-semibold text-primary">${formatRupiah(item.omzet)}</td>
                        <td class="text-end">${formatRupiah(item.total_hpp)}</td>
                        <td class="text-end">${formatRupiah(item.total_admin)}</td>
                        <td class="text-end">
                            ${formatRupiah(item.spend)}
                            ${tersedia(item.spend) && !item.spend_lengkap
                                ? '<div class="ringkasan-caption">Parsial</div>' : ''}
                        </td>
                        <td class="text-end ${profitClass(item.profit_sebelum_iklan)}">
                            ${formatRupiah(item.profit_sebelum_iklan)}
                        </td>
                        <td class="text-end fw-semibold ${profitClass(item.profit)}">
                            ${formatRupiah(item.profit)}
                        </td>
                        <td class="text-end ${closingColor}">${formatPersen(item.closing_rate)}</td>
                        <td class="text-end">${formatRoas(item.roas)}</td>
                    </tr>`;
                });

                $('#tableRiwayat').html(html);
            }

            // EVENT FILTER DAN REFRESH
            $('#filterBulan').on('change', loadRingkasan);
            $('#btnRefreshRingkasan').on('click', loadRingkasan);
            $('#filterGrafikProfit').on('change', renderFinanceChart);
            $('#filterKontribusi').on('change', renderKontribusiCS);
            $('#filterRiwayat').on('change', renderRiwayat);

            // LOAD DATA PERTAMA KALI
            loadRingkasan();
        });
    </script>
@endpush