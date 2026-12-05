@extends('meta.layout.index')

@section('content')
    <div class="editor-detail-page">
        <div class="bg-white border rounded-3 px-3 py-2 mb-3 d-flex align-items-center gap-3">
            <a href="{{ route('meta.editor.sedangDiedit') }}" class="btn btn-light border btn-sm">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali
            </a>
            <div>
                <h5 class="mb-0 fw-semibold">Rincian Pekerjaan Editor</h5>
                <small class="text-muted">Informasi pesanan dan request editor.</small>
            </div>
            <button type="button" class="btn btn-success btn-sm ms-auto" id="editorChatToggle"
                aria-controls="editorChatDrawer" aria-expanded="false" title="Buka chat klarifikasi">
                <i class="bi bi-chat-dots me-1"></i>
                Chat
            </button>
        </div>

        <div class="row g-3">
            <div class="col-12 col-lg-5">
                <section class="editor-detail-card h-100">
                    <div class="editor-detail-card-header">
                        <span class="editor-detail-icon bg-primary-subtle text-primary">
                            <i class="bi bi-receipt"></i>
                        </span>
                        <div>
                            <h6 class="mb-0 fw-semibold">Informasi Pesanan</h6>
                            <small class="text-muted">Identitas pesanan terkait pekerjaan ini.</small>
                        </div>
                    </div>

                    <div class="editor-detail-card-body m-0 px-3 py-0">
                        {{-- NOMOR PESANAN --}}
                        <div class="detail-info-row">
                            <span class="detail-label">No. Pesanan</span>
                            <div class="detail-value">
                                <strong>{{ $perproduk->no_pesanan ?? '-' }}</strong>
                                <button type="button" class="detail-copy ms-1"
                                    data-copy="{{ $perproduk->no_pesanan ?? '' }}" title="Salin nomor pesanan"
                                    data-tooltip="Copy Text" aria-label="Salin nomor pesanan">
                                    <i class="bi bi-clipboard"></i>
                                </button>
                            </div>
                        </div>

                        {{-- PLATFORM --}}
                        <div class="detail-info-row">
                            <span class="detail-label">Platform</span>
                            <div class="detail-value">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="10" viewBox="0 0 60 40"
                                    fill="none">
                                    <path d="M30 20
                                                    C22 7 19 4 14 4
                                                    C6 4 2 17 3 28
                                                    C4 39 13 40 20 28
                                                    L35 7
                                                    C44 -3 55 8 57 23
                                                    C59 36 51 42 43 30
                                                    L23 5" stroke="#0866ff" stroke-width="6" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                <strong>
                                    {{ ($perproduk->pesanan->platform ?? '') === 'meta' ? 'Meta Ads' : Str::title($perproduk->pesanan->platform ?? '-') }}
                                </strong>
                            </div>
                        </div>

                        {{-- NAMA CS --}}
                        <div class="detail-info-row">
                            <span class="detail-label">Nama CS</span>
                            <div class="detail-value">
                                <i class="bi bi-headset"></i>
                                <strong>
                                    {{ Str::title($perproduk->pesanan->user->name ?? '-') }}
                                </strong>
                            </div>
                        </div>

                        {{-- NAMA PEMBELI --}}
                        <div class="detail-info-row">
                            <span class="detail-label">Pembeli</span>
                            <div class="detail-value">
                                {{ Str::title($perproduk->pesanan->nama_pembeli ?? '-') }}
                            </div>
                        </div>

                        {{-- TANGGAL ORDER --}}
                        <div class="detail-info-row">
                            <span class="detail-label">Tanggal Order</span>
                            <div class="detail-value">
                                {{ !empty($perproduk->pesanan->input_at)
                                    ? \Carbon\Carbon::parse($perproduk->pesanan->input_at)->timezone(config('app.timezone'))->format('d/m/Y H:i')
                                    : '-' }}
                            </div>
                        </div>

                        {{-- BATAS KIRIM --}}
                        <div class="detail-info-row">
                            <span class="detail-label">Batas Kirim</span>
                            <div class="detail-value">
                                @if (!empty($perproduk->pesanan->batas_kirim_at))
                                    @php
                                        $batasKirim = \Carbon\Carbon::parse($perproduk->pesanan->batas_kirim_at);
                                    @endphp
                                    @if ($batasKirim->isBefore(today()))
                                        <strong class="text-danger">
                                            <i class="bi bi-exclamation-circle-fill me-1"></i>
                                            {{ $batasKirim->format('d/m/Y H:i') }}
                                        </strong>
                                    @elseif ($batasKirim->isToday())
                                        <strong class="text-warning">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                            {{ $batasKirim->format('d/m/Y H:i') }}
                                        </strong>
                                    @else
                                        <strong class="text-success">
                                            <i class="bi bi-check-circle-fill me-1"></i>
                                            {{ $batasKirim->format('d/m/Y H:i') }}
                                        </strong>
                                    @endif
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12 col-lg-7">
                <section class="editor-detail-card h-100">
                    <div class="editor-detail-card-header">
                        <span class="editor-detail-icon bg-warning-subtle text-warning-emphasis">
                            <i class="bi bi-chat-left-text"></i>
                        </span>
                        <div>
                            <h6 class="mb-0 fw-semibold">Informasi Request</h6>
                            <small class="text-muted">Detail request yang harus diperhatikan editor.</small>
                        </div>
                    </div>

                    <div class="editor-detail-card-body">
                        @forelse ($perproduk->editorRequests as $requestEditor)
                            <div class="editor-request-box {{ $loop->last ? '' : 'mb-3' }}">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                    <span class="badge bg-primary-subtle text-primary-emphasis">
                                        Request {{ $loop->iteration }}
                                    </span>
                                    <span class="badge bg-light text-dark border">
                                        {{ strtoupper($requestEditor->status_request ?: 'NORMAL') }}
                                    </span>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <div class="editor-request-label">Plat Lengkap</div>
                                        <div class="editor-request-value">
                                            {{ $requestEditor->plat_lengkap ?: '-' }}
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="editor-request-label">Nama</div>
                                        <div class="editor-request-value">
                                            {{ $requestEditor->nama ?: '-' }}
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="editor-request-label">Tanggal / Bulan / Tahun</div>
                                        <div class="editor-request-value">
                                            {{ $requestEditor->tanggal_bulan_tahun ?: '-' }}
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="editor-request-label">Jumlah Editor</div>
                                        <div class="editor-request-value">
                                            {{ $requestEditor->jumlah_editor ?? '-' }}
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="editor-request-label">Korlantas</div>
                                        <div class="editor-request-value">
                                            {{ $requestEditor->tanpa_korlantas ? 'Tidak diperlukan' : 'Diperlukan' }}
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="editor-request-label">Heartbeat</div>
                                        <div class="editor-request-value">
                                            {{ $requestEditor->tanpa_heartbeat ? 'Tidak diperlukan' : 'Diperlukan' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-chat-square-text fs-2 d-block mb-2"></i>
                                Belum ada informasi request untuk perproduk ini.
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="col-12">
                <section class="editor-detail-card">
                    <div class="editor-detail-card-header">
                        <span class="editor-detail-icon bg-info-subtle text-info-emphasis">
                            <i class="bi bi-images"></i>
                        </span>
                        <div>
                            <h6 class="mb-0 fw-semibold">Foto Request</h6>
                            <small class="text-muted">Geser galeri atau klik foto untuk melihat lebih besar.</small>
                        </div>
                    </div>

                    <div class="editor-detail-card-body">
                        @php
                            $fotoRequest = $perproduk->reqfoto->filter(fn($foto) => filled($foto->foto))->values();
                        @endphp

                        @if ($fotoRequest->isNotEmpty())
                            <div class="request-photo-gallery" aria-label="Galeri foto request">
                                @foreach ($fotoRequest as $index => $foto)
                                    <button type="button" class="request-photo-thumb"
                                        data-photo-index="{{ $index }}" data-photo-src="{{ $foto->foto }}"
                                        aria-label="Lihat foto request {{ $index + 1 }}">
                                        <img src="{{ $foto->foto }}" alt="Foto request {{ $index + 1 }}"
                                            loading="lazy">
                                        <span class="request-photo-number">{{ $index + 1 }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-image fs-2 d-block mb-2"></i>
                                Belum ada foto request untuk perproduk ini.
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>

    @if ($fotoRequest->isNotEmpty())
        <div class="modal fade request-photo-modal" id="requestPhotoModal" tabindex="-1"
            aria-labelledby="requestPhotoModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-xl">
                <div class="modal-content">
                    <div class="modal-header border-0">
                        <div>
                            <h5 class="modal-title" id="requestPhotoModalLabel">Foto Request</h5>
                            <small class="text-muted" id="requestPhotoCounter"></small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body pt-0">
                        <div class="request-photo-stage" id="requestPhotoStage">
                            <button type="button" class="request-photo-nav request-photo-prev" id="requestPhotoPrev"
                                aria-label="Foto sebelumnya">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <img id="requestPhotoPreview" src="" alt="Preview foto request">
                            <button type="button" class="request-photo-nav request-photo-next" id="requestPhotoNext"
                                aria-label="Foto berikutnya">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>
                        <div class="d-flex justify-content-center align-items-center gap-2 mt-3">
                            <button type="button" class="btn btn-light border btn-sm" id="requestPhotoZoomOut"
                                title="Perkecil">
                                <i class="bi bi-dash-lg"></i>
                            </button>
                            <button type="button" class="btn btn-light border btn-sm" id="requestPhotoZoomReset">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                            </button>
                            <button type="button" class="btn btn-light border btn-sm" id="requestPhotoZoomIn"
                                title="Perbesar">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="editor-chat-backdrop" id="editorChatBackdrop"></div>
    <aside class="editor-chat-drawer" id="editorChatDrawer" aria-hidden="true">
        <div class="editor-chat-drawer-header">
            <div class="d-flex align-items-center gap-2">
                <span class="editor-detail-icon bg-success-subtle text-success">
                    <i class="bi bi-chat-dots"></i>
                </span>
                <div>
                    <h6 class="mb-0 fw-semibold">Chat Klarifikasi</h6>
                    <small class="text-muted">Hubungi CS terkait pesanan ini.</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-secondary-subtle text-secondary-emphasis" id="editorChatStatus">
                    Belum dimuat
                </span>
                <button type="button" class="btn-close" id="editorChatClose" aria-label="Tutup chat"></button>
            </div>
        </div>

        <div class="editor-chat-body" id="editorChatCollapse">
            <div class="alert alert-danger py-2 px-3 small d-none mb-3" id="editorChatAlert"></div>
            <div class="editor-chat-loading d-none" id="editorChatLoading">
                <span class="spinner-border spinner-border-sm text-success me-2" aria-hidden="true"></span>
                Memuat percakapan...
            </div>
            <div class="editor-chat-messages" id="editorChatMessages" aria-live="polite">
                <div class="editor-chat-empty">
                    <i class="bi bi-chat-square-text"></i>
                    <span>Klik ikon Chat untuk memuat percakapan.</span>
                </div>
            </div>
            <form id="editorChatForm" class="editor-chat-form">
                <div class="editor-chat-media-picker mb-2">
                    <label for="editorChatMedia" class="btn btn-light btn-sm border mb-0">
                        <i class="bi bi-paperclip me-1"></i>
                        Lampirkan gambar
                    </label>
                    <input type="file" id="editorChatMedia" class="d-none"
                        accept="image/jpeg,image/png,image/webp,image/gif">
                    <div class="editor-chat-media-selected d-none" id="editorChatMediaSelected">
                        <i class="bi bi-image me-1"></i>
                        <span id="editorChatMediaName"></span>
                        <button type="button" class="btn btn-link btn-sm p-0 ms-auto text-danger"
                            id="editorChatMediaRemove" aria-label="Hapus lampiran">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
                <textarea id="editorChatInput" class="form-control" rows="2" maxlength="10000"
                    placeholder="Tulis pesan untuk CS..."></textarea>
                <div class="d-flex justify-content-between align-items-center gap-2 mt-2">
                    <small class="text-muted">Gambar maksimal 10 MB.</small>
                    <button type="submit" class="btn btn-success btn-sm" id="editorChatSend">
                        <i class="bi bi-send me-1"></i>
                        Kirim
                    </button>
                </div>
            </form>
        </div>
    </aside>

    @push('styles')
        <style>
            .editor-detail-card {
                overflow: hidden;
                background: #fff;
                border: 1px solid #e9ecef;
                border-radius: 14px;
                box-shadow: 0 .25rem .9rem rgba(30, 60, 90, .05);
            }

            .editor-detail-card-header {
                display: flex;
                align-items: center;
                gap: .75rem;
                padding: 1rem 1.1rem;
                border-bottom: 1px solid #edf0f2;
            }

            .editor-detail-card-body {
                padding: 1.1rem;
            }

            .editor-detail-icon {
                width: 38px;
                height: 38px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border-radius: 11px;
                font-size: 1.05rem;
                flex: 0 0 auto;
            }

            .editor-detail-info-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 1rem;
                padding: .85rem 0;
                border-bottom: 1px dashed #e9ecef;
            }

            .editor-detail-info-row:first-child {
                padding-top: 0;
            }

            .editor-detail-info-row:last-child {
                padding-bottom: 0;
                border-bottom: 0;
            }

            .editor-detail-label,
            .editor-request-label {
                color: #6c757d;
                font-size: .78rem;
            }

            .editor-detail-value,
            .editor-request-value {
                color: #212529;
                text-align: right;
                overflow-wrap: anywhere;
            }

            .editor-request-box {
                padding: 1rem;
                border: 1px solid #e9ecef;
                border-radius: 12px;
                background: #fbfcfd;
            }

            .editor-request-value {
                margin-top: .25rem;
                text-align: left;
                font-weight: 600;
            }

            .request-photo-gallery {
                display: flex;
                gap: .85rem;
                overflow-x: auto;
                padding: .25rem .1rem .75rem;
                scroll-snap-type: x proximity;
                scrollbar-width: thin;
            }

            .request-photo-thumb {
                position: relative;
                flex: 0 0 150px;
                height: 150px;
                padding: 0;
                overflow: hidden;
                border: 1px solid #dee2e6;
                border-radius: 12px;
                background: #f8f9fa;
                cursor: zoom-in;
                scroll-snap-align: start;
            }

            .request-photo-thumb img {
                width: 100%;
                height: 100%;
                display: block;
                object-fit: cover;
                transition: transform .2s ease;
            }

            .request-photo-thumb:hover img {
                transform: scale(1.06);
            }

            .request-photo-number {
                position: absolute;
                left: .5rem;
                bottom: .5rem;
                min-width: 24px;
                padding: .2rem .4rem;
                border-radius: 999px;
                background: rgba(0, 0, 0, .62);
                color: #fff;
                font-size: .72rem;
                line-height: 1.2;
            }

            .request-photo-modal .modal-content {
                border: 0;
                border-radius: 16px;
                overflow: hidden;
            }

            .request-photo-stage {
                position: relative;
                min-height: min(68vh, 620px);
                display: flex;
                align-items: center;
                justify-content: center;
                overflow: hidden;
                border-radius: 12px;
                background: #111827;
                touch-action: none;
            }

            .request-photo-stage img {
                max-width: 88%;
                max-height: 64vh;
                object-fit: contain;
                user-select: none;
                cursor: grab;
                transform-origin: center center;
                transition: transform .15s ease;
            }

            .request-photo-stage img:active {
                cursor: grabbing;
            }

            .request-photo-nav {
                position: absolute;
                z-index: 2;
                top: 50%;
                width: 42px;
                height: 42px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border: 0;
                border-radius: 50%;
                background: rgba(255, 255, 255, .88);
                color: #212529;
                transform: translateY(-50%);
                box-shadow: 0 .25rem .75rem rgba(0, 0, 0, .25);
            }

            .request-photo-nav:hover {
                background: #fff;
            }

            .request-photo-prev {
                left: 1rem;
            }

            .request-photo-next {
                right: 1rem;
            }

            .editor-chat-card {
                overflow: hidden;
                background: #fff;
                border: 1px solid #e9ecef;
                border-radius: 14px;
                box-shadow: 0 .25rem .9rem rgba(30, 60, 90, .05);
            }

            .editor-chat-backdrop {
                position: fixed;
                z-index: 1040;
                inset: 0;
                display: none;
                background: rgba(15, 23, 42, .08);
            }

            .editor-chat-backdrop.is-visible {
                display: block;
            }

            .editor-chat-drawer {
                position: fixed;
                z-index: 1050;
                top: 5.25rem;
                right: 1.25rem;
                width: min(380px, calc(100vw - 2rem));
                height: min(620px, calc(100vh - 6.5rem));
                min-height: 360px;
                display: flex;
                flex-direction: column;
                background: #fff;
                border: 1px solid rgba(25, 135, 84, .12);
                border-radius: 16px;
                box-shadow: 0 .75rem 2rem rgba(15, 23, 42, .18);
                overflow: hidden;
                transform: translateX(calc(100% + 2rem));
                transition: transform .25s ease;
            }

            .editor-chat-drawer.is-open {
                transform: translateX(0);
            }

            .editor-chat-drawer-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: .75rem;
                padding: .8rem .9rem;
                border-bottom: 1px solid #edf0f2;
            }

            .editor-chat-drawer .editor-chat-body {
                min-height: 0;
                flex: 1 1 auto;
                display: flex;
                flex-direction: column;
                overflow: hidden;
                padding: .75rem .9rem;
                border-top: 0;
            }

            .editor-chat-toggle {
                width: 100%;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 1rem;
                padding: .9rem 1.1rem;
                border: 0;
                background: #fff;
                color: #212529;
                text-align: left;
            }

            .editor-chat-toggle:hover {
                background: #f8fbf9;
            }

            .editor-chat-chevron {
                transition: transform .2s ease;
            }

            .editor-chat-toggle[aria-expanded="true"] .editor-chat-chevron {
                transform: rotate(180deg);
            }

            .editor-chat-body {
                padding: 0 1.1rem 1.1rem;
                border-top: 1px solid #edf0f2;
            }

            .editor-chat-messages {
                min-height: 90px;
                flex: 1 1 auto;
                overflow-y: auto;
                padding: .65rem .2rem;
            }

            .editor-chat-empty {
                min-height: 120px;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-direction: column;
                gap: .35rem;
                color: #6c757d;
                text-align: center;
            }

            .editor-chat-empty i {
                font-size: 1.8rem;
                color: #75b798;
            }

            .editor-chat-message {
                display: flex;
                margin-bottom: .75rem;
            }

            .editor-chat-message.is-mine {
                justify-content: flex-end;
            }

            .editor-chat-bubble {
                max-width: min(80%, 620px);
                padding: .65rem .8rem;
                border-radius: 12px;
                background: #f1f3f5;
            }

            .editor-chat-message.is-mine .editor-chat-bubble {
                background: #d1e7dd;
            }

            .editor-chat-message-meta {
                display: flex;
                align-items: center;
                gap: .45rem;
                margin-bottom: .25rem;
                color: #6c757d;
                font-size: .7rem;
            }

            .editor-chat-message-text {
                white-space: pre-wrap;
                overflow-wrap: anywhere;
                font-size: .88rem;
            }

            .editor-chat-form {
                padding-top: .85rem;
                border-top: 1px solid #edf0f2;
            }

            .editor-chat-form textarea {
                resize: vertical;
                min-height: 68px;
            }

            .editor-chat-media-selected {
                display: flex;
                align-items: center;
                gap: .35rem;
                margin-top: .5rem;
                padding: .45rem .6rem;
                border: 1px solid #d9eee2;
                border-radius: 8px;
                background: #f4fbf6;
                color: #356b4a;
                font-size: .78rem;
            }

            .editor-chat-media-selected span {
                min-width: 0;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .editor-chat-attachment {
                display: block;
                width: min(220px, 100%);
                margin-top: .45rem;
                overflow: hidden;
                border-radius: 9px;
                background: #e9ecef;
            }

            .editor-chat-attachment img {
                display: block;
                width: 100%;
                max-height: 180px;
                object-fit: cover;
            }

            @media (max-width: 575.98px) {
                .editor-chat-drawer {
                    top: 1rem;
                    right: 1rem;
                    width: calc(100vw - 2rem);
                    height: calc(100vh - 2rem);
                    max-height: none;
                    min-height: 0;
                }

                .editor-detail-info-row {
                    align-items: flex-start;
                    flex-direction: column;
                    gap: .25rem;
                }

                .editor-detail-value {
                    text-align: left;
                }

                .request-photo-thumb {
                    flex-basis: 118px;
                    height: 118px;
                }

                .request-photo-stage {
                    min-height: 55vh;
                }

                .request-photo-nav {
                    width: 36px;
                    height: 36px;
                }

                .editor-chat-toggle {
                    align-items: flex-start;
                }

                .editor-chat-toggle>span:last-child {
                    flex-direction: column;
                    align-items: flex-end !important;
                    gap: .25rem !important;
                }

                .editor-chat-bubble {
                    max-width: 92%;
                }
            }

            .detail-value {
                position: relative;
                padding-left: 15px;
            }

            .detail-value::before {
                content: ":";
                position: absolute;
                left: 0;
                color: #6c757d;
            }
        </style>
        <link rel="stylesheet" href="{{ asset('css/Meta/rincian.css') }}">
    @endpush

    @if ($fotoRequest->isNotEmpty())
        @push('scripts')
            <script>
                $(document).ready(function() {
                    const photoItems = @json($fotoRequest->pluck('foto')->values());
                    const modalElement = document.getElementById('requestPhotoModal');
                    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
                    const $preview = $('#requestPhotoPreview');
                    const $counter = $('#requestPhotoCounter');
                    let currentIndex = 0;
                    let scale = 1;
                    let translateX = 0;
                    let translateY = 0;
                    let dragging = false;
                    let startX = 0;
                    let startY = 0;

                    function applyTransform() {
                        $preview.css('transform',
                            `translate(${translateX}px, ${translateY}px) scale(${scale})`);
                    }

                    function resetZoom() {
                        scale = 1;
                        translateX = 0;
                        translateY = 0;
                        applyTransform();
                    }

                    function showPhoto(index) {
                        currentIndex = (index + photoItems.length) % photoItems.length;
                        $preview.attr('src', photoItems[currentIndex]);
                        $counter.text(`${currentIndex + 1} dari ${photoItems.length}`);
                        resetZoom();
                        $('#requestPhotoPrev, #requestPhotoNext').toggle(photoItems.length > 1);
                    }

                    $('.request-photo-thumb').on('click', function() {
                        showPhoto(Number($(this).data('photo-index')));
                        modal.show();
                    });

                    $('#requestPhotoPrev').on('click', function() {
                        showPhoto(currentIndex - 1);
                    });

                    $('#requestPhotoNext').on('click', function() {
                        showPhoto(currentIndex + 1);
                    });

                    $('#requestPhotoZoomIn').on('click', function() {
                        scale = Math.min(scale + .25, 4);
                        applyTransform();
                    });

                    $('#requestPhotoZoomOut').on('click', function() {
                        scale = Math.max(scale - .25, .5);
                        applyTransform();
                    });

                    $('#requestPhotoZoomReset').on('click', resetZoom);

                    $('#requestPhotoStage').on('wheel', function(event) {
                        event.preventDefault();
                        scale = Math.max(.5, Math.min(4, scale +
                            (event.originalEvent.deltaY < 0 ? .2 : -.2)));
                        applyTransform();
                    });

                    $preview.on('pointerdown', function(event) {
                        if (scale <= 1) return;
                        dragging = true;
                        startX = event.clientX - translateX;
                        startY = event.clientY - translateY;
                        this.setPointerCapture?.(event.pointerId);
                    });

                    $preview.on('pointermove', function(event) {
                        if (!dragging) return;
                        translateX = event.clientX - startX;
                        translateY = event.clientY - startY;
                        applyTransform();
                    });

                    $preview.on('pointerup pointercancel pointerleave', function() {
                        dragging = false;
                    });

                    $(document).on('keydown.requestPhotoGallery', function(event) {
                        if (!modalElement.classList.contains('show')) return;
                        if (event.key === 'ArrowLeft') showPhoto(currentIndex - 1);
                        if (event.key === 'ArrowRight') showPhoto(currentIndex + 1);
                        if (event.key === '+') $('#requestPhotoZoomIn').trigger('click');
                        if (event.key === '-') $('#requestPhotoZoomOut').trigger('click');
                    });
                });
            </script>
        @endpush
    @endif

    @push('scripts')
        <script src="https://js.pusher.com/8.4.0/pusher.min.js"></script>
        <script>
            $(document).ready(function() {
                const chatConfig = {
                    noPesanan: @json($perproduk->no_pesanan),
                    idPerproduk: @json($perproduk->id_per_produk),
                    currentUserId: Number(@json(auth()->id())),
                    csrfToken: @json(csrf_token()),
                    findUrl: @json(route('meta.editor.chat.find-by-order', ['noPesanan' => $perproduk->no_pesanan])),
                    baseUrl: @json(url('meta/editor/chat-klarifikasi-packing'))
                };

                const reverbConfig = {
                    key: @json(config('broadcasting.connections.reverb.key')),
                    host: @json(config('broadcasting.connections.reverb.options.host')),
                    port: @json((int) config('broadcasting.connections.reverb.options.port')),
                    scheme: @json(config('broadcasting.connections.reverb.options.scheme')),
                    authUrl: @json(route('broadcasting.auth'))
                };

                const $chatDrawer = $('#editorChatDrawer');
                const $chatBackdrop = $('#editorChatBackdrop');
                const $chatToggle = $('#editorChatToggle');
                const $chatClose = $('#editorChatClose');
                const $chatMessages = $('#editorChatMessages');
                const $chatStatus = $('#editorChatStatus');
                const $chatAlert = $('#editorChatAlert');
                const $chatLoading = $('#editorChatLoading');
                const $chatInput = $('#editorChatInput');
                const $chatSend = $('#editorChatSend');
                const $chatMedia = $('#editorChatMedia');
                const $chatMediaSelected = $('#editorChatMediaSelected');
                const $chatMediaName = $('#editorChatMediaName');
                const $chatMediaRemove = $('#editorChatMediaRemove');
                let chat = null;
                let isLoading = false;
                let reverb = null;
                let realtimeChannel = null;
                let realtimeChatId = null;

                function escapeHtml(value) {
                    return $('<div>').text(value ?? '').html();
                }

                function showChatError(message) {
                    $chatAlert.removeClass('d-none').text(message || 'Gagal memuat chat.');
                }

                function clearChatError() {
                    $chatAlert.addClass('d-none').text('');
                }

                function setChatLoading(value) {
                    $chatLoading.toggleClass('d-none', !value);
                    $chatSend.prop('disabled', value || chat?.status === 'selesai');
                }

                function setRealtimeStatus(connected) {
                    if (!chat || chat.status === 'selesai') return;

                    $chatStatus.text(connected ? statusLabel(chat.status) : 'Menghubungkan...');
                }

                function unsubscribeRealtime() {
                    if (reverb && realtimeChatId) {
                        reverb.unsubscribe(`private-packing-chat.${realtimeChatId}`);
                    }

                    realtimeChannel = null;
                    realtimeChatId = null;
                }

                function subscribeRealtime() {
                    if (!chat?.id || !window.Pusher) return;
                    if (realtimeChatId === Number(chat.id) && realtimeChannel) return;

                    unsubscribeRealtime();

                    if (!reverb) {
                        reverb = new Pusher(reverbConfig.key, {
                            wsHost: reverbConfig.host,
                            wsPort: reverbConfig.port,
                            wssPort: reverbConfig.port,
                            forceTLS: reverbConfig.scheme === 'https',
                            enabledTransports: ['ws', 'wss'],
                            authEndpoint: reverbConfig.authUrl,
                            auth: {
                                headers: {
                                    Accept: 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': chatConfig.csrfToken
                                }
                            }
                        });

                        reverb.connection.bind('connected', function() {
                            setRealtimeStatus(true);
                        });
                        reverb.connection.bind('connecting', function() {
                            setRealtimeStatus(false);
                        });
                        reverb.connection.bind('disconnected', function() {
                            setRealtimeStatus(false);
                        });
                        reverb.connection.bind('error', function() {
                            setRealtimeStatus(false);
                        });
                    }

                    realtimeChatId = Number(chat.id);
                    realtimeChannel = reverb.subscribe(`private-packing-chat.${realtimeChatId}`);
                    realtimeChannel.bind('chat.pesan.baru', function() {
                        refreshChat().catch(() => {});
                    });
                    realtimeChannel.bind('chat.pesan.dibaca', function() {
                        refreshChat().catch(() => {});
                    });
                }

                async function requestChat(url, options = {}) {
                    const response = await fetch(url, {
                        credentials: 'same-origin',
                        ...options,
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': chatConfig.csrfToken,
                            ...(options.headers || {})
                        }
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || payload.success === false) {
                        throw new Error(payload.message || 'Permintaan chat gagal.');
                    }

                    return payload;
                }

                function statusLabel(status) {
                    return {
                        menunggu_jawaban: 'Menunggu jawaban',
                        dibalas: 'Dibalas',
                        selesai: 'Selesai'
                    } [status] || 'Belum ada chat';
                }

                function chatRequestOptions(fields, media = null) {
                    if (media) {
                        const formData = new FormData();
                        Object.entries(fields).forEach(([key, value]) => {
                            if (value !== null && value !== undefined && value !== '') {
                                formData.append(key, value);
                            }
                        });
                        formData.append('media', media);

                        return {
                            body: formData
                        };
                    }

                    return {
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(fields)
                    };
                }

                function renderChatMessages(messages) {
                    if (!messages.length) {
                        $chatMessages.html(`
                            <div class="editor-chat-empty">
                                <i class="bi bi-chat-square-text"></i>
                                <span>Belum ada pesan. Sampaikan klarifikasi kepada CS.</span>
                            </div>
                        `);
                        return;
                    }

                    $chatMessages.html(messages.map(function(message) {
                        const mine = Number(message.pengirim_user_id) === chatConfig.currentUserId;
                        const sender = message.pengirim?.name || (mine ? 'Anda' : 'CS');
                        const createdAt = message.created_at ?
                            new Date(message.created_at).toLocaleString('id-ID', {
                                day: '2-digit',
                                month: 'short',
                                hour: '2-digit',
                                minute: '2-digit'
                            }) : '';

                        const attachment = message.media_url ? `
                            <a class="editor-chat-attachment" href="${escapeHtml(message.media_url)}"
                                target="_blank" rel="noopener" title="Buka gambar">
                                <img src="${escapeHtml(message.media_url)}" alt="Lampiran chat" loading="lazy">
                            </a>
                        ` : '';
                        const text = message.pesan ?
                            `<div class="editor-chat-message-text">${escapeHtml(message.pesan)}</div>` : '';

                        return `
                            <div class="editor-chat-message ${mine ? 'is-mine' : ''}">
                                <div class="editor-chat-bubble">
                                    <div class="editor-chat-message-meta">
                                        <strong>${escapeHtml(sender)}</strong>
                                        <span>${escapeHtml(createdAt)}</span>
                                    </div>
                                    ${attachment}
                                    ${text}
                                </div>
                            </div>
                        `;
                    }).join(''));

                    $chatMessages.scrollTop($chatMessages[0].scrollHeight);
                }

                function updateChatState(messages = []) {
                    $chatStatus.text(statusLabel(chat?.status));
                    $chatStatus
                        .removeClass(
                            'bg-secondary-subtle text-secondary-emphasis bg-success-subtle text-success-emphasis')
                        .addClass(chat?.status === 'selesai' ?
                            'bg-success-subtle text-success-emphasis' :
                            'bg-secondary-subtle text-secondary-emphasis');
                    $chatInput.prop('disabled', chat?.status === 'selesai');
                    $chatInput.attr('placeholder', chat?.status === 'selesai' ?
                        'Chat sudah selesai.' : 'Tulis pesan untuk CS...');
                    $chatSend.prop('disabled', chat?.status === 'selesai');

                    const latestIncoming = messages
                        .filter(message => Number(message.pengirim_user_id) !== chatConfig.currentUserId)
                        .at(-1);

                    if (chat?.id && latestIncoming?.id) {
                        requestChat(`${chatConfig.baseUrl}/${chat.id}/dibaca`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                last_message_id: latestIncoming.id
                            })
                        }).catch(() => {});
                    }
                }

                async function refreshChat() {
                    if (!chat?.id) return;

                    const payload = await requestChat(`${chatConfig.baseUrl}/${chat.id}`);
                    chat = payload.data.chat;
                    const messages = payload.data.pesan || [];
                    renderChatMessages(messages);
                    updateChatState(messages);
                    subscribeRealtime();
                }

                async function loadChat() {
                    if (isLoading) return;

                    isLoading = true;
                    clearChatError();
                    setChatLoading(true);

                    try {
                        const payload = await requestChat(chatConfig.findUrl);
                        chat = payload.exists ? payload.data : null;

                        if (chat) {
                            await refreshChat();
                        } else {
                            renderChatMessages([]);
                            updateChatState([]);
                        }
                    } catch (error) {
                        showChatError(error.message);
                    } finally {
                        isLoading = false;
                        setChatLoading(false);
                    }
                }

                $('#editorChatForm').on('submit', async function(event) {
                    event.preventDefault();
                    const pesan = String($chatInput.val() || '').trim();
                    const media = $chatMedia[0]?.files?.[0] || null;
                    if ((!pesan && !media) || chat?.status === 'selesai') return;

                    $chatSend.prop('disabled', true);
                    clearChatError();

                    try {
                        let payload;
                        if (!chat?.id) {
                            payload = await requestChat(`${chatConfig.baseUrl}/`, {
                                method: 'POST',
                                ...chatRequestOptions({
                                    no_pesanan: chatConfig.noPesanan,
                                    id_per_produk: chatConfig.idPerproduk,
                                    topik: 'Klarifikasi Editor',
                                    pesan
                                }, media)
                            });
                            chat = payload.data;
                        } else {
                            await requestChat(`${chatConfig.baseUrl}/${chat.id}/pesan`, {
                                method: 'POST',
                                ...chatRequestOptions({
                                    pesan
                                }, media)
                            });
                        }

                        $chatInput.val('');
                        $chatMedia.val('');
                        $chatMediaSelected.addClass('d-none');
                        $chatMediaName.text('');
                        await refreshChat();
                    } catch (error) {
                        showChatError(error.message);
                    } finally {
                        $chatSend.prop('disabled', chat?.status === 'selesai');
                    }
                });

                $chatMedia.on('change', function() {
                    const file = this.files?.[0];
                    if (!file) {
                        $chatMediaSelected.addClass('d-none');
                        $chatMediaName.text('');
                        return;
                    }

                    $chatMediaName.text(file.name);
                    $chatMediaSelected.removeClass('d-none');
                });

                $chatMediaRemove.on('click', function() {
                    $chatMedia.val('');
                    $chatMediaSelected.addClass('d-none');
                    $chatMediaName.text('');
                });

                function openChat() {
                    $chatDrawer.addClass('is-open').attr('aria-hidden', 'false');
                    $chatBackdrop.addClass('is-visible');
                    $chatToggle.attr('aria-expanded', 'true');
                    loadChat();
                }

                function closeChat() {
                    $chatDrawer.removeClass('is-open').attr('aria-hidden', 'true');
                    $chatBackdrop.removeClass('is-visible');
                    $chatToggle.attr('aria-expanded', 'false');
                    unsubscribeRealtime();
                }

                $chatToggle.on('click', openChat);
                $chatClose.on('click', closeChat);
                $chatBackdrop.on('click', closeChat);

                $(document).on('keydown.editorChat', function(event) {
                    if (event.key === 'Escape' && $chatDrawer.hasClass('is-open')) {
                        closeChat();
                    }
                });

                $(document).on('click', '.detail-copy', async function() {
                    const button = $(this);
                    const text = button.attr('data-copy');
                    if (!text) return;
                    try {
                        await navigator.clipboard.writeText(text);
                        button.html('<i class="bi bi-check-lg text-success"></i>');
                        setTimeout(() => {
                            button.html('<i class="bi bi-clipboard"></i>');
                        }, 1500);
                    } catch (error) {
                        console.error('Gagal menyalin:', error);
                    }
                });
            });
        </script>
    @endpush
@endsection
