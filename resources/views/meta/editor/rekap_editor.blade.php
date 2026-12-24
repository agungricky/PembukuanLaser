@extends('meta.layout.index')
@section('content')
    <div class="container-fluid py-3">

        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h5 class="fw-bold mb-1">Monitoring Editor</h5>
                <small class="text-muted">Pantau produktivitas dan penyelesaian pekerjaan setiap editor.</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <input type="text" class="form-control form-control-sm w-auto" id="filterBulan"
                    value="{{ now()->format('Y-m') }}" style="cursor: pointer;" readonly>
                <select class="form-select form-select-sm w-auto" id="filterEditor">
                    <option value="">Semua Editor</option>
                    @foreach ($user as $item)
                        <option value="{{ $item->id }}">{{ Str::title($item->name) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- CARD --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">Total Editor</small>
                            <span class="bg-primary-subtle text-primary rounded-3 p-2 d-inline-flex align-items-center justify-content-center lh-1 align-self-center">
                                <i class="bi bi-people"></i>
                            </span>
                        </div>
                        <h3 class="fw-bold mb-1" id="totalEditor">-</h3>
                        <small class="text-muted">Editor terdaftar</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">Total Selesai</small>
                            <span class="bg-success-subtle text-success rounded-3 p-2 d-inline-flex align-items-center justify-content-center lh-1 align-self-center">
                                <i class="bi bi-check-circle"></i>
                            </span>
                        </div>
                        <h3 class="fw-bold mb-1" id="totalSelesai">-</h3>
                        <small class="text-muted">Pekerjaan selesai</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">Total Belum Selesai</small>
                            <span class="bg-warning-subtle text-warning rounded-3 p-2 d-inline-flex align-items-center justify-content-center lh-1 align-self-center">
                                <i class="bi bi-hourglass-split"></i>
                            </span>
                        </div>
                        <h3 class="fw-bold mb-1" id="belumSelesai">-</h3>
                        <small class="text-muted">Pekerjaan belum diselesaikan</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">Editor Terbanyak</small>
                            <span class="bg-info-subtle text-info rounded-3 p-2 d-inline-flex align-items-center justify-content-center lh-1 align-self-center">
                                <i class="bi bi-trophy"></i>
                            </span>
                        </div>
                        <h3 class="fw-bold mb-1" id="editorTerbanyak">-</h3>
                        <small class="text-muted" id="totalEditorTerbanyak">-</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- REKAP HARIAN --}}
        <div class="card border shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <span
                            class="bg-primary-subtle text-primary rounded-3 p-2 d-inline-flex align-items-center justify-content-center lh-1 align-self-center">
                            <i class="bi bi-calendar3 fs-5"></i>
                        </span>
                        <div>
                            <h6 class="fw-semibold mb-0">Rekap Harian Editor</h6>
                            <small class="text-muted">Jumlah pekerjaan selesai setiap tanggal.</small>
                        </div>
                    </div>
                    <span class="small text-muted" id="periodeLabel">
                        {{ $ringkasan->periode->translatedFormat('F Y') }}
                    </span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm align-middle text-center mb-0"
                        id="tableMonitoring">
                        <thead class="table-light" id="monitoringHead">
                            <tr>
                                <th class="editor-name">Nama Editor</th>
                                @for ($i = 1; $i <= $ringkasan->rekapHarian->jumlahHari; $i++)
                                    <th class="{{ $ringkasan->periode->copy()->day($i)->isSunday() ? 'text-danger' : '' }}">
                                        {{ sprintf('%02d', $i) }}
                                    </th>
                                @endfor
                                <th class="editor-total">Total</th>
                            </tr>
                        </thead>
                        <tbody id="monitoringBody">
                            @forelse ($ringkasan->rekapHarian->data as $editor)
                                <tr>
                                    <td class="editor-name fw-semibold">
                                        {{ Str::title($editor->nama) }}
                                    </td>
                                    @foreach ($editor->harian as $hari => $total)
                                        <td class="{{ $total > 0 ? 'text-primary' : 'text-muted' }}">
                                            {{ $total ?? '-' }}
                                        </td>
                                    @endforeach
                                    <td class="editor-total fw-bold">
                                        {{ $editor->total }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $ringkasan->rekapHarian->jumlahHari + 2 }}" class="text-muted py-4">
                                        Tidak ada data editor.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light fw-bold" id="monitoringFoot">
                            <tr>
                                <td class="editor-name">Total</td>
                                @foreach ($ringkasan->rekapHarian->totalHarian as $total)
                                    <td class="{{ $total > 0 ? '' : 'text-muted' }}">
                                        {{ $total ?? '-' }}
                                    </td>
                                @endforeach
                                <td class="editor-total">
                                    {{ $ringkasan->rekapHarian->totalBulanan }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">
                <small class="text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    Data berdasarkan laporan harian yang telah diverifikasi.
                </small>
            </div>
        </div>

        {{-- RANKING EDITOR --}}
        <div class="row g-3">
            {{-- Laporan Harian --}}
            <div class="col-12 col-lg-5">
                <div class="card border shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-3">
                                <span class="bg-primary-subtle text-primary rounded-3 p-2 d-inline-flex align-items-center justify-content-center lh-1 align-self-center">
                                    <i class="bi bi-calendar-check fs-5"></i>
                                </span>
                                <div>
                                    <h6 class="fw-semibold mb-0">Laporan Editor Harian</h6>
                                    <small class="text-muted">Pekerjaan selesai per hari.</small>
                                </div>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm" id="kirimLaporan"
                                @disabled($laporan || !now('Asia/Jakarta')->gt(today('Asia/Jakarta')->setHour(15)))>
                                <i class="bi bi-patch-check me-1"></i>
                                Verifikasi
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <table class="table table-borderless table-sm align-middle small mb-0">
                            <thead>
                                <tr>
                                    <th class="text-muted fw-normal text-center" width="40">No.</th>
                                    <th class="text-muted fw-normal">Nama Editor</th>
                                    <th class="text-muted fw-normal text-end">Selesai</th>
                                </tr>
                            </thead>
                            <tbody id="laporanHarian">
                            </tbody>
                            <tfoot class="border-top">
                                <tr>
                                    <td colspan="2" class="fw-bold pt-3">Total Selesai</td>
                                    <td class="text-end fw-bold pt-3" id="totalLaporanHarian">0</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            {{-- RANKING BULANAN --}}
            <div class="col-12 col-lg-7">
                <div class="card border shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="bg-warning-subtle text-warning rounded-3 p-2 d-inline-flex align-items-center justify-content-center lh-1 align-self-center">
                                <i class="bi bi-trophy fs-5"></i>
                            </span>
                            <div>
                                <h6 class="fw-semibold mb-0">Peringkat Editor Bulanan</h6>
                                <small class="text-muted">Berdasarkan jumlah pekerjaan yang diselesaikan.</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body" id="rankingEditor"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL DETAIL --}}
    <div class="modal fade modal-detail-editor" id="modalDetailEditor" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h6 class="modal-title fw-semibold">Detail Perproduk Editor</h6>
                        <small class="text-muted">
                            <span id="detailNama">-</span> · <span id="detailTanggal">-</span> ·
                            <span id="detailJumlah">0 editan</span>
                        </small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table id="tableDetailEditor" class="table table-sm table-hover align-middle mb-0 w-100">
                            <thead class="table-light">
                                <tr class="small">
                                    <th>BATAS KIRIM</th>
                                    <th>NO. PESANAN</th>
                                    <th>PRODUK</th>
                                    <th>VARIASI</th>
                                    <th>SKU / KATEGORI</th>
                                    <th class="text-center">QTY</th>
                                    <th>CS</th>
                                    <th class="text-center">JENIS</th>
                                    <th class="text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        #modalDetailEditor .modal-dialog {
            min-height: calc(100vh - 1rem);
        }

        #modalDetailEditor .modal-content {
            background: #fff;
            color: #212529;
            border: 1px solid rgba(0, 0, 0, .12);
            border-radius: 1rem;
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, .2);
            overflow: hidden;
        }

        #modalDetailEditor .modal-header,
        #modalDetailEditor .modal-footer {
            border-color: #dee2e6;
        }

        #modalDetailEditor .table {
            --bs-table-bg: #fff;
            --bs-table-color: #212529;
            --bs-table-hover-bg: #f8f9fa;
            --bs-table-hover-color: #212529;
            margin-bottom: 0;
        }

        #modalDetailEditor .table-light {
            --bs-table-bg: #f8f9fa;
            --bs-table-color: #212529;
        }

        #modalDetailEditor .table > :not(caption) > * > * {
            border-color: #dee2e6;
        }

            #modalDetailEditor .dt-container .dt-layout-row {
                align-items: center;
                margin: 0;
                padding: .35rem .75rem;
                gap: .4rem;
            }

            #modalDetailEditor .dt-container .dt-layout-cell {
                padding: 0;
            }

            #modalDetailEditor .dt-container .dt-length,
            #modalDetailEditor .dt-container .dt-search,
            #modalDetailEditor .dt-container .dt-info {
                color: #212529;
                font-size: .8rem;
            }

            #modalDetailEditor .dt-container .dt-search input,
            #modalDetailEditor .dt-container .dt-length select {
                border: 1px solid #ced4da;
                border-radius: .375rem;
                padding: .25rem .5rem;
                color: #212529;
                background: #fff;
            }

            #modalDetailEditor .dt-container .dt-search label,
            #modalDetailEditor .dt-container .dt-length label {
                margin-bottom: 0;
            }

            #modalDetailEditor .dt-container .dt-info {
                padding-top: 0;
            }

            #modalDetailEditor .dt-container .dt-paging {
                margin-top: 0;
            }

            #modalDetailEditor .dt-container .dt-paging .dt-paging-button {
                background: #0d6efd !important;
                border-color: #0d6efd !important;
                color: #fff !important;
            }

            #modalDetailEditor .dt-container .dt-paging .dt-paging-button:hover,
            #modalDetailEditor .dt-container .dt-paging .dt-paging-button.current {
                background: #084298 !important;
                border-color: #084298 !important;
                color: #fff !important;
            }

        #tableMonitoring {
            font-size: .8rem;
            white-space: nowrap;
        }

        #tableMonitoring th,
        #tableMonitoring td {
            min-width: 45px;
            padding: .75rem .5rem;
        }

        #tableMonitoring .editor-name {
            position: sticky;
            left: 0;
            min-width: 130px;
            background: #fff;
            text-align: left;
            z-index: 2;
        }

        #tableMonitoring .editor-total {
            position: sticky;
            right: 0;
            min-width: 75px;
            background: #f8f9fa;
            z-index: 2;
        }

        #tableMonitoring thead .editor-name,
        #tableMonitoring tfoot .editor-name {
            background: #f8f9fa;
        }

        #tableMonitoring .day-value {
            color: #0866ff;
            text-decoration: none;
            font-weight: 500;
            cursor: pointer;
        }

        #tableMonitoring .day-value:hover {
            text-decoration: underline;
        }

        /* Filter Bulan */
        .month-picker .calendar-table tbody,
        .month-picker .calendar-table thead tr:nth-child(2) {
            display: none !important;
        }

        .month-picker .monthselect,
        .month-picker .yearselect {
            font-weight: normal !important;
        }
    </style>
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {
            let laporanHarian = [];

            const formatNumber = value => Number(value ?? 0).toLocaleString('id-ID');
            const formatName = value => String(value ?? '-')
                .trim()
                .toLocaleLowerCase('id-ID')
                .replace(/(^|\s)\p{L}/gu, letter => letter.toLocaleUpperCase('id-ID'));
            const escapeHtml = value => $('<div>').text(value ?? '').html();
            let detailTable = null;
            let detailFilter = {};

            function renderDetailDate(data, type) {
                if (!data) return type === 'display' ? '<span class="text-muted">-</span>' : '';
                if (type !== 'display') return data;
                return new Date(`${data}T00:00:00`).toLocaleDateString('id-ID');
            }

            function loadEditorDetail(editorId, nama, tanggal, jumlah) {
                detailFilter = {
                    editor: editorId,
                    tanggal: moment(tanggal, 'DD/MM/YYYY').format('YYYY-MM-DD')
                };

                $('#detailNama').text(nama);
                $('#detailTanggal').text(tanggal);
                $('#detailJumlah').text(`${formatNumber(jumlah)} editan`);
                const rincianBaseUrl = @json(url('/meta/editor/rincian'));

                if (!detailTable) {
                    detailTable = $('#tableDetailEditor').DataTable({
                        processing: true,
                        serverSide: false,
                        searching: true,
                        ordering: true,
                        autoWidth: false,
                        lengthChange: true,
                        pageLength: 10,
                        lengthMenu: [10, 25, 50, 100],
                        layout: {
                            topStart: 'pageLength',
                            topEnd: 'search',
                            bottomStart: 'info',
                            bottomEnd: 'paging'
                        },
                        ajax: {
                            url: "{{ route('meta.editor.ringkasanLeader.detail.json') }}",
                            type: 'GET',
                            data: function(data) {
                                data.editor = detailFilter.editor;
                                data.tanggal = detailFilter.tanggal;
                            },
                            error: function(xhr) {
                                $('#tableDetailEditor tbody').html(`<tr><td colspan="9" class="text-center text-danger py-4">${escapeHtml(xhr.responseJSON?.message ?? 'Detail perproduk gagal dimuat.')}</td></tr>`);
                            }
                        },
                        columns: [{
                                data: 'batas_kirim_at',
                                name: 'batas_kirim_at',
                                className: 'px-2 py-2 text-center text-nowrap',
                                render: renderDetailDate
                            },
                            {
                                data: 'no_pesanan',
                                name: 'no_pesanan',
                                className: 'px-2 py-2 fw-bold text-nowrap'
                            },
                            {
                                data: 'nama_produk',
                                name: 'nama_produk',
                                className: 'px-2 py-2',
                                render: escapeHtml
                            },
                            {
                                data: 'variasi',
                                name: 'variasi',
                                defaultContent: '-',
                                className: 'px-2 py-2'
                            },
                            {
                                data: null,
                                name: 'sku',
                                className: 'px-2 py-2',
                                render: function(data, type, row) {
                                    const sku = row.sku || '-';
                                    const kategori = row.kategori || 'Belum Punya Kategori';
                                    if (type !== 'display') return `${sku} ${kategori}`;
                                    return `<div class="fw-semibold text-nowrap">${escapeHtml(sku)}</div><small class="text-muted">${escapeHtml(kategori)}</small>`;
                                }
                            },
                            {
                                data: 'jumlah',
                                name: 'jumlah',
                                className: 'text-center px-2 py-2'
                            },
                            {
                                data: 'cs',
                                name: 'cs',
                                defaultContent: '-',
                                className: 'px-2 py-2 text-capitalize'
                            },
                            {
                                data: 'sku',
                                name: 'sku',
                                orderable: false,
                                className: 'px-2 py-2 text-center',
                                render: function(data) {
                                    return String(data ?? '').trim().toUpperCase().endsWith('C')
                                        ? '<span class="badge bg-primary">CUSTOM</span>'
                                        : '<span class="badge bg-success">NON CUSTOM</span>';
                                }
                            },
                            {
                                data: 'id_per_produk',
                                name: 'id_per_produk',
                                orderable: false,
                                searchable: false,
                                className: 'text-center px-2 py-2',
                                render: function(data) {
                                    const url = `${rincianBaseUrl}/${encodeURIComponent(data)}`;
                                    return `<a href="${url}" class="btn btn-sm btn-outline-primary text-nowrap">
                                        <i class="bi bi-file-earmark-text me-1"></i>Rincian
                                    </a>`;
                                }
                            }
                        ],
                        language: {
                            emptyTable: 'Tidak ada perproduk pada tanggal ini.',
                            zeroRecords: 'Perproduk tidak ditemukan.'
                        }
                    });
                } else {
                    detailTable.ajax.reload(null, false);
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailEditor')).show();
            }

            function renderMonitoring(rekap, periode) {
                const bulan = moment(periode);
                const jumlahHari = Number(rekap?.jumlahHari ?? bulan.daysInMonth());
                const editors = rekap?.data ?? [];
                const totalHarian = rekap?.totalHarian ?? [];

                $('#periodeLabel').text(bulan.format('MMMM YYYY'));

                let header = '<tr><th class="editor-name">Nama Editor</th>';
                for (let hari = 1; hari <= jumlahHari; hari++) {
                    const tanggal = bulan.clone().date(hari);
                    header +=
                        `<th class="${tanggal.day() === 0 ? 'text-danger' : ''}">${String(hari).padStart(2, '0')}</th>`;
                }
                $('#monitoringHead').html(header + '<th class="editor-total">Total</th></tr>');

                let body = '';
                editors.forEach(editor => {
                    const namaEditor = formatName(editor.nama);
                    body += `<tr><td class="editor-name fw-semibold">${escapeHtml(namaEditor)}</td>`;
                    for (let hari = 1; hari <= jumlahHari; hari++) {
                        const nilai = editor.harian?.[hari] ?? null;
                        const isi = nilai === null ?
                            '<span class="text-muted">-</span>' :
                            Number(nilai) > 0 ?
                             `<a href="#" class="day-value" data-editor-id="${editor.id}" data-nama="${escapeHtml(namaEditor)}" data-tanggal="${bulan.clone().date(hari).format('DD/MM/YYYY')}" data-jumlah="${nilai}">${formatNumber(nilai)}</a>` :
                            '<span class="text-muted">0</span>';
                        body += `<td>${isi}</td>`;
                    }
                    body += `<td class="editor-total fw-bold">${formatNumber(editor.total)}</td></tr>`;
                });

                if (!body) {
                    body =
                        `<tr><td colspan="${jumlahHari + 2}" class="text-muted py-4">Tidak ada data editor.</td></tr>`;
                }
                $('#monitoringBody').html(body);

                let footer = '<tr><td class="editor-name">Total</td>';
                for (let hari = 1; hari <= jumlahHari; hari++) {
                    const nilai = totalHarian[hari] ?? null;
                    footer +=
                        `<td class="${nilai === null ? 'text-muted' : ''}">${nilai === null ? '-' : formatNumber(nilai)}</td>`;
                }
                $('#monitoringFoot').html(
                    `${footer}<td class="editor-total">${formatNumber(rekap?.totalBulanan)}</td></tr>`);
            }

            function renderRanking(rekap) {
                const editors = [...(rekap?.data ?? [])].sort((a, b) => Number(b.total) - Number(a.total));
                const maxTotal = Math.max(...editors.map(editor => Number(editor.total)), 1);

                if (!editors.length) {
                    $('#rankingEditor').html(
                        '<div class="text-muted text-center py-4">Tidak ada data editor.</div>');
                    return;
                }

                const html = editors.map((editor, index) => {
                    const total = Number(editor.total);
                    const percentage = total / maxTotal * 100;
                    return `<div class="d-flex align-items-center gap-3 ${index === editors.length - 1 ? '' : 'mb-3'}">
                        <span class="text-muted small fw-semibold">${index + 1}.</span>
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                            ${escapeHtml(formatName(editor.nama).charAt(0).toUpperCase())}
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold">${escapeHtml(formatName(editor.nama))}</span>
                                <span class="small fw-semibold">${formatNumber(total)} editan</span>
                            </div>
                            <div class="progress" style="height: 7px;">
                                <div class="progress-bar ${index === 0 ? 'bg-success' : 'bg-primary'}" style="width: ${percentage}%;"></div>
                            </div>
                        </div>
                    </div>`;
                }).join('');

                $('#rankingEditor').html(html);
            }

            // Tampilan Filter Bulan
            $('#filterBulan').daterangepicker({
                singleDatePicker: true,
                showDropdowns: true,
                autoUpdateInput: false,
                startDate: moment().startOf('month'),
                minYear: moment().year() - 2,
                maxYear: moment().year(),
                locale: {
                    format: 'YYYY-MM',
                    applyLabel: 'Pilih',
                    cancelLabel: 'Batal',
                    monthNames: [
                        'Januari', 'Februari', 'Maret', 'April',
                        'Mei', 'Juni', 'Juli', 'Agustus',
                        'September', 'Oktober', 'November', 'Desember'
                    ]
                }
            });
            $('#filterBulan').data('daterangepicker').container.addClass('month-picker');
            $('#filterBulan').on('show.daterangepicker', function(e, picker) {
                picker.container.find('.monthselect, .yearselect').addClass('fw-normal');
                picker.container.find('.calendar-table thead tr:nth-child(2), .calendar-table tbody')
                    .hide();
            });
            $('#filterBulan').on('apply.daterangepicker', function(e, picker) {
                const bulan = +picker.container.find('.monthselect').val();
                const tahun = +picker.container.find('.yearselect').val();
                $(this).val(moment([tahun, bulan, 1]).format('YYYY-MM')).trigger('change');
            });

            // Filter Bulan dan Editor
            $('#filterBulan, #filterEditor').on('change', function() {
                $.ajax({
                    url: "{{ route('meta.editor.ringkasanLeader.json') }}",
                    type: 'GET',
                    data: {
                        bulan: $('#filterBulan').val(),
                        editor: $('#filterEditor').val()
                    },
                    success: function(response) {
                        // Card Statistik
                        const card = response.card;
                        $('#totalEditor').text(card.user.length);
                        $('#totalSelesai').text(card.selesai.length);
                        $('#belumSelesai').text(card.belumSelesai.length);
                        $('#editorTerbanyak').addClass('text-capitalize').text(card
                            .editorTerbanyak?.editor?.name ?? '-');
                        $('#totalEditorTerbanyak').text((card.editorTerbanyak?.total ?? 0) +
                            ' Editan');

                        laporanHarian = response.laporanHarian ?? [];
                        let html = [];
                        let total = 0;
                        $.each(laporanHarian, function(index, item) {
                            total += Number(item.total);
                            html.push(`
                                <tr>
                                    <td class="text-center py-2">${index + 1}</td>
                                    <td class="fw-semibold">${escapeHtml(formatName(item.nama))}</td>
                                    <td class="text-end fw-semibold">${Number(item.total)}</td>
                                </tr>
                            `);
                        });

                        $('#laporanHarian').html(html.join(''));
                        $('#totalLaporanHarian').text(total);
                        renderMonitoring(response.rekapHarian, response.periode);
                        renderRanking(response.rekapHarian);
                    },
                    error: function(xhr) {
                        console.error(xhr.responseJSON ?? xhr.responseText);
                        $('#rankingEditor').html(
                            '<div class="text-danger text-center py-4">Data ringkasan gagal dimuat.</div>'
                            );
                    }
                });
            });
            $('#filterBulan').trigger('change');

            $(document).on('click', '.day-value', function(event) {
                event.preventDefault();
                loadEditorDetail(
                    $(this).data('editor-id'),
                    $(this).data('nama'),
                    $(this).data('tanggal'),
                    $(this).data('jumlah')
                );
            });

            // Kirim Laporan Harian
            $('#kirimLaporan').on('click', function() {
                Swal.fire({
                    title: 'Kirim Laporan?',
                    text: 'Pastikan data pengerjaan editor hari ini sudah benar.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Kirim',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#198754',
                    cancelButtonColor: '#6c757d',
                    reverseButtons: true
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        type: "POST",
                        url: "{{ route('meta.editor.ringkasanLeader.create') }}",
                        data: {
                            _token: "{{ csrf_token() }}",
                            laporan: laporanHarian
                        },
                        dataType: "json",
                        beforeSend: function() {
                            Swal.fire({
                                title: 'Mengirim Laporan...',
                                allowOutsideClick: false,
                                allowEscapeKey: false,
                                didOpen: () => Swal.showLoading()
                            });
                        },
                        success: function(response) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: response.message ??
                                    'Laporan harian berhasil disimpan.',
                                confirmButtonColor: '#198754',
                                allowOutsideClick: false,
                                allowEscapeKey: false
                            }).then(() => {
                                window.location.reload();
                            });
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: xhr.responseJSON?.message ??
                                    'Terjadi kesalahan saat mengirim laporan.',
                                confirmButtonColor: '#dc3545'
                            });
                        }
                    });
                });
            });
        });
    </script>
@endpush
