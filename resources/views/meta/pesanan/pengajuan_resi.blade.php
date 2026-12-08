@extends('meta.layout.index')
@section('content')
    <div class="bg-white rounded-2 p-3 small">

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

                <div class="col-lg-3 col-md-6">
                    <label for="filterTanggal" class="form-label small text-muted mb-1">
                        Tanggal
                    </label>
                    <input type="date" class="form-control form-control-sm" id="filterTanggal">
                </div>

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

                <div class="col-lg-1 col-md-3 col-6">
                    <button type="button" class="btn btn-light btn-sm text-white w-100 text-nowrap" id="btnReset">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </button>
                </div>
            </div>
        </div>

        {{-- TABLE PESANAN --}}
        <div class="meta-table-wrap">
            <div class="table-responsive">
                <table id="tableDataView" class="table table-sm table-hover align-middle w-100 mb-0">
                    <thead class="table-light">
                        <tr class="small">
                            <th class="text-center py-2">
                                <input type="checkbox" class="form-check-input m-0" id="checkAll"
                                    aria-label="Pilih semua pesanan pada halaman ini">
                            </th>
                            <th class="py-2">BATAS KIRIM</th>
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
        </div>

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

    @push('styles')
        <style>
            .filter-box {
                box-shadow: 0 0 8px rgba(0, 0, 0, 0.10);
            }

        </style>
    @endpush

    @push('scripts')
        <script>
        let table;
        let searchTimer;
        const selectedIds = new Set();

        $(document).ready(function() {
            initDataTable();
            initEvents();
        });

        function initEvents() {
            $('#filterCari').on('input', filterCari);
            $('#filterCS, #filterTanggal').on('change', filterData);
            $('#filterLimit').on('change', filterLimit);
            $('#btnReset').on('click', resetFilter);
            $('#checkAll').on('change', checkAll);
            $('#tableDataView').on('change', '.check-item', checkItem);
            $('#tableDataView').on('click', 'tbody tr', function(event) {
                if ($(event.target).closest('button, a, input, select, textarea, label').length) {
                    return;
                }

                const $checkbox = $(this).find('.check-item').first();
                if (!$checkbox.length) return;

                $checkbox
                    .prop('checked', !$checkbox.prop('checked'))
                    .trigger('change');
            });
            $('#btnAjukanResi').on('click', modalPengajuan);
            $('#konfirmasiPengajuan').on('click', konfirmasiPengajuan);

            $(document).on('click', '.btn-rincian', function() {
                const noPesanan = $(this).attr('data-pesanan');
                const url = "{{ route('meta.pesanan.rincian', ':no_pesanan') }}"
                    .replace(':no_pesanan', encodeURIComponent(noPesanan));
                window.location.href = url;
            });
        }

        // Datatable
        function initDataTable() {
            table = $('#tableDataView').DataTable({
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
                        $('#tableError').addClass('d-none').text('');
                    },
                    error: function() {
                        $('#tableError').removeClass('d-none')
                            .text('Gagal memuat data pesanan. Silakan coba kembali.');
                    }
                },
                columns: [{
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
                    updateTableInfo(api, '#tableInfo', '#footerInfo');
                    renderPagination(api, '#paginationTable');
                    syncCheckbox();
                }
            });
        }

        // FILTER PENCARIAN
        function filterCari() {
            const keyword = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                clearSelection();
                table.search(keyword).draw();
            }, 350);
        }

        // FILTER CS DAN TANGGAL
        function filterData() {
            clearTimeout(searchTimer);
            clearSelection();
            table.search($('#filterCari').val()).draw();
        }

        // LIMIT DATA
        function filterLimit() {
            table.page.len(Number($(this).val())).draw();
        }

        // RESET FILTER
        function resetFilter() {
            clearTimeout(searchTimer);
            $('#filterCari, #filterCS, #filterTanggal').val('');
            $('#filterLimit').val('20');
            clearSelection();
            table.search('')
                .page.len(20)
                .order([
                    [1, 'desc']
                ])
                .draw();
        }

        // CHECKBOX INDIVIDUAL
        function checkItem() {
            const id = String($(this).val());
            const checked = $(this).prop('checked');

            if (checked) {
                selectedIds.add(id);
            } else {
                selectedIds.delete(id);
            }

            $(this).closest('tr').toggleClass('table-primary', checked);
            updateSelection();
        }

        // CHECK ALL HALAMAN AKTIF
        function checkAll() {
            const checked = $(this).prop('checked');
            $('#tableDataView .check-item').each(function() {
                const id = String($(this).val());
                $(this).prop('checked', checked);
                if (checked) {
                    selectedIds.add(id);
                } else {
                    selectedIds.delete(id);
                }

                $(this).closest('tr').toggleClass('table-primary', checked);
            });

            updateSelection();
        }

        // SINKRONISASI CHECKBOX
        function syncCheckbox() {
            $('#tableDataView .check-item').each(function() {
                const id = String($(this).val());
                const checked = selectedIds.has(id);

                $(this).prop('checked', checked);
                $(this).closest('tr').toggleClass('table-primary', checked);
            });

            updateSelection();
        }

        // UPDATE DATA TERPILIH
        function updateSelection() {
            const count = selectedIds.size;
            const total = $('#tableDataView .check-item').length;
            const checked = $('#tableDataView .check-item:checked').length;

            $('#selectedCount').text(count > 0 ? `(${count})` : '');
            $('#btnAjukanResi').prop('disabled', count === 0);

            $('#checkAll').prop({
                checked: total > 0 && total === checked,
                indeterminate: checked > 0 && checked < total
            });
        }

        // RESET CHECKBOX
        function clearSelection() {
            selectedIds.clear();
            syncCheckbox();
        }

        // MODAL AJUKAN RESI
        function modalPengajuan() {
            if (!selectedIds.size) return;
            $('#jumlahPengajuan').text(selectedIds.size);
            bootstrap.Modal.getOrCreateInstance(
                $('#modalPengajuanResi')[0]
            ).show();
        }

        // KONFIRMASI PENGAJUAN RESI
        function konfirmasiPengajuan() {
            const ids = Array.from(selectedIds);
            if (!ids.length) return;
            console.log('Pesanan dipilih:', ids);
            alert('Endpoint pengajuan resi belum dihubungkan.');
        }

        </script>
    @endpush
@endsection
