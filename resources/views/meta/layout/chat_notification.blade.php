@php
    $chatNavUser = auth()->user();
    $chatNavAllowed = $chatNavUser && app(\App\Services\Meta\ChatAccessService::class)->canUseChat($chatNavUser);
@endphp
@if ($chatNavAllowed)
<div class="chat-nav" id="chatNav">
    <button type="button" id="chatNavButton" class="chat-nav-trigger" aria-label="Notifikasi chat" aria-expanded="false" aria-controls="chatNavPanel">
        <i class="bi bi-chat-dots" aria-hidden="true"></i>
        <span id="chatNavBadge" class="chat-nav-badge" hidden></span>
    </button>
    <div id="chatNavPanel" class="chat-nav-panel" hidden>
        <div class="chat-nav-heading"><strong>Chat Klarifikasi</strong><small id="chatNavTotal">Memuat...</small></div>
        <div class="chat-nav-online" id="chatOnlineToggle" role="button" tabindex="0" aria-expanded="false">
            <span class="chat-online-dot" id="chatOnlineDot"></span>
            <span id="chatOnlineCount">Menghubungkan...</span>
            <i class="bi bi-chevron-down ms-auto" id="chatOnlineChevron"></i>
        </div>
        <div id="chatOnlinePanel" class="chat-online-panel d-none">
            <div class="chat-online-search">
                <input type="text" id="chatOnlineSearch" class="form-control form-control-sm" placeholder="Cari pengguna..." autocomplete="off">
            </div>
            <div id="chatOnlineUsers" class="chat-online-users"></div>
        </div>
        <div class="chat-nav-settings">
            <button type="button" id="chatSoundToggle" title="Pengaturan suara">
                <i class="bi bi-volume-mute"></i>
                <span>Suara OFF</span>
            </button>
            <button type="button" id="chatDesktopToggle" title="Notifikasi desktop">
                <i class="bi bi-bell"></i>
                <span>Desktop OFF</span>
            </button>
        </div>
        <div id="chatNavList" class="chat-nav-list" aria-live="polite"></div>
        <div id="chatNavFoot" class="chat-nav-foot">Notifikasi chat belum dibaca</div>
    </div>
</div>
<style>
    .top .chat-nav { position:relative; flex-shrink:0; margin-right:16px; }
    .top .chat-nav [hidden] { display:none !important; }
    .top .chat-nav-trigger { position:relative; display:grid; place-items:center; width:38px; height:38px; padding:0 !important; margin:0; border:0 !important; border-radius:8px; color:#475569 !important; background:transparent !important; box-shadow:none !important; cursor:pointer; font-size:21px; }
    .top .chat-nav-trigger:hover,.top .chat-nav-trigger[aria-expanded="true"] { background:#f1f5f9 !important; color:#2563eb !important; }
    .top .chat-nav-badge { position:absolute; top:1px; right:-4px; min-width:16px; padding:2px 4px; border:1px solid white; border-radius:12px; background:#dc2626; color:white; font:600 10px/12px system-ui,sans-serif; text-align:center; }
    .top .chat-nav-panel { position:fixed; top:64px; right:16px; z-index:1002; width:min(340px,calc(100vw - 24px)); background:white; color:#1e293b; border:1px solid #e2e8f0; border-radius:10px; box-shadow:0 8px 24px rgba(15,23,42,.12); overflow:hidden; }
    .top .chat-nav-heading { display:flex; justify-content:space-between; align-items:center; gap:8px; padding:12px 14px; border-bottom:1px solid #e2e8f0; font-size:13px; }
    .top .chat-nav-heading small { color:#64748b; font-size:11px; }
    .top .chat-nav-list { max-height:min(360px,60vh); overflow:auto; }
    .top .chat-nav-item { display:block; padding:10px 14px; border-bottom:1px solid #f1f5f9; color:#334155; font-size:12px; text-decoration:none; }
    .top a.chat-nav-item:hover { background:#f8fafc; color:#1d4ed8; }
    .top .chat-nav-line { display:flex; gap:7px; align-items:center; flex-wrap:wrap; }
    .top .chat-nav-mention { color:#dc2626; font-size:11px; font-weight:600; }
    .top .chat-nav-time { margin-left:auto; color:#64748b; font-size:10px; }
    .top .chat-nav-detail { color:#64748b; font-size:11px; margin-top:3px; }
    .top .chat-nav-foot,.top .chat-nav-empty { padding:10px 14px; color:#64748b; text-align:center; font-size:11px; }
    .top .chat-nav-trigger:focus-visible,.top a.chat-nav-item:focus-visible { outline:2px solid #60a5fa; outline-offset:-2px; }
    .top .chat-nav-settings {
        display:flex;
        gap:8px;
        padding:8px 14px;
        border-bottom:1px solid #e2e8f0;
    }
    .top .chat-nav-settings button {
        display:flex;
        align-items:center;
        justify-content:center;
        gap:6px;
        flex:1;
        padding:6px 8px !important;
        border:1px solid #e2e8f0 !important;
        border-radius:6px;
        background:#fff !important;
        color:#64748b !important;
        font-size:11px;
        cursor:pointer;
        box-shadow:none !important;
    }
    .top .chat-nav-settings button.is-enabled {
        color:#2563eb !important;
        background:#eff6ff !important;
        border-color:#bfdbfe !important;
    }
    .top .chat-nav-settings button:hover {
        background:#f8fafc !important;
    }
    /* STATUS ONLINE CHAT */
    .chat-nav-online {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 10px 14px;
        font-size: 12px;
        color: #64748b;
        cursor: pointer;
        border-bottom: 1px solid #e2e8f0;
    }
    .chat-nav-online:hover {
        background: #f8fafc;
    }
    .chat-online-dot {
        display: inline-block;
        flex-shrink: 0;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #94a3b8;
    }
    .chat-online-dot.is-online {
        background: #22c55e;
    }
    .chat-online-panel {
        border-bottom: 1px solid #e2e8f0;
    }
    .chat-online-search {
        padding: 8px 12px;
    }
    .chat-online-search input {
        font-size: 11px;
        font-weight: 400;
    }
    .chat-online-users {
        max-height: 250px;
        overflow-y: auto;
        padding: 0 12px 8px;
    }
    .chat-online-group {
        border-bottom: 1px solid #f1f5f9;
    }
    .chat-online-group:last-child {
        border-bottom: 0;
    }
    .chat-online-group summary {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 9px 4px;
        font-size: 12px;
        font-weight: 400;
        cursor: pointer;
        list-style: none;
        color: #475569;
    }
    .chat-online-group summary::-webkit-details-marker {
        display: none;
    }
    .chat-online-group summary .bi-chevron-down {
        transition: transform .15s;
    }
    .chat-online-group[open] summary .bi-chevron-down {
        transform: rotate(180deg);
    }
    .chat-online-group-count {
        color: #16a34a;
        font-size: 11px;
        margin-left: auto;
    }
    .chat-online-user {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 6px 10px;
        color: #475569;
        font-size: 11px;
    }
    .chat-online-user::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #22c55e;
    }
    .chat-online-empty {
        padding: 10px;
        text-align: center;
        color: #94a3b8;
        font-size: 11px;
    }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('chatNav');
        if (!root) return;
        const button = document.getElementById('chatNavButton');
        const panel = document.getElementById('chatNavPanel');
        const badge = document.getElementById('chatNavBadge');
        const total = document.getElementById('chatNavTotal');
        const list = document.getElementById('chatNavList');
        const foot = document.getElementById('chatNavFoot');
        const userId = @json($chatNavUser->id);
        const role = @json($chatNavUser->role);
        const inboxUrl = @json(url('/meta/chat-klarifikasi-packing/data'));
        const jobsUrl = @json(route('meta.editor.sedangDiedit.json'));
        const detailTemplate = @json(route('meta.editor.rincian', ':idPerproduk'));
        const orderTemplate = @json(route('meta.pesanan.rincian', ['no_pesanan' => ':noPesanan']));
        @php
            $canOpenOrder = in_array($chatNavUser->role, ['pegawai', 'advertiser'], true) && $chatNavUser->platform === 'meta';
        @endphp
        const canOpenOrder = @json($canOpenOrder);
        let timer, busy = false, pending = false;
        const count = value => Math.max(0, Number(value) || 0);
        function el(tag, cls, text) {
            const node = document.createElement(tag);
            if (cls) node.className = cls;
            if (text !== undefined) node.textContent = text;
            return node;
        }
        function empty(text) { list.replaceChildren(el('div', 'chat-nav-empty', text)); }
        function toggle(open) {
            panel.hidden = !open;
            button.setAttribute('aria-expanded', String(open));
            if (open) schedule();
        }
        async function getJson(url) {
            const response = await fetch(url, { credentials:'same-origin', cache:'no-store', headers:{ Accept:'application/json', 'X-Requested-With':'XMLHttpRequest' } });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            return response.json();
        }
        async function getLinks() {
            const links = new Map();
            if (role !== 'editor') return links;
            try {
                const payload = await getJson(jobsUrl);
                for (const row of payload.data || []) {
                    const id = Number(row.id_per_produk);
                    if (row.chat_id && Number.isSafeInteger(id) && id > 0 && !links.has(String(row.chat_id))) {
                        links.set(String(row.chat_id), detailTemplate.replace(':idPerproduk', encodeURIComponent(id)) + '?chat=1');
                    }
                }
            } catch (error) { console.warn('Tautan chat navbar belum tersedia:', error); }
            return links;
        }
        function render(rows, links) {
            list.replaceChildren();
            if (!rows.length) { empty('Tidak ada pesan baru.'); return; }
            for (const row of rows) {
                const href = canOpenOrder && row.no_pesanan
                    ? orderTemplate.replace(':noPesanan', encodeURIComponent(String(row.no_pesanan))) + '?chat=1'
                    : links.get(String(row.id));
                const item = el(href ? 'a' : 'div', 'chat-nav-item');
                if (href) item.href = href;
                const line = el('div','chat-nav-line');
                line.append(el('strong', '', row.no_pesanan || '-'));
                if (count(row.jumlah_mention_belum_dibaca)) line.append(el('span','chat-nav-mention','@Anda'));
                const date = new Date(row.pesan_terakhir_at || row.created_at);
                if (!Number.isNaN(date.getTime())) line.append(el('span','chat-nav-time',date.toLocaleString('id-ID',{day:'2-digit',month:'2-digit',hour:'2-digit',minute:'2-digit'})));
                item.append(line, el('div','chat-nav-detail',`${count(row.jumlah_belum_dibaca)} pesan belum dibaca`));
                list.append(item);
            }
        }
        async function refresh() {
            if (busy) { pending = true; return; }
            busy = true;
            try {
                const payload = await getJson(`${inboxUrl}?belum_dibaca_saja=1&per_page=20`);
                if (!payload.success || !Array.isArray(payload.data?.data)) throw new Error('Format inbox tidak sesuai');
                const unread = count(payload.jumlah_belum_dibaca_total);
                badge.hidden = unread === 0;
                badge.textContent = unread > 99 ? '99+' : String(unread);
                total.textContent = `${unread} pesan baru`;
                button.setAttribute('aria-label', `Notifikasi chat, ${unread} pesan belum dibaca`);
                const rows = payload.data.data.filter(row => count(row.jumlah_belum_dibaca) || count(row.jumlah_mention_belum_dibaca));
                if (!panel.hidden) {
                    const links = rows.length ? await getLinks() : new Map();
                    render(rows, links);
                    foot.textContent = payload.data.last_page > 1 ? 'Menampilkan 20 percakapan terbaru' : 'Notifikasi diperbarui secara realtime';
                }
            } catch (error) {
                total.textContent = 'Gagal memuat';
                if (!panel.hidden) empty('Gagal memuat notifikasi. Tutup dan buka kembali.');
                console.warn('Chat navbar:', error);
            } finally {
                busy = false;
                if (pending) { pending = false; schedule(); }
            }
        }
        function schedule() { clearTimeout(timer); timer = setTimeout(refresh, 350); }
        // PENGATURAN NOTIFIKASI
        const soundToggle = document.getElementById('chatSoundToggle');
        const desktopToggle = document.getElementById('chatDesktopToggle');
        const soundKey = `chat_sound_enabled_${userId}`;
        const desktopKey = `chat_desktop_enabled_${userId}`;

        let soundEnabled = localStorage.getItem(soundKey) === '1';
        let desktopEnabled = localStorage.getItem(desktopKey) === '1';
        let audioContext = null;

        const desktopSupported = window.isSecureContext && 'Notification' in window;

        // UPDATE TAMPILAN PENGATURAN
        function updateNotificationSettings() {
            soundToggle.classList.toggle('is-enabled', soundEnabled);
            soundToggle.querySelector('i').className = soundEnabled
                ? 'bi bi-volume-up' : 'bi bi-volume-mute';
            soundToggle.querySelector('span').textContent = soundEnabled
                ? 'Suara ON' : 'Suara OFF';

            const desktopActive = desktopSupported
                && desktopEnabled && Notification.permission === 'granted';

            desktopToggle.classList.toggle('is-enabled', desktopActive);
            desktopToggle.querySelector('i').className = desktopActive
                ? 'bi bi-bell-fill' : 'bi bi-bell';
            desktopToggle.querySelector('span').textContent = desktopActive
                ? 'Desktop ON' : 'Desktop OFF';
        }

        // INISIALISASI AUDIO
        async function unlockChatAudio() {
            try {
                const AudioClass = window.AudioContext || window.webkitAudioContext;
                if (!AudioClass) return false;
                if (!audioContext) audioContext = new AudioClass();
                if (audioContext.state === 'suspended') await audioContext.resume();
                return audioContext.state === 'running';
            } catch (error) {
                return false;
            }
        }

        // BUNYI NOTIFIKASI
        function playChatSound() {
            if (!soundEnabled || !audioContext || audioContext.state !== 'running') return;
            const now = audioContext.currentTime + 0.015;
            const volume = 0.95;
            const notes = [
                { from: 550, to: 1300, delay: 0, duration: 0.10, gain: 0.95 },
                { from: 1568, to: 1568, delay: 0.115, duration: 0.23, gain: 0.90 }
            ];

            notes.forEach(note => {
                const oscillator = audioContext.createOscillator();
                const gain = audioContext.createGain();
                const start = now + note.delay;
                const amplitude = note.gain * volume;

                oscillator.type = 'sine';
                oscillator.frequency.setValueAtTime(note.from, start);
                oscillator.frequency.exponentialRampToValueAtTime(note.to, start + note.duration * 0.85);

                gain.gain.setValueAtTime(0.001, start);
                gain.gain.exponentialRampToValueAtTime(amplitude, start + 0.006);
                gain.gain.setValueAtTime(amplitude, start + note.duration * 0.2);
                gain.gain.exponentialRampToValueAtTime(0.001, start + note.duration);

                oscillator.connect(gain);
                gain.connect(audioContext.destination);
                oscillator.start(start);
                oscillator.stop(start + note.duration + 0.003);
            });
        }

        // AKTIFKAN / NONAKTIFKAN SUARA
        soundToggle.addEventListener('click', async function () {
            if (!soundEnabled && !(await unlockChatAudio())) {
                alert('Audio belum dapat diaktifkan pada browser ini.');
                return;
            }
            soundEnabled = !soundEnabled;
            localStorage.setItem(soundKey, soundEnabled ? '1' : '0');
            updateNotificationSettings();
            if (soundEnabled) playChatSound();
        });

        // AKTIFKAN AUDIO SETELAH INTERAKSI PENGGUNA
        document.addEventListener('click', function () {
            if (soundEnabled) unlockChatAudio();
        });

        // IZIN NOTIFIKASI DESKTOP
        desktopToggle.addEventListener('click', async function () {
            if (!desktopSupported) {
                alert('Notifikasi desktop membutuhkan browser yang mendukung HTTPS.');
                return;
            }
            if (Notification.permission === 'denied') {
                alert('Izin notifikasi diblokir. Aktifkan melalui pengaturan browser.');
                return;
            }
            if (desktopEnabled && Notification.permission === 'granted') {
                desktopEnabled = false;
            } else {
                const permission = await Notification.requestPermission();
                desktopEnabled = permission === 'granted';
            }
            localStorage.setItem(desktopKey, desktopEnabled ? '1' : '0');
            updateNotificationSettings();
        });

        // TAMPILKAN NOTIFIKASI DESKTOP
        function showChatDesktopNotification(event) {
            if (!desktopSupported || !desktopEnabled) return;
            if (Notification.permission !== 'granted' || !document.hidden) return;

            try {
                const notification = new Notification('Chat Klarifikasi META', {
                    body: 'Anda menerima pesan klarifikasi baru.',
                    tag: `chat-${event.chat_id}-${event.pesan_id}`,
                    silent: true
                });
                notification.onclick = function () {
                    window.focus();
                    toggle(true);
                    notification.close();
                };
            } catch (error) {
                console.warn('Notifikasi desktop:', error);
            }
        }

        // MENCEGAH NOTIFIKASI BERULANG ANTAR TAB
        async function handleChatNotification(event) {
            const messageId = Number(event.pesan_id);
            if (!Number.isSafeInteger(messageId) || messageId <= 0) return;

            const eventKey = `chat_notified_${userId}_${messageId}`;
            const notify = function () {
                const notifiedAt = Number(localStorage.getItem(eventKey)) || 0;
                if (Date.now() - notifiedAt < 60000) return;

                localStorage.setItem(eventKey, String(Date.now()));

                // BERSIHKAN RIWAYAT NOTIFIKASI LAMA
                const prefix = `chat_notified_${userId}_`;
                for (const key of Object.keys(localStorage)) {
                    if (key.startsWith(prefix)
                        && Date.now() - Number(localStorage.getItem(key)) > 3600000) {
                        localStorage.removeItem(key);
                    }
                }

                playChatSound();
                showChatDesktopNotification(event);
            };

            if (navigator.locks) {
                await navigator.locks.request(eventKey, notify);
            } else {
                notify();
            }
        }

        // SINKRONISASI PREFERENSI ANTAR TAB
        window.addEventListener('storage', function (event) {
            if (event.key === soundKey || event.key === desktopKey) {
                soundEnabled = localStorage.getItem(soundKey) === '1';
                desktopEnabled = localStorage.getItem(desktopKey) === '1';
                updateNotificationSettings();
            }
        });

        updateNotificationSettings();
        // STATUS ONLINE CHAT
        const onlineUsers = new Map();
        let presenceConnected = false;
        const expandedOnlineRoles = new Set();
        const onlineRoles = {
            cs: 'CS META',
            editor: 'Editor',
            packing: 'Packing',
            pegawai: 'Admin Logistik',
            advertiser: 'Advertiser',
            manager: 'Manager'
        };

        // TAMPILKAN PENGGUNA ONLINE BERDASARKAN ROLE
        function renderOnlineUsers() {
            const $list = $('#chatOnlineUsers');
            const keyword = String($('#chatOnlineSearch').val() || '').trim().toLowerCase();
            $list.empty();

            $('#chatOnlineDot').toggleClass('is-online', presenceConnected);

            if (!presenceConnected) {
                $('#chatOnlineCount').text('Menghubungkan...');
                return;
            }

            $('#chatOnlineCount').text(`${onlineUsers.size} pengguna online`);

            const users = Array.from(onlineUsers.values())
                .filter(user => String(user.name || '').toLowerCase().includes(keyword))
                .sort((a, b) => String(a.name).localeCompare(String(b.name)));

            if (!users.length) {
                $('<div>', {
                    class: 'chat-online-empty',
                    text: keyword ? 'Pengguna tidak ditemukan.' : 'Belum ada pengguna online.'
                }).appendTo($list);
                return;
            }

            const groups = new Map();
            users.forEach(user => {
                const role = user.role || 'lainnya';
                if (!groups.has(role)) groups.set(role, []);
                groups.get(role).push(user);
            });

            const roles = [...new Set([...Object.keys(onlineRoles), ...groups.keys()])];

            roles.forEach(role => {
                const members = groups.get(role);
                if (!members?.length) return;

                const $group = $('<details>', {
                    class: 'chat-online-group'
                }).prop('open', Boolean(keyword) || expandedOnlineRoles.has(role));

                const $summary = $('<summary>').appendTo($group);

                $('<i>', { class: 'bi bi-people' }).appendTo($summary);
                $('<span>', { text: onlineRoles[role] || role }).appendTo($summary);
                $('<span>', {
                    class: 'chat-online-group-count',
                    text: `${members.length} online`
                }).appendTo($summary);
                $('<i>', { class: 'bi bi-chevron-down' }).appendTo($summary);

                members.forEach(user => {
                    $('<div>', {
                        class: 'chat-online-user',
                        text: Number(user.id) === Number(userId)
                            ? `${user.name} (Anda)` : user.name
                    }).appendTo($group);
                });

                $group.on('toggle', function () {
                    if (keyword) return;
                    if (this.open) expandedOnlineRoles.add(role);
                    else expandedOnlineRoles.delete(role);
                });

                $group.appendTo($list);
            });
        }

        // BUKA DAN TUTUP DAFTAR ONLINE
        $('#chatOnlineToggle').on('click', function () {
            const $panel = $('#chatOnlinePanel');
            const opened = $panel.hasClass('d-none');
            $panel.toggleClass('d-none', !opened);

            $(this).attr('aria-expanded', String(opened));
            $('#chatOnlineChevron')
                .toggleClass('bi-chevron-down', !opened)
                .toggleClass('bi-chevron-up', opened);
        });

        $('#chatOnlineToggle').on('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).trigger('click');
            }
        });

        // PENCARIAN PENGGUNA ONLINE
        $('#chatOnlineSearch').on('input', renderOnlineUsers);

        // BAGIKAN STATUS ONLINE KE KOMPONEN CHAT
        function publishOnlineStatus() {
            window.chatPresence = {
                connected: presenceConnected,
                users: new Map(onlineUsers)
            };

            $(document).trigger('chat:presence-updated');
        }

        function initChatPresence() {
            if (!window.Echo) return;

            window.Echo.join('chat-presence')
                .here(users => {
                    onlineUsers.clear();
                    users.forEach(user => {
                        onlineUsers.set(Number(user.id), user);
                    });
                    presenceConnected = true;
                    renderOnlineUsers();
                    publishOnlineStatus();
                })
                .joining(user => {
                    onlineUsers.set(Number(user.id), user);
                    renderOnlineUsers();
                    publishOnlineStatus();
                })
                .leaving(user => {
                    onlineUsers.delete(Number(user.id));
                    renderOnlineUsers();
                    publishOnlineStatus();
                })
                .error(error => {
                    presenceConnected = false;
                    onlineUsers.clear();
                    renderOnlineUsers();
                    publishOnlineStatus();
                    console.warn('Chat Presence:', error);
                });

            window.Echo.connector.pusher.connection.bind('state_change', states => {
                if (states.current !== 'connected') {
                    presenceConnected = false;
                    onlineUsers.clear();
                    renderOnlineUsers();
                    publishOnlineStatus();
                }
            });
        }
        button.addEventListener('click', () => toggle(panel.hidden));
        document.addEventListener('click', event => { if (!root.contains(event.target)) toggle(false); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && !panel.hidden) { toggle(false); button.focus(); } });
        document.addEventListener('visibilitychange', () => { if (!document.hidden) schedule(); });
        if (window.Echo) {
            const channel = window.Echo.private(`chat-inbox-user.${userId}`);
            channel.listen('.chat.inbox.berubah', schedule).listen('.chat.mention.baru', schedule).listen('.chat.notifikasi.baru', handleChatNotification).subscribed(schedule);
            initChatPresence();
            window.Echo.connector?.pusher?.connection?.bind('connected', schedule);
        }
        refresh();
    });
</script>
@endif
