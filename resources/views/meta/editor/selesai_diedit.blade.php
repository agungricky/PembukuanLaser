@extends('meta.layout.index')

@section('content')
    <div class="bg-white border rounded-3 px-3 py-2 mb-3">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <i class="bi bi-check2-circle text-success fs-5"></i>
            <span class="small fw-semibold">Pekerjaan Editor:</span>
            <span class="badge bg-success">Selesai Diedit</span>
        </div>
    </div>

    <div class="bg-white rounded-2 p-3 small">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
            <div class="d-flex align-items-center gap-2">
                <span class="bg-success-subtle text-success rounded px-2 py-1">
                    <i class="bi bi-calendar-check"></i>
                </span>
                <div>
                    <h6 class="mb-0 fw-semibold">Daftar Pesanan Diselesaikan</h6>
                    <small class="text-muted">Rincian pesanan yang sudah selesai.</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-nowrap">
                <select class="form-select form-select-sm completed-limit w-auto" id="filterLimit"
                    aria-label="Jumlah tanggal per halaman">
                    <option value="6" selected>6 / halaman</option>
                    <option value="12">12 / halaman</option>
                    <option value="24">24 / halaman</option>
                    <option value="48">48 / halaman</option>
                </select>
                <div class="input-group input-group-sm completed-search w-auto">
                    <span class="input-group-text bg-white border-end-0 text-secondary">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="date" class="form-control border-start-0 ps-0" id="filterTanggal" autocomplete="off">
                </div>
            </div>
        </div>

        <div class="alert alert-danger py-2 px-3 small d-none" id="tableError" role="alert"></div>

        <div class="meta-table-wrap">
            <div class="meta-table-loading" id="tableLoading" role="status" aria-live="polite">
                <div class="meta-table-loading-card">
                    <span class="meta-table-loading-spinner" aria-hidden="true"></span>
                    <span>Memuat tanggal penyelesaian...</span>
                </div>
            </div>

            {{-- DataTables tetap menjadi sumber data, tetapi hasilnya dirender sebagai kartu. --}}
            <div id="dateCards" class="row g-3"></div>

            <table id="tableDataSource" class="d-none" aria-hidden="true">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jumlah</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
            <small class="text-muted" id="footerInfo">Menampilkan 0 tanggal</small>
            <nav aria-label="Pagination">
                <ul class="pagination pagination-sm gap-1 mb-0" id="paginationTable"></ul>
            </nav>
        </div>
    </div>

    @push('styles')
        <style>
            .completed-search {
                width: min(100%, 230px);
            }

            .completed-limit {
                width: 112px;
            }

            .completed-card {
                height: 100%;
                border: 1px solid #e9ecef;
                border-radius: 14px;
                background: linear-gradient(145deg, #ffffff 0%, #f8fbff 100%);
                transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
            }

            .completed-card:hover {
                transform: translateY(-2px);
                border-color: rgba(25, 135, 84, .35);
                box-shadow: 0 .5rem 1.25rem rgba(30, 60, 90, .10);
            }

            .completed-card-icon {
                width: 42px;
                height: 42px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border-radius: 12px;
                font-size: 1.15rem;
            }

            .completed-card-date {
                letter-spacing: .01em;
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            $(document).ready(function() {
                const $table = $('#tableDataSource');
                const $tableWrap = $('.meta-table-wrap');
                const $tableLoading = $('#tableLoading');
                const $tableError = $('#tableError');
                const $cards = $('#dateCards');

                function setTableLoading(isLoading) {
                    $tableLoading.toggleClass('is-hidden', !isLoading);
                    $tableLoading.attr('aria-hidden', String(!isLoading));
                    $tableWrap.attr('aria-busy', String(isLoading));
                }

                function escapeHtml(value) {
                    return $('<div>').text(value ?? '-').html();
                }

                function formatTanggal(value) {
                    if (!value) return '-';

                    const tanggal = new Date(`${value}T00:00:00`);
                    if (Number.isNaN(tanggal.getTime())) return escapeHtml(value);

                    return tanggal.toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric'
                    });
                }

                function renderCards(api) {
                    const rows = api.rows({
                        page: 'current'
                    }).data().toArray();

                    if (!rows.length) {
                        $cards.html(`
                            <div class="col-12">
                                <div class="text-center text-muted py-5">
                                    <i class="bi bi-calendar2-x fs-1 d-block mb-2"></i>
                                    Belum ada pesanan yang diselesaikan.
                                </div>
                            </div>
                        `);
                        return;
                    }

                    $cards.html(rows.map(function(row) {
                        return `
                            <div class="col-xl-4 col-md-6">
                                <article class="completed-card p-3">
                                    <div class="d-flex justify-content-between align-items-start gap-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="completed-card-icon bg-success-subtle text-success">
                                                <i class="bi bi-calendar3"></i>
                                            </span>
                                            <div>
                                                <div class="text-muted small">Tanggal penyelesaian</div>
                                                <div class="completed-card-date fw-bold fs-5">
                                                    ${formatTanggal(row.tanggal)}
                                                </div>
                                            </div>
                                        </div>
                                        <span class="badge bg-success-subtle text-success-emphasis rounded-pill">
                                            Selesai
                                        </span>
                                    </div>

                                    <div class="d-flex align-items-center justify-content-between gap-2 mt-4 pt-3 border-top">
                                        <div class="text-muted">
                                            <i class="bi bi-box-seam me-1"></i>
                                            ${Number(row.jumlah).toLocaleString('id-ID')} perproduk
                                        </div>
                                        <a href="${escapeHtml(row.detail_url)}" class="btn btn-sm btn-success">
                                            <i class="bi bi-arrow-right me-1"></i>
                                            Lihat Detail
                                        </a>
                                    </div>
                                </article>
                            </div>
                        `;
                    }).join(''));
                }

                const table = $table.DataTable({
                    processing: false,
                    serverSide: false,
                    searching: true,
                    ordering: false,
                    autoWidth: false,
                    lengthChange: false,
                    pageLength: 6,
                    layout: {
                        topStart: null,
                        topEnd: null,
                        bottomStart: null,
                        bottomEnd: null
                    },
                    ajax: {
                        url: "{{ route('meta.editor.selesaiDiedit.json') }}",
                        type: 'GET',
                        beforeSend: function() {
                            setTableLoading(true);
                            $tableError.addClass('d-none').text('');
                        },
                        error: function(xhr) {
                            setTableLoading(false);
                            $tableError.removeClass('d-none').text(
                                xhr.responseJSON?.message || 'Gagal memuat tanggal penyelesaian.'
                            );
                        }
                    },
                    columns: [{
                            data: 'tanggal',
                            name: 'tanggal'
                        },
                        {
                            data: 'jumlah',
                            name: 'jumlah'
                        },
                        {
                            data: 'detail_url',
                            name: 'detail_url'
                        }
                    ],
                    language: {
                        emptyTable: 'Belum ada pesanan yang diselesaikan.',
                        zeroRecords: 'Tanggal penyelesaian tidak ditemukan.'
                    },
                    drawCallback: function() {
                        const api = this.api();
                        const info = api.page.info();
                        const mulai = info.recordsDisplay === 0 ? 0 : info.start + 1;
                        const format = value => Number(value).toLocaleString('id-ID');

                        renderCards(api);
                        $('#footerInfo').text(
                            `Menampilkan ${format(mulai)} - ${format(info.end)} dari ${format(info.recordsDisplay)} tanggal`
                        );
                        setTableLoading(false);
                        renderPagination(api, '#paginationTable');
                    }
                });

                $('#filterTanggal').on('input', function() {
                    table.search($(this).val()).draw();
                });

                $('#filterLimit').on('change', function() {
                    table.page.len(Number($(this).val())).draw();
                });
            });
        </script>
    @endpush
@endsection
