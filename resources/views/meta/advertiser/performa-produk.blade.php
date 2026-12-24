
@extends('meta.layout.index')

@section('content')
    {{-- HALAMAN PERFORMA PRODUK META --}}
    <section class="page active" id="advertiser-performa-produk">

        {{-- HEADER DAN FILTER --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Performa Produk</h4>
                <div class="small text-secondary">Analisis penjualan produk META</div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select class="form-select form-select-sm w-auto" id="filterCS">
                    <option value="">Semua CS</option>
                </select>
                <input type="month" class="form-control form-control-sm w-auto"
                    id="filterBulan"
                    value="{{ now('Asia/Jakarta')->format('Y-m') }}"
                    max="{{ now('Asia/Jakarta')->format('Y-m') }}">
                <button type="button" class="btn btn-light btn-sm border"
                    id="btnRefreshProduk" title="Refresh data" aria-label="Refresh data">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
        </div>

        {{-- LOADING DAN ERROR --}}
        <div class="produk-card text-center py-5 d-none" id="produkLoading">
            <div class="spinner-border spinner-border-sm text-primary"></div>
            <div class="produk-caption mt-2">Memuat data produk...</div>
        </div>
        <div class="alert alert-danger small d-none" id="produkError" role="alert"></div>

        {{-- KONTEN UTAMA --}}
        <div id="produkContent" class="d-none">

            {{-- INFORMASI KELENGKAPAN DATA --}}
            <div class="produk-notice mb-3 d-none" id="produkNotice">
                <i class="bi bi-info-circle"></i>
                <div id="produkNoticeText"></div>
            </div>

            {{-- KPI UTAMA --}}
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="produk-card produk-main-card h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="produk-label">Total Penjualan Produk</div>
                            <div class="produk-icon icon-blue">
                                <i class="bi bi-wallet2"></i>
                            </div>
                        </div>
                        <div class="produk-main-value text-primary" id="totalPenjualan">—</div>
                        <div class="produk-caption" id="penjualanCaption">—</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="produk-card produk-main-card h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="produk-label">Laba Kotor Produk</div>
                            <div class="produk-icon icon-green">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>
                        </div>
                        <div class="produk-main-value" id="totalLabaKotor">—</div>
                        <div class="produk-caption" id="labaCaption">—</div>
                    </div>
                </div>
            </div>

            {{-- KPI PENDUKUNG --}}
            <div class="row g-3 mb-3">
                @foreach ([
                    ['label' => 'Jenis Produk', 'id' => 'totalProduk', 'caption' => 'Kelompok produk terjual'],
                    ['label' => 'Total Qty', 'id' => 'totalQty', 'caption' => 'Jumlah unit terjual'],
                    ['label' => 'Total Order', 'id' => 'totalOrder', 'caption' => 'Pesanan unik'],
                    ['label' => 'Total HPP', 'id' => 'totalHpp', 'caption' => 'Harga pokok produk'],
                ] as $kpi)
                    <div class="col-6 col-lg-3">
                        <div class="produk-card h-100">
                            <div class="produk-label">{{ $kpi['label'] }}</div>
                            <div class="produk-kpi-value" id="{{ $kpi['id'] }}">—</div>
                            <div class="produk-caption">{{ $kpi['caption'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- GRAFIK PERFORMA PRODUK --}}
            <div class="row g-3 mb-3">

                {{-- GRAFIK KONTRIBUSI --}}
                <div class="col-lg-5">
                    <div class="produk-card h-100">
                        <h6 class="produk-title">Kontribusi Penjualan</h6>
                        <div class="produk-caption mb-3">Persentase penjualan setiap produk</div>
                        <div id="grafikKontribusi"></div>
                    </div>
                </div>

                {{-- GRAFIK PERBANDINGAN --}}
                <div class="col-lg-7">
                    <div class="produk-card h-100">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                            <div>
                                <h6 class="produk-title">Perbandingan Produk</h6>
                                <div class="produk-caption">10 produk teratas berdasarkan indikator</div>
                            </div>
                            <select class="form-select form-select-sm w-auto" id="filterIndikator">
                                <option value="total_penjualan">Penjualan</option>
                                <option value="laba_kotor">Laba Kotor</option>
                                <option value="total_qty">Qty Terjual</option>
                                <option value="total_order">Total Order</option>
                                <option value="total_hpp">Total HPP</option>
                                <option value="margin">Margin</option>
                                <option value="kontribusi">Kontribusi</option>
                            </select>
                        </div>
                        <div id="grafikPerbandingan"></div>
                    </div>
                </div>
            </div>

            {{-- PRODUK TERBAIK --}}
            <div class="row g-3 mb-3">
                @foreach ([
                    ['label' => 'Penjualan Tertinggi', 'id' => 'terbaikPenjualan', 'name' => 'namaTerbaikPenjualan', 'icon' => 'bi-wallet2'],
                    ['label' => 'Qty Tertinggi', 'id' => 'terbaikQty', 'name' => 'namaTerbaikQty', 'icon' => 'bi-box-seam'],
                    ['label' => 'Laba Kotor Tertinggi', 'id' => 'terbaikLaba', 'name' => 'namaTerbaikLaba', 'icon' => 'bi-graph-up-arrow'],
                ] as $item)
                    <div class="col-md-4">
                        <div class="produk-card h-100">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="produk-icon icon-blue">
                                    <i class="bi {{ $item['icon'] }}"></i>
                                </div>
                                <div class="produk-label">{{ $item['label'] }}</div>
                            </div>
                            <div class="produk-best-name" id="{{ $item['name'] }}">—</div>
                            <div class="produk-kpi-value" id="{{ $item['id'] }}">—</div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- TABEL PERFORMA PRODUK --}}
            <div class="produk-card">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <h6 class="produk-title">Peringkat Produk</h6>
                        <div class="produk-caption" id="jumlahProduk">0 produk</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <select class="form-select form-select-sm w-auto" id="sortProduk">
                            <option value="total_penjualan">Penjualan Tertinggi</option>
                            <option value="laba_kotor">Laba Kotor Tertinggi</option>
                            <option value="total_qty">Qty Tertinggi</option>
                            <option value="total_order">Order Tertinggi</option>
                            <option value="margin">Margin Tertinggi</option>
                            <option value="nama_produk">Nama Produk A-Z</option>
                        </select>
                        <div class="input-group input-group-sm produk-search">
                            <span class="input-group-text bg-white">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" class="form-control"
                                id="searchProduk" placeholder="Cari produk...">
                        </div>
                    </div>
                </div>

                {{-- DATA TABEL --}}
                <div class="table-responsive">
                    <table class="table produk-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Produk</th>
                                <th class="text-end">SKU</th>
                                <th class="text-end">Order</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Penjualan</th>
                                <th class="text-end">HPP</th>
                                <th class="text-end">Laba Kotor</th>
                                <th class="text-end">Margin</th>
                                <th class="text-end">Kontribusi</th>
                            </tr>
                        </thead>
                        <tbody id="tablePerformaProduk"></tbody>
                    </table>
                </div>

                {{-- PAGINATION --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="produk-caption">Tampilkan</span>
                        <select class="form-select form-select-sm w-auto" id="pageLength">
                            <option value="10">10</option>
                            <option value="20" selected>20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="produk-caption" id="pageInfo"></span>
                    </div>
                    <div class="d-flex align-items-center gap-1" id="paginationProduk"></div>
                </div>

                {{-- CATATAN PERHITUNGAN --}}
                <div class="produk-caption mt-3">
                    Penjualan dihitung berdasarkan harga satuan dikalikan jumlah.
                    Laba kotor belum dikurangi admin, ongkir, POR, dan biaya iklan.
                    Jumlah order per produk tidak dijumlahkan sebagai total order unik.
                </div>
            </div>
        </div>
    </section>
@endsection

@push('styles')
    <style>
        /* KONFIGURASI HALAMAN */
        #advertiser-performa-produk {
            --produk-blue: #2563eb;
            --produk-green: #059669;
            --produk-muted: #64748b;
            --produk-border: #e9edf3;
            color: #172033;
        }

        /* CARD DAN TYPOGRAPHY */
        #advertiser-performa-produk .produk-card {
            background: #fff;
            border: 1px solid var(--produk-border);
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .035);
        }

        #advertiser-performa-produk .produk-main-card {
            padding: 22px;
        }

        #advertiser-performa-produk .produk-title {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        #advertiser-performa-produk .produk-label {
            color: var(--produk-muted);
            font-size: 12px;
            font-weight: 500;
        }

        #advertiser-performa-produk .produk-caption {
            color: var(--produk-muted);
            font-size: 11px;
        }

        #advertiser-performa-produk .produk-main-value {
            font-size: clamp(24px, 3vw, 32px);
            font-weight: 750;
            letter-spacing: -1px;
            margin: 10px 0 7px;
            overflow-wrap: anywhere;
        }

        #advertiser-performa-produk .produk-kpi-value {
            font-size: clamp(17px, 2vw, 23px);
            font-weight: 700;
            margin: 7px 0 5px;
            overflow-wrap: anywhere;
        }

        /* ICON KPI */
        #advertiser-performa-produk .produk-icon {
            width: 39px;
            height: 39px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            flex-shrink: 0;
        }

        #advertiser-performa-produk .icon-blue {
            background: #eff6ff;
            color: #2563eb;
        }

        #advertiser-performa-produk .icon-green {
            background: #ecfdf5;
            color: #059669;
        }

        /* INFORMASI KELENGKAPAN DATA */
        #advertiser-performa-produk .produk-notice {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
        }

        /* GRAFIK DONUT */
        #advertiser-performa-produk .donut-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 10px 0 20px;
        }

        #advertiser-performa-produk .donut-wrapper svg {
            width: 190px;
            max-width: 100%;
            height: auto;
        }

        #advertiser-performa-produk .donut-legend {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 11px;
        }

        #advertiser-performa-produk .legend-color {
            width: 10px;
            height: 10px;
            border-radius: 3px;
            flex-shrink: 0;
        }

        /* GRAFIK PERBANDINGAN */
        #advertiser-performa-produk .chart-item {
            margin-bottom: 17px;
        }

        #advertiser-performa-produk .chart-item:last-child {
            margin-bottom: 0;
        }

        #advertiser-performa-produk .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
            font-size: 11px;
            font-weight: 600;
        }

        #advertiser-performa-produk .chart-track {
            height: 22px;
            width: 100%;
            background: #f1f5f9;
            border-radius: 5px;
            position: relative;
            overflow: hidden;
        }

        #advertiser-performa-produk .chart-bar {
            position: absolute;
            height: 100%;
            border-radius: 4px;
            transition: width .25s ease;
        }

        #advertiser-performa-produk .chart-zero-line {
            position: absolute;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #64748b;
            z-index: 2;
        }

        #advertiser-performa-produk .chart-empty {
            min-height: 210px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 8px;
            color: #94a3b8;
            font-size: 12px;
            text-align: center;
        }

        #advertiser-performa-produk .chart-empty i {
            font-size: 28px;
        }

        /* PRODUK TERBAIK */
        #advertiser-performa-produk .produk-best-name {
            font-size: 13px;
            font-weight: 600;
            margin-top: 14px;
            overflow-wrap: anywhere;
        }

        /* TABEL PRODUK */
        #advertiser-performa-produk .produk-search {
            width: 210px;
            max-width: 100%;
        }

        #advertiser-performa-produk .produk-table {
            font-size: 12px;
            white-space: nowrap;
        }

        #advertiser-performa-produk .produk-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            padding: 13px 10px;
            border-bottom: 1px solid #e9edf3;
        }

        #advertiser-performa-produk .produk-table tbody td {
            padding: 13px 10px;
            border-color: #f1f5f9;
        }

        #advertiser-performa-produk .produk-table tbody tr:hover {
            background: #fafcff;
        }

        #advertiser-performa-produk .produk-avatar {
            width: 33px;
            height: 33px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eff6ff;
            color: #2563eb;
            border-radius: 8px;
            flex-shrink: 0;
        }

        #advertiser-performa-produk .produk-name {
            font-size: 12px;
            font-weight: 650;
        }

        /* PAGINATION */
        #advertiser-performa-produk .page-btn {
            width: 28px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            color: #475569;
            font-size: 11px;
        }

        #advertiser-performa-produk .page-btn.active {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        #advertiser-performa-produk .page-btn:disabled {
            opacity: .45;
            cursor: not-allowed;
        }

        #advertiser-performa-produk .page-dots {
            width: 28px;
            text-align: center;
            color: #94a3b8;
            font-size: 12px;
        }
    </style>
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {

            // KONFIGURASI ENDPOINT DAN STATE
            const dataUrl = @json(route('advertiser.performa-produk.data'));
            let dataProduk = [];
            let summary = {};
            let terbaik = {};
            let activeRequest = null;
            let requestId = 0;
            let currentPage = 1;
            let pageLength = 20;

            const chartColors = [
                '#2563eb', '#60a5fa', '#0d9488', '#eab308',
                '#8b5cf6', '#f97316', '#ec4899', '#64748b'
            ];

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

            // ESCAPE HTML
            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, char => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                })[char]);
            }

            // WARNA LABA KOTOR
            function profitClass(value) {
                if (!tersedia(value)) return 'text-secondary';
                return Number(value) < 0 ? 'text-danger' : 'text-success';
            }

            // TAMPILAN GRAFIK KOSONG
            function chartEmpty(message) {
                return `
                    <div class="chart-empty">
                        <i class="bi bi-bar-chart"></i>
                        <span>${escapeHtml(message)}</span>
                    </div>
                `;
            }

            // LOAD DATA PERFORMA PRODUK
            function loadProduk() {
                const bulan = $('#filterBulan').val();
                const csId = $('#filterCS').val();
                if (!bulan) return;

                const currentRequest = ++requestId;
                if (activeRequest) activeRequest.abort();

                $('#produkError').addClass('d-none');
                $('#produkContent').addClass('d-none');
                $('#produkLoading').removeClass('d-none');
                $('#btnRefreshProduk').prop('disabled', true);
                $('#filterCS').prop('disabled', true);

                const params = { bulan: bulan };
                if (csId) params.cs_id = csId;

                activeRequest = $.ajax({
                    url: dataUrl,
                    type: 'GET',
                    dataType: 'json',
                    headers: { 'Accept': 'application/json' },
                    data: params,
                    success: function(response) {
                        if (currentRequest !== requestId) return;

                        if (!response.success || !response.summary || !Array.isArray(response.data)) {
                            $('#produkError').text('Response data tidak valid.').removeClass('d-none');
                            return;
                        }

                        summary = response.summary;
                        terbaik = response.terbaik || {};
                        dataProduk = response.data;
                        currentPage = 1;

                        // RENDER SELURUH KONTEN
                        renderFilterCS(response.daftar_cs || [], response.cs_id);
                        renderSummary();
                        renderKontribusi();
                        renderPerbandingan();
                        renderTerbaik();
                        renderTable();

                        $('#produkContent').removeClass('d-none');
                    },
                    error: function(xhr, status) {
                        if (status === 'abort' || currentRequest !== requestId) return;
                        $('#produkError').text(
                            xhr.responseJSON?.message || 'Gagal mengambil data produk.'
                        ).removeClass('d-none');
                    },
                    complete: function() {
                        if (currentRequest !== requestId) return;
                        $('#produkLoading').addClass('d-none');
                        $('#btnRefreshProduk, #filterCS').prop('disabled', false);
                        activeRequest = null;
                    }
                });
            }

            // RENDER FILTER CUSTOMER SERVICE
            function renderFilterCS(daftarCS, selectedId) {
                const select = $('#filterCS');
                select.empty().append(new Option('Semua CS', ''));

                daftarCS.forEach(cs => {
                    const label = cs.name + (cs.aktif ? '' : ' (Nonaktif)');
                    select.append(new Option(label, cs.id));
                });

                select.val(selectedId === null || selectedId === undefined
                    ? '' : String(selectedId));

                if (select.val() === null) select.val('');
            }

            // RENDER RINGKASAN PRODUK
            function renderSummary() {
                const s = summary;

                $('#totalPenjualan').text(formatRupiah(s.total_penjualan));
                $('#totalLabaKotor')
                    .removeClass('text-success text-danger text-secondary')
                    .addClass(profitClass(s.total_laba_kotor))
                    .text(formatRupiah(s.total_laba_kotor));

                $('#penjualanCaption').text(
                    formatAngka(s.total_order) + ' pesanan unik'
                );
                $('#labaCaption').text(
                    'Margin ' + formatPersen(s.margin)
                );

                $('#totalProduk').text(formatAngka(s.total_produk));
                $('#totalQty').text(formatAngka(s.total_qty));
                $('#totalOrder').text(formatAngka(s.total_order));
                $('#totalHpp').text(formatRupiah(s.total_hpp));

                // INFORMASI KELENGKAPAN DATA
                const notices = [];
                if (!s.harga_lengkap) notices.push('Data harga produk belum lengkap');
                if (!s.hpp_lengkap) notices.push('Data HPP produk belum lengkap');

                $('#produkNoticeText').text(notices.join('. ') + (notices.length ? '.' : ''));
                $('#produkNotice').toggleClass('d-none', notices.length === 0);
            }

            // RENDER GRAFIK DONUT KONTRIBUSI
            function renderKontribusi() {
                const container = $('#grafikKontribusi');

                if (!dataProduk.length || !tersedia(summary.total_penjualan)
                    || Number(summary.total_penjualan) <= 0) {
                    container.html(chartEmpty('Belum ada data kontribusi penjualan.'));
                    return;
                }

                const rows = dataProduk
                    .filter(item => tersedia(item.total_penjualan) && Number(item.total_penjualan) > 0)
                    .sort((a, b) => Number(b.total_penjualan) - Number(a.total_penjualan));

                // DONUT TIDAK COCOK UNTUK PENJUALAN NEGATIF
                if (dataProduk.some(item => tersedia(item.total_penjualan)
                    && Number(item.total_penjualan) < 0)) {
                    container.html(chartEmpty('Kontribusi donut tidak tersedia untuk nilai negatif.'));
                    return;
                }

                // TAMPILKAN 7 PRODUK TERATAS DAN KELOMPOK LAINNYA
                const topRows = rows.slice(0, 7);
                const otherRows = rows.slice(7);

                if (otherRows.length) {
                    topRows.push({
                        nama_produk: 'Produk Lainnya (' + otherRows.length + ')',
                        total_penjualan: otherRows.reduce(
                            (sum, item) => sum + Number(item.total_penjualan), 0
                        )
                    });
                }

                let offset = 0;
                let circles = '';
                let legends = '';
                const total = Number(summary.total_penjualan);

                topRows.forEach((item, index) => {
                    const percent = Number(item.total_penjualan) / total * 100;
                    const color = chartColors[index % chartColors.length];

                    circles += `
                        <circle cx="80" cy="80" r="58" fill="none"
                            stroke="${color}" stroke-width="24"
                            pathLength="100"
                            stroke-dasharray="${percent} ${Math.max(0, 100 - percent)}"
                            stroke-dashoffset="${-offset}"
                            transform="rotate(-90 80 80)">
                            <title>${escapeHtml(item.nama_produk)}: ${formatPersen(percent)}</title>
                        </circle>
                    `;

                    legends += `
                        <div class="donut-legend">
                            <div class="d-flex align-items-center gap-2">
                                <span class="legend-color" style="background:${color}"></span>
                                <span>${escapeHtml(item.nama_produk)}</span>
                            </div>
                            <strong>${formatPersen(percent)}</strong>
                        </div>
                    `;

                    offset += percent;
                });

                container.html(`
                    <div class="donut-wrapper">
                        <svg viewBox="0 0 160 160" role="img" aria-label="Kontribusi penjualan produk">
                            <circle cx="80" cy="80" r="58" fill="none"
                                stroke="#f1f5f9" stroke-width="24"/>
                            ${circles}
                            <text x="80" y="78" text-anchor="middle"
                                font-size="23" font-weight="700" fill="#172033">
                                ${formatAngka(summary.total_produk)}
                            </text>
                            <text x="80" y="96" text-anchor="middle"
                                font-size="11" fill="#64748b">Produk</text>
                        </svg>
                    </div>
                    <div>${legends}</div>
                `);
            }

            // FORMAT INDIKATOR GRAFIK
            function formatIndikator(key, value) {
                if (['total_penjualan', 'total_hpp', 'laba_kotor'].includes(key)) {
                    return formatRupiah(value);
                }
                if (['margin', 'kontribusi'].includes(key)) {
                    return formatPersen(value);
                }
                return formatAngka(value);
            }

            // URUTKAN PRODUK BERDASARKAN INDIKATOR
            function sortData(rows, key) {
                return [...rows].sort((a, b) => {
                    if (key === 'nama_produk') {
                        return String(a.nama_produk).localeCompare(String(b.nama_produk), 'id');
                    }
                    if (!tersedia(a[key])) return tersedia(b[key]) ? 1 : 0;
                    if (!tersedia(b[key])) return -1;
                    return Number(b[key]) - Number(a[key]);
                });
            }

            // RENDER GRAFIK PERBANDINGAN
            function renderPerbandingan() {
                const key = $('#filterIndikator').val();
                const container = $('#grafikPerbandingan');
                const rows = sortData(
                    dataProduk.filter(item => tersedia(item[key])), key
                ).slice(0, 10);

                if (!rows.length) {
                    container.html(chartEmpty('Data indikator belum tersedia.'));
                    return;
                }

                // SKALA MENDUKUNG LABA NEGATIF
                const values = rows.map(item => Number(item[key]));
                const min = Math.min(0, ...values);
                const max = Math.max(0, ...values);
                const range = (max - min) || 1;
                const zeroPosition = (0 - min) / range * 100;

                let html = '';
                rows.forEach(item => {
                    const value = Number(item[key]);
                    const width = Math.abs(value) / range * 100;
                    const left = value < 0 ? zeroPosition - width : zeroPosition;

                    let color = '#2563eb';
                    if (key === 'laba_kotor' || key === 'margin') color = '#059669';
                    if (value < 0) color = '#dc2626';

                    html += `
                        <div class="chart-item">
                            <div class="chart-header">
                                <span>${escapeHtml(item.nama_produk)}</span>
                                <span>${formatIndikator(key, value)}</span>
                            </div>
                            <div class="chart-track">
                                ${min < 0 ? `
                                    <span class="chart-zero-line" style="left:${zeroPosition}%"></span>
                                ` : ''}
                                <div class="chart-bar" style="
                                    left:${left}%;
                                    width:${width}%;
                                    background:${color};
                                "></div>
                            </div>
                        </div>
                    `;
                });
                container.html(html);
            }

            // RENDER PRODUK TERBAIK
            function renderTerbaik() {
                const items = [
                    {
                        data: terbaik.penjualan,
                        name: '#namaTerbaikPenjualan',
                        value: '#terbaikPenjualan',
                        key: 'total_penjualan',
                        formatter: formatRupiah
                    },
                    {
                        data: terbaik.qty,
                        name: '#namaTerbaikQty',
                        value: '#terbaikQty',
                        key: 'total_qty',
                        formatter: value => formatAngka(value) + ' pcs'
                    },
                    {
                        data: terbaik.laba_kotor,
                        name: '#namaTerbaikLaba',
                        value: '#terbaikLaba',
                        key: 'laba_kotor',
                        formatter: formatRupiah
                    }
                ];

                items.forEach(item => {
                    $(item.name).text(item.data?.nama_produk || 'Belum tersedia');
                    $(item.value).text(item.data
                        ? item.formatter(item.data[item.key]) : '—');
                });
            }

            // FILTER DAN URUTKAN DATA TABEL
            function getFilteredData() {
                const keyword = String($('#searchProduk').val() || '').toLowerCase().trim();
                const sortKey = $('#sortProduk').val();

                const rows = dataProduk.filter(item =>
                    String(item.nama_produk || '').toLowerCase().includes(keyword)
                );

                return sortData(rows, sortKey);
            }

            // RENDER TABEL PERFORMA PRODUK
            function renderTable() {
                const rows = getFilteredData();
                const totalPages = Math.max(1, Math.ceil(rows.length / pageLength));
                currentPage = Math.max(1, Math.min(currentPage, totalPages));

                const start = (currentPage - 1) * pageLength;
                const pageRows = rows.slice(start, start + pageLength);

                $('#jumlahProduk').text(rows.length + ' dari ' + dataProduk.length + ' produk');

                if (!pageRows.length) {
                    $('#tablePerformaProduk').html(`
                        <tr>
                            <td colspan="10" class="text-center text-secondary py-5">
                                Tidak ada data produk.
                            </td>
                        </tr>
                    `);
                    $('#pageInfo').text('0 data');
                    renderPagination(0);
                    return;
                }

                let html = '';
                pageRows.forEach((item, index) => {
                    html += `
                        <tr>
                            <td class="text-secondary">${start + index + 1}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="produk-avatar">
                                        <i class="bi bi-box-seam"></i>
                                    </div>
                                    <div class="produk-name">${escapeHtml(item.nama_produk)}</div>
                                </div>
                            </td>
                            <td class="text-end">${formatAngka(item.total_sku)}</td>
                            <td class="text-end">${formatAngka(item.total_order)}</td>
                            <td class="text-end fw-semibold">${formatAngka(item.total_qty)}</td>
                            <td class="text-end fw-semibold text-primary">
                                ${formatRupiah(item.total_penjualan)}
                            </td>
                            <td class="text-end">${formatRupiah(item.total_hpp)}</td>
                            <td class="text-end fw-semibold ${profitClass(item.laba_kotor)}">
                                ${formatRupiah(item.laba_kotor)}
                            </td>
                            <td class="text-end ${profitClass(item.margin)}">
                                ${formatPersen(item.margin)}
                            </td>
                            <td class="text-end">${formatPersen(item.kontribusi)}</td>
                        </tr>
                    `;
                });

                $('#tablePerformaProduk').html(html);
                $('#pageInfo').text(
                    (start + 1) + '–' + (start + pageRows.length) + ' dari ' + rows.length
                );

                renderPagination(totalPages);
            }

            // RENDER PAGINATION CUSTOM
            function renderPagination(totalPages) {
                const container = $('#paginationProduk');
                if (totalPages <= 1) {
                    container.empty();
                    return;
                }

                const pages = new Set([1, totalPages, currentPage]);
                if (currentPage > 1) pages.add(currentPage - 1);
                if (currentPage < totalPages) pages.add(currentPage + 1);

                const sortedPages = [...pages].sort((a, b) => a - b);
                let html = `
                    <button type="button" class="page-btn" data-page="${currentPage - 1}"
                        aria-label="Halaman sebelumnya" ${currentPage === 1 ? 'disabled' : ''}>
                        <i class="bi bi-chevron-left"></i>
                    </button>
                `;

                let previous = 0;
                sortedPages.forEach(page => {
                    if (previous && page - previous > 1) {
                        html += '<span class="page-dots">...</span>';
                    }

                    html += `
                        <button type="button"
                            class="page-btn ${page === currentPage ? 'active' : ''}"
                            data-page="${page}">
                            ${page}
                        </button>
                    `;
                    previous = page;
                });

                html += `
                    <button type="button" class="page-btn" data-page="${currentPage + 1}"
                        aria-label="Halaman berikutnya" ${currentPage === totalPages ? 'disabled' : ''}>
                        <i class="bi bi-chevron-right"></i>
                    </button>
                `;

                container.html(html);
            }

            // EVENT FILTER BULAN
            $('#filterBulan').on('change', function() {
                // RESET CS AGAR SESUAI DAFTAR CS PADA BULAN BARU
                $('#filterCS').val('');
                loadProduk();
            });

            // EVENT FILTER CUSTOMER SERVICE
            $('#filterCS').on('change', loadProduk);

            // EVENT REFRESH
            $('#btnRefreshProduk').on('click', loadProduk);

            // EVENT FILTER INDIKATOR GRAFIK
            $('#filterIndikator').on('change', renderPerbandingan);

            // EVENT PENCARIAN DAN SORTING TABEL
            $('#searchProduk').on('input', function() {
                currentPage = 1;
                renderTable();
            });

            $('#sortProduk').on('change', function() {
                currentPage = 1;
                renderTable();
            });

            // EVENT JUMLAH DATA PER HALAMAN
            $('#pageLength').on('change', function() {
                pageLength = Number($(this).val());
                currentPage = 1;
                renderTable();
            });

            // EVENT PAGINATION
            $('#paginationProduk').on('click', '.page-btn', function() {
                if ($(this).prop('disabled')) return;
                currentPage = Number($(this).data('page'));
                renderTable();
            });

            // LOAD DATA PERTAMA KALI
            loadProduk();
        });
    </script>
@endpush