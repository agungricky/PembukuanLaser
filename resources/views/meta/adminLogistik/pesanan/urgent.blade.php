@extends('meta.layout.index')
@section('content')
    {{-- INFORMASI PENCARIAN --}}
    <div class="bg-white border rounded-3 px-3 py-2 mb-3">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <i class="bi bi-search text-primary fs-5 me-1"></i>
            <span class="small fw-semibold text-dark">Pencarian aktif:</span>
            <span class="badge bg-primary rounded-3 px-2 py-1">No Pesanan</span>
            <span class="badge bg-primary rounded-3 px-2 py-1">No Resi</span>
            <span class="badge bg-primary rounded-3 px-2 py-1">Nama CS</span>
            <div class="vr mx-2"></div>
            <span class="small fw-semibold text-dark">Data Tampil :</span>
            <span class="badge bg-primary rounded-3 px-2 py-1">6 Bulan Terakhir</span>
        </div>
    </div>

    <div class="bg-white rounded-2 p-3 small">

        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div class="d-flex align-items-center gap-2">
                <span class="bg-primary-subtle text-primary rounded px-2 py-1">
                    <i class="bi bi-truck"></i>
                </span>
                <h6 class="mb-0 fw-semibold">
                    Pesanan Proses
                </h6>
            </div>
        </div>

        {{-- FILTER --}}
        <div class="bg-white rounded-3 p-3 mb-3 filter-box">
            <div class="row g-2 align-items-end">
                {{-- PENCARIAN --}}
                <div class="col-lg-4 col-md-6">
                    <label for="filterCari" class="form-label small text-muted mb-1">
                        Cari Pesanan
                    </label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-secondary">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" class="form-control form-control-sm border-start-0 ps-0" id="filterCari"
                            placeholder="No. pesanan / Nama pembeli" autocomplete="off">
                    </div>
                </div>

                {{-- FILTER CS --}}
                <div class="col-lg-3 col-md-6">
                    <label for="filterKondisi" class="form-label small text-muted mb-1">
                        Kondisi
                    </label>

                    <select class="form-select form-select-sm" id="filterKondisi">
                        <option value="">Semua Kondisi</option>
                        <option value="beresiko">Beresiko</option>
                        <option value="beresiko_terlambat">Beresiko & Terlambat</option>
                        <option value="terlambat">Terlambat</option>
                        <option value="mendekati">Mendekati</option>
                        <option value="aman">Aman</option>
                    </select>
                </div>

                {{-- FILTER TANGGAL --}}
                <div class="col-lg-3 col-md-6">
                    <label for="filterTanggal" class="form-label small text-muted mb-1">
                        Tanggal
                    </label>
                    <input type="date" class="form-control form-control-sm" id="filterTanggal">
                </div>

                {{-- LIMIT --}}
                <div class="col-lg-1 col-md-3 col-6">
                    <label for="filterLimit" class="form-label small text-muted mb-1">
                        Limit
                    </label>

                    <select class="form-select form-select-sm" id="filterLimit">
                        <option value="10" selected>10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>

                {{-- RESET --}}
                <div class="col-lg-1 col-md-3 col-6">
                    <button type="button" class="btn btn-light btn-sm text-white w-100 text-nowrap" id="btnReset">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </button>
                </div>
            </div>
        </div>

        {{-- PESAN ERROR --}}
        <div class="alert alert-danger py-2 px-3 small d-none" id="tableError" role="alert"></div>

        {{-- TABLE PESANAN --}}
        <div class="meta-table-wrap">
            <div class="meta-table-loading" id="tableLoading" role="status" aria-live="polite">
                <div class="meta-table-loading-card">
                    <span class="meta-table-loading-spinner" aria-hidden="true"></span>
                    <span>Memuat pesanan...</span>
                </div>
            </div>
            <table id="tableDataView" class="table table-sm table-hover align-middle w-100 mb-0">
                <thead class="table-light">
                    <tr class="small">
                        <th class="py-2">BATAS KIRIM</th>
                        <th class="py-2">NO. PESANAN</th>
                        <th class="py-2">STATUS</th>
                        <th class="py-2">TOTAL HARGA</th>
                        <th class="py-2">CS</th>
                        <th class="py-2">PENGIRIMAN</th>
                        <th class="text-center py-2">AKSI</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

        {{-- FOOTER & PAGINATION --}}
        <div class="d-flex justify-content-between align-items-center mt-2">
            <small class="text-muted" id="footerInfo" style="font-size: 13px;">
                Menampilkan 0 pesanan
            </small>

            <nav aria-label="Pagination">
                <ul class="pagination pagination-sm gap-1 mb-0" id="paginationTable">
                </ul>
            </nav>
        </div>
    </div>

    @push('scripts')
        <script>
            $(document).ready(function() {
                let searchTimer;

                const $table = $('#tableDataView');
                const $tableWrap = $('.meta-table-wrap');
                const $tableLoading = $('#tableLoading');
                const $tableError = $('#tableError');

                // LOADING TABLE
                function setTableLoading(isLoading) {
                    $tableLoading.toggleClass('is-hidden', !isLoading);
                    $tableLoading.attr('aria-hidden', String(!isLoading));
                    $tableWrap.attr('aria-busy', String(isLoading));
                }

                // CUSTOM FILTER KONDISI
                $.fn.dataTable.ext.search.push(function(settings, data, dataIndex, row) {
                    if (settings.table !== $table[0]) {
                        return true;
                    }

                    const kondisi = $('#filterKondisi').val();
                    if (!kondisi) {
                        return true;
                    }

                    const belumPunyaResi = !row.no_resi || !String(row.no_resi).trim();
                    const tanggal = row.batas_kirim_at ?
                        new Date(
                            String(row.batas_kirim_at).replace(' ', 'T') +
                            (/Z$|[+-]\d{2}:\d{2}$/.test(row.batas_kirim_at) ?
                                '' : '+07:00')
                        ) :
                        null;

                    if (!tanggal || isNaN(tanggal.getTime())) {
                        return kondisi === 'beresiko' && belumPunyaResi;
                    }

                    const formatter = new Intl.DateTimeFormat('sv-SE', {
                        timeZone: 'Asia/Jakarta'
                    });

                    const hariIni = formatter.format(new Date());
                    const batasKirim = formatter.format(tanggal);
                    switch (kondisi) {
                        case 'beresiko':
                            return belumPunyaResi && batasKirim >= hariIni;
                        case 'beresiko_terlambat':
                            return belumPunyaResi && batasKirim < hariIni;
                        case 'terlambat':
                            return !belumPunyaResi && batasKirim < hariIni;
                        case 'mendekati':
                            return !belumPunyaResi && batasKirim === hariIni;
                        case 'aman':
                            return !belumPunyaResi && batasKirim > hariIni;
                        default:
                            return true;
                    }
                });

                // DATATABLE SERVER SIDE
                const table = $table.DataTable({
                    processing: false,
                    serverSide: false,
                    searching: true,
                    ordering: true,
                    autoWidth: false,
                    lengthChange: false,
                    pageLength: 10,
                    layout: {
                        topStart: null,
                        topEnd: null,
                        bottomStart: null,
                        bottomEnd: null
                    },
                    order: [
                        [1, 'asc']
                    ],
                    ajax: {
                        url: "{{ route('meta.urgent.json') }}",
                        type: 'GET',
                        data: function(d) {
                            setTableLoading(true);
                            d.tanggal = $('#filterTanggal').val();

                            $tableError
                                .addClass('d-none')
                                .text('');
                        },
                        error: function() {
                            setTableLoading(false);
                            $tableError
                                .removeClass('d-none')
                                .text('Gagal memuat data pesanan. Silakan coba kembali.');
                        }
                    },
                    columns: [
                        // BATAS KIRIM
                        {
                            data: 'batas_kirim_at',
                            name: 'batas_kirim_at',
                            searchable: false,
                            className: 'px-2 py-2',
                            render: function(data, type, row) {
                                if (type !== 'display') {
                                    return data;
                                }

                                const belumPunyaResi = !row.no_resi || !String(row.no_resi).trim();
                                const badgeResiko = `
                                    <span class="badge bg-warning text-dark fw-bold rounded-2">
                                        BERESIKO
                                    </span>
                                `;
                                const badgeTerlambat = `
                                    <span class="badge bg-danger text-white fw-bold rounded-2">
                                        TERLAMBAT
                                    </span>
                                `;
                                const badgeMendekati = `
                                    <span class="badge bg-success text-white fw-bold rounded-2">
                                        MENDEKATI
                                    </span>
                                `;
                                const badgeAman = `
                                    <span class="badge bg-info text-dark fw-bold rounded-2">
                                        AMAN
                                    </span>
                                `;
                                const tanggal = data ?
                                    new Date(
                                        String(data).replace(' ', 'T') +
                                        (/Z$|[+-]\d{2}:\d{2}$/.test(data) ? '' : '+07:00')
                                    ) :
                                    null;

                                if (!tanggal || isNaN(tanggal.getTime())) {
                                    return `
                                        <div class="d-flex flex-column align-items-start gap-1">
                                            <span class="text-muted">-</span>
                                            ${belumPunyaResi ? badgeResiko : ''}
                                        </div>
                                    `;
                                }

                                const formatTanggal = new Intl.DateTimeFormat('id-ID', {
                                    timeZone: 'Asia/Jakarta',
                                    day: '2-digit',
                                    month: '2-digit',
                                    year: 'numeric'
                                }).format(tanggal);

                                const formatJam = new Intl.DateTimeFormat('id-ID', {
                                    timeZone: 'Asia/Jakarta',
                                    hour: '2-digit',
                                    minute: '2-digit',
                                    hourCycle: 'h23'
                                }).format(tanggal).replace(':', '.');

                                const formatter = new Intl.DateTimeFormat('sv-SE', {
                                    timeZone: 'Asia/Jakarta'
                                });

                                const hariIni = formatter.format(new Date());
                                const batasKirim = formatter.format(tanggal);

                                let badge = '';
                                if (belumPunyaResi && batasKirim < hariIni) {
                                    badge = badgeResiko + badgeTerlambat;
                                } else if (belumPunyaResi) {
                                    badge = badgeResiko;
                                } else if (batasKirim < hariIni) {
                                    badge = badgeTerlambat;
                                } else if (batasKirim === hariIni) {
                                    badge = badgeMendekati;
                                } else {
                                    badge = badgeAman;
                                }

                                return `
                                    <div class="d-flex flex-column align-items-start gap-1">
                                        <span>${formatTanggal} ${formatJam}</span>
                                        <div class="d-flex flex-wrap gap-1">
                                            ${badge}
                                        </div>
                                    </div>
                                `;
                            }
                        },
                        // NO PESANAN
                        {
                            data: 'no_pesanan',
                            name: 'no_pesanan',
                            className: 'px-2 py-2 fw-bold'
                        },
                        // STATUS
                        {
                            data: 'status',
                            name: 'status',
                            orderable: false,
                            searchable: false,
                            defaultContent: '?',
                            className: 'px-2 py-2 text-center',
                            render: function(data) {
                                return `
                                    <span class="badge bg-warning-subtle text-warning-emphasis fw-medium rounded-2 px-2 py-1">
                                        ${$('<div>').text(String(data || '?').toUpperCase()).html()}
                                    </span>
                                `;
                            }
                        },
                        // TOTAL HARGA
                        {
                            data: 'total_harga',
                            name: 'total_harga',
                            defaultContent: '-',
                            className: 'px-2 py-2',
                            render: function(data) {
                                if (data == null || data === '') {
                                    return '<span class="text-muted">-</span>';
                                }
                                return `
                                    <span class="text-success fw-semibold">
                                        Rp ${Number(data).toLocaleString('id-ID')}
                                    </span>
                                `;
                            }
                        },
                        // CUSTOMER SERVICE
                        {
                            data: 'user.name',
                            name: 'user.name',
                            defaultContent: '-',
                            orderable: false,
                            searchable: true,
                            className: 'px-2 py-2 text-capitalize'
                        },
                        // NoResi & KURIR
                        {
                            data: 'no_resi',
                            name: 'no_resi',
                            defaultContent: '?',
                            orderable: false,
                            searchable: true,
                            className: 'px-2 py-2 text-center',
                            render: function(data, type, row) {
                                if (type !== 'display') {
                                    return data || '';
                                }
                                const kurir = String(row.kurir || '')
                                    .trim()
                                    .toUpperCase();

                                const prefix = kurir.substring(0, 3);
                                const colors = {
                                    'J&T': 'bg-danger-subtle text-danger-emphasis',
                                    'JNE': 'bg-primary-subtle text-primary-emphasis',
                                    'SPX': 'bg-warning-subtle text-warning-emphasis',
                                    'SIC': 'bg-danger-subtle text-danger-emphasis',
                                    'NIN': 'bg-success-subtle text-success-emphasis',
                                    'LIO': 'bg-info-subtle text-info-emphasis',
                                    'POS': 'bg-warning-subtle text-warning-emphasis',
                                    'IDE': 'bg-primary-subtle text-primary-emphasis',
                                    'SAP': 'bg-success-subtle text-success-emphasis',
                                    'ANT': 'bg-info-subtle text-info-emphasis'
                                };

                                const color = colors[prefix] ||
                                    'bg-secondary-subtle text-secondary-emphasis';

                                const badgeKurir = kurir ?
                                    `
                                        <span class="badge ${color} fw-medium rounded-2 px-2 py-1">
                                            ${$('<div>').text(kurir).html()}
                                        </span>
                                    ` :
                                    '<span class="text-muted">-</span>';

                                return `
                                    <div class="d-flex flex-column align-items-center gap-1">
                                        ${badgeKurir}
                                        <span class="fw-bold" style="font-size: 11px;">
                                            ${$('<div>').text(data || '?').html()}
                                        </span>
                                    </div>
                                `;
                            }
                        },
                        // AKSI RINCIAN
                        {
                            data: null,
                            name: 'aksi',
                            orderable: false,
                            searchable: false,
                            className: 'text-center align-middle px-2 py-2',
                            render: function(data, type, row) {
                                return `
                                    <button type="button"
                                        class="btn btn-sm text-primary border border-primary
                                            fw-medium btn-rincian pesanan-proses-rincian"
                                        data-pesanan="${$('<div>').text(row.no_pesanan).html().replace(/"/g, '&quot;')}">
                                        <i class="bi bi-file-earmark-text"></i>
                                        Rincian
                                    </button>
                                `;
                            }
                        }
                    ],
                    language: {
                        processing: '',
                        emptyTable: 'Tidak ada pesanan.',
                        zeroRecords: 'Pesanan tidak ditemukan.'
                    },
                    drawCallback: function() {
                        const api = this.api();
                        setTableLoading(false);
                        updateTableInfo(api);
                        renderPagination(api);
                    }
                });

                $('#filterTanggal').on('change', function() {
                    clearTimeout(searchTimer);
                    table.search($('#filterCari').val());
                    table.ajax.reload(null, true);
                });

                $('#filterKondisi').on('change', function() {
                    clearTimeout(searchTimer);
                    table.search($('#filterCari').val()).draw();
                });

                $('#filterCari').on('input', function() {
                    const keyword = $(this).val();
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(function() {
                        table.search(keyword).draw();
                    }, 350);
                });

                // LIMIT DATA
                $('#filterLimit').on('change', function() {
                    clearTimeout(searchTimer);
                    table.search($('#filterCari').val())
                        .page.len(Number($(this).val()))
                        .draw();
                });

                // RESET FILTER
                $('#btnReset').on('click', function() {
                    clearTimeout(searchTimer);
                    $('#filterCari').val('');
                    $('#filterTanggal').val('');
                    $('#filterKondisi').val('');
                    $('#filterLimit').val('10');
                    table.search('')
                        .page.len(10)
                        .order([
                            [1, 'asc']
                        ]);

                    table.ajax.reload(null, true);
                });

                // RINCIAN PESANAN
                $(document).on('click', '.btn-rincian', function() {
                    const noPesanan = $(this).attr('data-pesanan');
                    const url = "{{ route('meta.pesanan.rincian', ':no_pesanan') }}"
                        .replace(':no_pesanan', encodeURIComponent(noPesanan));
                    window.location.href = url;
                });
            });
        </script>
    @endpush
@endsection
