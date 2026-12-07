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
                    <option value="all">Semua Editor</option>
                    @foreach ($user as $item)
                        <option value="{{ $item->id }}">{{ Str::title($item->name) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">Total Editor</small>
                            <span class="bg-primary-subtle text-primary rounded-3 p-2">
                                <i class="bi bi-people"></i>
                            </span>
                        </div>
                        <h3 class="fw-bold mb-1">{{$user->count()}}</h3>
                        <small class="text-muted">Editor terdaftar</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">Total Selesai</small>
                            <span class="bg-success-subtle text-success rounded-3 p-2">
                                <i class="bi bi-check-circle"></i>
                            </span>
                        </div>
                        <h3 class="fw-bold mb-1">{{$selesai}}</h3>
                        <small class="text-muted">Pekerjaan selesai</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">Total Belum Selesai</small>
                            <span class="bg-warning-subtle text-warning rounded-3 p-2">
                                <i class="bi bi-hourglass-split"></i>
                            </span>
                        </div>
                        <h3 class="fw-bold mb-1">{{$belumSelesai}}</h3>
                        <small class="text-muted">Pekerjaan belum diselesaikan</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">Editor Terbanyak</small>
                            <span class="bg-info-subtle text-info rounded-3 p-2">
                                <i class="bi bi-trophy"></i>
                            </span>
                        </div>
                        <h3 class="fw-bold mb-1">{{ Str::title($editorTerbanyak->editor->name ?? '-') }}</h3>
                        <small class="text-muted">{{$editorTerbanyak->total}} editan selesai</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- REKAP HARIAN --}}
        <div class="card border shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <span class="bg-primary-subtle text-primary rounded-3 p-2">
                            <i class="bi bi-calendar3 fs-5"></i>
                        </span>
                        <div>
                            <h6 class="fw-semibold mb-0">Rekap Harian Editor</h6>
                            <small class="text-muted">Jumlah pekerjaan selesai setiap tanggal.</small>
                        </div>
                    </div>
                    <span class="small text-muted" id="periodeLabel"></span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm align-middle text-center mb-0"
                        id="tableMonitoring">
                        <thead class="table-light" id="monitoringHead"></thead>
                        <tbody id="monitoringBody"></tbody>
                        <tfoot class="table-light fw-bold" id="monitoringFoot"></tfoot>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">
                <small class="text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    Klik angka untuk melihat detail pengerjaan editor.
                </small>
            </div>
        </div>

        {{-- RANKING EDITOR --}}
        <div class="row g-3">
            {{-- RANKING HARIAN --}}
            <div class="col-12 col-lg-5">
                <div class="card border shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-3">
                                <span class="bg-primary-subtle text-primary rounded-3 p-2">
                                    <i class="bi bi-calendar-check fs-5"></i>
                                </span>
                                <div>
                                    <h6 class="fw-semibold mb-0">Peringkat Editor Harian</h6>
                                    <small class="text-muted">Pekerjaan selesai per hari.</small>
                                </div>
                            </div>
                            <button type="button" class="btn btn-success btn-sm" id="verifikasiEditor">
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
                            <tbody>
                                <tr>
                                    <td class="text-center py-2">1</td>
                                    <td class="fw-semibold">Riko</td>
                                    <td class="text-end fw-semibold">45</td>
                                </tr>
                                <tr>
                                    <td class="text-center py-2">2</td>
                                    <td class="fw-semibold">Favian</td>
                                    <td class="text-end fw-semibold">40</td>
                                </tr>
                                <tr>
                                    <td class="text-center py-2">3</td>
                                    <td class="fw-semibold">Andika</td>
                                    <td class="text-end fw-semibold">32</td>
                                </tr>
                                <tr>
                                    <td class="text-center py-2">4</td>
                                    <td class="fw-semibold">Yazid</td>
                                    <td class="text-end fw-semibold">28</td>
                                </tr>
                                <tr>
                                    <td class="text-center py-2">5</td>
                                    <td class="fw-semibold">Ashar</td>
                                    <td class="text-end fw-semibold">20</td>
                                </tr>
                            </tbody>
                            <tfoot class="border-top">
                                <tr>
                                    <td colspan="2" class="fw-bold pt-3">Total Selesai</td>
                                    <td class="text-end fw-bold pt-3">165</td>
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
                            <span class="bg-warning-subtle text-warning rounded-3 p-2">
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
    <div class="modal fade" id="modalDetailEditor" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-semibold">Detail Pengerjaan Editor</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted">Nama Editor</td>
                                <td>:</td>
                                <td class="fw-semibold" id="detailNama">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Tanggal</td>
                                <td>:</td>
                                <td id="detailTanggal">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Total Selesai</td>
                                <td>:</td>
                                <td class="fw-bold text-success" id="detailJumlah">0</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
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

            // Filter Bulan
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

            // DATA DUMMY EDITOR
            const editors = [{
                    id: 1,
                    nama: 'Riko'
                },
                {
                    id: 2,
                    nama: 'Andika'
                },
                {
                    id: 3,
                    nama: 'Favian'
                },
                {
                    id: 4,
                    nama: 'Ashar'
                },
                {
                    id: 5,
                    nama: 'Yazid'
                }
            ];

            const formatNumber = value => Number(value).toLocaleString('id-ID');
            const modalDetail = bootstrap.Modal.getOrCreateInstance(
                document.getElementById('modalDetailEditor')
            );

            // GENERATE DATA DUMMY
            function generateData(year, month) {
                const totalDays = new Date(year, month, 0).getDate();
                const today = new Date();

                return editors.map(editor => {
                    const daily = [];

                    for (let day = 1; day <= totalDays; day++) {
                        const date = new Date(year, month - 1, day);
                        let jumlah = null;

                        if (date <= today) {
                            jumlah = date.getDay() === 0 ?
                                0 :
                                15 + ((editor.id * 17 + day * 13 + month * 7 + year) % 36);
                        }

                        daily.push(jumlah);
                    }

                    return {
                        ...editor,
                        daily: daily,
                        total: daily.reduce((sum, value) => sum + (value ?? 0), 0)
                    };
                });
            }

            // RENDER MONITORING
            function renderMonitoring() {
                const periode = $('#filterBulan').val();
                const filterEditor = $('#filterEditor').val();

                if (!periode) return;

                const [year, month] = periode.split('-').map(Number);
                const totalDays = new Date(year, month, 0).getDate();
                const periodeText = new Date(year, month - 1, 1)
                    .toLocaleDateString('id-ID', {
                        month: 'long',
                        year: 'numeric'
                    });

                $('#periodeLabel').text(periodeText);

                let data = generateData(year, month);

                if (filterEditor !== 'all') {
                    data = data.filter(editor => editor.id === Number(filterEditor));
                }

                // TABLE HEADER
                let header = `
                    <tr>
                        <th class="editor-name">Nama Editor</th>
                `;

                for (let day = 1; day <= totalDays; day++) {
                    const isSunday = new Date(year, month - 1, day).getDay() === 0;

                    header += `
                        <th class="${isSunday ? 'text-danger' : ''}">
                            ${String(day).padStart(2, '0')}
                        </th>
                    `;
                }

                header += '<th class="editor-total">Total</th></tr>';
                $('#monitoringHead').html(header);

                // TABLE BODY
                let body = '';
                const dailyTotals = Array(totalDays).fill(0);
                const dailyAvailable = Array(totalDays).fill(false);
                let grandTotal = 0;

                data.forEach(editor => {
                    body += `
                        <tr>
                            <td class="editor-name fw-semibold">${editor.nama}</td>
                    `;

                    editor.daily.forEach((jumlah, index) => {
                        if (jumlah !== null) {
                            dailyTotals[index] += jumlah;
                            dailyAvailable[index] = true;
                        }

                        body += `
                            <td>
                                ${jumlah === null
                                    ? '<span class="text-muted">-</span>'
                                    : jumlah === 0
                                        ? '<span class="text-muted">0</span>'
                                        : `<a href="#" class="day-value"
                                                                                                        data-nama="${editor.nama}"
                                                                                                        data-tanggal="${String(index + 1).padStart(2, '0')}/${String(month).padStart(2, '0')}/${year}"
                                                                                                        data-jumlah="${jumlah}">
                                                                                                        ${jumlah}
                                                                                                    </a>`
                                }
                            </td>
                        `;
                    });

                    grandTotal += editor.total;
                    body += `
                        <td class="editor-total fw-bold">
                            ${formatNumber(editor.total)}
                        </td>
                    </tr>`;
                });

                $('#monitoringBody').html(body);

                // TABLE FOOTER
                let footer = '<tr><td class="editor-name">Total</td>';

                dailyTotals.forEach((jumlah, index) => {
                    footer += `<td>${dailyAvailable[index] ? formatNumber(jumlah) : '-'}</td>`;
                });

                footer += `
                    <td class="editor-total">${formatNumber(grandTotal)}</td>
                </tr>`;

                $('#monitoringFoot').html(footer);

                // SUMMARY
                let workDays = 0;

                for (let day = 1; day <= totalDays; day++) {
                    const date = new Date(year, month - 1, day);

                    if (date <= new Date() && date.getDay() !== 0) {
                        workDays++;
                    }
                }

                const average = data.length && workDays ?
                    grandTotal / (data.length * workDays) :
                    0;

                const ranking = [...data].sort((a, b) => b.total - a.total);
                const top = ranking[0];

                $('#totalSelesai').text(formatNumber(grandTotal));
                $('#rataRata').text(average.toFixed(1));
                $('#topEditor').text(top?.total > 0 ? top.nama : '-');
                $('#topEditorTotal').text(`${formatNumber(top?.total ?? 0)} editan selesai`);

                // RENDER RANKING
                renderRanking(ranking);
            }

            // RANKING EDITOR
            function renderRanking(data) {
                const maxTotal = Math.max(...data.map(editor => editor.total), 1);
                let html = '';

                data.forEach((editor, index) => {
                    const percentage = editor.total / maxTotal * 100;

                    html += `
                        <div class="d-flex align-items-center gap-3 ${index === data.length - 1 ? '' : 'mb-3'}">
                            <span class="text-muted small fw-semibold">${index + 1}.</span>

                            <div class="rounded-circle bg-primary-subtle text-primary
                                d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width: 34px; height: 34px;">
                                ${editor.nama.charAt(0)}
                            </div>

                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small fw-semibold">${editor.nama}</span>
                                    <span class="small fw-semibold">
                                        ${formatNumber(editor.total)} editan
                                    </span>
                                </div>

                                <div class="progress" style="height: 7px;">
                                    <div class="progress-bar ${index === 0 ? 'bg-success' : 'bg-primary'}"
                                        style="width: ${percentage}%;">
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });

                $('#rankingEditor').html(html);
            }

            // FILTER
            $('#filterBulan, #filterEditor').on('change', renderMonitoring);

            // DETAIL EDITOR
            $(document).on('click', '.day-value', function(event) {
                event.preventDefault();

                $('#detailNama').text($(this).data('nama'));
                $('#detailTanggal').text($(this).data('tanggal'));
                $('#detailJumlah').text(`${$(this).data('jumlah')} editan`);

                modalDetail.show();
            });

            // INITIAL LOAD
            renderMonitoring();
        });
    </script>
@endpush
