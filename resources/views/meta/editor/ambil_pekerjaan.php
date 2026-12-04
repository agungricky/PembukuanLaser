@extends('meta.layout.index')

@section('content')
    {{-- INFORMASI PEKERJAAN --}}
    <div class="bg-white border rounded-3 px-3 py-2 mb-3">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <i class="bi bi-info-circle text-primary fs-5"></i>
            <span class="small fw-semibold">Pekerjaan Editor:</span>
            <span class="badge bg-primary">Belum Diedit</span>
            <span class="text-muted small">
                Pilih perproduk untuk mengambil pekerjaan.
            </span>
        </div>
    </div>

    <div class="bg-white rounded-2 p-3 small">
        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <span class="bg-primary-subtle text-primary rounded px-2 py-1">
                    <i class="bi bi-pencil-square"></i>
                </span>
                <h6 class="mb-0 fw-semibold">Daftar Pekerjaan Editor</h6>
            </div>
            <button type="button" id="btnAmbilPekerjaan"
                class="btn btn-primary btn-sm px-3 py-2" disabled>
                <i class="bi bi-check2-square me-1"></i>
                Ambil Pekerjaan (<span id="totalDipilih">0</span>)
            </button>
        </div>

        {{-- FILTER --}}
        <div class="bg-white rounded-3 p-3 mb-3 filter-box">
            <div class="row g-2 align-items-end">
                <div class="col-lg-5 col-md-6">
                    <label for="filterCari" class="form-label small text-muted mb-1">
                        Cari Pekerjaan
                    </label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-secondary">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" id="filterCari"
                            class="form-control form-control-sm border-start-0"
                            placeholder="No pesanan / SKU / Nama produk / CS"
                            autocomplete="off">
                    </div>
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
                <div class="col-lg-2 col-md-3 col-6">
                    <button type="button" class="btn btn-light border btn-sm w-100"
                        id="btnReset">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </button>
                </div>
            </div>
        </div>

        {{-- NOTIFIKASI --}}
        <div class="alert alert-danger py-2 px-3 small d-none" id="tableError"></div>
        <div class="alert alert-success py-2 px-3 small d-none" id="tableSuccess"></div>

        {{-- INFORMASI CHECKLIST --}}
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="text-muted small">
                <span id="infoDipilih">0</span> pekerjaan dipilih
            </div>
            <button type="button" id="btnHapusPilihan"
                class="btn btn-sm text-danger p-0">
                Hapus Pilihan
            </button>
        </div>

        {{-- TABLE PEKERJAAN --}}
        <div class="meta-table-wrap">
            <div class="meta-table-loading" id="tableLoading" role="status">
                <div class="meta-table-loading-card">
                    <span class="meta-table-loading-spinner"></span>
                    <span>Memuat pekerjaan...</span>
                </div>
            </div>

            <div class="table-responsive">
                <table id="tableDataView"
                    class="table table-sm table-hover align-middle w-100 mb-0">
                    <thead class="table-light">
                        <tr class="small">
                            <th class="text-center py-2" style="width: 35px;">
                                <input type="checkbox" class="form-check-input"
                                    id="checkAll" aria-label="Pilih semua hasil filter">
                            </th>
                            <th class="py-2">TANGGAL</th>
                            <th class="py-2">NO. PESANAN</th>
                            <th class="py-2">PRODUK</th>
                            <th class="py-2">SKU</th>
                            <th class="text-center py-2">QTY</th>
                            <th class="py-2">CS</th>
                            <th class="py-2">CATATAN</th>
                            <th class="text-center py-2">AKSI</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        {{-- FOOTER & PAGINATION --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
            <small class="text-muted" id="footerInfo" style="font-size: 12px;">
                Menampilkan 0 pekerjaan
            </small>
            <nav aria-label="Pagination">
                <ul class="pagination pagination-sm gap-1 mb-0"
                    id="paginationTable"></ul>
            </nav>
        </div>
    </div>

    <style>
        #tableDataView {
            font-size: 12px;
        }

        #tableDataView .form-check-input {
            cursor: pointer;
        }

        #paginationTable .page-link {
            min-width: 28px;
            height: 28px;
            padding: 0 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 5px;
            font-size: 12px;
        }

        #tableDataView tr.row-selected > td {
            background-color: rgba(13, 110, 253, .05);
        }
    </style>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        let searchTimer;
        let isSubmitting = false;
        let isLoading = false;
        const selectedIds = new Set();
        const kategoriId = @json((int) $kategori);

        const $table = $('#tableDataView');
        const $tableWrap = $('.meta-table-wrap');
        const $tableLoading = $('#tableLoading');
        const $tableError = $('#tableError');
        const $tableSuccess = $('#tableSuccess');

        // ESCAPE HTML
        function escapeHtml(value) {
            return $('<div>').text(String(value ?? '')).html();
        }

        // LOADING TABLE
        function setTableLoading(status) {
            isLoading = status;
            $tableLoading.toggleClass('is-hidden', !status);
            $tableLoading.attr('aria-hidden', String(!status));
            $tableWrap.attr('aria-busy', String(status));
        }

        // INFORMASI TABLE
        function updateTableInfo(api) {
            const info = api.page.info();
            const mulai = info.recordsDisplay === 0 ? 0 : info.start + 1;
            $('#footerInfo').text(
                `Menampilkan ${mulai} - ${info.end} dari ${info.recordsDisplay} pekerjaan`
            );
        }

        // PAGINATION
        function renderPagination(api) {
            const info = api.page.info();
            const current = info.page + 1;
            const total = info.pages;
            const $pagination = $('#paginationTable');
            $pagination.empty();

            if (total <= 1) return;

            function addButton(label, page, active = false, disabled = false) {
                $pagination.append(`
                    <li class="page-item ${active ? 'active' : ''} ${disabled ? 'disabled' : ''}">
                        <button type="button" class="page-link"
                            data-page="${page}" ${disabled ? 'disabled' : ''}>
                            ${label}
                        </button>
                    </li>
                `);
            }

            function addDots() {
                $pagination.append(`
                    <li class="page-item disabled">
                        <span class="page-link">...</span>
                    </li>
                `);
            }

            addButton('&laquo;', current - 2, false, current === 1);

            const pages = [...new Set([
                1,
                current - 1,
                current,
                current + 1,
                total
            ])].filter(page => page >= 1 && page <= total)
                .sort((a, b) => a - b);

            let previous = 0;
            pages.forEach(function(page) {
                if (previous && page - previous > 1) {
                    addDots();
                }
                addButton(page, page - 1, page === current);
                previous = page;
            });

            addButton('&raquo;', current, false, current === total);
        }

        // SINKRONISASI CHECKLIST
        function syncCheckbox(api) {
            const rows = api.rows({ search: 'applied' }).data().toArray();
            const ids = rows.map(row => String(row.id_per_produk));
            const totalChecked = ids.filter(id => selectedIds.has(id)).length;

            $table.find('.check-item').each(function() {
                const checked = selectedIds.has(String(this.value));
                $(this).prop('checked', checked);
                $(this).closest('tr').toggleClass('row-selected', checked);
            });

            $('#checkAll')
                .prop('checked', ids.length > 0 && totalChecked === ids.length)
                .prop('indeterminate', totalChecked > 0 && totalChecked < ids.length)
                .prop('disabled', isSubmitting || isLoading || ids.length === 0);

            $table.find('.check-item')
                .prop('disabled', isSubmitting || isLoading);

            $('#totalDipilih, #infoDipilih').text(selectedIds.size);
            $('#btnAmbilPekerjaan').prop(
                'disabled', selectedIds.size === 0 || isSubmitting || isLoading
            );
        }

        // DATATABLE CLIENT SIDE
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
            order: [[2, 'asc']],
            ajax: {
                url: "{{ route('meta.editor.json', ['kategori' => $kategori]) }}",
                type: 'GET',
                data: function(d) {
                    setTableLoading(true);
                },
                dataSrc: function(json) {
                    const rows = Array.isArray(json) ? json : (json.data || []);

                    // HAPUS PILIHAN YANG SUDAH TIDAK TERSEDIA
                    const availableIds = new Set(
                        rows.map(row => String(row.id_per_produk))
                    );
                    selectedIds.forEach(function(id) {
                        if (!availableIds.has(id)) {
                            selectedIds.delete(id);
                        }
                    });

                    return rows;
                },
                error: function(xhr) {
                    setTableLoading(false);
                    $tableError.removeClass('d-none').text(
                        xhr.responseJSON?.message || 'Gagal memuat pekerjaan.'
                    );
                    syncCheckbox(table);
                }
            },
            columns: [
                // CHECKLIST
                {
                    data: 'id_per_produk',
                    orderable: false,
                    searchable: false,
                    className: 'text-center px-2 py-2',
                    render: function(data, type) {
                        if (type !== 'display') return data;

                        const id = String(data);
                        if (!/^\d+$/.test(id)) return '-';

                        return `
                            <input type="checkbox"
                                class="form-check-input check-item"
                                value="${id}"
                                ${selectedIds.has(id) ? 'checked' : ''}>
                        `;
                    }
                },

                // TANGGAL
                {
                    data: 'pesanan.tanggal',
                    defaultContent: '-',
                    searchable: false,
                    className: 'px-2 py-2 text-nowrap',
                    render: function(data, type) {
                        if (type !== 'display') return data;
                        if (!data) return '-';

                        const tanggal = String(data).substring(0, 10).split('-');
                        return tanggal.length === 3
                            ? escapeHtml(tanggal.reverse().join('/'))
                            : escapeHtml(data);
                    }
                },

                // NO PESANAN
                {
                    data: 'no_pesanan',
                    defaultContent: '-',
                    className: 'px-2 py-2 fw-bold',
                    render: $.fn.dataTable.render.text()
                },

                // PRODUK & VARIASI
                {
                    data: 'nama_produk',
                    defaultContent: '-',
                    className: 'px-2 py-2',
                    render: function(data, type, row) {
                        if (type !== 'display') {
                            return `${data || ''} ${row.variasi || ''}`;
                        }

                        return `
                            <div class="d-flex flex-column gap-1">
                                <span class="fw-semibold">
                                    ${escapeHtml(data || '-')}
                                </span>
                                <span class="text-muted" style="font-size: 11px;">
                                    ${escapeHtml(row.variasi || '-')}
                                </span>
                            </div>
                        `;
                    }
                },

                // SKU
                {
                    data: 'sku',
                    defaultContent: '-',
                    className: 'px-2 py-2 text-nowrap',
                    render: function(data, type) {
                        if (type !== 'display') return data || '';

                        return `
                            <span class="badge bg-secondary-subtle text-secondary-emphasis">
                                ${escapeHtml(data || '-')}
                            </span>
                        `;
                    }
                },

                // QTY
                {
                    data: 'jumlah',
                    defaultContent: '0',
                    searchable: false,
                    className: 'text-center px-2 py-2 fw-bold',
                    render: $.fn.dataTable.render.text()
                },

                // CUSTOMER SERVICE
                {
                    data: 'pesanan.user.name',
                    defaultContent: '-',
                    orderable: false,
                    searchable: true,
                    className: 'px-2 py-2 text-capitalize',
                    render: $.fn.dataTable.render.text()
                },

                // CATATAN
                {
                    data: 'catatan',
                    defaultContent: '-',
                    orderable: false,
                    searchable: false,
                    className: 'px-2 py-2',
                    render: function(data, type) {
                        if (type !== 'display') return data || '';

                        return `
                            <span class="text-muted" style="font-size: 11px;">
                                ${escapeHtml(data || '-')}
                            </span>
                        `;
                    }
                },

                // AKSI RINCIAN
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-center px-2 py-2',
                    render: function(data, type, row) {
                        if (type !== 'display') return '';

                        const url = "{{ route('meta.pesanan.rincian', ':no_pesanan') }}"
                            .replace(':no_pesanan', encodeURIComponent(row.no_pesanan));

                        return `
                            <a href="${url.replace(/"/g, '&quot;')}"
                                class="btn btn-sm border border-primary text-primary">
                                <i class="bi bi-file-earmark-text"></i>
                                Rincian
                            </a>
                        `;
                    }
                }
            ],
            language: {
                processing: '',
                emptyTable: 'Tidak ada pekerjaan.',
                zeroRecords: 'Pekerjaan tidak ditemukan.'
            },
            drawCallback: function() {
                const api = this.api();
                setTableLoading(false);
                syncCheckbox(api);
                updateTableInfo(api);
                renderPagination(api);
            }
        });

        // EVENT PAGINATION
        $('#paginationTable').on('click', '.page-link[data-page]', function() {
            table.page(Number($(this).attr('data-page'))).draw('page');
        });

        // CHECKLIST SATU PERPRODUK
        $table.on('change', '.check-item', function() {
            const id = String(this.value);

            if (this.checked) {
                selectedIds.add(id);
            } else {
                selectedIds.delete(id);
            }

            syncCheckbox(table);
        });

        // CHECKLIST SEMUA HASIL FILTER
        $('#checkAll').on('change', function() {
            const checked = this.checked;

            table.rows({ search: 'applied' }).data().each(function(row) {
                const id = String(row.id_per_produk);

                if (checked) {
                    selectedIds.add(id);
                } else {
                    selectedIds.delete(id);
                }
            });

            syncCheckbox(table);
        });

        // HAPUS PILIHAN
        $('#btnHapusPilihan').on('click', function() {
            if (isSubmitting) return;
            selectedIds.clear();
            syncCheckbox(table);
        });

        // PENCARIAN
        $('#filterCari').on('input', function() {
            const keyword = $(this).val();
            clearTimeout(searchTimer);

            searchTimer = setTimeout(function() {
                table.search(keyword).draw();
            }, 350);
        });

        // LIMIT DATA
        $('#filterLimit').on('change', function() {
            table.page.len(Number($(this).val())).draw();
        });

        // RESET FILTER
        $('#btnReset').on('click', function() {
            if (isSubmitting) return;

            clearTimeout(searchTimer);
            selectedIds.clear();

            $('#filterCari').val('');
            $('#filterLimit').val('10');
            $tableError.addClass('d-none').text('');
            $tableSuccess.addClass('d-none').text('');

            table.search('')
                .page.len(10)
                .order([[2, 'asc']])
                .draw();
        });

        // AMBIL PEKERJAAN MASSAL
        $('#btnAmbilPekerjaan').on('click', function() {
            if (!selectedIds.size || isSubmitting || isLoading) return;

            if (!confirm(`Ambil ${selectedIds.size} pekerjaan terpilih?`)) {
                return;
            }

            isSubmitting = true;
            syncCheckbox(table);

            $tableError.addClass('d-none').text('');
            $tableSuccess.addClass('d-none').text('');

            $.ajax({
                url: "{{ route('meta.editor.ambil-pekerjaan') }}",
                type: 'POST',
                contentType: 'application/json',
                dataType: 'json',
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                    'Accept': 'application/json'
                },
                data: JSON.stringify({
                    kategori: kategoriId,
                    ids: Array.from(selectedIds)
                }),
                success: function(response) {
                    selectedIds.clear();

                    if (response.success) {
                        $tableSuccess.removeClass('d-none').text(response.message);
                    } else {
                        $tableError.removeClass('d-none').text(response.message);
                    }

                    table.ajax.reload(null, true);
                },
                error: function(xhr) {
                    $tableError.removeClass('d-none').text(
                        xhr.responseJSON?.message ||
                        'Gagal mengambil pekerjaan.'
                    );
                },
                complete: function() {
                    isSubmitting = false;
                    syncCheckbox(table);
                }
            });
        });
    });
</script>
@endpush