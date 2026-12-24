@push('styles')
    <link rel="stylesheet" href="{{ asset('css/Meta/chat_klarifikasi.css') }}">
@endpush
    <div class="editor-chat-backdrop" id="editorChatBackdrop"></div>
    <aside class="editor-chat-drawer" id="editorChatDrawer" aria-hidden="true" inert>
        <div class="editor-chat-drawer-header">
            <div class="d-flex align-items-center gap-2">
                <span class="editor-detail-icon bg-success-subtle text-success">
                    <i class="bi bi-chat-dots"></i>
                </span>
                <div>
                    <h6 class="mb-0 fw-semibold">Chat Klarifikasi</h6>
                    <small class="text-muted">Diskusi terkait pesanan ini.</small>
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
            {{-- INDIKATOR SEDANG MENGETIK --}}
            <div id="editorChatTyping" class="editor-chat-typing d-none" aria-live="polite">
                <div class="editor-chat-typing-dots">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                <span id="editorChatTypingText"></span>
            </div>
            <form id="editorChatForm" class="editor-chat-form">
                {{-- PREVIEW REPLY PESAN --}}
                <div class="editor-chat-reply-selected d-none" id="editorChatReplySelected">
                    <i class="bi bi-reply-fill text-success"></i>
                    <div class="editor-chat-reply-content">
                        <strong id="editorChatReplyName"></strong>
                        <small id="editorChatReplyText"></small>
                    </div>
                    <button type="button" id="editorChatReplyRemove" title="Batalkan balasan">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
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
                        <div id="editorChatMentionList" class="editor-chat-mention-list d-none" role="listbox" aria-label="Pilihan mention"></div>
                        <textarea id="editorChatInput" class="editor-chat-input" rows="1" maxlength="10000"
                            placeholder="Tulis pesan klarifikasi..."></textarea>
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

    @push('scripts')
        <script>
            $(document).ready(function() {
                const chatConfig = {
                    baseUrl: @json(url('/meta/chat-klarifikasi-packing')),
                    mentionUrl: @json(url('/meta/chat-klarifikasi-packing')),
                    orderNumber: @json((string) $chatOrderNumber),
                    productId: @json(isset($chatProductId) ? (int) $chatProductId : null),
                    currentUserId: @json((int) auth()->id()),
                    csrfToken: @json(csrf_token())
                };
                const $drawer = $('#editorChatDrawer'), $backdrop = $('#editorChatBackdrop');
                const $status = $('#editorChatStatus'), $alert = $('#editorChatAlert'), $loading = $('#editorChatLoading');
                const $messages = $('#editorChatMessages'), $form = $('#editorChatForm'), $input = $('#editorChatInput');
                const $send = $('#editorChatSend'), $media = $('#editorChatMedia'), $mediaSelected = $('#editorChatMediaSelected');
                const $mediaName = $('#editorChatMediaName'), $mention = $('#editorChatMentionList');
                let chatId = null, chatStatus = null, isLoaded = false, isSending = false, isOpen = false;
                let requestVersion = 0, mentionVersion = 0, mentionTimer, mentionItems = [], mentionIndex = 0;
                let selectedMentions = new Map(), pendingRequest = null;
                let replyTo = null;
                let roomId = null, inboxChannel = null, connection = null, realtimeTimer = null;
                let loadingChat = false, refreshPending = false, renderedSignature = null;
                // TYPING INDICATOR
                const typingUsers = new Map();
                let typingStopTimer = null;
                let typingChatId = null;
                let lastTypingAt = 0;
                let typingQueue = Promise.resolve();
                const readCursors = new Map();
                const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
                const uuid = () => typeof crypto.randomUUID === 'function' ? crypto.randomUUID() : '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, c => (Number(c) ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> Number(c) / 4).toString(16));
                const messageTime = value => {
                    if (!value) return '';
                    const date = new Date(String(value).replace(' ', 'T'));
                    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString('id-ID', {day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'});
                };
                function showAlert(message) { $alert.text(message || 'Permintaan chat gagal.').removeClass('d-none'); }
                function clearAlert() { $alert.text('').addClass('d-none'); }
                function setStatus(label, variant = 'secondary') {
                    $status.attr('class', `badge bg-${variant}-subtle text-${variant}-emphasis`).text(label);
                }
                function syncForm() {
                    const disabled = !isLoaded || isSending || chatStatus === 'selesai';
                    $input.add($media).add($send).add($('#editorChatMediaRemove')).prop('disabled', disabled);
                    $input.attr('placeholder', chatStatus === 'selesai' ? 'Chat ini sudah selesai.' : 'Tulis pesan klarifikasi...');
                    $('#editorChatReplyRemove, .editor-chat-reply-btn').prop(
                        'disabled', disabled || !chatId
                    );
                    if (chatStatus === 'selesai') resetReply();
                    if (disabled || !chatId) {
                        stopTyping();
                    }
                    if (chatStatus === 'selesai') {
                        clearTypingUsers();
                    }
                }
                function renderEmpty(message) {
                    $messages.html(`<div class="editor-chat-empty"><i class="bi bi-chat-square-text"></i><span>${escapeHtml(message)}</span></div>`);
                }
                // Highlight hanya nama yang tercatat sebagai mention pada pesan.
                function renderText(message) {
                    const names = (message.mentions || []).filter(m => m.user?.name).sort((a,b) => b.user.name.length-a.user.name.length);
                    const text = String(message.pesan || '');
                    if (!names.length) return escapeHtml(text);
                    const escaped = names.map(m => m.user.name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
                    const pattern = new RegExp('(^|\\s)(@(?:' + escaped.join('|') + '))(?=$|[\\s.,!?;:])', 'gi');
                    let out = '', pos = 0;
                    for (const match of text.matchAll(pattern)) {
                        const target = names.find(m => m.user.name.toLowerCase() === match[2].slice(1).toLowerCase());
                        out += escapeHtml(text.slice(pos, match.index) + match[1]);
                        out += `<span class="editor-chat-mention-text ${Number(target?.user_id) === chatConfig.currentUserId ? 'is-me' : ''}">${escapeHtml(match[2])}</span>`;
                        pos = match.index + match[0].length;
                    }
                    return out + escapeHtml(text.slice(pos));
                }
                // REPLY PESAN
                function replyPreview(message) {
                    const text = String(message.pesan || '').trim();
                    return text || (message.media_name || message.media_mime ? '📷 Foto' : 'Pesan');
                }

                function selectReply(message) {
                    if (!isLoaded || isSending || !chatId || chatStatus === 'selesai') return;
                    replyTo = {
                        id: Number(message.id),
                        name: message.pengirim?.name || 'Pengguna',
                        text: replyPreview(message)
                    };
                    $('#editorChatReplyName').text(replyTo.name);
                    $('#editorChatReplyText').text(replyTo.text);
                    $('#editorChatReplySelected').removeClass('d-none');
                    $input.trigger('focus');
                }

                function resetReply() {
                    replyTo = null;
                    $('#editorChatReplySelected').addClass('d-none');
                    $('#editorChatReplyName, #editorChatReplyText').text('');
                }

                function renderReply(message) {
                    const reply = message.reply_to;
                    if (!reply) return '';

                    return `
                        <button type="button" class="editor-chat-reply-quote"
                            data-target="${Number(reply.id)}">
                            <strong>${escapeHtml(reply.pengirim?.name || 'Pengguna')}</strong>
                            <small>${escapeHtml(replyPreview(reply))}</small>
                        </button>`;
                }
                // UPDATE STATUS ONLINE PENGIRIM
                function updateChatOnlineStatus() {
                    const presence = window.chatPresence;

                    $('.editor-chat-user-status').each(function () {
                        const id = Number(this.dataset.userId);
                        const connected = Boolean(presence?.connected);
                        const online = connected && presence.users.has(id);

                        $(this)
                            .toggleClass('is-online', online)
                            .toggleClass('is-unknown', !connected)
                            .attr('title', !connected
                                ? 'Status belum diketahui'
                                : online ? 'Online' : 'Offline');
                    });
                }

                $(document).on('chat:presence-updated', updateChatOnlineStatus);
                function renderMessages(messages) {
                    if (!messages.length) return renderEmpty('Belum ada percakapan. Kirim pesan untuk memulai.');

                    $messages.html(messages.map(message => {
                        const mine = Number(message.pengirim_user_id) === chatConfig.currentUserId;
                        const sender = message.pengirim?.name || (mine ? 'Saya' : 'Pengguna');
                        const mediaUrl = message.media_web_url || message.media_url;
                        const media = mediaUrl ? `<a class="editor-chat-attachment" href="${escapeHtml(mediaUrl)}" target="_blank" rel="noopener noreferrer"><img src="${escapeHtml(mediaUrl)}" alt="Lampiran chat" loading="lazy"></a>` : '';
                        const text = message.pesan ? `<div class="editor-chat-message-text">${renderText(message)}</div>` : '';
                        const reply = renderReply(message);
                        const id = Number(message.id);

                        return `
                            <div class="editor-chat-message ${mine ? 'is-mine' : ''}" data-message-id="${id}">
                                <div class="editor-chat-bubble">
                                    <div class="editor-chat-message-meta">
                                        <strong class="editor-chat-sender">
                                            <span class="editor-chat-user-status"
                                                data-user-id="${Number(message.pengirim_user_id)}"></span>
                                            ${escapeHtml(sender)}
                                        </strong>
                                        <span>${escapeHtml(messageTime(message.created_at))}</span>
                                    </div>
                                    ${reply}${text}${media}
                                </div>
                                <button type="button" class="editor-chat-reply-btn"
                                    data-id="${id}"
                                    data-name="${escapeHtml(sender)}"
                                    data-text="${escapeHtml(replyPreview(message))}"
                                    title="Balas pesan" aria-label="Balas pesan">
                                    <i class="bi bi-reply-fill"></i>
                                </button>
                            </div>`;
                    }).join(''));

                    $messages.scrollTop($messages[0].scrollHeight);
                }
                async function requestJson(url, options = {}) {
                    const response = await fetch(url, {cache:'no-store', ...options, credentials:'same-origin', headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':chatConfig.csrfToken,...(options.body instanceof FormData ? {} : {'Content-Type':'application/json'}),...(options.headers || {})}});
                    let payload;
                    try { payload = await response.json(); } catch (error) { throw new Error(`Respons server tidak valid (${response.status}). Periksa sesi login.`); }
                    if (!response.ok || payload.success === false) throw new Error(payload.message || `Permintaan chat gagal (${response.status}).`);
                    return payload;
                }
                // Event Reverb menjadi sinyal refresh; API tetap sumber data dan hak akses.
                function scheduleRefresh() {
                    if (!isOpen || document.hidden) return;
                    refreshPending = true;
                    clearTimeout(realtimeTimer);
                    realtimeTimer = setTimeout(() => {
                        if (!isOpen || document.hidden || loadingChat || isSending) return;
                        refreshPending = false;
                        loadChat(true);
                    }, 250);
                }
                // KIRIM AKTIVITAS MENGETIK KE BACKEND
                function sendTyping(id, typing) {
                    if (!id) return;
                    typingQueue = typingQueue.then(() => requestJson(
                        `${chatConfig.baseUrl}/${id}/typing`,
                        {
                            method: 'POST',
                            body: JSON.stringify({ typing })
                        }
                    )).catch(() => {});
                }

                // HENTIKAN AKTIVITAS MENGETIK
                function stopTyping() {
                    clearTimeout(typingStopTimer);
                    if (typingChatId !== null) {
                        sendTyping(typingChatId, false);
                    }
                    typingChatId = null;
                    lastTypingAt = 0;
                }

                // DETEKSI AKTIVITAS INPUT
                function handleTypingInput() {
                    if (!isOpen || !isLoaded || isSending || !chatId
                        || chatStatus === 'selesai' || document.hidden
                        || !$input.val().trim()) {
                        stopTyping();
                        return;
                    }

                    const now = Date.now();
                    if (typingChatId !== null && typingChatId !== chatId) {
                        stopTyping();
                    }

                    if (typingChatId === null || now - lastTypingAt >= 2000) {
                        typingChatId = chatId;
                        lastTypingAt = now;
                        sendTyping(chatId, true);
                    }

                    clearTimeout(typingStopTimer);
                    typingStopTimer = setTimeout(stopTyping, 2500);
                }

                // TAMPILKAN PENGGUNA YANG SEDANG MENGETIK
                function renderTypingUsers() {
                    const names = Array.from(typingUsers.values()).map(user => user.name);
                    let text = '';

                    if (names.length === 1) {
                        text = `${names[0]} sedang mengetik...`;
                    } else if (names.length === 2) {
                        text = `${names[0]} dan ${names[1]} sedang mengetik...`;
                    } else if (names.length > 2) {
                        text = `${names[0]} dan ${names.length - 1} pengguna lainnya sedang mengetik...`;
                    }

                    $('#editorChatTypingText').text(text);
                    $('#editorChatTyping').toggleClass('d-none', !names.length);
                }

                // TERIMA EVENT TYPING DARI REVERB
                function handleTypingEvent(data) {
                    const id = Number(data.user_id);

                    if (!isOpen || chatStatus === 'selesai'
                        || Number(data.chat_id) !== Number(chatId)
                        || id === Number(chatConfig.currentUserId)) return;

                    const previous = typingUsers.get(id);
                    if (previous) clearTimeout(previous.timer);

                    if (data.typing === true) {
                        typingUsers.set(id, {
                            name: data.nama || 'Pengguna',
                            timer: setTimeout(() => {
                                typingUsers.delete(id);
                                renderTypingUsers();
                            }, 3000)
                        });
                    } else {
                        typingUsers.delete(id);
                    }

                    renderTypingUsers();
                }

                // BERSIHKAN STATUS TYPING
                function clearTypingUsers() {
                    typingUsers.forEach(user => clearTimeout(user.timer));
                    typingUsers.clear();
                    renderTypingUsers();
                }
                function leaveRoom() {
                    stopTyping();
                    clearTypingUsers();

                    if (roomId !== null && window.Echo) {
                        window.Echo.leave(`packing-chat.${roomId}`);
                    }
                    roomId = null;
                }
                function subscribeRoom(id) {
                    if (!window.Echo || roomId === id) return;
                    leaveRoom();
                    if (!id) return;
                    roomId = id;
                    window.Echo.private(`packing-chat.${id}`)
                        .listen('.chat.pesan.baru', scheduleRefresh)
                        .listen('.chat.pesan.dibaca', scheduleRefresh)
                        .listen('.chat.typing', handleTypingEvent)
                        .subscribed(scheduleRefresh)
                        .error(error => console.warn('Subscribe chat gagal:', error));
                }
                function onInboxChanged(data) {
                    if (isOpen && (!chatId || Number(data.chat_id) === Number(chatId))) scheduleRefresh();
                }
                function setupRealtime() {
                    if (!window.Echo || inboxChannel) return;
                    inboxChannel = window.Echo.private(`chat-inbox-user.${chatConfig.currentUserId}`)
                        .listen('.chat.inbox.berubah', onInboxChanged)
                        .listen('.chat.mention.baru', onInboxChanged)
                        .subscribed(scheduleRefresh)
                        .error(error => console.warn('Subscribe inbox gagal:', error));
                    connection = window.Echo.connector?.pusher?.connection;
                    connection?.bind('connected', scheduleRefresh);
                }
                async function loadChat(background = false) {
                    if (!isOpen) return;
                    if (loadingChat) { refreshPending = true; return; }
                    loadingChat = true;
                    const version = ++requestVersion;
                    if (!background) {
                        isLoaded = false; syncForm(); clearAlert(); hideMentions();
                        $loading.removeClass('d-none'); setStatus('Memuat...', 'warning');
                    }
                    try {
                        const lookup = await requestJson(`${chatConfig.baseUrl}/pesanan/${encodeURIComponent(chatConfig.orderNumber)}`);
                        if (version !== requestVersion || !isOpen) return;
                        chatId = lookup.data?.id || null;
                        subscribeRoom(chatId);
                        if (!chatId) {
                            chatStatus = null; isLoaded = true; renderedSignature = null;
                            setStatus('Belum ada chat'); renderEmpty('Belum ada percakapan. Kirim pesan untuk memulai.');
                            return;
                        }
                        const id = chatId;
                        const payload = await requestJson(`${chatConfig.baseUrl}/${id}`);
                        if (version !== requestVersion || !isOpen) return;
                        const data = payload.data || {}, messages = Array.isArray(data.pesan) ? data.pesan : [];
                        chatStatus = data.chat?.status || null;
                        const signature = JSON.stringify([id, messages]);
                        if (!background || signature !== renderedSignature) {
                            renderMessages(messages); renderedSignature = signature;
                            updateChatOnlineStatus();
                        }
                        isLoaded = true;
                        setStatus(chatStatus === 'selesai' ? 'Selesai' : chatStatus === 'dibalas' ? 'Dibalas' : 'Menunggu jawaban', chatStatus === 'selesai' ? 'secondary' : chatStatus === 'dibalas' ? 'success' : 'warning');
                        if (chatStatus === 'selesai') hideMentions();
                        const lastId = Number(messages[messages.length-1]?.id || 0);
                        // Hindari loop inbox -> markRead -> inbox pada pesan yang sama.
                        if (lastId > (readCursors.get(id) || 0) && !document.hidden && isOpen) {
                            try {
                                await requestJson(`${chatConfig.baseUrl}/${id}/dibaca`, {method:'POST',body:JSON.stringify({last_message_id:lastId})});
                                readCursors.set(id, lastId);
                            } catch (error) { if (version === requestVersion && isOpen) showAlert('Pesan tampil, tetapi status baca gagal: ' + error.message); }
                        }
                    } catch (error) {
                        if (version !== requestVersion || !isOpen) return;
                        isLoaded = false; renderedSignature = null; leaveRoom();
                        setStatus('Gagal dimuat','danger'); showAlert(error.message); renderEmpty('Percakapan tidak dapat dimuat.');
                    } finally {
                        loadingChat = false;
                        if (version === requestVersion) { $loading.addClass('d-none'); syncForm(); }
                        if (refreshPending && isOpen && !isSending) scheduleRefresh();
                    }
                }
                function setDrawerOpen(open) {
                    isOpen = open;
                    if (!open && $drawer[0].contains(document.activeElement)) $('#editorChatToggle').trigger('focus');
                    $drawer.toggleClass('is-open',open).attr('aria-hidden',String(!open)).prop('inert', !open);
                    $backdrop.toggleClass('is-visible',open); $('#editorChatToggle').attr('aria-expanded',String(open));
                    if (open) { setupRealtime(); loadChat(); }
                    else {
                        requestVersion++; isLoaded = false; refreshPending = false; renderedSignature = null;
                        clearTimeout(realtimeTimer); leaveRoom(); hideMentions(); $loading.addClass('d-none'); syncForm();
                    }
                }
                function resetMedia() { $media.val(''); $mediaName.text(''); $mediaSelected.addClass('d-none'); }
                function resizeInput() { $input.css('height','auto').css('height',`${Math.min($input[0].scrollHeight,120)}px`); }
                function hideMentions() { mentionVersion++; clearTimeout(mentionTimer); mentionItems = []; $mention.empty().addClass('d-none'); }
                function mentionContext() {
                    const input = $input[0], end = input.selectionStart;
                    const match = input.value.slice(0,end).match(/(?:^|\s)@([^@\s]*)$/);
                    return match ? {start:end-match[1].length-1,end,search:match[1]} : null;
                }
                function chooseMention(user) {
                    const ctx = mentionContext(); if (!ctx || !user) return hideMentions();
                    const input = $input[0], token = '@'+user.name;
                    input.setRangeText(token+' ',ctx.start,ctx.end,'end'); selectedMentions.set(Number(user.id),token);
                    hideMentions(); input.focus(); resizeInput();
                }
                function updateMentions() {
                    hideMentions(); const ctx = mentionContext();
                    if (!ctx || !chatId || !isLoaded || isSending || chatStatus === 'selesai') return;
                    const version = mentionVersion, id = chatId;
                    mentionTimer = setTimeout(async () => {
                        try {
                            const payload = await requestJson(`${chatConfig.mentionUrl}/${id}/mentionable-users?search=${encodeURIComponent(ctx.search)}`);
                            if (version !== mentionVersion || !isOpen || id !== chatId || !mentionContext()) return;
                            mentionItems = Array.isArray(payload.data) ? payload.data : []; mentionIndex = 0;
                            if (!mentionItems.length) return;
                            $mention.html(mentionItems.map((user,i) => `<button type="button" role="option" aria-selected="${i===0}" class="editor-chat-mention-item ${i===0?'is-active':''}" data-index="${i}"><span class="editor-chat-mention-avatar">${escapeHtml(user.name.slice(0,1).toUpperCase())}</span><span class="editor-chat-mention-info"><strong>${escapeHtml(user.name)}</strong><small>${escapeHtml(user.role)}</small></span></button>`).join('')).removeClass('d-none');
                        } catch (error) { if (version === mentionVersion) showAlert('Gagal memuat mention: '+error.message); }
                    },180);
                }
                function selectIndex(index) {
                    mentionIndex = (index+mentionItems.length)%mentionItems.length;
                    $mention.children().removeClass('is-active').attr('aria-selected','false').eq(mentionIndex).addClass('is-active').attr('aria-selected','true')[0]?.scrollIntoView({block:'nearest'});
                }
                $('#editorChatToggle').on('click',()=>setDrawerOpen(true));
                $('#editorChatClose, #editorChatBackdrop').on('click',()=>setDrawerOpen(false));
                $(document).on('keydown.editorChat',event=>{ if(event.key==='Escape' && isOpen) setDrawerOpen(false); });
                $mention.on('mousedown','button',event=>event.preventDefault()).on('click','button',function(){chooseMention(mentionItems[Number(this.dataset.index)]);});
                $input.on('input', () => {
                    resizeInput();
                    updateMentions();
                    handleTypingInput();
                }).on('click', updateMentions).on('blur', stopTyping);
                $input.on('keydown',event=>{
                    if (!$mention.hasClass('d-none') && mentionItems.length) {
                        if (event.key==='ArrowDown'||event.key==='ArrowUp') {event.preventDefault();selectIndex(mentionIndex+(event.key==='ArrowDown'?1:-1));return;}
                        if (event.key==='Enter'&&!event.shiftKey) {event.preventDefault();chooseMention(mentionItems[mentionIndex]);return;}
                        if (event.key==='Escape') {event.stopPropagation();hideMentions();return;}
                    }
                    if (event.key==='Enter'&&!event.shiftKey&&!event.originalEvent?.isComposing) {event.preventDefault();$form.trigger('submit');}
                });
                $media.on('change',function(){
                    const file=this.files?.[0]; if(!file)return resetMedia();
                    if(!['image/jpeg','image/png','image/webp','image/gif'].includes(file.type)||file.size>10*1024*1024){resetMedia();showAlert('Gunakan JPG, PNG, WebP atau GIF maksimal 10 MB.');return;}
                    clearAlert();$mediaName.text(file.name);$mediaSelected.removeClass('d-none');
                });
                $('#editorChatMediaRemove').on('click',resetMedia);
                // PILIH PESAN YANG AKAN DIBALAS
                $messages.on('click', '.editor-chat-reply-btn', function () {
                    selectReply({
                        id: Number(this.dataset.id),
                        pengirim: { name: this.dataset.name },
                        pesan: this.dataset.text
                    });
                });

                // BATALKAN REPLY
                $('#editorChatReplyRemove').on('click', function () {
                    if (!isSending) resetReply();
                });

                // MENUJU PESAN ASLI
                $messages.on('click', '.editor-chat-reply-quote', function () {
                    const id = Number(this.dataset.target);
                    const target = $messages.find(`[data-message-id="${id}"]`);

                    if (!target.length) {
                        showAlert('Pesan asli belum dimuat dalam riwayat percakapan.');
                        return;
                    }

                    target[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    target.addClass('is-highlighted');

                    setTimeout(() => target.removeClass('is-highlighted'), 1500);
                });
                $form.on('submit',async function(event){
                    event.preventDefault(); if(isSending||!isLoaded||chatStatus==='selesai')return;
                    const text=$input.val().trim(), file=$media[0].files?.[0]||null;
                    if(!text&&!file)return showAlert('Tulis pesan atau pilih lampiran terlebih dahulu.');
                    const ids=[...selectedMentions].filter(([id,token])=>text.includes(token)).map(([id])=>id).sort((a,b)=>a-b);
                    if(ids.length>20)return showAlert('Maksimal 20 mention per pesan.');
                    const replyId = chatId ? replyTo?.id || null : null;
                    const signature = JSON.stringify([text, ids, replyId]);
                    if(!pendingRequest||pendingRequest.signature!==signature||pendingRequest.file!==file)pendingRequest={uuid:uuid(),signature,file,chatId};
                    const attempt=pendingRequest, formData=new FormData();
                    formData.append('pesan',text);if(file)formData.append('media',file);
                    if (replyId && attempt.chatId) {
                        formData.append('reply_to_id', replyId);
                    }
                    ids.forEach(id=>formData.append('mentions[]',id));
                    const url=attempt.chatId?`${chatConfig.baseUrl}/${attempt.chatId}/pesan`:chatConfig.baseUrl;
                    if(attempt.chatId)formData.append('client_message_id',attempt.uuid);
                    else {formData.append('client_request_id',attempt.uuid);formData.append('no_pesanan',chatConfig.orderNumber);if (chatConfig.productId !== null) formData.append('id_per_produk',chatConfig.productId);formData.append('topik','Klarifikasi Pesanan');}
                    stopTyping();
                    clearAlert();hideMentions();isSending=true;syncForm();
                    try {
                        const payload=await requestJson(url,{method:'POST',body:formData});
                        if(!attempt.chatId&&!payload.pesan_pertama){pendingRequest=null;if(isOpen)await loadChat(true);showAlert('Percakapan sudah tersedia. Silakan kirim kembali pesan Anda.');return;}
                        pendingRequest=null;selectedMentions.clear();$input.val('');resizeInput();resetMedia();resetReply();
                        if(isOpen)await loadChat(true);
                    }catch(error){showAlert(error.message);console.error('Gagal mengirim pesan:',error);}
                    finally{isSending=false;syncForm();if(refreshPending && isOpen)scheduleRefresh();}
                });
                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) {
                        stopTyping();
                        clearTypingUsers();
                    } else if (isOpen) {
                        scheduleRefresh();
                    }
                });
                window.addEventListener('pageshow', () => { if (isOpen) scheduleRefresh(); });
                setupRealtime();
                syncForm();
                if(new URLSearchParams(window.location.search).get('chat')==='1')setDrawerOpen(true);
            });
        </script>
    @endpush
