@extends('meta.layout.index')
@section('content')
    <div class="d-flex align-items-center gap-2 mb-3">
        <span class="bg-primary-subtle text-primary rounded-3 px-3 py-2">
            <i class="bi bi-pencil-square fs-5"></i>
        </span>
        <div>
            <h6 class="mb-1 fw-semibold">Belum Diedit</h6>
            <div class="text-muted small">
                Daftar pekerjaan editor berdasarkan kategori
            </div>
        </div>
    </div>

    <div class="bg-white border rounded-3 p-3 mb-3">
        <div class="row align-items-center g-4">
            <div class="col-12 col-lg-5">
                <div class="text-muted small mb-1">
                    Total Perproduk Belum Diedit
                </div>
                <div class="d-flex align-items-end gap-2">
                    <div class="fs-3 fw-bold text-primary">
                        {{ number_format($kategori->sum('total_perproduk'), 0, ',', '.') }}
                    </div>
                    <span class="badge bg-primary-subtle text-primary-emphasis mb-2">
                        {{ $kategori->count() }} kategori
                    </span>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <form method="GET" action="{{ route('meta.editor.ambilPekerjaan') }}" id="filterPekerjaanForm">
                    <div class="row g-2 align-items-end justify-content-lg-end">
                        <div class="col-12 col-md-7">
                            <label for="filterKategori" class="form-label small text-muted mb-1">
                                Cari berdasarkan kategori
                            </label>
                            <select name="kategori" id="filterKategori" class="form-select form-select-sm"
                                data-placeholder="Semua kategori">
                                <option value="">Semua kategori</option>
                                <option value="0" {{ $filterKategori === 0 ? 'selected' : '' }}>
                                    Belum Punya Kategori
                                </option>
                                @foreach ($daftarKategori as $itemKategori)
                                    <option value="{{ $itemKategori->id }}"
                                        {{ $filterKategori === $itemKategori->id ? 'selected' : '' }}>
                                        {{ $itemKategori->nama_kategori }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-auto">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-funnel me-1"></i>
                                Terapkan
                            </button>
                            @if ($filterKategori !== null)
                                <a href="{{ route('meta.editor.ambilPekerjaan') }}"
                                    class="btn btn-light border btn-sm ms-1">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="row g-3">
        @forelse ($kategori as $nama => $data)
            @php
                $tanpaKategori = $nama === 'Belum Punya Kategori';
            @endphp
            <div class="col-xl-3 col-lg-4 col-md-6 col-12">
                <div class="card kategori-card h-100 rounded-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div
                                class="kategori-icon {{ $tanpaKategori ? 'bg-warning-subtle text-warning-emphasis' : 'bg-primary-subtle text-primary' }}">
                                <i class="bi {{ $tanpaKategori ? 'bi-folder-x' : 'bi-folder2-open' }}"></i>
                            </div>
                            <span class="fs-3 fw-bold text-dark">
                                {{ number_format($data['total_perproduk'], 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="fw-semibold small text-uppercase mb-1">
                            {{ $nama }}
                        </div>
                        <div class="text-muted small">
                            Perproduk belum diedit
                        </div>
                    </div>
                    <div class="card-footer bg-white border-top px-3 py-2">
                        <a href="{{ route('meta.editor.pekerjaan', ['kategori' => $data['id']]) }}"
                            class="btn btn-sm btn-primary px-3 py-2 w-100 d-flex justify-content-between align-items-center btn-kategori">
                            <span class="text-white">Lihat Pekerjaan</span>
                            <i class="bi bi-arrow-right text-white"></i>
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="bg-white border rounded-3 p-5 text-center">
                    <i class="bi bi-check-circle text-success fs-1"></i>
                    <div class="fw-semibold mt-3">
                        Tidak Ada Pekerjaan
                    </div>
                    <div class="text-muted small mt-1">
                        Tidak ada produk yang menunggu penugasan editor.
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    @push('styles')
        <style>
            .kategori-card {
                border: 1px solid #e5e7eb;
                transition: border-color .2s, box-shadow .2s;
                overflow: hidden;
            }

            .kategori-card:hover {
                border-color: #86b7fe;
                box-shadow: 0 3px 12px rgba(13, 110, 253, .07);
            }

            .kategori-icon {
                width: 42px;
                height: 42px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
            }

            .btn-kategori {
                font-size: 12px;
                text-decoration: none;
                font-weight: 500;
            }

            .btn-kategori:hover {
                color: #084298 !important;
            }

            #filterKategori {
                min-height: 31px;
            }

            .filter-pekerjaan-form > div {
                min-width: 220px;
            }

            @media (max-width: 575.98px) {
                .filter-pekerjaan-form {
                    width: 100%;
                }

                .filter-pekerjaan-form > div {
                    flex: 1 1 190px;
                }
            }
        </style>
    @endpush
    @push('scripts')
        <script>
            $(document).ready(function() {
                $('#filterKategori').select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: $('#filterKategori').data('placeholder'),
                    allowClear: true,
                    minimumResultsForSearch: 0
                });
            });
        </script>
    @endpush
@endsection
