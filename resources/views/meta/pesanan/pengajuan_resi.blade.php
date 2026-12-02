@extends('meta.layout.index')
@section('content')
    <div class="bg-white rounded-2 p-3 small">

        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <span class="bg-primary-subtle text-primary rounded px-2 py-1">
                    <i class="bi bi-truck"></i>
                </span>
                <h6 class="mb-0 fw-semibold">
                    Pengajuan Resi Pesanan
                </h6>
            </div>

            <div class="d-flex align-items-center gap-3">
                <small class="text-muted" id="tableInfo">
                    0 pesanan
                </small>
                <button type="button" class="btn btn-primary btn-sm" id="btnAjukanResi" disabled>
                    <i class="bi bi-send me-1"></i>
                    Ajukan Resi
                    <span id="selectedCount"></span>
                </button>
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
                    <label for="filterCS" class="form-label small text-muted mb-1">CS</label>
                    <select class="form-select form-select-sm" id="filterCS">
                        <option value="">Semua CS</option>
                        @foreach ($userCS as $cs)
                            <option value="{{ $cs->id }}">
                                {{ Str::title($cs->name) }}
                            </option>
                        @endforeach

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

                        <option value="10">10</option>
                        <option value="20" selected>20</option>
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

        <style>
            .filter-box {
                box-shadow: 0 0 8px rgba(0, 0, 0, 0.10);
            }
        </style>


        {{-- PESAN ERROR --}}
        <div class="alert alert-danger py-2 px-3 small d-none" id="tableError" role="alert">

        </div>


        {{-- TABLE PESANAN --}}
        <div>

            <table id="tablePengajuanResi" class="table table-sm table-hover align-middle w-100 mb-0">

                <thead class="table-light">

                    <tr class="small">

                        <th class="text-center py-2">

                            <input type="checkbox" class="form-check-input m-0" id="checkAll"
                                aria-label="Pilih semua pesanan pada halaman ini">

                        </th>

                        <th class="py-2">TANGGAL</th>

                        <th class="py-2">NO. PESANAN</th>

                        <th class="py-2">NAMA PEMBELI</th>

                        <th class="py-2">CS</th>

                        <th class="py-2">PEMBAYARAN</th>

                        <th class="py-2">PENGIRIMAN</th>

                        <th class="text-center py-2">AKSI</th>

                    </tr>

                </thead>

                <tbody></tbody>

            </table>

        </div>


        {{-- FOOTER & PAGINATION --}}
        <div class="d-flex justify-content-end mt-2">
            <nav aria-label="Pagination">

                <ul class="pagination pagination-sm gap-1 mb-0" id="paginationTable">
                </ul>

            </nav>

        </div>

    </div>


    {{-- MODAL PENGAJUAN RESI --}}
    <div class="modal fade" id="modalPengajuanResi" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-sm modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header py-2">

                    <h6 class="modal-title">
                        Pengajuan Resi
                    </h6>

                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup">
                    </button>

                </div>

                <div class="modal-body small">

                    <div class="text-muted mb-2">
                        Jumlah pesanan yang dipilih
                    </div>

                    <div class="bg-light border rounded p-3">

                        <span class="fs-5 fw-semibold" id="jumlahPengajuan">
                            0
                        </span>

                        <span class="text-muted">
                            pesanan
                        </span>

                    </div>

                    <div class="text-muted mt-3">
                        Pastikan informasi pesanan sudah benar
                        sebelum mengajukan resi.
                    </div>

                </div>

                <div class="modal-footer py-2">

                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">

                        Batal

                    </button>

                    <button type="button" class="btn btn-primary btn-sm" id="konfirmasiPengajuan">

                        <i class="bi bi-send me-1"></i>
                        Ajukan Resi

                    </button>

                </div>

            </div>

        </div>

    </div>


    {{-- MODAL RINCIAN PESANAN --}}
    <div class="modal fade" id="modalRincianResi" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-sm modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header py-2">

                    <h6 class="modal-title">
                        Rincian Pesanan
                    </h6>

                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup">
                    </button>

                </div>

                <div class="modal-body small">

                    <div class="text-muted mb-1">
                        Nomor Pesanan
                    </div>

                    <div class="fw-semibold" id="rincianNoPesanan">
                        -
                    </div>

                </div>

            </div>

        </div>

    </div>


    {{-- JAVASCRIPT --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const selectedIds = new Set();

            let searchTimer;


            // ==========================================
            // DATATABLE SERVER SIDE
            // ==========================================

            const table = $('#tablePengajuanResi').DataTable({

                processing: true,

                serverSide: true,

                searching: true,

                ordering: true,

                autoWidth: false,

                lengthChange: false,

                pageLength: 20,

                dom: 'rt',

                order: [
                    [1, 'desc']
                ],


                ajax: {

                    url: "{{ route('meta.pengajuan-resi.json') }}",

                    type: 'GET',

                    data: function(d) {

                        d.cs = $('#filterCS').val();

                        d.tanggal = $('#filterTanggal').val();

                        $('#tableError')
                            .addClass('d-none')
                            .text('');

                    },

                    error: function() {

                        $('#tableError')
                            .removeClass('d-none')
                            .text('Gagal memuat data pesanan. Silakan coba kembali.');

                    }

                },


                columns: [

                    {
                        data: 'checkbox',
                        name: 'checkbox',
                        orderable: false,
                        searchable: false,
                        className: 'text-center px-2 py-2'
                    },

                    {
                        data: 'tanggal',
                        name: 'tanggal',
                        searchable: false,
                        className: 'px-2 py-2'
                    },

                    {
                        data: 'no_pesanan',
                        name: 'no_pesanan',
                        className: 'px-2 py-2'
                    },

                    {
                        data: 'nama_pembeli',
                        name: 'nama_pembeli',
                        defaultContent: '-',
                        className: 'px-2 py-2'
                    },

                    {
                        data: 'nama_cs',
                        name: 'nama_cs',
                        orderable: false,
                        searchable: false,
                        className: 'px-2 py-2'
                    },

                    {
                        data: 'pembayaran',
                        name: 'pembayaran',
                        orderable: false,
                        searchable: false,
                        className: 'px-2 py-2'
                    },

                    {
                        data: 'pengiriman',
                        name: 'pengiriman',
                        orderable: false,
                        searchable: false,
                        className: 'px-2 py-2'
                    },

                    {
                        data: 'aksi',
                        name: 'aksi',
                        orderable: false,
                        searchable: false,
                        className: 'text-center px-2 py-2'
                    }

                ],


                language: {

                    processing: `
                        <div class="d-flex align-items-center justify-content-center gap-2 small">

                            <span class="spinner-border spinner-border-sm text-primary"></span>

                            Memuat data...

                        </div>
                    `,

                    emptyTable: 'Tidak ada pesanan yang perlu diajukan resi.',

                    zeroRecords: 'Pesanan tidak ditemukan.'

                },


                drawCallback: function() {

                    const api = this.api();

                    updateTableInfo(api);

                    renderPagination(api);

                    syncCheckbox();

                }

            });


            // ==========================================
            // SEARCH
            // ==========================================

            $('#filterCari').on('input', function() {

                const keyword = this.value;

                clearTimeout(searchTimer);

                searchTimer = setTimeout(function() {

                    clearSelection();

                    table.search(keyword).draw();

                }, 350);

            });


            // ==========================================
            // FILTER CS & TANGGAL
            // ==========================================

            $('#filterCS, #filterTanggal').on('change', function() {

                clearTimeout(searchTimer);

                clearSelection();

                table.search($('#filterCari').val()).draw();

            });


            // ==========================================
            // LIMIT DATA
            // ==========================================

            $('#filterLimit').on('change', function() {

                table.page.len(Number(this.value)).draw();

            });


            // ==========================================
            // RESET FILTER
            // ==========================================

            $('#btnReset').on('click', function() {

                clearTimeout(searchTimer);

                $('#filterCari').val('');

                $('#filterCS').val('');

                $('#filterTanggal').val('');

                $('#filterLimit').val('20');

                clearSelection();

                table.search('')
                    .page.len(20)
                    .order([
                        [1, 'desc']
                    ])
                    .draw();

            });


            // ==========================================
            // CHECKBOX INDIVIDUAL
            // ==========================================

            $('#tablePengajuanResi').on(
                'change',
                '.check-item',
                function() {

                    const id = String(this.value);

                    if (this.checked) {

                        selectedIds.add(id);

                    } else {

                        selectedIds.delete(id);

                    }

                    $(this).closest('tr')
                        .toggleClass('table-primary', this.checked);

                    updateSelection();

                }
            );


            // ==========================================
            // CHECK ALL HALAMAN AKTIF
            // ==========================================

            $('#checkAll').on('change', function() {

                const checked = this.checked;

                $('#tablePengajuanResi .check-item')
                    .each(function() {

                        const id = String(this.value);

                        this.checked = checked;

                        if (checked) {

                            selectedIds.add(id);

                        } else {

                            selectedIds.delete(id);

                        }

                        $(this).closest('tr')
                            .toggleClass('table-primary', checked);

                    });

                updateSelection();

            });


            // ==========================================
            // SINKRONISASI CHECKBOX
            // ==========================================

            function syncCheckbox() {

                $('#tablePengajuanResi .check-item')
                    .each(function() {

                        const checked = selectedIds.has(
                            String(this.value)
                        );

                        this.checked = checked;

                        $(this).closest('tr')
                            .toggleClass('table-primary', checked);

                    });

                updateSelection();

            }


            // ==========================================
            // UPDATE DATA TERPILIH
            // ==========================================

            function updateSelection() {

                const count = selectedIds.size;

                $('#selectedCount').text(
                    count > 0 ? '(' + count + ')' : ''
                );

                $('#btnAjukanResi').prop(
                    'disabled',
                    count === 0
                );

                const total = $('#tablePengajuanResi .check-item').length;

                const checked = $('#tablePengajuanResi .check-item:checked').length;

                $('#checkAll').prop({

                    checked: total > 0 && total === checked,

                    indeterminate: checked > 0 && checked < total

                });

            }


            // ==========================================
            // RESET CHECKBOX
            // ==========================================

            function clearSelection() {

                selectedIds.clear();

                syncCheckbox();

            }


            // ==========================================
            // INFORMASI JUMLAH DATA
            // ==========================================

            function updateTableInfo(api) {

                const info = api.page.info();

                const format = value =>
                    Number(value).toLocaleString('id-ID');

                const text = info.recordsDisplay > 0

                    ?
                    format(info.start + 1) +
                    '–' +
                    format(info.end) +
                    ' dari ' +
                    format(info.recordsDisplay) +
                    ' pesanan'

                    :
                    '0 pesanan';

                $('#tableInfo').text(text);

                $('#footerInfo').text(
                    'Menampilkan ' + text
                );

            }


            // ==========================================
            // PAGINATION BOOTSTRAP
            // ==========================================

            function renderPagination(api) {

                const info = api.page.info();

                const current = info.page + 1;
                const total = info.pages;

                const isFirst = current === 1;
                const isLast = current >= total;

                if (total <= 1) {
                    $('#paginationTable').empty();
                    return;
                }

                let html = '';

                // FUNCTION MEMBUAT TOMBOL
                function button(page, label, disabled = false, active = false) {

                    return `
                        <li class="page-item
                            ${disabled ? 'disabled' : ''}
                            ${active ? 'active' : ''}">

                            <button type="button"
                                class="page-link rounded-1 shadow-none p-0
                                d-flex align-items-center justify-content-center
                                ${active
                                    ? 'bg-primary text-white border-primary'
                                    : 'bg-white text-secondary'}"
                                style="width: 28px; height: 28px; font-size: 12px;"
                                data-page="${page}"
                                ${disabled ? 'disabled' : ''}
                                ${active ? 'aria-current="page"' : ''}>

                                ${label}

                            </button>

                        </li>
                    `;
                }

                // TITIK TIGA
                function dots() {
                    return `
                        <li class="page-item disabled">

                            <span class="page-link border-0 bg-transparent p-0
                                d-flex align-items-center justify-content-center"
                                style="width: 28px; height: 28px; font-size: 12px;">

                                ...

                            </span>

                        </li>
                    `;
                }

                // FIRST
                html += button('first', '&laquo;', isFirst);

                // PREVIOUS
                html += button('previous', '&lsaquo;', isFirst);


                // NOMOR HALAMAN
                const pages = new Set();

                pages.add(1);
                pages.add(total);

                if (total <= 5) {

                    for (let i = 1; i <= total; i++) {
                        pages.add(i);
                    }

                } else if (current <= 3) {

                    pages.add(2);
                    pages.add(3);

                } else if (current >= total - 2) {

                    pages.add(total - 2);
                    pages.add(total - 1);

                } else {

                    pages.add(current - 1);
                    pages.add(current);
                    pages.add(current + 1);

                }

                const sortedPages = [...pages].sort((a, b) => a - b);

                let previous = 0;

                sortedPages.forEach(function(page) {

                    if (previous && page - previous > 1) {
                        html += dots();
                    }

                    html += button(
                        page - 1,
                        page,
                        false,
                        page === current
                    );

                    previous = page;

                });


                // NEXT
                html += button('next', '&rsaquo;', isLast);

                // LAST
                html += button('last', '&raquo;', isLast);

                $('#paginationTable').html(html);

            }

            // ==========================================
            // CLICK PAGINATION
            // ==========================================

            $('#paginationTable').on('click', 'button.page-link', function() {

                if (this.disabled) {
                    return;
                }

                const page = $(this).attr('data-page');

                if (['first', 'previous', 'next', 'last'].includes(page)) {

                    table.page(page).draw('page');

                } else {

                    table.page(Number(page)).draw('page');

                }

            });


            // ==========================================
            // MODAL AJUKAN RESI
            // ==========================================

            $('#btnAjukanResi').on('click', function() {

                if (!selectedIds.size) {

                    return;

                }

                $('#jumlahPengajuan').text(
                    selectedIds.size
                );

                bootstrap.Modal.getOrCreateInstance(

                    document.getElementById('modalPengajuanResi')

                ).show();

            });


            // ==========================================
            // KONFIRMASI PENGAJUAN RESI
            // ==========================================

            $('#konfirmasiPengajuan').on('click', function() {

                const ids = Array.from(selectedIds);

                if (!ids.length) {

                    return;

                }

                // Sambungkan ke route POST pengajuan resi.
                // Untuk sementara hanya menampilkan ID terpilih.

                console.log('Pesanan dipilih:', ids);

                alert('Endpoint pengajuan resi belum dihubungkan.');

            });


            // ==========================================
            // MODAL RINCIAN
            // ==========================================

            $('#tablePengajuanResi').on(
                'click',
                '.btn-rincian',
                function() {

                    const noPesanan = $(this).attr('data-pesanan');

                    $('#rincianNoPesanan').text(noPesanan);

                    bootstrap.Modal.getOrCreateInstance(

                        document.getElementById('modalRincianResi')

                    ).show();

                }
            );

        });
    </script>
@endsection
