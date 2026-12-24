@extends('meta.layout.index')
@section('content')
    <div class="d-flex align-items-center flex-wrap gap-3
            border rounded-2 bg-white px-3 py-2 mb-3 w-100">

        {{-- Informasi Pencarian --}}
        <div class="d-flex align-items-center flex-wrap gap-2">
            <i class="bi bi-search text-primary"></i>
            <span class="small fw-semibold">Pencarian aktif:</span>
            <span class="badge bg-primary">Produk</span>
            <span class="badge bg-primary">CS</span>
            <span class="badge bg-primary">No Pesanan</span>
            <span class="badge bg-primary">No Resi</span>
        </div>
        
        <div class="vr d-none d-md-block"></div>
        <div class="d-flex align-items-center gap-2">
            <span class="small fw-semibold">Data Tampil :</span>
            <span class="badge bg-primary">6 Bulan Terakhir</span>
        </div>
    </div>

    <div class="orders-container">

        {{-- HEADER --}}
        <div class="orders-heading">
            <h4 class="orders-title">
                <i class="bi bi-card-checklist"></i>
                Semua Pesanan
            </h4>
            <div class="orders-summary" id="ordersSummary">
                0 pesanan
            </div>
        </div>

        {{-- Filter --}}
        <div class="orders-toolbar">
            <div class="orders-filter">

                {{-- SEARCH --}}
                <div class="input-group search-input">
                    <span class="input-group-text">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="searchPesanan" class="form-control" placeholder="Cari No. Pesanan / Resi / Produk / CS..."
                        autocomplete="off">
                </div>

                {{-- FILTER CS --}}
                <div class="limit-input">
                    <select class="form-select" id="filterCS">
                        <option value="" selected>Semua CS</option>
                        @foreach ($dataCS as $cs)
                            <option value="{{ $cs->id }}">
                                {{ Str::title($cs->name) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- FILTER STATUS --}}
                <div class="limit-input">
                    <select class="form-select" id="filterStatus">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}">{{ Str::headline($status) }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- TANGGAL --}}
                <div class="input-group date-input">
                    <span class="input-group-text">
                        <i class="bi bi-calendar3"></i>
                    </span>
                    <input type="date" id="filterTanggal" class="form-control">
                </div>

                {{-- LIMIT --}}
                <div class="limit-input">
                    <select class="form-select" id="limitPesanan">
                        <option value="10">10</option>
                        <option value="20" selected>20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>

                {{-- RESET --}}
                <button type="button" id="resetFilter" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Reset Filter
                </button>
            </div>
        </div>

        {{-- HEADER KOLOM --}}
        <div class="orders-table-header">
            <div>Pesanan & Produk</div>
            <div class="text-center"> Jumlah</div>
            <div class="text-end">Total Pesanan</div>
        </div>

        {{-- AREA PESANAN --}}
        <div class="orders-list-wrapper">
            {{-- LOADING --}}
            <div id="ordersLoading" class="orders-loading d-none">
                <div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
                <span>Memuat data pesanan...</span>
            </div>

            {{-- HASIL CARD PESANAN --}}
            <div id="ordersList"></div>
        </div>

        {{-- PAGINATION --}}
        <div class="orders-pagination">
            <span id="ordersInfo">
                Menampilkan 0 pesanan
            </span>
            <nav>
                <ul class="pagination pagination-sm" id="ordersPagination">
                </ul>
            </nav>
        </div>

        {{-- DATATABLES ENGINE untuk manipulasi tampilan dari tabel ke card tapi dengan engine table --}}
        <div class="d-none" aria-hidden="true">
            <table id="pesananTable">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/Meta/SemuaPesanan.css') }}">
    @endpush

    @push('scripts')
        <script>
            $(document).ready(function() {
                let searchTimer, silentReload = false;

                // Pengamanan Data
                function escapeHtml(value) {
                    return $('<div>')
                        .text(value ?? '')
                        .html()
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                }

                // Format Rupiah
                function formatRupiah(value) {
                    return 'Rp' + new Intl.NumberFormat('id-ID')
                        .format(Number(value) || 0);

                }

                function renderEkspedisi(kurir) {
                    const nama = String(kurir ?? '-').replace(/&amp;/g, '&');
                    const key = nama.toLowerCase();

                    let warna = '#64748b';

                    if (key.includes('j&t')) {
                        warna = '#e60012';
                    } else if (key.includes('jne')) {
                        warna = '#16469e';
                    } else if (key.includes('sicepat')) {
                        warna = '#d71920';
                    } else if (key.includes('spx')) {
                        warna = '#ee4d2d';
                    } else if (key.includes('ninja')) {
                        warna = '#334155';
                    } else if (key.includes('anteraja')) {
                        warna = '#e83e8c';
                    } else if (key.includes('pos')) {
                        warna = '#f97316';
                    }

                    return `
                        <span class="kurir-badge footer-item"
                            style="--kurir-color: ${warna};">

                            <svg xmlns="http://www.w3.org/2000/svg"
                                width="16"
                                height="16"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M7 5h10v12H7"/>
                                <path d="M17 9h3l3 4v4h-6"/>
                                <circle cx="10" cy="17" r="2"/>
                                <circle cx="20" cy="17" r="2"/>
                                <path d="M2 7h3M1 10h4M3 13h2"/>
                            </svg>

                            <span>
                                ${escapeHtml(nama)}
                            </span>
                        </span>
                    `;
                }

                // Format Tanggal
                function formatTanggal(value) {
                    if (!value) return '-';
                    const date = new Date(value.replace(' ', 'T'));
                    if (isNaN(date.getTime())) {
                        return '-';
                    }
                    return date.toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric'
                    });

                }

                // Status Pesanan
                function statusClass(status) {
                    const statuses = {
                        proses: 'status-proses',
                        kirim: 'status-kirim',
                        selesai: 'status-selesai',
                        batal: 'status-batal'
                    };

                    return statuses[status] || 'status-default';

                }

                // Render perProduk dalam sebuah pesanan
                function renderProduk(produkList) {
                    if (!Array.isArray(produkList) || !produkList.length) {
                        return `
                            <div class="product-row">
                                <div class="product-variation">
                                    Belum ada data produk
                                </div>
                                <div class="product-qty">-</div>
                            </div>
                        `;

                    }

                    return produkList.map(function(item) {
                        const produk = item.produk ?? {};
                        const namaProduk = produk.nama_produk ?? item.nama_produk ?? '-';
                        const variasi = produk.variasi ?? item.variasi ?? '-';
                        const jumlah = item.jumlah ?? item.qty ?? 0;

                        return `
                            <div class="product-row">
                                <div>
                                    <div class="product-name">
                                        ${escapeHtml(namaProduk)}
                                    </div>
                                    <div class="product-variation">
                                        Variasi: ${escapeHtml(variasi)}
                                    </div>
                                </div>
                                <div class="product-qty">
                                    x${escapeHtml(jumlah)}
                                </div>
                            </div>
                        `;

                    }).join('');

                }

                // Render Card Pesanan
                function renderPesanan(item) {
                    const produkList = item.pesanan_per_produk ?? [];
                    
                    const noPesanan = item.no_pesanan ?? '-';
                    const tanggal = formatTanggal(item.tanggal);
                    const status = item.status ?? '-';
                    const total = item.total_harga ?? 0;
                    const ekspedisi = item.kurir ?? '-';
                    const noResi = item.no_resi ?? '-';
                    const namaCs = item.nama_cs ?? '-';
                    const unread = Math.max(0, Number(item.jumlah_belum_dibaca) || 0);
                    const mentions = Math.max(0, Number(item.jumlah_mention_belum_dibaca) || 0);
                    const chat = item.chat_id ? `<a href="#" class="btn-rincian text-decoration-none d-inline-flex align-items-center gap-1 ${unread ? 'text-primary' : 'text-muted'}" data-chat="1" data-pesanan="${escapeHtml(noPesanan)}" style="font-size:11px;"><i class="bi bi-chat-dots"></i>${unread ? `${unread} pesan baru` : 'Chat'}${mentions ? '<span class="text-danger fw-semibold ms-1">@Anda</span>' : ''}</a>` : '';

                    return `
                        <div class="order-card">

                            <div class="order-header">
                                <div class="buyer-name">
                                    <i class="bi bi-card-checklist"></i>
                                    <span>
                                        ${escapeHtml(noPesanan)}
                                    </span>
                                </div>
                                <div class="order-info">
                                    <span>
                                        CS: <strong>${escapeHtml(namaCs)}</strong>
                                    </span>
                                    <span>&bull;</span>
                                    <span>
                                        ${escapeHtml(tanggal)}
                                    </span>
                                    ${chat}
                                </div>
                            </div>

                            <div class="order-body">
                                <div class="order-products">
                                    ${renderProduk(produkList)}
                                </div>
                                <div class="order-total">
                                    ${formatRupiah(total)}
                                </div>
                            </div>

                            <div class="order-footer">
                                <div class="shipping-info">
                                    <span class="status-badge shipping-box footer-item ${statusClass(status)} text-capitalize">
                                        ${escapeHtml(status)}
                                    </span>

                                    ${renderEkspedisi(item.kurir)}

                                    <span class="resi-box footer-item">
                                        <span class="text-muted">No Resi :</span>
                                        <strong>${escapeHtml(noResi)}</strong>
                                    </span>

                                    <span class="resi-box footer-item">
                                        <i class="bi bi-headset text-primary"></i>
                                        <span class="text-muted">CS :</span>
                                        <strong>${escapeHtml(namaCs)}</strong>
                                    </span>
                                </div>

                                <button type="button"
                                    class="btn btn-outline-primary btn-rincian"
                                    data-pesanan="${escapeHtml(noPesanan)}">
                                    <i class="bi bi-file-earmark-text me-1"></i>
                                    Rincian
                                </button>
                            </div>
                        </div>
                    `;
                }

                // EMPTY STATE
                function renderEmpty() {
                    return `
                        <div class="orders-empty">
                            <i class="bi bi-inbox"></i>
                            <strong>
                                Pesanan tidak ditemukan
                            </strong>
                            <span>
                                Belum ada pesanan atau filter tidak sesuai.
                            </span>
                        </div>
                    `;
                }

                // RENDER PAGINATION
                function renderPagination(api) {
                    const info = api.page.info();
                    const current = info.page;
                    const totalPages = info.pages;
                    let html = '';
                    if (totalPages <= 1) {
                        $('#ordersPagination').empty();
                        return;
                    }

                    html += `
                        <li class="page-item ${current === 0 ? 'disabled' : ''}">
                            <button type="button"
                                class="page-link"
                                data-page="${current - 1}"
                                ${current === 0 ? 'disabled' : ''}>
                                <i class="bi bi-chevron-left"></i>
                            </button>
                        </li>
                    `;

                    // BATAS NOMOR HALAMAN
                    let start = Math.max(0, current - 2);
                    let end = Math.min(totalPages, start + 5);
                    start = Math.max(0, end - 5);

                    // HALAMAN PERTAMA
                    if (start > 0) {
                        html += `
                            <li class="page-item">
                                <button class="page-link" data-page="0">1</button>
                            </li>
                        `;

                        if (start > 1) {
                            html += `
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                            `;
                        }
                    }

                    // NOMOR HALAMAN
                    for (let i = start; i < end; i++) {
                        html += `
                            <li class="page-item ${i === current ? 'active' : ''}">
                                <button type="button" class="page-link" data-page="${i}">
                                    ${i + 1}
                                </button>
                            </li>
                        `;
                    }

                    // HALAMAN TERAKHIR
                    if (end < totalPages) {
                        if (end < totalPages - 1) {
                            html += `
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                            `;
                        }

                        html += `
                            <li class="page-item">
                                <button type="button" class="page-link" data-page="${totalPages - 1}">
                                    ${totalPages}
                                </button>
                            </li>
                        `;
                    }

                    // NEXT
                    html += `
                        <li class="page-item ${current >= totalPages - 1 ? 'disabled' : ''}">
                            <button type="button" class="page-link" data-page="${current + 1}"
                                ${current >= totalPages - 1 ? 'disabled' : ''}>
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </li>
                    `;

                    $('#ordersPagination').html(html);
                }

                // EVENT LOADING
                $('#pesananTable').on('processing.dt',
                    function(e, settings, processing) {
                        $('#ordersLoading').toggleClass('d-none', !processing || silentReload);
                    }
                );

                // INIT DATATABLES
                const table = $('#pesananTable').DataTable({
                    processing: true,
                    serverSide: true,
                    searching: true,
                    paging: true,
                    ordering: false,
                    info: false,
                    autoWidth: false,
                    pageLength: 20,
                    dom: 't',
                    ajax: {
                        url: "{{ route('advertiser.pesanan.data') }}",
                        type: 'GET',
                        headers: {
                            'Accept': 'application/json'
                        },
                        data: function(d) {
                            d.tanggal = $('#filterTanggal').val();
                            d.cs = $('#filterCS').val();
                            d.status = $('#filterStatus').val();
                        },
                        error: function(xhr) {
                            silentReload = false;
                            $('#ordersLoading').addClass('d-none');
                            $('#ordersList').html(`
                                <div class="orders-empty">
                                    <i class="bi bi-exclamation-circle text-danger"></i>
                                    <strong>Gagal memuat pesanan</strong>
                                    <span>Silakan coba kembali.</span>
                                </div>
                            `);
                            $('#ordersSummary').text('-');
                            $('#ordersInfo').text('Gagal memuat data');
                            $('#ordersPagination').empty();
                            console.error(xhr.responseText);
                        }
                    },
                    columns: [{
                        data: 'no_pesanan',
                        name: 'no_pesanan'
                    }],
                    drawCallback: function() {
                        const api = this.api();
                        const rows = api.rows({
                            page: 'current'
                        }).data().toArray();
                        const info = api.page.info();
                        if (rows.length === 0) {
                            $('#ordersList').html(renderEmpty());
                        } else {
                            const html = rows.map(function(item) {
                                return renderPesanan(item);
                            }).join('');
                            $('#ordersList').html(html);
                        }

                        let totalItem = 0;
                        rows.forEach(function(item) {
                            const produkList = item.pesanan_per_produk ?? [];
                            if (Array.isArray(produkList)) {
                                produkList.forEach(function(produk) {
                                    totalItem += Number(produk.jumlah ?? produk.qty ?? 0) ||
                                        0;
                                });
                            }
                        });

                        const start = info.recordsDisplay > 0 ? info.start + 1 : 0;
                        $('#ordersSummary').text(
                            `${start}-${info.end} dari ${info.recordsDisplay} pesanan • ${totalItem} item di halaman ini`
                        );

                        $('#ordersInfo').text(
                            `Menampilkan ${start} - ${info.end} dari ${info.recordsDisplay} pesanan`
                        );

                        renderPagination(api);
                    }

                });

                // Realtime: pertahankan filter dan halaman, tanpa overlay loading.
                let realtimeTimer;
                const scheduleReload = () => {
                    clearTimeout(realtimeTimer);
                    realtimeTimer = setTimeout(() => {
                        if (document.hidden) return;
                        if (table.settings()[0].jqXHR?.readyState < 4) { scheduleReload(); return; }
                        silentReload = true;
                        table.ajax.reload(null, false);
                    }, 350);
                };
                $('#pesananTable').on('xhr.dt', () => { silentReload = false; });
                if (window.Echo) {
                    const inbox = window.Echo.private('chat-inbox-user.' + @json(auth()->id()));
                    inbox.listen('.chat.inbox.berubah', scheduleReload);
                    inbox.listen('.chat.mention.baru', scheduleReload);
                    window.Echo.connector.pusher.connection.bind('connected', scheduleReload);
                }
                document.addEventListener('visibilitychange', () => { if (!document.hidden) scheduleReload(); });

                // SEARCH OTOMATIS
                $('#searchPesanan').on('input', function() {
                    clearTimeout(searchTimer);
                    const keyword = $(this).val();
                    searchTimer = setTimeout(function() {
                        table.search(keyword).draw();
                    }, 400);
                });

                // FILTER TANGGAL & CS
                $('#filterTanggal, #filterCS, #filterStatus').on('change', function() {
                    table.ajax.reload(null, true);
                });

                // LIMIT DATA
                $('#limitPesanan').on('change', function() {
                    table.page.len(Number($(this).val())).draw();
                });

                // RESET FILTER
                $('#resetFilter').on('click', function() {
                    clearTimeout(searchTimer);

                    $('#searchPesanan').val('');
                    $('#filterTanggal').val('');
                    $('#filterCS').val('');
                    $('#filterStatus').val('');
                    $('#limitPesanan').val('20');

                    table.search('');
                    table.page.len(20);
                    table.page('first').draw();
                });

                // PAGINATION
                $(document).on('click', '#ordersPagination button.page-link',
                    function() {
                        if ($(this).prop('disabled')) return;
                        const page = Number($(this).data('page'));

                        if (!Number.isInteger(page)) return;

                        if (page < 0 || page >= table.page.info().pages) {
                            return;
                        }

                        table.page(page).draw('page');
                    }
                );

                // RINCIAN PESANAN
                $(document).on('click', '.btn-rincian', function(event) {
                    event.preventDefault();
                    const noPesanan = $(this).attr('data-pesanan');
                    const url = "{{ route('meta.pesanan.rincian', ':no_pesanan') }}"
                        .replace(':no_pesanan', encodeURIComponent(noPesanan));

                    window.location.href = url + ($(this).attr('data-chat') === '1' ? '?chat=1' : '');
                });

            });
        </script>
    @endpush
@endsection
