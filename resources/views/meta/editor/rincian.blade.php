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
            <div class="d-flex align-items-center gap-2 ms-auto">
                @if ($perproduk->pengerjaan_editor_at == null && (int) $perproduk->editor_id === (int) auth()->id())
                    <button type="button" class="btn btn-success btn-sm" id="selesaidikerjakan" title="Selesaikan tugas">
                        <i class="bi bi-check-circle me-1"></i>
                        Selesaikan Tugas
                    </button>
                @endif
                <button type="button" class="btn btn-success bg-success btn-sm" id="editorChatToggle"
                    aria-controls="editorChatDrawer" aria-expanded="false" title="Buka chat klarifikasi">
                    <i class="bi bi-chat-dots me-1"></i>
                    Chat
                </button>
            </div>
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
                                                                                                        L23 5"
                                        stroke="#0866ff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" />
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

                    <div class="editor-detail-card-body p-3">
                        @if (!empty($perproduk->catatan))
                            <div class="small text-dark text-break lh-base">
                                {!! $perproduk->catatan !!}
                            </div>
                        @else
                            <div class="text-center text-muted py-4 small">
                                <i class="bi bi-chat-square-text fs-2 d-block mb-2"></i>
                                Belum ada informasi catatan untuk produk ini.
                            </div>
                        @endif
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

    {{-- Modal Galery --}}
    @if ($fotoRequest->isNotEmpty())
        <div class="modal fade request-photo-modal" id="requestPhotoModal" tabindex="-1"
            aria-labelledby="requestPhotoModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-xl request-photo-dialog">
                <div class="modal-content">
                    <div class="modal-header request-photo-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="request-photo-title-icon" aria-hidden="true">
                                <i class="bi bi-images"></i>
                            </span>
                            <div>
                                <h5 class="modal-title" id="requestPhotoModalLabel">Foto Request</h5>
                                <small id="requestPhotoCounter">Lihat referensi foto pekerjaan</small>
                            </div>
                        </div>
                        <button type="button" class="request-photo-close" data-bs-dismiss="modal" aria-label="Tutup">
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="modal-body request-photo-body">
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
                        <div class="request-photo-toolbar">
                            <button type="button" class="request-photo-control" id="requestPhotoZoomOut"
                                title="Perkecil">
                                <i class="bi bi-dash-lg"></i>
                            </button>
                            <button type="button" class="request-photo-control request-photo-reset"
                                id="requestPhotoZoomReset">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                <span>Reset</span>
                            </button>
                            <button type="button" class="request-photo-control" id="requestPhotoZoomIn"
                                title="Perbesar">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                            <span class="request-photo-hint">
                                <i class="bi bi-mouse2 me-1"></i>Scroll untuk zoom · Geser foto saat diperbesar
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Popup Chat --}}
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
                {{-- PREVIEW LAMPIRAN --}}
                <div class="editor-chat-media-selected d-none" id="editorChatMediaSelected">
                    <span class="editor-chat-media-icon" aria-hidden="true">
                        <i class="bi bi-image"></i>
                    </span>
                    <span class="editor-chat-media-copy">
                        <small>Lampiran siap dikirim</small>
                        <strong id="editorChatMediaName"></strong>
                    </span>
                    <button type="button" class="editor-chat-media-remove" id="editorChatMediaRemove"
                        aria-label="Hapus lampiran" title="Hapus lampiran">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>

                {{-- CHAT INPUT --}}
                <div class="editor-chat-composer">

                    {{-- LAMPIRAN --}}
                    <label for="editorChatMedia" class="editor-chat-attach" title="Lampirkan gambar (maksimal 10 MB)">
                        <i class="bi bi-paperclip" aria-hidden="true"></i>
                        <span class="visually-hidden">Lampirkan gambar</span>
                    </label>
                    <input type="file" id="editorChatMedia" class="d-none"
                        accept="image/jpeg,image/png,image/webp,image/gif">

                    {{-- PESAN --}}
                    <div class="editor-chat-input-wrap">
                        <textarea id="editorChatInput" class="editor-chat-input" rows="1" maxlength="10000"
                            placeholder="Tulis pesan untuk CS..."></textarea>
                    </div>

                    {{-- KIRIM --}}
                    <button type="submit" class="editor-chat-send" id="editorChatSend" title="Kirim pesan"
                        aria-label="Kirim pesan">
                        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"
                            fill="currentColor">
                            <path d="M2 21L23 12L2 3V10L17 12L2 14V21Z" />
                        </svg>
                    </button>
                </div>
            </form>
        </div>
    </aside>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/Meta/rincian_editor.css') }}">
        <link rel="stylesheet" href="{{ asset('css/Meta/rincian.css') }}">
    @endpush

    {{-- Menampil Kan Galery --}}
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
        <script>
            $(document).ready(function() {
                const taskConfig = {
                    csrfToken: @json(csrf_token()),
                    completeUrl: @json(route('meta.editor.selesaikanTugas', ['idPerproduk' => $perproduk->id_per_produk])),
                    returnUrl: @json(route('meta.editor.sedangDiedit'))
                };

                // Selesaikan Tugas
                $('#selesaidikerjakan').on('click', function() {
                    const $button = $(this);
                    Swal.fire({
                        title: 'Selesaikan tugas?',
                        text: 'Tugas ini akan dipindahkan dari daftar sedang diedit.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, selesaikan',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#198754',
                        reverseButtons: true
                    }).then(function(result) {
                        if (!result.isConfirmed) return;

                        $.ajax({
                            url: taskConfig.completeUrl,
                            type: 'POST',
                            dataType: 'json',
                            headers: {
                                'X-CSRF-TOKEN': taskConfig.csrfToken
                            },
                            beforeSend: function() {
                                $button.prop('disabled', true);
                                Swal.fire({
                                    title: 'Menyelesaikan tugas...',
                                    allowOutsideClick: false,
                                    allowEscapeKey: false,
                                    didOpen: () => Swal.showLoading()
                                });
                            },
                            success: function(response) {
                                if (response.success === false) {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Gagal',
                                        text: response.message ||
                                            'Gagal menyelesaikan tugas.'
                                    });
                                    $button.prop('disabled', false);
                                    return;
                                }

                                Swal.fire({
                                    icon: 'success',
                                    title: 'Tugas selesai',
                                    text: response.message,
                                    confirmButtonColor: '#198754'
                                }).then(function() {
                                    window.location.href = taskConfig.returnUrl;
                                });
                            },
                            error: function(xhr) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    text: xhr.responseJSON?.message ||
                                        'Gagal menyelesaikan tugas.'
                                });
                                $button.prop('disabled', false);
                            }
                        });
                    });
                });

                // copy text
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

    @push('scripts')
        <script>
            $(document).ready(function() {
                const chatConfig = {
                    baseUrl: @json(url('/meta/editor/chat-klarifikasi-packing')),
                    orderNumber: @json((string) $perproduk->no_pesanan),
                    productId: @json((int) $perproduk->id_per_produk),
                    currentUserId: @json((int) auth()->id()),
                    csrfToken: @json(csrf_token())
                };

                const $drawer = $('#editorChatDrawer');
                const $backdrop = $('#editorChatBackdrop');
                const $status = $('#editorChatStatus');
                const $alert = $('#editorChatAlert');
                const $loading = $('#editorChatLoading');
                const $messages = $('#editorChatMessages');
                const $form = $('#editorChatForm');
                const $input = $('#editorChatInput');
                const $send = $('#editorChatSend');
                const $media = $('#editorChatMedia');
                const $mediaSelected = $('#editorChatMediaSelected');
                const $mediaName = $('#editorChatMediaName');

                let chatId = null;
                let chatStatus = null;
                let isLoaded = false;
                let requestVersion = 0;

                const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[character]));

                const messageTime = value => {
                    if (!value) return '';
                    const date = new Date(String(value).replace(' ', 'T'));
                    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString('id-ID', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                };

                function showAlert(message) {
                    $alert.text(message || 'Terjadi kesalahan saat memuat chat.').removeClass('d-none');
                }

                function clearAlert() {
                    $alert.text('').addClass('d-none');
                }

                function setStatus(label, variant = 'secondary') {
                    $status
                        .removeClass('bg-secondary-subtle text-secondary-emphasis bg-success-subtle text-success-emphasis bg-warning-subtle text-warning-emphasis bg-danger-subtle text-danger-emphasis')
                        .addClass(`bg-${variant}-subtle text-${variant}-emphasis`)
                        .text(label);
                }

                function setFormEnabled(enabled) {
                    $input.prop('disabled', !enabled);
                    $media.prop('disabled', !enabled);
                    $send.prop('disabled', !enabled);
                    if (!enabled) {
                        $input.attr('placeholder', 'Chat ini sudah selesai.');
                    } else {
                        $input.attr('placeholder', 'Tulis pesan untuk CS...');
                    }
                }

                function renderEmpty(message) {
                    $messages.html(`
                        <div class="editor-chat-empty">
                            <i class="bi bi-chat-square-text"></i>
                            <span>${escapeHtml(message)}</span>
                        </div>
                    `);
                }

                function renderMessages(messages) {
                    if (!Array.isArray(messages) || messages.length === 0) {
                        renderEmpty('Belum ada percakapan. Kirim pesan untuk memulai.');
                        return;
                    }

                    $messages.html(messages.map(message => {
                        const mine = Number(message.pengirim_user_id) === chatConfig.currentUserId;
                        const sender = message.pengirim?.name || (mine ? 'Saya' : 'CS');
                        const media = message.media_url ? `
                            <a class="editor-chat-attachment" href="${escapeHtml(message.media_url)}" target="_blank" rel="noopener">
                                <img src="${escapeHtml(message.media_url)}" alt="Lampiran chat" loading="lazy">
                            </a>
                        ` : '';
                        const text = message.pesan ? `<div class="editor-chat-message-text">${escapeHtml(message.pesan)}</div>` : '';

                        return `
                            <div class="editor-chat-message ${mine ? 'is-mine' : ''}">
                                <div class="editor-chat-bubble">
                                    <div class="editor-chat-message-meta">
                                        <strong>${escapeHtml(sender)}</strong>
                                        <span>${escapeHtml(messageTime(message.created_at))}</span>
                                    </div>
                                    ${text}
                                    ${media}
                                </div>
                            </div>
                        `;
                    }).join(''));

                    $messages.scrollTop($messages[0].scrollHeight);
                }

                async function requestJson(url, options = {}) {
                    const response = await fetch(url, {
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': chatConfig.csrfToken,
                            ...(options.body instanceof FormData ? {} : {
                                'Content-Type': 'application/json'
                            }),
                            ...(options.headers || {})
                        },
                        ...options
                    });

                    let payload;
                    try {
                        payload = await response.json();
                    } catch (error) {
                        throw new Error(response.status === 401
                            ? 'Sesi login sudah berakhir. Silakan login kembali.'
                            : `Server mengembalikan respons tidak valid (${response.status}).`);
                    }

                    if (!response.ok || payload.success === false) {
                        throw new Error(payload.message || 'Permintaan chat gagal.');
                    }

                    return payload;
                }

                async function loadChatDetail(id) {
                    const payload = await requestJson(`${chatConfig.baseUrl}/${id}`);
                    const data = payload.data || {};
                    const messages = Array.isArray(data.pesan) ? data.pesan : [];
                    chatStatus = data.chat?.status || null;
                    renderMessages(messages);
                    setStatus(chatStatus === 'selesai' ? 'Selesai' : 'Aktif', chatStatus === 'selesai' ? 'secondary' : 'success');
                    setFormEnabled(chatStatus !== 'selesai');

                    const lastMessage = messages[messages.length - 1];
                    if (lastMessage?.id) {
                        requestJson(`${chatConfig.baseUrl}/${id}/dibaca`, {
                            method: 'POST',
                            body: JSON.stringify({ last_message_id: lastMessage.id })
                        }).catch(() => {});
                    }
                }

                async function loadChat() {
                    const currentRequest = ++requestVersion;
                    clearAlert();
                    $loading.removeClass('d-none');
                    setStatus('Memuat...', 'warning');

                    try {
                        const lookup = await requestJson(
                            `${chatConfig.baseUrl}/pesanan/${encodeURIComponent(chatConfig.orderNumber)}`
                        );
                        if (currentRequest !== requestVersion) return;

                        chatId = lookup.data?.id || null;
                        if (!chatId) {
                            chatStatus = null;
                            isLoaded = true;
                            setStatus('Belum ada chat', 'secondary');
                            renderEmpty('Belum ada percakapan. Kirim pesan untuk memulai.');
                            setFormEnabled(true);
                            return;
                        }

                        await loadChatDetail(chatId);
                        isLoaded = true;
                    } catch (error) {
                        if (currentRequest !== requestVersion) return;
                        setStatus('Gagal dimuat', 'danger');
                        showAlert(error.message);
                        renderEmpty('Percakapan tidak dapat dimuat.');
                        setFormEnabled(false);
                    } finally {
                        if (currentRequest === requestVersion) $loading.addClass('d-none');
                    }
                }

                function setDrawerOpen(open) {
                    $drawer.toggleClass('is-open', open).attr('aria-hidden', String(!open));
                    $backdrop.toggleClass('is-visible', open);
                    $('#editorChatToggle').attr('aria-expanded', String(open));
                    if (open && !isLoaded) loadChat();
                }

                function resetMedia() {
                    $media.val('');
                    $mediaName.text('');
                    $mediaSelected.addClass('d-none');
                }

                function resizeInput() {
                    $input.css('height', 'auto');
                    $input.css('height', `${Math.min($input[0].scrollHeight, 120)}px`);
                }

                $('#editorChatToggle').on('click', () => setDrawerOpen(true));
                $('#editorChatClose, #editorChatBackdrop').on('click', () => setDrawerOpen(false));
                $(document).on('keydown.editorChat', event => {
                    if (event.key === 'Escape') setDrawerOpen(false);
                });

                $input.on('input', resizeInput);
                $input.on('keydown', event => {
                    if (event.key === 'Enter' && !event.shiftKey) {
                        event.preventDefault();
                        $form.trigger('submit');
                    }
                });

                $media.on('change', function() {
                    const file = this.files?.[0];
                    if (!file) return resetMedia();
                    if (!file.type.startsWith('image/') || file.size > 10 * 1024 * 1024) {
                        resetMedia();
                        showAlert('Lampiran harus berupa gambar dan ukurannya maksimal 10 MB.');
                        return;
                    }
                    clearAlert();
                    $mediaName.text(file.name);
                    $mediaSelected.removeClass('d-none');
                });

                $('#editorChatMediaRemove').on('click', resetMedia);

                $form.on('submit', async function(event) {
                    event.preventDefault();
                    if (chatStatus === 'selesai') return;

                    const message = $input.val().trim();
                    const file = $media[0].files?.[0];
                    if (!message && !file) {
                        showAlert('Tulis pesan atau pilih lampiran terlebih dahulu.');
                        return;
                    }

                    const formData = new FormData();
                    formData.append('pesan', message);
                    if (file) formData.append('media', file);
                    formData.append('client_message_id', crypto.randomUUID?.() || `${Date.now()}-${Math.random()}`);

                    const url = chatId
                        ? `${chatConfig.baseUrl}/${chatId}/pesan`
                        : chatConfig.baseUrl;
                    if (!chatId) {
                        formData.append('no_pesanan', chatConfig.orderNumber);
                        formData.append('id_per_produk', chatConfig.productId);
                        formData.append('topik', 'Klarifikasi Pesanan');
                    }

                    clearAlert();
                    $send.prop('disabled', true);
                    try {
                        const payload = await requestJson(url, {
                            method: 'POST',
                            body: formData
                        });

                        if (!chatId) chatId = payload.data?.id || null;
                        $input.val('');
                        resizeInput();
                        resetMedia();
                        isLoaded = false;
                        await loadChat();
                    } catch (error) {
                        showAlert(error.message);
                    } finally {
                        if (chatStatus !== 'selesai') $send.prop('disabled', false);
                    }
                });
            });
        </script>
    @endpush
@endsection
