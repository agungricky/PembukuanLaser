@extends('meta.layout.index')
@section('content')
    <div class="bg-white border rounded-3 px-3 py-2 mb-3 d-flex align-items-center justify-content-between gap-3 flex-wrap">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <i class="bi bi-info-circle text-primary fs-5"></i>
            <span class="small fw-semibold">Pekerjaan Editor:</span>
            <span class="badge bg-warning text-dark">Sedang Diedit</span>
            <span class="text-muted small">Daftar perproduk yang sedang Anda kerjakan.</span>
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
        </div>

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
                            placeholder="No. pesanan / Produk / SKU / CS / Batas kirim" autocomplete="off">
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
                    <label for="filterTanggal" class="form-label small text-muted mb-1">Batas Kirim</label>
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
                            <th class="py-2">BATAS KIRIM</th>
                            <th class="py-2">NO. PESANAN</th>
                            <th class="py-2">PRODUK</th>
                            <th class="py-2">VARIASI</th>
                            <th class="py-2">SKU / KATEGORI</th>
                            <th class="text-center py-2">QTY</th>
                            <th class="py-2">CS</th>
                            <th class="text-center py-2">JENIS</th>
                            <th class="text-center py-2">AKSI</th>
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

    @push('scripts')
        <script>
            $(document).ready(function() {
                let searchTimer;
                let chatRefreshTimer;
                let tableRequestActive = false;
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

                function updateTableInfo(api) {
                    const info = api.page.info();
                    const mulai = info.recordsDisplay === 0 ? 0 : info.start + 1;
                    const format = value => Number(value).toLocaleString('id-ID');
                    $('#footerInfo').text(
                        `Menampilkan ${format(mulai)} - ${format(info.end)} dari ${format(info.recordsDisplay)} perproduk`
                    );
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

                $.fn.dataTable.ext.search.push(function(settings, data, dataIndex, rowData) {
                    if ((settings.nTable || settings.table) !== $table[0]) return true;

                    const row = rowData || settings.aoData?.[dataIndex]?._aData;
                    if (!row) return true;

                    const jenis = $('#filterCustom').val();
                    const sku = String(row.sku ?? '').trim().toUpperCase();
                    const tanggal = $('#filterTanggal').val();

                    if (jenis === 'custom' && !sku.endsWith('C')) return false;
                    if (jenis === 'non_custom' && sku.endsWith('C')) return false;
                    if (tanggal && row.batas_kirim_at !== tanggal) return false;

                    return true;
                });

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
                        url: "{{ route('meta.editor.sedangDiedit.json') }}",
                        type: 'GET',
                        beforeSend: function() {
                            tableRequestActive = true;
                            setTableLoading(true);
                            $tableError.addClass('d-none').text('');
                        },
                        complete: function() {
                            tableRequestActive = false;
                        },
                        error: function(xhr) {
                            tableRequestActive = false;
                            setTableLoading(false);
                            $tableError.removeClass('d-none').text(
                                xhr.responseJSON?.message || 'Gagal memuat daftar perproduk.'
                            );
                        }
                    },
                    columns: [{
                            data: 'batas_kirim_at',
                            name: 'batas_kirim_at',
                            searchable: true,
                            className: 'px-2 py-2 text-center',
                            render: renderBatasKirim
                        },
                        {
                            data: 'no_pesanan',
                            name: 'no_pesanan',
                            className: 'px-2 py-2 text-nowrap',
                            render: function(data, type, row) {
                                if (type !== 'display') return data;
                                const order = `<div class="fw-bold">${escapeHtml(data)}</div>`;
                                if (!row.chat_id) return order;

                                const unread = Math.max(0, Number(row.jumlah_belum_dibaca) || 0);
                                const mentions = Math.max(0, Number(row.jumlah_mention_belum_dibaca) || 0);
                                const id = Number(row.id_per_produk);
                                if (!Number.isSafeInteger(id) || id < 1) return order;

                                const color = unread > 0 ? 'text-primary' : 'text-muted';
                                const label = unread > 0 ? `${unread} pesan baru` : 'Chat';
                                const tag = mentions > 0
                                    ? '<span class="text-danger fw-semibold ms-1">@Anda</span>'
                                    : '';

                                return `
                                    ${order}
                                    <a href="#" class="btn-rincian ${color} text-decoration-none d-inline-flex align-items-center gap-1 fw-normal"
                                        data-perproduk="${id}" data-chat="1"
                                        style="font-size:11px; line-height:1.4;"
                                        title="Buka chat klarifikasi">
                                        <i class="bi bi-chat-dots"></i>
                                        <span>${label}</span>
                                        ${tag}
                                    </a>
                                `;
                            }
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
                            data: null,
                            name: 'sku',
                            searchable: true,
                            className: 'px-2 py-2',
                            render: function(data, type, row) {
                                const sku = row.sku || '-';
                                const kategori = row.kategori || 'Belum Punya Kategori';

                                if (type !== 'display') {
                                    return `${sku} ${kategori}`;
                                }

                                return `
                                    <div class="fw-semibold text-nowrap">${escapeHtml(sku)}</div>
                                    <small class="text-muted">${escapeHtml(kategori)}</small>
                                `;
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
                            searchable: true,
                            defaultContent: '-',
                            className: 'px-2 py-2 text-capitalize'
                        },
                        {
                            data: 'sku',
                            name: 'sku',
                            searchable: false,
                            orderable: false,
                            className: 'px-2 py-2 text-center',
                            render: function(data) {
                                const isCustom = String(data ?? '').trim().toUpperCase().endsWith('C');
                                return isCustom ?
                                    '<span class="badge bg-primary">CUSTOM</span>' :
                                    '<span class="badge bg-success">NON CUSTOM</span>';
                            }
                        },
                        {
                            data: null,
                            name: 'aksi',
                            orderable: false,
                            searchable: false,
                            className: 'text-center align-middle px-2 py-2',
                            render: function(data, type, row) {
                                const idPerproduk = escapeHtml(row.id_per_produk).replace(/"/g, '&quot;');
                                return `
                                    <button type="button"
                                        class="btn btn-sm text-primary border border-primary
                                            fw-medium btn-rincian pesanan-proses-rincian"
                                        data-perproduk="${idPerproduk}">
                                        <i class="bi bi-file-earmark-text"></i>
                                        Rincian
                                    </button>
                                `;
                            }
                        }
                    ],
                    language: {
                        processing: '',
                        emptyTable: 'Tidak ada perproduk yang sedang diedit.',
                        zeroRecords: 'Perproduk tidak ditemukan.'
                    },
                    drawCallback: function() {
                        const api = this.api();
                        setTableLoading(false);
                        updateTableInfo(api);
                        renderPagination(api, '#paginationTable');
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
                    table.search($('#filterCari').val()).draw();
                });

                $('#filterLimit').on('change', function() {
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
                            [1, 'asc']
                        ])
                        .draw();
                });

                // Reverb: refresh data tanpa mengubah halaman, filter, dan pencarian.
                function scheduleChatRefresh() {
                    clearTimeout(chatRefreshTimer);
                    chatRefreshTimer = setTimeout(function() {
                        if (tableRequestActive) return scheduleChatRefresh();
                        table.ajax.reload(null, false);
                    }, 350);
                }

                function subscribeChatInbox() {
                    if (!window.Echo) return;
                    const userId = @json((int) auth()->id());
                    window.Echo.private(`chat-inbox-user.${userId}`)
                        .listen('.chat.inbox.berubah', scheduleChatRefresh)
                        .listen('.chat.mention.baru', scheduleChatRefresh)
                        .subscribed(scheduleChatRefresh)
                        .error(error => console.warn('Subscribe inbox chat gagal:', error));
                }

                if (window.Echo) subscribeChatInbox();
                else $(window).one('load', subscribeChatInbox);

                $(document).on('click', '.btn-rincian', function() {
                    const idPerproduk = $(this).attr('data-perproduk');
                    const url = "{{ route('meta.editor.rincian', ':idPerproduk') }}"
                        .replace(':idPerproduk', encodeURIComponent(idPerproduk));
                    const target = new URL(url, window.location.origin);
                    if ($(this).attr('data-chat') === '1') target.searchParams.set('chat', '1');
                    window.location.href = target.href;
                });
            });
        </script>
    @endpush
@endsection
