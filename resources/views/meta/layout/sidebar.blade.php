{{-- IDENTIFIKASI HALAMAN ADVERTISER --}}
@php
    $isAdvertiser = auth()->user()->role === 'advertiser';
@endphp
<aside class="sidebar">
    {{-- BRAND --}}
    <div class="brand">
        <div class="lck-mark">LCK</div>
        <div>
            <b>LASER CUSTOM KEDIRI</b>
            <small>
                META · {{ $isAdvertiser ? 'Advertiser' : 'Admin Logistik' }}
            </small>
        </div>
    </div>

    {{-- NAVIGATION --}}
    @php
        $pesananMenuActive = request()->routeIs('meta.pesanan*') || request()->is('meta/orders*');
        $resiMenuActive = request()->is('meta/resi*');
        $packingMenuActive = request()->is('meta/packing*');
        $shippingMenuActive = request()->is('meta/shipping*');
        $editorMenuActive = request()->is('meta/editor*');
    @endphp

    <nav class="nav" id="nav">
        {{-- MENU ADVERTISER --}}
        @if ($isAdvertiser)
            {{-- DASHBOARD --}}
            <a href="{{ route('advertiser.dashboard') }}"
                class="{{ request()->routeIs('advertiser.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid ic"></i>
                <span>Dashboard</span>
            </a>

            {{-- LEAD & SPEND --}}
            <a href="{{ route('advertiser.lead.index') }}"
                class="{{ request()->routeIs('advertiser.lead.*') ? 'active' : '' }}">
                <i class="bi bi-clipboard-data ic"></i>
                <span>Lead & Spend</span>
            </a>

            {{-- DANA IKLAN --}}
            <a href="{{ route('advertiser.dana-iklan.index') }}"
                class="{{ request()->routeIs('advertiser.dana-iklan.*') ? 'active' : '' }}">
                <i class="bi bi-wallet2 ic"></i>
                <span>Dana Iklan</span>
            </a>

            {{-- PERFORMA CUSTOMER SERVICE --}}
            <a href="{{ route('advertiser.performa-cs.index') }}"
                class="{{ request()->routeIs('advertiser.performa-cs.*') ? 'active' : '' }}">
                <i class="bi bi-people ic"></i>
                <span>Performa CS</span>
            </a>

            {{-- PERFORMA PRODUK --}}
            <a href="{{ route('advertiser.performa-produk.index') }}"
                class="{{ request()->routeIs('advertiser.performa-produk.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam ic"></i>
                <span>Performa Produk</span>
            </a>

            {{-- RINGKASAN META --}}
            <a href="{{ route('advertiser.ringkasan.index') }}"
                class="{{ request()->routeIs('advertiser.ringkasan.*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line ic"></i>
                <span>Ringkasan META</span>
            </a>

            {{-- SEMUA PESANAN --}}
            <a href="{{ route('advertiser.pesanan.index') }}"
                class="{{ request()->routeIs('advertiser.pesanan.*', 'meta.pesanan.rincian') ? 'active' : '' }}">
                <i class="bi bi-card-checklist ic"></i>
                <span>Semua Pesanan</span>
            </a>
        @else
            {{-- MENU ADMIN LOGISTIK --}}
            {{-- DASHBOARD --}}
            <a href="/meta" class="{{ request()->is('meta') ? 'active' : '' }}">
                <i class="bi bi-grid ic"></i>
                <span>Dashboard</span>
            </a>

            {{-- KELOLA PESANAN --}}
            <div class="nav-group {{ $pesananMenuActive ? 'open has-active' : '' }}">
                <button type="button" class="nav-toggle" aria-expanded="{{ $pesananMenuActive ? 'true' : 'false' }}">
                    <i class="bi bi-list-ul ic"></i>
                    <span>Kelola Pesanan</span>
                    <i class="bi bi-chevron-down nav-arrow"></i>
                </button>

                <div class="nav-submenu">
                    <div class="nav-submenu-inner">
                        <a href="{{ route('meta.pesanan', 'all') }}"
                            class="{{ Request::routeIs('meta.pesanan') && Request::route('proses') == 'all' ? 'active' : '' }}">
                            Semua Pesanan
                        </a>

                        <a href="{{ route('meta.pesanan', 'proses') }}"
                            class="{{ Request::routeIs('meta.pesanan') && Request::route('proses') == 'proses' ? 'active' : '' }}">
                            Pesanan Proses
                        </a>

                        <a href="{{ route('meta.pesanan', 'kirim') }}"
                            class="{{ Request::routeIs('meta.pesanan') && Request::route('proses') == 'kirim' ? 'active' : '' }}">
                            Pesanan Dikirim
                        </a>

                        <a href="{{ route('meta.pesanan', 'selesai') }}"
                            class="{{ Request::routeIs('meta.pesanan') && Request::route('proses') == 'selesai' ? 'active' : '' }}">
                            Pesanan Diterima
                        </a>

                        <a href="{{ route('meta.pesanan', 'batal') }}"
                            class="{{ Request::routeIs('meta.pesanan') && Request::route('proses') == 'batal' ? 'active' : '' }}">
                            Batal / Retur
                        </a>

                        <a href="{{ route('meta.pesanan', 'ceking') }}"
                            class="{{ Request::routeIs('meta.pesanan') && Request::route('proses') == 'ceking' ? 'active' : '' }}">
                            Pesanan Cek
                        </a>

                        <a href="{{ route('meta.pesanan', 'urgent') }}" class="bg-danger text-white">
                            URGENT
                        </a>
                    </div>
                </div>
            </div>

            {{-- EDITOR --}}
            <div class="nav-group {{ $editorMenuActive ? 'open has-active' : '' }}">
                <button type="button" class="nav-toggle" aria-expanded="{{ $editorMenuActive ? 'true' : 'false' }}">
                    <i class="bi bi-pencil-square ic"></i>
                    <span>Editor</span>
                    <i class="bi bi-chevron-down nav-arrow"></i>
                </button>

                <div class="nav-submenu">
                    <div class="nav-submenu-inner">
                        <a href="{{ route('meta.editor.ambilPekerjaan') }}"
                            class="{{ request()->routeIs('meta.editor.ambilPekerjaan') ? 'active' : '' }}">
                            Ambil Pekerjaan
                        </a>
                        <a href="{{ route('meta.editor.sedangDiedit') }}"
                            class="{{ request()->routeIs('meta.editor.sedangDiedit') ? 'active' : '' }}">
                            Sedang Diedit
                        </a>
                        <a href="{{ route('meta.editor.selesaiDiedit') }}"
                            class="{{ request()->routeIs('meta.editor.selesaiDiedit*') ? 'active' : '' }}">
                            Selesai Diedit
                        </a>
                        <a href="{{ route('meta.editor.ringkasanLeader') }}"
                            class="{{ request()->routeIs('meta.editor.ringkasanLeader*') ? 'active' : '' }}">
                            Ringkasan Editor
                        </a>
                    </div>
                </div>

            </div>

            {{-- BUAT RESI --}}
            <div class="nav-group {{ $resiMenuActive ? 'open has-active' : '' }}">
                <button type="button" class="nav-toggle" aria-expanded="{{ $resiMenuActive ? 'true' : 'false' }}">
                    <i class="bi bi-printer ic"></i>
                    <span>Buat Resi</span>
                    <i class="bi bi-chevron-down nav-arrow"></i>
                </button>

                <div class="nav-submenu">
                    <div class="nav-submenu-inner">
                        <a href="{{ route('meta.pengajuan-resi') }}"
                            class="{{ Request::routeIs('meta.pesanan') && Request::route('proses') == 'pengajuan-resi' ? 'active' : '' }}">
                            Perlu Resi
                        </a>
                        <a href="/meta/resi/riwayat" class="{{ request()->is('meta/resi/riwayat') ? 'active' : '' }}">
                            Sedang Pengajuan
                        </a>
                        <a href="/meta/resi/riwayat" class="{{ request()->is('meta/resi/riwayat') ? 'active' : '' }}">
                            Cetak Resi
                        </a>
                    </div>
                </div>

            </div>

            {{-- MONITORING PACKING --}}
            <div class="nav-group {{ $packingMenuActive ? 'open has-active' : '' }}">

                <button type="button" class="nav-toggle" aria-expanded="{{ $packingMenuActive ? 'true' : 'false' }}">
                    <i class="bi bi-box-seam ic"></i>
                    <span>Monitoring Packing</span>
                    <i class="bi bi-chevron-down nav-arrow"></i>
                </button>

                <div class="nav-submenu">
                    <div class="nav-submenu-inner">

                        <a href="/meta/packing" class="{{ request()->is('meta/packing') ? 'active' : '' }}">
                            Antrean Packing
                        </a>

                        <a href="/meta/packing/siap-kirim"
                            class="{{ request()->is('meta/packing/siap-kirim') ? 'active' : '' }}">
                            Siap Dikirim
                        </a>

                    </div>
                </div>

            </div>

            {{-- PENGIRIMAN --}}
            <div class="nav-group {{ $shippingMenuActive ? 'open has-active' : '' }}">

                <button type="button" class="nav-toggle" aria-expanded="{{ $shippingMenuActive ? 'true' : 'false' }}">
                    <i class="bi bi-truck ic"></i>
                    <span>Pengiriman</span>
                    <i class="bi bi-chevron-down nav-arrow"></i>
                </button>

                <div class="nav-submenu">
                    <div class="nav-submenu-inner">

                        <a href="/meta/shipping" class="{{ request()->is('meta/shipping') ? 'active' : '' }}">
                            Dalam Pengiriman
                        </a>

                        <a href="/meta/shipping/selesai"
                            class="{{ request()->is('meta/shipping/selesai') ? 'active' : '' }}">
                            Pesanan Selesai
                        </a>

                        <a href="/meta/shipping/gagal"
                            class="{{ request()->is('meta/shipping/gagal') ? 'active' : '' }}">
                            Pengiriman Gagal
                        </a>

                        <a href="/meta/shipping/pengembalian"
                            class="{{ request()->is('meta/shipping/pengembalian') ? 'active' : '' }}">
                            Pengembalian
                        </a>

                    </div>
                </div>

            </div>

            {{-- PROFIL --}}
            <a href="/meta/profile" class="{{ request()->is('meta/profile*') ? 'active' : '' }}">

                <i class="bi bi-person-circle ic"></i>
                <span>Profil</span>

            </a>
        @endif
    </nav>

    {{-- FOOTER --}}
    <div class="sfoot">
        <div>LASER CUSTOM KEDIRI</div>
        <div>
            META · {{ $isAdvertiser ? 'ADVERTISER' : 'ADMIN LOGISTIK' }}
        </div>
    </div>
</aside>

<style>
    /* =====================================
       SIDEBAR LAYOUT
    ===================================== */

    .sidebar {
        display: flex;
        flex-direction: column;

        width: 220px;
        flex: 0 0 220px;

        position: sticky;
        top: 0;

        height: 100vh;
        height: 100dvh;

        max-height: 100vh;
        max-height: 100dvh;

        box-sizing: border-box;
        flex-shrink: 0;
        overflow: hidden;

        padding-top: 4px;
    }


    /* =====================================
    BRAND - TETAP DI ATAS
    ===================================== */

    .sidebar .brand {
        flex-shrink: 0;
        width: 100%;
        min-width: 0;
        display: flex;
        align-items: center;
        gap: 8px;

        padding: 12px 0;
        margin: 0;
    }

    .sidebar .brand .lck-mark {
        width: 36px;
        height: 36px;
        flex-basis: 36px;
        border-radius: 10px;
        font-size: 14px;
    }

    .sidebar .brand b {
        font-size: 11.5px;
    }

    .sidebar .brand small {
        margin-top: 3px;
        font-size: 9.5px;
    }

    /* =====================================
       NAVIGATION SCROLL AREA
    ===================================== */

    .sidebar .nav {
        display: flex;
        flex-direction: column;
        flex-wrap: nowrap;

        flex: 1 1 0;

        min-height: 0;
        min-width: 0;
        width: 100%;

        gap: 5px;

        padding-top: 22px;
        padding-bottom: 12px;

        overflow-y: auto;
        overflow-x: hidden;

        overscroll-behavior: contain;

        /* Sembunyikan scrollbar Firefox */
        scrollbar-width: none;

        /* Sembunyikan scrollbar IE */
        -ms-overflow-style: none;
    }

    /* Sembunyikan scrollbar Chrome, Edge, Safari */

    .sidebar .nav::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }


    /* =====================================
       NAVIGATION GROUP
    ===================================== */

    .sidebar .nav>a,
    .sidebar .nav>.nav-group {
        flex-shrink: 0;
    }

    .sidebar .nav-group {
        width: 100%;
        min-width: 0;
    }


    /* =====================================
       MAIN MENU
    ===================================== */

    .sidebar .nav>a,
    .sidebar .nav-toggle {
        display: flex;
        align-items: center;

        gap: 10px;

        width: 100%;
        min-height: 44px;

        padding: 12px;

        border: none;
        border-radius: 8px;

        background: transparent;
        color: #cbd5e1;

        font-size: 13px;
        font-weight: 500;
        font-family: inherit;

        text-align: left;
        text-decoration: none;

        cursor: pointer;
        box-sizing: border-box;

        transition:
            background 0.2s ease,
            color 0.2s ease;
    }

    .sidebar .nav-toggle:hover,
    .sidebar .nav>a:hover {
        background: rgba(255, 255, 255, 0.07);
        color: #ffffff;
    }

    .sidebar .nav-toggle span,
    .sidebar .nav>a span {
        flex: 1;
        min-width: 0;
    }


    /* =====================================
       MENU ICON
    ===================================== */

    .sidebar .ic {
        width: 20px;
        flex-shrink: 0;

        font-size: 17px;
        text-align: center;
    }

    .sidebar .nav-arrow {
        margin-left: auto;

        font-size: 11px;
        flex-shrink: 0;

        transition: transform 0.3s ease;
    }


    /* =====================================
       SUBMENU ANIMATION
    ===================================== */

    .sidebar .nav-submenu {
        display: grid;
        grid-template-rows: 0fr;

        opacity: 0;
        visibility: hidden;

        transition:
            grid-template-rows 0.3s ease,
            opacity 0.25s ease,
            visibility 0.3s;
    }

    .sidebar .nav-submenu-inner {
        min-height: 0;
        overflow: hidden;
    }


    /* =====================================
       SUBMENU OPEN
    ===================================== */

    .sidebar .nav-group.open>.nav-submenu {
        grid-template-rows: 1fr;

        opacity: 1;
        visibility: visible;
    }

    .sidebar .nav-group.open>.nav-toggle {
        background: rgba(255, 255, 255, 0.07);
        color: #ffffff;
    }

    .sidebar .nav-group.open .nav-arrow {
        transform: rotate(180deg);
    }


    /* =====================================
       SUBMENU LINK
    ===================================== */

    .sidebar .nav-submenu a {
        position: relative;

        display: flex;
        align-items: center;

        width: auto;
        min-width: 0;

        margin: 4px 0 4px 20px;
        padding: 10px 10px 10px 20px;

        border-radius: 7px;

        color: #94a3b8;

        font-size: 12px;
        line-height: 1.5;

        white-space: normal;
        overflow-wrap: anywhere;

        text-decoration: none;
        box-sizing: border-box;

        transition:
            background 0.2s ease,
            color 0.2s ease,
            padding 0.2s ease;
    }

    /* Titik pada submenu */

    .sidebar .nav-submenu a::before {
        content: "";

        position: absolute;
        left: 7px;

        width: 5px;
        height: 5px;

        border-radius: 50%;
        background: currentColor;

        opacity: 0.7;
    }

    .sidebar .nav-submenu a:hover {
        padding-left: 24px;

        color: #ffffff;
        background: rgba(255, 255, 255, 0.05);
    }


    /* =====================================
       ACTIVE MENU
    ===================================== */

    .sidebar .nav>a.active,
    .sidebar .nav-submenu a.active {
        background: #2563eb;
        color: #ffffff;

        font-weight: 600;
    }

    .sidebar .nav-group.has-active>.nav-toggle {
        color: #ffffff;
    }


    /* =====================================
       FOOTER - TETAP DI BAWAH
    ===================================== */

    .sidebar .sfoot {
        position: static;

        flex: 0 0 auto;
        flex-shrink: 0;

        width: 100%;
        margin-top: auto;
        padding: 13px 10px 12px;

        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.045);

        color: #94a3b8;

        font-size: 11px;
        line-height: 1.6;
        letter-spacing: 0.3px;

        box-sizing: border-box;
    }

    .sidebar .sfoot div:first-child {
        color: #e8efff;
        font-size: 10px;
        font-weight: 750;
        letter-spacing: 0.08em;
        line-height: 1.35;
    }

    .sidebar .sfoot div:last-child {
        margin-top: 4px;
        color: #91a5c8;
        font-size: 9px;
        font-weight: 600;
        letter-spacing: 0.1em;
        line-height: 1.35;
    }


    /* =====================================
       KEYBOARD ACCESSIBILITY
    ===================================== */

    .sidebar .nav-toggle:focus-visible,
    .sidebar .nav a:focus-visible {
        outline: 2px solid #60a5fa;
        outline-offset: -2px;
    }


    /* =====================================
       REDUCED MOTION
    ===================================== */

    @media (prefers-reduced-motion: reduce) {

        .sidebar .nav-submenu,
        .sidebar .nav-arrow,
        .sidebar .nav-toggle,
        .sidebar .nav-submenu a {
            transition: none;
        }

    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const nav = document.getElementById('nav');

        if (!nav) return;

        const groups = nav.querySelectorAll('.nav-group');


        // Fungsi membuka dan menutup submenu
        function setOpen(group, isOpen) {

            const toggle = group.querySelector('.nav-toggle');
            const submenu = group.querySelector('.nav-submenu');

            if (!toggle || !submenu) return;

            group.classList.toggle('open', isOpen);

            toggle.setAttribute(
                'aria-expanded',
                String(isOpen)
            );

            submenu.inert = !isOpen;
        }


        // Inisialisasi submenu
        groups.forEach(function(group, index) {

            const toggle = group.querySelector('.nav-toggle');
            const submenu = group.querySelector('.nav-submenu');

            if (!toggle || !submenu) return;


            // Memberikan ID pada submenu
            submenu.id = `nav-submenu-${index}`;

            toggle.setAttribute(
                'aria-controls',
                submenu.id
            );


            // Memeriksa submenu yang sedang aktif
            const initiallyOpen = group.classList.contains('open');
            const hasActive = Boolean(
                submenu.querySelector('a.active')
            );
            const shouldOpen = initiallyOpen || hasActive;

            group.classList.toggle(
                'has-active',
                shouldOpen
            );


            // Buka otomatis jika submenu aktif
            setOpen(group, shouldOpen);


            // Event klik menu utama
            toggle.addEventListener('click', function() {

                const isOpen = group.classList.contains('open');


                // Tutup submenu lainnya
                groups.forEach(function(otherGroup) {

                    if (otherGroup !== group) {
                        setOpen(otherGroup, false);
                    }

                });


                // Buka atau tutup submenu yang diklik
                setOpen(group, !isOpen);

            });

        });

    });
</script>
