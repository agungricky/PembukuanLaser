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
                        <option value="10" selected>10</option>
                        <option value="20">20</option>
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
            <div class="table-responsive">
                <table id="tableDataView" class="table table-sm table-hover align-middle w-100 mb-0">
                    <thead class="table-light">
                        <tr class="small">
                            <th class="text-center py-2">
                                <div class="dropdown">
                                    <button type="button"
                                        class="btn btn-sm bg-secondary-subtle text-dark border-0 dropdown-toggle px-2 py-1"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-check2-all"></i>
                                    </button>
                                    <ul class="dropdown-menu shadow-sm py-1">
                                        <li>
                                            <button type="button" class="dropdown-item" data-proses="semua">
                                                <i class="bi bi-check2-all text-primary me-2"></i>Pilih Semua
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item" data-proses="pengajuan">
                                                <i class="bi bi-send-fill text-success me-2"></i>Pengajuan
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item" data-proses="proses">
                                                <i class="bi bi-clock-fill text-warning me-2"></i>Sedang Dikerjakan
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </th>
                            <th class="py-2">BATAS KIRIM</th>
                            <th class="py-2">NO. PESANAN</th>
                            <th class="py-2">NAMA PEMBELI</th>
                            <th class="py-2">CS</th>
                            <th class="py-2">PEMBAYARAN</th>
                            <th class="py-2">STATUS</th>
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

    {{-- MODAL DETAIL PERPRODUK --}}
    <div class="modal fade" id="modalDetailPesanan" tabindex="-1" aria-labelledby="modalDetailPesananLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h6 class="modal-title" id="modalDetailPesananLabel">
                        Detail Pesanan
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup">
                    </button>
                </div>

                <div class="modal-body small">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <div class="text-muted">No. Pesanan</div>
                            <div class="d-flex align-items-center gap-2 mt-1">
                                <span class="fw-semibold" id="detailNoPesanan">-</span>
                                <button type="button" class="copy-no-pesanan" id="btnCopyDetailNoPesanan"
                                    title="Salin nomor pesanan" aria-label="Salin nomor pesanan">
                                    <i class="bi bi-clipboard-fill"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted">Nama Pembeli</div>
                            <div class="fw-semibold" id="detailNamaPembeli">-</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted">Jumlah Produk</div>
                            <div class="fw-semibold" id="detailJumlahProduk">0</div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th>Produk</th>
                                    <th>Variasi</th>
                                    <th>Kategori</th>
                                    <th>Editor</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="detailProdukBody">
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Belum ada data produk.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            .filter-box {
                box-shadow: 0 0 8px rgba(0, 0, 0, 0.10);
            }

            .copy-no-pesanan {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 25px;
                height: 25px;
                padding: 0;
                border: 1px solid #dee2e6;
                border-radius: 6px;
                background: #f8f9fa;
                color: #6c757d;
                cursor: pointer;
                transition: color 0.15s ease, border-color 0.15s ease, background-color 0.15s ease;
            }

            .copy-no-pesanan:hover {
                border-color: #0d6efd;
                background: #eaf3ff;
                color: #0d6efd;
            }

            .copy-no-pesanan:focus-visible {
                outline: 2px solid rgba(13, 110, 253, 0.35);
                outline-offset: 2px;
            }

            .copy-no-pesanan i {
                font-size: 13px;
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
                $('#tableDataView').on('click', '.dropdown-menu [data-proses]', function(event) {
                    event.preventDefault();
                    selectRowsByStatus($(this).data('proses'));
                });
                $('#tableDataView').on('change', '.check-item', checkItem);
                $('#tableDataView').on('click', 'tbody tr', function(event) {
                    if ($(event.target).closest('button, a, input, select, textarea, label').length) {
                        return;
                    }

                    const $checkbox = $(this).find('.check-item').first();
                    if (!$checkbox.length || $checkbox.prop('disabled')) return;

                    $checkbox
                        .prop('checked', !$checkbox.prop('checked'))
                        .trigger('change');
                });
                $('#btnAjukanResi').on('click', modalPengajuan);
                $('#konfirmasiPengajuan').on('click', konfirmasiPengajuan);
                $('#btnCopyDetailNoPesanan').on('click', copyDetailNoPesanan);

                $(document).on('click', '.btn-detail', function() {
                    const rowData = table.row($(this).closest('tr')).data();
                    if (rowData) showDetailPerProduk(rowData);
                });
            }

            // Datatable
            function initDataTable() {
                table = $('#tableDataView').DataTable({
                    processing: false,
                    serverSide: true,
                    searching: true,
                    ordering: true,
                    autoWidth: false,
                    lengthChange: false,
                    pageLength: 10,
                    dom: 'rt',
                    order: [
                        [1, 'asc']
                    ],
                    ajax: {
                        url: "{{ route('meta.kelolaResi.json', ['proses' => 'pengajuan']) }}",
                        type: 'GET',
                        data: function(d) {
                            setTableLoading(true);
                            d.cs = $('#filterCS').val();
                            d.tanggal = $('#filterTanggal').val();
                            $('#tableError').addClass('d-none').text('');
                        },
                        dataSrc: function(response) {
                            console.log('Response:', response);
                            return response.data;
                        },
                        error: function(xhr) {
                            console.error(xhr.responseJSON);
                            setTableLoading(false);
                            $('#tableError').removeClass('d-none')
                                .text('Gagal memuat data pesanan. Silakan coba kembali.');
                        }
                    },
                    columns: [
                        // CHECKBOX
                        {
                            data: 'id',
                            orderable: false,
                            searchable: false,
                            className: 'text-center px-2 py-2',
                            render: function(data, type, row) {
                                const status = getRowStatusKey(row);
                                const disabled = status === 'belum';
                                const $checkbox = $('<input>', {
                                    type: 'checkbox',
                                    class: 'form-check-input check-item',
                                    value: data
                                }).attr('data-status', status).prop('disabled', disabled);

                                if (disabled) {
                                    $checkbox.attr('title', 'Belum dikerjakan');
                                }

                                return $checkbox.prop('outerHTML');
                            }
                        },
                        // TANGGAL
                        {
                            data: 'batas_kirim_at',
                            name: 'batas_kirim_at',
                            searchable: false,
                            className: 'px-2 py-2',
                            render: function(data, type) {
                                if (type !== 'display') return data;
                                if (!data) return '-';

                                const batasKirim = data.substring(0, 10);
                                const hariIni = new Date().toLocaleDateString('sv-SE', {
                                    timeZone: 'Asia/Jakarta'
                                });
                                const tanggal = batasKirim.split('-').reverse().join('/');
                                const badge = batasKirim < hariIni ?
                                    '<span class="badge bg-danger text-white fw-medium">TERLAMBAT</span>' :
                                    '';

                                return `
                                    <div class="d-flex flex-column align-items-start gap-1">
                                        <span>${tanggal}</span>
                                        ${badge}
                                    </div>
                                `;
                            }
                        },
                        // NOMOR PESANAN
                        {
                            data: 'no_pesanan',
                            name: 'no_pesanan',
                            className: 'px-2 py-2',
                            render: function(data) {
                                return $('<span>', {
                                    class: 'fw-semibold',
                                    text: data ?? '-'
                                }).prop('outerHTML');
                            }
                        },
                        // NAMA PEMBELI
                        {
                            data: 'nama_pembeli',
                            name: 'nama_pembeli',
                            defaultContent: '-',
                            className: 'px-2 py-2',
                            render: function(data) {
                                return formatNama(data);
                            }
                        },
                        // NAMA CS
                        {
                            data: 'user.name',
                            name: 'user.name',
                            defaultContent: '-',
                            orderable: false,
                            searchable: false,
                            className: 'px-2 py-2',
                            render: function(data) {
                                return formatNama(data);
                            }
                        },
                        // PEMBAYARAN
                        {
                            data: 'bukti_pembayaran.jenis_transaksi',
                            name: 'jenis_transaksi',
                            orderable: false,
                            searchable: false,
                            className: 'px-2 py-2 text-center',
                            render: function(data) {
                                const jenis = (data ?? '-').toUpperCase();
                                const warna = {
                                    'COD': 'text-warning fw-bold bg-warning-subtle',
                                    'NON-COD': 'text-success fw-bold bg-success-subtle',
                                    'DP': 'text-primary fw-bold bg-primary-subtle'
                                } [jenis] ?? 'text-secondary fw-bold bg-secondary-subtle';

                                return $('<span>', {
                                    class: `badge fw-medium ${warna}`,
                                    text: jenis
                                }).prop('outerHTML');
                            }
                        },
                        // STATUS
                        {
                            data: 'status',
                            name: 'status',
                            orderable: false,
                            searchable: false,
                            className: 'px-2 py-2',
                            render: function(data, type, row) {
                                const status = getRowStatusKey(row);

                                if (status === 'pengajuan') {
                                    return '<span class="badge bg-success-subtle text-success fw-medium">Pengajuan</span>';
                                }

                                if (status === 'proses') {
                                    return '<span class="badge bg-warning-subtle text-warning-emphasis fw-medium">Dikerjakan</span>';
                                }

                                return '<span class="badge bg-danger text-white fw-medium">Belum Dikerjakan</span>';
                            }
                        },
                        // AKSI
                        {
                            data: 'id',
                            orderable: false,
                            searchable: false,
                            className: 'text-center px-2 py-2',
                            render: function(data, type, row) {
                                return $('<button>', {
                                    type: 'button',
                                    class: 'btn btn-sm text-primary border border-primary fw-medium btn-detail pesanan-proses-rincian',
                                    'data-id': data,
                                    'data-pesanan': row.no_pesanan
                                }).html(`
                                    <i class="bi bi-eye"></i>
                                    Detail
                                `).prop('outerHTML');
                            }
                        }
                    ],
                    language: {
                        processing: '',
                        emptyTable: 'Tidak ada pesanan yang perlu diajukan resi.',
                        zeroRecords: 'Pesanan tidak ditemukan.'
                    },
                    drawCallback: function() {
                        const api = this.api();
                        setTableLoading(false);
                        updateTableInfo(api, '#tableInfo', '#footerInfo');
                        renderPagination(api, '#paginationTable');
                        syncCheckbox();
                    }
                });
            }

            function formatNama(data) {
                const nama = data ?
                    data.toLowerCase().replace(/\b\w/g, huruf => huruf.toUpperCase()) :
                    '-';
                return $('<span>').text(nama).prop('outerHTML');
            }

            function getRowStatusKey(row) {
                const produk = Array.isArray(row?.pesanan_per_produk) ? row.pesanan_per_produk : [];
                const belumDikerjakan = produk.some(function(item) {
                    return item.editor_id == null && item.pengerjaan_editor_at == null;
                });
                const pengajuan = produk.length > 0 && produk.every(function(item) {
                    return item.editor_id != null && item.pengerjaan_editor_at != null;
                });
                const sedangDikerjakan = produk.some(function(item) {
                    return item.editor_id != null && item.pengerjaan_editor_at == null;
                });

                if (belumDikerjakan) return 'belum';
                if (pengajuan) return 'pengajuan';
                if (sedangDikerjakan) return 'proses';
                return 'belum';
            }

            function escapeHtml(value) {
                return $('<div>').text(value ?? '-').html();
            }

            function showDetailPerProduk(row) {
                const produkList = Array.isArray(row.pesanan_per_produk) ? row.pesanan_per_produk : [];

                $('#detailNoPesanan').text(row.no_pesanan ?? '-');
                $('#detailNamaPembeli').text(row.nama_pembeli ?? '-');
                $('#detailJumlahProduk').text(produkList.length);

                const html = produkList.length ? produkList.map(function(produk, index) {
                    const editorId = produk.editor_id;
                    const selesaiAt = produk.pengerjaan_editor_at;
                    let status = 'Belum dikerjakan';
                    let statusClass = 'bg-secondary-subtle text-secondary-emphasis';

                    if (editorId !== null && editorId !== undefined && !selesaiAt) {
                        status = 'Sedang dikerjakan';
                        statusClass = 'bg-warning-subtle text-warning-emphasis';
                    } else if (editorId !== null && editorId !== undefined && selesaiAt) {
                        status = 'Selesai';
                        statusClass = 'bg-success-subtle text-success';
                    }

                    return `
                        <tr>
                            <td class="text-center">${index + 1}</td>
                            <td class="fw-semibold">${escapeHtml(produk.nama_produk)}</td>
                            <td>${escapeHtml(produk.variasi)}</td>
                            <td>${escapeHtml(produk.produk?.kategori?.nama_kategori)}</td>
                            <td>${escapeHtml(produk.editor?.name)}</td>
                            <td>
                                <span class="badge ${statusClass}">
                                    ${status}
                                </span>
                            </td>
                        </tr>
                    `;
                }).join('') : `
                    <tr>
                        <td colspan="6" class="text-center text-muted">Belum ada data produk.</td>
                    </tr>
                `;

                $('#detailProdukBody').html(html);
                bootstrap.Modal.getOrCreateInstance($('#modalDetailPesanan')[0]).show();
            }

            async function copyDetailNoPesanan() {
                const value = $('#detailNoPesanan').text().trim();
                if (!value || value === '-') return;

                try {
                    if (navigator.clipboard?.writeText) {
                        await navigator.clipboard.writeText(value);
                    } else {
                        const $temporaryInput = $('<textarea>')
                            .val(value)
                            .css({
                                position: 'fixed',
                                opacity: 0
                            })
                            .appendTo('body');
                        $temporaryInput[0].select();
                        document.execCommand('copy');
                        $temporaryInput.remove();
                    }

                    const $button = $('#btnCopyDetailNoPesanan');
                    const originalIcon = $button.html();

                    $button.html('<i class="bi bi-check2 text-dark"></i>')
                        .attr('title', 'Nomor pesanan tersalin');

                    setTimeout(function() {
                        $button.html(originalIcon)
                            .attr('title', 'Salin nomor pesanan');
                    }, 1500);
                } catch (error) {
                    console.warn('Nomor pesanan gagal disalin:', error);
                }
            }

            // LOADING TABLE
            function setTableLoading(isLoading) {
                const $tableLoading = $('#tableLoading');
                const $tableWrap = $('.meta-table-wrap');

                $tableLoading.toggleClass('is-hidden', !isLoading);
                $tableLoading.attr('aria-hidden', String(!isLoading));
                $tableWrap.attr('aria-busy', String(isLoading));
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
                if ($(this).prop('disabled')) {
                    $(this).prop('checked', false);
                    selectedIds.delete(id);
                    updateSelection();
                    return;
                }

                const checked = $(this).prop('checked');

                if (checked) {
                    selectedIds.add(id);
                } else {
                    selectedIds.delete(id);
                }

                $(this).closest('tr').toggleClass('table-primary', checked);
                updateSelection();
            }

            // PILIH PESANAN BERDASARKAN STATUS PADA HALAMAN AKTIF
            function selectRowsByStatus(statusFilter) {
                selectedIds.clear();

                $('#tableDataView .check-item').each(function() {
                    const id = String($(this).val());
                    const status = $(this).attr('data-status');
                    const isEligible = statusFilter === 'semua' ? status !== 'belum' : status === statusFilter;
                    const checked = isEligible && !$(this).prop('disabled');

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
                    const disabled = $(this).prop('disabled');
                    const checked = !disabled && selectedIds.has(id);

                    if (disabled) selectedIds.delete(id);

                    $(this).prop('checked', checked);
                    $(this).closest('tr').toggleClass('table-primary', checked);
                });

                updateSelection();
            }

            // UPDATE DATA TERPILIH
            function updateSelection() {
                const count = selectedIds.size;

                $('#selectedCount').text(count > 0 ? `(${count})` : '');
                $('#btnAjukanResi').prop('disabled', count === 0);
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
