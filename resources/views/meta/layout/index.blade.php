<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- TITLE HALAMAN --}}
    <title>
        LCK META — {{ auth()->user()->role === 'advertiser'
            ? 'Advertiser'
            : 'Admin Logistik' }}
    </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet">
    <link href="https://cdn.datatables.net/v/dt/dt-3.0.1/datatables.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/meta.css') }}">
    <link rel="stylesheet" href="{{ asset('css/Meta/datatabel.css') }}">
    @vite(['resources/js/app.js'])
    @stack('styles')
</head>

<body>
    <div class="app">
        @include('meta.layout.sidebar')

        <section class="main">
            @include('meta.layout.navbar')

            <main class="content">
                @yield('content')
            </main>
        </section>
    </div>
    <nav class="mobileNav" id="mobileNav"></nav>
    <div class="modalcover" id="modalCover" onclick="if(event.target===this)closeModal()">
        <div class="modal">
            <div class="modalhead">
                <h3 id="modalTitle">Detail Pesanan</h3><button class="xbtn" onclick="closeModal()"
                    aria-label="Tutup">x</button>
            </div>
            <div class="modalbody" id="modalBody"></div>
        </div>
    </div>
    <div class="toast" id="toast"></div>

    {{-- <script>
        'use strict';
        const KEY = 'lck_meta_admin_logistik_v1';
        const seed = [{
            id: 'LCK-M-000231',
            date: '2026-10-30',
            buyer: 'Rina Putri',
            phone: '6281212345678',
            cs: 'ELSA',
            pay: 'COD',
            cod: 180000,
            dp: 0,
            city: 'Kediri, Jawa Timur',
            address: 'Jl. Mawar No. 12, Kota Kediri',
            products: [{
                name: 'Kaligrafi Allah Muhammad',
                variant: 'Gold',
                qty: 1,
                notes: 'Packing aman'
            }],
            status: 'perlu_verifikasi',
            courier: '',
            resi: '',
            packedAt: '',
            shippedAt: '',
            proof: false,
            notes: ''
        }, {
            id: 'LCK-M-000232',
            date: '2026-10-30',
            buyer: 'Budi Santoso',
            phone: '6281398765432',
            cs: 'IZA',
            pay: 'NON COD',
            cod: 0,
            dp: 225000,
            city: 'Malang, Jawa Timur',
            address: 'Kec. Blimbing, Kota Malang',
            products: [{
                name: 'Papan Tanda Akrilik',
                variant: '30 x 10 cm',
                qty: 2,
                notes: ''
            }],
            status: 'terverifikasi',
            courier: '',
            resi: '',
            packedAt: '',
            shippedAt: '',
            proof: false,
            notes: ''
        }, {
            id: 'LCK-M-000233',
            date: '2026-10-29',
            buyer: 'Siska Anggraini',
            phone: '6287787654321',
            cs: 'ELSA',
            pay: 'DP',
            cod: 250000,
            dp: 100000,
            city: 'Surabaya, Jawa Timur',
            address: 'Jl. Anggrek No. 4',
            products: [{
                name: 'Mihrab Minimalis',
                variant: 'Gold',
                qty: 1,
                notes: 'Jangan dilipat'
            }],
            status: 'menunggu_packing',
            courier: 'JNE',
            resi: 'JNE-DEMO-00233',
            packedAt: '',
            shippedAt: '',
            proof: false,
            notes: ''
        }, {
            id: 'LCK-M-000234',
            date: '2026-10-29',
            buyer: 'Fajar Hidayat',
            phone: '6285654321098',
            cs: 'EVA',
            pay: 'COD',
            cod: 95000,
            dp: 0,
            city: 'Blitar, Jawa Timur',
            address: 'Kec. Sananwetan',
            products: [{
                name: 'Stiker Sunstrip',
                variant: '100 x 15 cm',
                qty: 1,
                notes: ''
            }],
            status: 'sudah_packing',
            courier: 'J&T',
            resi: 'JNT-DEMO-00234',
            packedAt: '2026-10-30 14:00',
            shippedAt: '',
            proof: true,
            notes: ''
        }, {
            id: 'LCK-M-000235',
            date: '2026-10-28',
            buyer: 'Wawan Prasetyo',
            phone: '6282255511122',
            cs: 'KAUNANG',
            pay: 'NON COD',
            cod: 0,
            dp: 135000,
            city: 'Tulungagung, Jawa Timur',
            address: 'Kec. Boyolangu',
            products: [{
                name: 'Emblem UV Universal',
                variant: 'Silver',
                qty: 2,
                notes: ''
            }],
            status: 'dikirim',
            courier: 'SiCepat',
            resi: 'SCP-DEMO-00235',
            packedAt: '2026-10-29 10:20',
            shippedAt: '2026-10-29 16:45',
            proof: true,
            notes: ''
        }];
        const clone = x => JSON.parse(JSON.stringify(x));
        let orders;
        try {
            const s = JSON.parse(localStorage.getItem(KEY));
            orders = Array.isArray(s) && s.every(x => x.id && x.status) ? s : clone(seed)
        } catch {
            orders = clone(seed)
        };
        let current = 'dashboard';
        const sections = [
            ['dashboard', '▦', 'Dashboard'],
            ['orders', '☷', 'Kelola Pesanan'],
            ['resi', '▤', 'Buat Resi'],
            ['packing', '▣', 'Monitoring Packing'],
            ['shipping', '➤', 'Pengiriman'],
            ['profile', '◉', 'Profil']
        ];
        const statuses = {
            perlu_verifikasi: 'Perlu Verifikasi',
            revisi_cs: 'Revisi CS',
            terverifikasi: 'Terverifikasi',
            menunggu_packing: 'Menunggu Packing',
            sudah_packing: 'Sudah Dipacking',
            dikirim: 'Dikirim'
        };
        const badge = {
            perlu_verifikasi: 'warn',
            revisi_cs: 'bad',
            terverifikasi: '',
            menunggu_packing: 'warn',
            sudah_packing: 'ok',
            dikirim: 'ok'
        };
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const money = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        const statusLabel = s => `<span class="pill ${badge[s] || ''}">${esc(statuses[s] || s)}</span>`;
        const find = id => orders.find(x => x.id === id);
        const btn = (label, fn, type = 'secondary') => `<button class="btn ${type} sm" onclick="${fn}">${label}</button>`;
        const idArg = id => JSON.stringify(id).replaceAll('"', '&quot;');

        function persist() {
            localStorage.setItem(KEY, JSON.stringify(orders))
        }

        function notify(s) {
            const el = document.getElementById('toast');
            el.textContent = s;
            el.classList.add('show');
            clearTimeout(window.__toastT);
            window.__toastT = setTimeout(() => el.classList.remove('show'), 2800)
        }

        function go(id) {
            current = id;
            document.querySelectorAll('.page').forEach(p => p.classList.toggle('active', p.id === id));
            document.querySelectorAll('[data-page]').forEach(b => b.classList.toggle('active', b.dataset.page === id));
            document.getElementById('pageHeading').textContent = sections.find(s => s[0] === id)?.[2] || 'LCK META';
            render();
            window.scrollTo({
                top: 0,
                behavior: 'instant'
            })
        }

        function initNav() {
            document.getElementById('nav').innerHTML = sections.map(([id, ic, n]) =>
                `<button data-page="${id}" onclick="go('${id}')"><span class="ic">${ic}</span>${n}</button>`).join('');
            document.getElementById('mobileNav').innerHTML = sections.slice(0, 5).map(([id, ic, n]) =>
                `<button data-page="${id}" onclick="go('${id}')"><span>${ic}</span>${n.replace('Monitoring ', '')}</button>`
            ).join('');
            go('dashboard')
        }

        function render() {
            const count = s => orders.filter(o => o.status === s).length;
            document.getElementById('metrics').innerHTML = [
                ['Perlu Verifikasi', count('perlu_verifikasi') + count('revisi_cs'), 'Perlu dicek / revisi CS'],
                ['Belum Ada Resi', orders.filter(o => !o.resi).length, 'Butuh penetapan nomor resi'],
                ['Antrean Packing', count('menunggu_packing'), 'Resi terpasang, belum dipacking'],
                ['Dikirim', count('dikirim'), 'Sudah diserahkan kurir']
            ].map(m =>
                `<div class="metric"><div class="label">${m[0]}</div><div class="n">${m[1]}</div><div class="hint">${m[2]}</div></div>`
            ).join('');
            document.getElementById('latest').innerHTML = orders.slice().reverse().slice(0, 5).map(o =>
                `<tr><td><b>${esc(o.id)}</b></td><td>${esc(o.buyer)}</td><td>${esc(o.cs)}</td><td>${statusLabel(o.status)}</td><td>${btn('Detail', `detail(${idArg(o.id)})`)}</td></tr>`
            ).join('');
            const q = (document.getElementById('qOrders').value || '').toLowerCase();
            const st = document.getElementById('sOrders').value,
                cs = document.getElementById('csOrders').value;
            const os = orders.filter(o => ([o.id, o.buyer, o.phone, o.resi].join(' ').toLowerCase().includes(q)) && (!st ||
                o.status === st) && (!cs || o.cs === cs));
            document.getElementById('allOrders').innerHTML = os.length ? os.map(o =>
                `<tr><td><b>${esc(o.id)}</b><br><small>${esc(o.date)}</small></td><td>${esc(o.buyer)}<br><small>${esc(o.city)}</small></td><td>${esc(o.cs)}</td><td>${esc(o.pay)}</td><td>${statusLabel(o.status)}</td><td>${esc(o.resi || '—')}</td><td>${btn('Periksa', `detail(${idArg(o.id)})`)}</td></tr>`
            ).join('') : '<tr><td colspan="7" class="empty">Tidak ada pesanan yang cocok.</td></tr>';
            const rQ = (document.getElementById('qResi').value || '').toLowerCase();
            const rs = orders.filter(o => [o.id, o.buyer, o.resi].join(' ').toLowerCase().includes(rQ));
            document.getElementById('resiRows').innerHTML = rs.map(o =>
                `<tr><td><b>${esc(o.id)}</b></td><td>${esc(o.buyer)}</td><td>${esc(o.cs)}</td><td>${esc(o.courier || '—')}</td><td>${esc(o.resi || 'Belum ada')}</td><td>${statusLabel(o.status)}</td><td>${btn(o.resi ? 'Lihat / Edit Resi' : 'Buat Resi', `resiModal(${idArg(o.id)})`)}</td></tr>`
            ).join('');
            document.getElementById('packingMetrics').innerHTML = [
                ['Menunggu Packing', count('menunggu_packing')],
                ['Sudah Dipacking', count('sudah_packing')],
                ['Terkirim', count('dikirim')],
                ['Bukti Foto Tercatat', orders.filter(o => o.proof).length]
            ].map(x => `<div class="metric"><div class="label">${x[0]}</div><div class="n">${x[1]}</div></div>`).join(
                '');
            const pQ = (document.getElementById('qPacking').value || '').toLowerCase();
            document.getElementById('packingRows').innerHTML = orders.filter(o => [o.id, o.buyer, o.resi].join(' ')
                .toLowerCase().includes(pQ)).map(o =>
                `<tr><td>${esc(o.id)}</td><td>${esc(o.buyer)}</td><td>${esc(o.resi || '—')}</td><td>${statusLabel(o.status)}</td><td>${o.proof ? '✅ Ada (simulasi)' : '—'}</td><td>${btn('Lihat', `detail(${idArg(o.id)})`)}</td></tr>`
            ).join('');
            const sQ = (document.getElementById('qShipping').value || '').toLowerCase();
            document.getElementById('shippingRows').innerHTML = orders.filter(o => [o.id, o.buyer, o.resi].join(' ')
                .toLowerCase().includes(sQ)).map(o =>
                `<tr><td>${esc(o.id)}</td><td>${esc(o.buyer)}</td><td>${esc(o.courier || '—')}</td><td>${esc(o.resi || '—')}</td><td>${statusLabel(o.status)}</td><td>${esc(o.shippedAt || '—')}</td><td>${btn('Detail', `detail(${idArg(o.id)})`)} ${o.status === 'sudah_packing' ? btn('Tandai Dikirim', `ship(${idArg(o.id)})`, '') : ''}</td></tr>`
            ).join('')
        }

        function resetFilters(page) {
            if (page === 'orders') {
                ['qOrders', 'sOrders', 'csOrders'].forEach(i => document.getElementById(i).value = '')
            }
            render()
        }

        function showModal(title, body) {
            document.getElementById('modalTitle').textContent = title;
            document.getElementById('modalBody').innerHTML = body;
            document.getElementById('modalCover').classList.add('open')
        }

        function closeModal() {
            document.getElementById('modalCover').classList.remove('open')
        }
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') closeModal()
        });

        function detail(id) {
            const o = find(id);
            if (!o) return;
            let pay = (o.pay === 'DP' ? `DP ${money(o.dp)} + COD ${money(o.cod)}` : o.pay === 'COD' ? money(o.cod) : money(o
                .dp));
            showModal('Detail Pesanan ' + o.id,
                `<div class="section">Data Pembeli dan Pengiriman</div><div class="detail">${[['No. Pesanan', o.id], ['Tanggal Order', o.date], ['Pembeli', o.buyer], ['No. HP', o.phone], ['CS', o.cs], ['Alamat', o.address + ', ' + o.city], ['Pembayaran', pay], ['Status', statuses[o.status]]].map(x => `<div class="item"><small>${x[0]}</small><b>${esc(x[1])}</b></div>`).join('')}</div><div class="section">Produk Dipesan</div>${(o.products || []).map((p, i) => `<div class="item" style="padding:12px;background:#f7f9fe;border-radius:9px;margin-bottom:8px"><b>${i + 1}. ${esc(p.name)}</b><div>${esc(p.variant)} · ${Number(p.qty) || 1} pcs</div><small>${esc(p.notes || 'Tidak ada catatan')}</small></div>`).join('')}<div class="section">Progres Logistik</div><div class="detail"><div class="item"><small>Ekspedisi</small><b>${esc(o.courier || 'Belum ditentukan')}</b></div><div class="item"><small>Nomor Resi</small><b>${esc(o.resi || 'Belum ada')}</b></div><div class="item"><small>Bukti Packing</small><b>${o.proof ? 'Tercatat (simulasi)' : 'Belum ada'}</b></div><div class="item"><small>Diserahkan ke Kurir</small><b>${esc(o.shippedAt || 'Belum')}</b></div></div><div class="section">Catatan Admin Logistik</div><textarea id="adminNote" style="width:100%;min-height:80px;border:1px solid #dbe3ef;border-radius:9px;padding:10px" placeholder="Catatan untuk CS atau Packing">${esc(o.notes || '')}</textarea><div class="actions"><button class="btn secondary" onclick="saveNote(${idArg(id)})">Simpan Catatan</button>${o.status === 'perlu_verifikasi' || o.status === 'revisi_cs' ? `<button class="btn danger" onclick="setStatus(${idArg(id)},'revisi_cs')">Minta Revisi CS</button><button class="btn" onclick="setStatus(${idArg(id)},'terverifikasi')">Verifikasi Pesanan</button>` : ''}${o.status === 'terverifikasi' || o.status === 'menunggu_packing' ? `<button class="btn" onclick="resiModal(${idArg(id)})">Kelola Resi</button>` : ''}${o.status === 'sudah_packing' ? `<button class="btn" onclick="ship(${idArg(id)})">Tandai Dikirim</button>` : ''}</div>`
            )
        }

        function saveNote(id) {
            find(id).notes = document.getElementById('adminNote').value;
            persist();
            closeModal();
            notify('Catatan tersimpan pada prototype')
        }

        function setStatus(id, status) {
            const o = find(id);
            if (!o) return;
            if (['sudah_packing', 'dikirim'].includes(o.status)) {
                notify('Pesanan sudah melewati tahap verifikasi');
                return
            }
            o.status = status;
            persist();
            closeModal();
            render();
            notify(status === 'terverifikasi' ? 'Pesanan diverifikasi' : 'Permintaan revisi diteruskan (simulasi)')
        }

        function resiModal(id) {
            const o = find(id);
            if (!o) return;
            if (!['terverifikasi', 'menunggu_packing'].includes(o.status) && !o.resi) {
                notify('Pesanan harus diverifikasi sebelum dibuatkan resi');
                return
            }
            showModal('Buat / Perbarui Resi — ' + id,
                `<div class="note">Simulasi pencatatan resi, belum memanggil API ekspedisi. Nomor resi asli nantinya berasal dari provider/logistik yang disepakati.</div><div class="formgrid"><div class="field full"><label>Nomor Pesanan</label><input value="${esc(id)}" readonly></div><div class="field"><label>Ekspedisi *</label><select id="courier"><option value="">Pilih ekspedisi</option>${['JNE', 'J&T', 'SiCepat', 'AnterAja', 'Pos Indonesia', 'Lainnya'].map(x => `<option value="${esc(x)}" ${o.courier === x ? 'selected' : ''}>${esc(x)}</option>`).join('')}</select></div><div class="field"><label>Nomor Resi *</label><input id="tracking" value="${esc(o.resi)}" placeholder="Masukkan nomor resi"></div></div><div class="actions"><button class="btn secondary" onclick="closeModal()">Batal</button><button class="btn" onclick="saveResi(${idArg(id)})">Simpan Resi</button></div>`
            )
        }

        function saveResi(id) {
            const o = find(id),
                c = document.getElementById('courier').value,
                r = document.getElementById('tracking').value.trim();
            if (!c || !r) {
                notify('Ekspedisi dan nomor resi wajib diisi');
                return
            }
            if (orders.some(x => x.id !== id && x.resi === r)) {
                notify('Nomor resi sudah dipakai pesanan lain');
                return
            }
            o.courier = c;
            o.resi = r;
            if (o.status === 'terverifikasi') o.status = 'menunggu_packing';
            persist();
            closeModal();
            render();
            notify('Resi tersimpan, pesanan masuk antrean Packing Meta')
        }

        function ship(id) {
            const o = find(id);
            if (!o || o.status !== 'sudah_packing') {
                notify('Hanya pesanan sudah dipacking yang dapat ditandai dikirim');
                return
            }
            if (!o.resi) {
                notify('Nomor resi belum tersedia');
                return
            }
            if (!confirm('Konfirmasi paket ' + id + ' sudah diserahkan ke kurir?')) return;
            o.status = 'dikirim';
            o.shippedAt = new Date().toLocaleString('id-ID');
            persist();
            closeModal();
            render();
            notify('Serah kirim dicatat (simulasi)')
        }

        function exportData() {
            const b = new Blob([JSON.stringify({
                version: 1,
                orders
            }, null, 2)], {
                type: 'application/json'
            });
            const url = URL.createObjectURL(b);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'LCK_META_Logistik_Backup.json';
            a.click();
            setTimeout(() => URL.revokeObjectURL(url), 1500)
        }
        async function importData(ev) {
            const f = ev.target.files?.[0];
            if (!f) return;
            try {
                const data = JSON.parse(await f.text());
                if (!Array.isArray(data.orders) || !data.orders.every(o => o.id && o.status && o.buyer)) throw Error(
                    'Format data tidak sesuai');
                orders = data.orders;
                persist();
                render();
                notify('Backup berhasil diimpor')
            } catch (e) {
                notify('Gagal impor: ' + e.message)
            }
            ev.target.value = ''
        }

        function resetData() {
            if (!confirm('Reset seluruh perubahan dan kembali ke data contoh?')) return;
            orders = clone(seed);
            persist();
            render();
            notify('Data contoh dipulihkan')
        }
        initNav();
    </script> --}}

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/3.0.1/js/dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/Meta/pagination.js') }}"></script>

    <script>
            $(document).ready(function() {
                $('#avatarButton').on('click', function(e) {
                    e.stopPropagation();
                    $('#avatarDropdown').toggleClass('active');
                });

                $('#avatarDropdown').on('click', function(e) {
                    e.stopPropagation();
                });

                $(document).on('click', function() {
                    $('#avatarDropdown').removeClass('active');
                });
            });
    </script>

    @stack('scripts')
</body>

</html>
