@extends('meta.layout.index')

@section('content')
    <div class="bg-white border rounded-3 px-3 py-2 mb-3 d-flex align-items-center justify-content-between gap-3 flex-wrap">
        <a href="{{ route('meta.editor.ambilPekerjaan') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>

        <div class="d-flex align-items-center flex-wrap gap-2">
            <i class="bi bi-info-circle text-primary fs-5"></i>
            <span class="small fw-semibold">Pekerjaan Editor:</span>
            <span class="badge bg-primary">Belum Diedit</span>
            <span class="text-muted small">
                Kategori
                <i class="bi bi-chevron-right ms-1"></i> <span
                    class="fw-bold">{{ $kategoriNama ?: 'Tidak Punya Kategori' }}</span>.
            </span>
        </div>
    </div>

    <div class="bg-white rounded-2 p-3 small">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div class="d-flex align-items-center gap-2">
                <span class="bg-primary-subtle text-primary rounded px-2 py-1">
                    <i class="bi bi-pencil-square"></i>
                </span>
                <h6 class="mb-0 fw-semibold">Daftar Perproduk</h6>
            </div>

            <button type="button" id="btnAmbilPekerjaan" class="btn btn-primary btn-sm" disabled>
                <i class="bi bi-clipboard-check me-1"></i>
                Ambil Pekerjaan
            </button>
        </div>

        {{-- FILTER --}}
        <div class="bg-white rounded-3 p-3 mb-3 filter-box">
            <div class="row g-2 align-items-end">
                <div class="col-lg-4 col-md-6">
                    <label for="filterCari" class="form-label small text-muted mb-1">
                        Cari Pekerjaan
                    </label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-secondary">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" class="form-control form-control-sm border-start-0 ps-0" id="filterCari"
                            placeholder="No. pesanan / Produk / SKU / CS" autocomplete="off">
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label for="filterCustom" class="form-label small text-muted mb-1">Jenis Produk</label>
                    <select class="form-select form-select-sm" id="filterCustom">
                        <option value="">Semua Produk</option>
                        <option value="custom">CUSTOM</option>
                        <option value="non_custom">NON CUSTOM</option>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label for="filterTanggal" class="form-label small text-muted mb-1">Tanggal</label>
                    <input type="date" class="form-control form-control-sm" id="filterTanggal">
                </div>

                <div class="col-lg-1 col-md-3 col-6">
                    <label for="filterLimit" class="form-label small text-muted mb-1">Limit</label>
                    <select class="form-select form-select-sm" id="filterLimit">
                        <option value="10" selected>10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>

                <div class="col-lg-1 col-md-3 col-6">
                    <button type="button" class="btn btn-light border btn-sm w-100 text-nowrap" id="btnReset">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <div class="alert alert-danger py-2 px-3 small d-none" id="tableError" role="alert"></div>

        <div class="meta-table-wrap">
            <div class="meta-table-loading" id="tableLoading" role="status" aria-live="polite">
                <div class="meta-table-loading-card">
                    <span class="meta-table-loading-spinner" aria-hidden="true"></span>
                    <span>Memuat perproduk...</span>
                </div>
            </div>

            <div class="table-responsive">
                <table id="tableDataView" class="table table-sm table-hover align-middle w-100 mb-0">
                    <thead class="table-light">
                        <tr class="small">
                            <th class="text-center py-2" style="width: 42px;">
                                <input type="checkbox" class="form-check-input" id="checkAll"
                                    aria-label="Pilih semua perproduk di halaman ini">
                            </th>
                            <th class="py-2">BATAS KIRIM</th>
                            <th class="py-2">NO. PESANAN</th>
                            <th class="py-2">PRODUK</th>
                            <th class="py-2">VARIASI</th>
                            <th class="py-2">SKU</th>
                            <th class="text-center py-2">QTY</th>
                            <th class="py-2">CS</th>
                            <th class="py-2">JINIS</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-2">
            <small class="text-muted" id="footerInfo">Menampilkan 0 perproduk</small>
            <nav aria-label="Pagination">
                <ul class="pagination pagination-sm gap-1 mb-0" id="paginationTable"></ul>
            </nav>
        </div>
    </div>

    @push('styles')
        <style>
            #tableDataView tbody tr {
                cursor: pointer;
            }

            #tableDataView tbody .check-perproduk,
            #checkAll {
                cursor: pointer;
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            $(document).ready(function() {
                let searchTimer;
                const $table = $('#tableDataView');
                const $tableWrap = $('.meta-table-wrap');
                const $tableLoading = $('#tableLoading');
                const $tableError = $('#tableError');

                function setTableLoading(isLoading) {
                    $tableLoading.toggleClass('is-hidden', !isLoading);
                    $tableLoading.attr('aria-hidden', String(!isLoading));
                    $tableWrap.attr('aria-busy', String(isLoading));
                }

                function escapeHtml(value) {
                    return $('<div>').text(value ?? '-').html();
                }

                const selectedPerprodukIds = new Set();

                function updatePerprodukInfo(api) {
                    const info = api.page.info();
                    const mulai = info.recordsDisplay === 0 ? 0 : info.start + 1;
                    const format = value => Number(value).toLocaleString('id-ID');
                    $('#footerInfo').text(
                        `Menampilkan ${format(mulai)} - ${format(info.end)} dari ${format(info.recordsDisplay)} perproduk`
                    );
                }

                function getSelectedPerprodukIds() {
                    return Array.from(selectedPerprodukIds);
                }

                // Dapat dipanggil dari script lain untuk mengambil ID yang dicentang.
                window.getSelectedPerprodukIds = getSelectedPerprodukIds;

                function updateSelectionState() {
                    const $checks = $table.find('tbody .check-perproduk');
                    const total = $checks.length;
                    const checked = $checks.filter(':checked').length;
                    const $checkAll = $('#checkAll');

                    $checkAll.prop('checked', total > 0 && checked === total);
                    $checkAll.prop('indeterminate', checked > 0 && checked < total);
                    $checkAll.attr('aria-checked', checked === total && total > 0 ? 'true' : 'false');
                }

                function renderBatasKirim(data, type) {
                    if (!data) {
                        return type === 'display' ?
                            '<span class="text-muted"><i class="bi bi-calendar-x me-1"></i>-</span>' :
                            '';
                    }

                    if (type !== 'display') return data;

                    const tanggal = new Date(`${data}T00:00:00`);
                    const hariIni = new Date();
                    hariIni.setHours(0, 0, 0, 0);
                    const selisihHari = Math.round((tanggal - hariIni) / 86400000);
                    const tanggalTampil = tanggal.toLocaleDateString('id-ID');

                    let icon = 'bi-calendar-check';
                    let warna = 'text-success';
                    let label = 'Aman';

                    if (selisihHari < 0) {
                        icon = 'bi-exclamation-triangle-fill';
                        warna = 'text-danger';
                        label = 'Terlambat';
                    } else if (selisihHari === 0) {
                        icon = 'bi-clock-fill';
                        warna = 'text-warning';
                        label = 'Hari ini';
                    }

                    return `
                        <span class="${warna} text-nowrap" title="${label}">
                            <i class="bi ${icon} me-1"></i>${tanggalTampil}
                        </span>
                    `;
                }

                const table = $table.DataTable({
                    processing: false,
                    serverSide: true,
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
                        [2, 'asc']
                    ],
                    ajax: {
                        url: "{{ route('meta.editor.json', ['kategori' => $kategoriId]) }}",
                        type: 'GET',
                        data: function(d) {
                            setTableLoading(true);
                            d.custom = $('#filterCustom').val();
                            d.tanggal = $('#filterTanggal').val();
                            $tableError.addClass('d-none').text('');
                        },
                        error: function(xhr) {
                            setTableLoading(false);
                            $tableError.removeClass('d-none').text(
                                xhr.responseJSON?.message || 'Gagal memuat daftar perproduk.'
                            );
                        }
                    },
                    columns: [{
                            data: 'id_per_produk',
                            name: 'id_per_produk',
                            searchable: false,
                            orderable: false,
                            className: 'text-center px-2 py-2',
                            render: function(data, type) {
                                if (type !== 'display') return data;
                                const id = String(data);
                                return `
                                    <input type="checkbox" class="form-check-input check-perproduk"
                                        value="${escapeHtml(id)}" data-id-perproduk="${escapeHtml(id)}"
                                        aria-label="Pilih perproduk ${escapeHtml(id)}"
                                        ${selectedPerprodukIds.has(id) ? 'checked' : ''}>
                                `;
                            }
                        },
                        {
                            data: 'batas_kirim_at',
                            name: 'batas_kirim_at',
                            searchable: false,
                            orderable: true,
                            className: 'px-2 py-2 text-center',
                            render: renderBatasKirim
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
                            render: function(data) {
                                return escapeHtml(data);
                            }
                        },
                        {
                            data: 'variasi',
                            name: 'variasi',
                            defaultContent: '-',
                            className: 'px-2 py-2'
                        },
                        {
                            data: 'sku',
                            name: 'sku',
                            defaultContent: '-',
                            className: 'px-2 py-2 text-nowrap'
                        },
                        {
                            data: 'jumlah',
                            name: 'jumlah',
                            className: 'text-center px-2 py-2'
                        },
                        {
                            data: 'cs',
                            name: 'cs',
                            searchable: false,
                            orderable: false,
                            defaultContent: '-',
                            className: 'px-2 py-2 text-capitalize'
                        },
                        {
                            data: 'sku',
                            name: 'sku',
                            searchable: false,
                            orderable: false,
                            className: 'px-2 py-2 text-center',
                            render: function(data, type, row) {
                                const isCustom = (row.sku ?? '').trim().toUpperCase().endsWith('C');

                                return isCustom ?
                                    '<span class="badge bg-primary">CUSTOM</span>' :
                                    '<span class="badge bg-success">NON CUSTOM</span>';
                            }
                        }
                    ],
                    language: {
                        processing: '',
                        emptyTable: 'Tidak ada perproduk.',
                        zeroRecords: 'Perproduk tidak ditemukan.'
                    },
                    drawCallback: function() {
                        const api = this.api();
                        setTableLoading(false);
                        updatePerprodukInfo(api);
                        renderPagination(api, '#paginationTable');
                        $table.find('tbody .check-perproduk').each(function() {
                            const id = String($(this).attr('data-id-perproduk'));
                            $(this).prop('checked', selectedPerprodukIds.has(id));
                        });
                        updateSelectionState();
                    }
                });

                $table.on('change', '.check-perproduk', function() {
                    const id = String($(this).attr('data-id-perproduk'));
                    if (this.checked) {
                        selectedPerprodukIds.add(id);
                    } else {
                        selectedPerprodukIds.delete(id);
                    }
                    updateSelectionState();
                });

                $('#checkAll').on('change', function() {
                    const checked = this.checked;
                    $table.find('tbody .check-perproduk').each(function() {
                        const id = String($(this).attr('data-id-perproduk'));
                        $(this).prop('checked', checked);
                        if (checked) {
                            selectedPerprodukIds.add(id);
                        } else {
                            selectedPerprodukIds.delete(id);
                        }
                    });
                    updateSelectionState();
                });

                // Klik area baris untuk mencentang checkbox perproduk.
                $table.on('click', 'tbody tr', function(event) {
                    if ($(event.target).closest('input, button, a, select, label').length) {
                        return;
                    }

                    const $checkbox = $(this).find('.check-perproduk');
                    if ($checkbox.length) {
                        $checkbox.prop('checked', !$checkbox.prop('checked')).trigger('change');
                    }
                });

                $('#filterCari').on('input', function() {
                    const keyword = $(this).val();
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(function() {
                        table.search(keyword).draw();
                    }, 350);
                });

                $('#filterCustom, #filterTanggal').on('change', function() {
                    clearTimeout(searchTimer);
                    table.search($('#filterCari').val()).draw();
                });

                $('#filterLimit').on('change', function() {
                    clearTimeout(searchTimer);
                    table.search($('#filterCari').val())
                        .page.len(Number($(this).val()))
                        .draw();
                });

                $('#btnReset').on('click', function() {
                    clearTimeout(searchTimer);
                    $('#filterCari').val('');
                    $('#filterCustom').val('');
                    $('#filterTanggal').val('');
                    $('#filterLimit').val('10');
                    table.search('')
                        .page.len(10)
                        .order([
                            [2, 'asc']
                        ])
                        .draw();
                });

                $('#paginationTable').on('click', '.page-link[data-page]', function() {
                    table.page(Number($(this).attr('data-page'))).draw('page');
                });

                function updateSelectionState() {
                    const $checks = $table.find('tbody .check-perproduk');
                    const total = $checks.length;
                    const checked = $checks.filter(':checked').length;
                    const $checkAll = $('#checkAll');

                    $checkAll.prop('checked', total > 0 && checked === total);
                    $checkAll.prop('indeterminate', checked > 0 && checked < total);
                    $checkAll.attr('aria-checked', checked === total && total > 0 ? 'true' : 'false');
                    $('#btnAmbilPekerjaan').prop('disabled', selectedPerprodukIds.size === 0);
                }

                // AMBIL PEKERJAAN
                $('#btnAmbilPekerjaan').on('click', function() {
                    const idPerproduk = Array.from(selectedPerprodukIds);
                    if (idPerproduk.length === 0) return;

                    const $btn = $(this);

                    Swal.fire({
                        title: 'Ambil Pekerjaan?',
                        text: `Anda akan mengambil ${idPerproduk.length} perproduk.`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#0d6efd',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Ambil Pekerjaan',
                        cancelButtonText: 'Batal',
                        reverseButtons: true
                    }).then((result) => {
                        if (!result.isConfirmed) return;

                        $btn.prop('disabled', true);

                        $.ajax({
                            url: "{{ route('meta.editor.simpanPekerjaan') }}",
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}",
                                id_per_produk: idPerproduk
                            },
                            beforeSend: function() {
                                Swal.fire({
                                    title: 'Memproses...',
                                    text: 'Sedang mengambil pekerjaan.',
                                    allowOutsideClick: false,
                                    allowEscapeKey: false,
                                    didOpen: () => Swal.showLoading()
                                });
                            },
                            success: function(response) {
                                Swal.fire({
                                    icon: response.success ? 'success' : 'warning',
                                    title: response.success ? 'Berhasil!' :
                                        'Perhatian!',
                                    text: response.message,
                                    confirmButtonColor: '#0d6efd'
                                });

                                selectedPerprodukIds.clear();
                                table.ajax.reload(null, false);
                            },
                            error: function(xhr) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: xhr.responseJSON?.message ||
                                        'Gagal mengambil pekerjaan.',
                                    confirmButtonColor: '#0d6efd'
                                });
                            },
                            complete: function() {
                                updateSelectionState();
                            }
                        });
                    });
                });
            });
        </script>
    @endpush
@endsection
