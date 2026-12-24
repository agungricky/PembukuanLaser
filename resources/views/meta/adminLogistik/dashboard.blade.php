@extends('meta.layout.index')
@section('content')
    <section class="page active" id="dashboard">
        <div class="titleline">
            <div>
                <h2 class="fw-semibold">Dashboard Logistik</h2>
                <div class="sub">
                    Pantau pesanan Meta dari pemeriksaan hingga pengiriman
                </div>
            </div>

            <a href="" class="btn btn-primary btn-sm fw-semibold rounded-3 px-3 py-2">
                Lihat Semua Pesanan →
            </a>
        </div>

        <div class="metrics">
            <div class="metric">
                <div class="label">Perlu Persetujuan Resi</div>
                <div class="n">{{ $perluVerifikasi }}</div>
                <div class="hint">Pesanan baru belum di cek</div>
            </div>

            <div class="metric">
                <div class="label">Belum Ada Resi</div>
                <div class="n">{{ $perluResi }}</div>
                <div class="hint">Butuh penetapan nomor resi</div>
            </div>

            <div class="metric">
                <div class="label">Antrean Packing</div>
                <div class="n">{{ $antreanPacking }}</div>
                <div class="hint">Resi terpasang, belum dipacking</div>
            </div>

            <div class="metric">
                <div class="label">Terlambat</div>
                <div class="n">{{ $terlambat }}</div>
                <div class="hint">Barang Terlambat</div>
            </div>

        </div>

        <div class="panels">
            <div class="panel">
                <div class="panelhead">
                    <h3>Pesanan Terbaru</h3>
                    <a href="" class="btn btn-outline-primary btn-sm">
                        Selengkapnya
                    </a>
                </div>

                <div class="tablewrap">
                    <table class="tbl" id="datatable" style="width: 100%;">
                        <thead>
                            <tr>
                                <th style="width: 25%;">No. Pesanan</th>
                                <th style="width: 35%;">Pembeli</th>
                                <th style="width: 15%;">CS</th>
                                <th style="width: 25%;">Date Order</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    Belum ada data pesanan
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <h3>Aksi Cepat</h3>
                <div class="quick">
                    <a href="/meta/orders">
                        🔎 Cek Pesanan
                        <span>Cari, periksa, validasi</span>
                    </a>
                    <a href="/meta/resi">
                        🖨️ Buat Resi
                        <span>Input nomor pengiriman</span>
                    </a>
                    <a href="/meta/packing">
                        📦 Antrean Packing
                        <span>Pantau bukti packing</span>
                    </a>
                    <a href="/meta/shipping">
                        🚚 Pengiriman
                        <span>Monitoring serah kirim</span>
                    </a>
                </div>

                <h3 class="mt-4">Alur Pesanan</h3>
                <div class="flow">
                    <div class="flowline">
                        <b>1. Pesanan dibuat CS</b>
                        <small>Data dari sistem Meta</small>
                    </div>

                    <div class="flowline">
                        <b>2. Verifikasi Admin Logistik</b>
                        <small>Alamat, pembayaran, produk, catatan</small>
                    </div>

                    <div class="flowline">
                        <b>3. Buat dan tetapkan resi</b>
                        <small>Pesanan diteruskan ke Packing Meta</small>
                    </div>

                    <div class="flowline">
                        <b>4. Packing dan pengiriman</b>
                        <small>Foto bukti, siap kirim, diserahkan</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @push('styles')
        <style>
            #datatable {
                width: 100% !important;
                min-width: 0 !important;
                table-layout: fixed;
            }

            #datatable th,
            #datatable td {
                white-space: normal !important;
                overflow-wrap: anywhere;
                vertical-align: middle;
                font-size: 13px;
                padding: 10px 8px;
            }

            .tablewrap {
                width: 100%;
                min-width: 0;
                overflow-x: hidden;
            }

            .panel {
                min-width: 0;
            }

            .dt-container {
                position: relative;
                width: 100%;
                min-width: 0;
            }

            /* Beri ruang agar indikator loading tidak menempel pada header tabel. */
            #datatable_wrapper .dt-layout-row.dt-layout-table {
                min-height: 180px;
            }

            #datatable_wrapper .dt-processing {
                top: 112px !important;
                left: 50% !important;
                margin: 0 !important;
                transform: translateX(-50%);
            }

            /* Pagination minimalis */
            .dt-container .dt-paging {
                display: flex;
                justify-content: flex-end;
                margin-top: 10px;
            }

            .dt-container .dt-paging .dt-paging-button {
                min-width: 26px !important;
                height: 26px;
                padding: 3px 8px !important;
                margin: 0 2px !important;

                font-size: 11px !important;
                line-height: 18px;

                border: 1px solid #e2e8f0 !important;
                border-radius: 5px !important;

                background: #ffffff !important;
                color: #64748b !important;

                box-shadow: none !important;
                transition: all 0.2s ease;
            }

            /* Hover */
            .dt-container .dt-paging .dt-paging-button:hover {
                background: #eff6ff !important;
                color: #2563eb !important;
                border-color: #bfdbfe !important;
            }

            /* Halaman aktif */
            .dt-container .dt-paging .dt-paging-button.current {
                background: #2563eb !important;
                color: #ffffff !important;
                border-color: #2563eb !important;
                font-weight: 600;
            }

            /* Tombol disabled */
            .dt-container .dt-paging .dt-paging-button.disabled {
                opacity: 0.4;
                cursor: not-allowed !important;
            }

            /* Informasi jumlah data */
            .dt-container .dt-info {
                font-size: 11px;
                color: #64748b;
                padding-top: 8px;
            }

            /* pengaturan Searcing */
            /* Hilangkan area search dan length */
            #datatable_wrapper .dt-search,
            #datatable_wrapper .dt-length {
                display: none !important;
            }

            /* Hilangkan baris layout kosong di atas tabel */
            #datatable_wrapper .dt-layout-row:not(.dt-layout-table):has(.dt-layout-cell:empty):not(:has(.dt-layout-cell:not(:empty))) {
                display: none !important;
            }

            /* Hilangkan jarak di atas tabel */
            #datatable_wrapper .dt-layout-row.dt-layout-table {
                margin-top: 0 !important;
                padding-top: 0 !important;
            }

            #datatable_wrapper {
                margin-top: 0 !important;
                padding-top: 0 !important;
            }

            #datatable {
                margin-top: 0 !important;
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            $(document).ready(function() {
                $('#datatable').DataTable({
                    processing: true,
                    serverSide: true,
                    searching: false,
                    ordering: false,
                    paging: true,
                    info: true,
                    lengthChange: false,
                    pageLength: 10,
                    searchDelay: 500,
                    autoWidth: false,

                    ajax: {
                        url: "{{ route('meta.pesanan.json', 'proses') }}",
                        type: 'GET',
                        headers: {
                            'Accept': 'application/json'
                        },
                        dataSrc: function(response) {
                            console.log('Response:', response);
                            return response.data;
                        },

                        error: function(xhr, status, error) {
                            console.error('HTTP Status:', xhr.status);
                            console.error('Status:', status);
                            console.error('Error:', error);
                            console.error('Response:', xhr.responseText);
                            console.error('JSON:', xhr.responseJSON);
                        }
                    },

                    columns: [{
                            data: 'no_pesanan',
                            name: 'no_pesanan'
                        },
                        {
                            data: 'nama_pembeli',
                            name: 'nama_pembeli',
                            defaultContent: '-',
                            searchable: false
                        },
                        {
                            data: 'user.name',
                            name: 'user.name',
                            defaultContent: '-',
                            className: 'text-center align-middle',
                            render: function(data) {
                                return data ? data.toUpperCase() : '-';
                            }
                        },
                        {
                            data: 'status',
                            searchable: false,
                            className: 'text-center align-middle',
                            render: function(data) {
                                const warna = {
                                    proses: 'warning',
                                    kirim: 'primary',
                                    selesai: 'success',
                                    batal: 'danger'
                                };

                                const color = warna[data] || 'secondary';
                                const label = warna[data] ? data.toUpperCase() : '-';

                                return `<span class="badge bg-${color}">
                                    ${label}
                                </span>`;
                            }
                        },
                    ],

                    language: {
                        search: '',
                        searchPlaceholder: 'Cari No. Pesanan / CS...',
                        loadingRecords: '',
                        processing: 'Memuat data...',
                        emptyTable: 'Belum ada data pesanan',
                        zeroRecords: 'Pesanan tidak ditemukan',
                        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ pesanan',
                        infoEmpty: 'Tidak ada pesanan',
                        infoFiltered: '',
                        paginate: {
                            previous: '‹',
                            next: '›'
                        }
                    }
                });
            });
        </script>
    @endpush
@endsection
