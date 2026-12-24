<header class="top">
    @include('meta.layout.chat_notification')
    <div class="avatar-wrapper">

        {{-- AVATAR --}}
        <button type="button"
            class="avatar"
            id="avatarButton"
            aria-expanded="false"
            aria-controls="avatarDropdown">

            <span class="avatar-initial">
                {{ Str::upper(Str::substr(auth()->user()->name, 0, 2)) }}
            </span>

            <span class="avatar-info">

                <span class="avatar-name">
                    {{ auth()->user()->name }}
                </span>

                {{-- ROLE PENGGUNA --}}
                <small>
                    {{ auth()->user()->role === 'advertiser'
                        ? 'ADVERTISER'
                        : 'ADMIN LOGISTIK' }}
                </small>

            </span>

            <span class="avatar-arrow">
                <i class="bi bi-chevron-down"></i>
            </span>

        </button>

        {{-- DROPDOWN --}}
        <div class="avatar-dropdown" id="avatarDropdown">

            <form action="{{ route('logout') }}" method="POST">
                @csrf

                <button type="submit" class="logout-btn">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </button>

            </form>

        </div>

    </div>

</header>

<style>
    /* =====================================
       HEADER - STICKY & COMPACT
    ===================================== */

    header.top {
        position: sticky;
        top: 0;
        z-index: 1000;

        display: flex;
        align-items: center;
        justify-content: flex-end;

        width: 100%;

        height: 60px !important;
        min-height: 60px !important;
        max-height: 60px !important;

        padding: 0 16px !important;
        margin: 0 !important;

        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;

        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);

        box-sizing: border-box;
        flex-shrink: 0;
        overflow: visible;
    }


    /* =====================================
       AVATAR WRAPPER
    ===================================== */

    .top .avatar-wrapper {
        position: relative;

        display: flex;
        align-items: center;

        height: 100%;
        flex-shrink: 0;

        padding: 0;
        margin: 0;
    }


    /* =====================================
       AVATAR BUTTON
    ===================================== */

    .top .avatar {
        display: flex;
        align-items: center;
        justify-content: center;

        gap: 10px;

        height: 44px !important;
        min-height: 0 !important;
        max-height: 44px;

        width: auto;

        padding: 0 !important;
        margin: 0;

        background: transparent;

        border: 0;
        border-radius: 0;

        font-family: inherit;
        text-align: left;

        box-sizing: border-box;
        cursor: pointer;

        transition:
            background 0.2s ease,
            border-color 0.2s ease;
    }

    .top .avatar:hover,
    .top .avatar-wrapper.open .avatar {
        background: transparent;
        border-color: transparent;
    }


    /* =====================================
       AVATAR INITIAL
    ===================================== */

    .top .avatar .avatar-initial {
        display: flex;
        align-items: center;
        justify-content: center;

        width: 38px;
        height: 38px;

        min-width: 38px;
        min-height: 38px;

        padding: 0;
        margin: 0;

        flex-shrink: 0;

        background: transparent;
        color: #2563eb;

        border-radius: 0;

        font-size: 16px;
        font-weight: 800;
        line-height: 1;

        box-sizing: border-box;
    }


    /* =====================================
       AVATAR INFORMATION
    ===================================== */

    .top .avatar .avatar-info {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        justify-content: center;

        width: auto;
        height: auto;

        gap: 2px;

        padding: 0;
        margin: 0;

        background: transparent;
        border-radius: 0;

        line-height: 1.1;
    }

    .top .avatar .avatar-name {
        display: block;

        width: auto;
        height: auto;

        padding: 0;
        margin: 0;

        background: transparent;

        color: #1e293b;

        font-size: 14px;
        font-weight: 700;
        line-height: 1.2;

        white-space: nowrap;
    }

    .top .avatar-info small {
        display: block;

        padding: 0;
        margin: 0;

        color: #64748b;

        font-size: 10px;
        font-weight: 600;
        line-height: 1.2;

        letter-spacing: 0.2px;
        white-space: nowrap;
    }


    /* =====================================
       DROPDOWN ARROW
    ===================================== */

    .top .avatar .avatar-arrow {
        display: flex;
        align-items: center;
        justify-content: center;

        width: 12px;
        height: auto;

        padding: 0;
        margin: 0 0 0 3px;

        flex-shrink: 0;

        background: transparent;
        color: #64748b;

        font-size: 9px;
        line-height: 1;

        transition: transform 0.25s ease;
    }

    .top .avatar-wrapper.open .avatar-arrow {
        transform: rotate(180deg);
    }


    /* =====================================
       AVATAR DROPDOWN
    ===================================== */

    .top .avatar-dropdown {
        position: absolute;

        top: calc(100% + 5px);
        right: 0;

        z-index: 1001;

        width: 140px;

        padding: 4px;
        margin: 0;

        background: #ffffff;

        border: 1px solid #e2e8f0;
        border-radius: 7px;

        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.10);

        display: block;

        opacity: 0;
        visibility: hidden;
        pointer-events: none;

        transform: translateY(-5px);

        transition:
            opacity 0.2s ease,
            transform 0.2s ease,
            visibility 0.2s ease;
    }


    /* =====================================
       DROPDOWN OPEN
    ===================================== */

    .top .avatar-wrapper.open .avatar-dropdown {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;

        transform: translateY(0);
    }

    .top .avatar-dropdown form {
        padding: 0;
        margin: 0;
    }


    /* =====================================
       LOGOUT BUTTON
    ===================================== */

    .top .logout-btn {
        display: flex;
        align-items: center;

        gap: 8px;

        width: 100%;

        padding: 7px 9px;
        margin: 0;

        border: none;
        border-radius: 5px;

        background: transparent;
        color: #dc2626;

        font-family: inherit;
        font-size: 11px;
        font-weight: 500;

        text-align: left;
        cursor: pointer;

        transition:
            background 0.2s ease,
            color 0.2s ease;
    }

    .top .logout-btn i {
        font-size: 13px;
    }

    .top .logout-btn:hover {
        background: #fef2f2;
        color: #b91c1c;
    }


    /* =====================================
       KEYBOARD ACCESSIBILITY
    ===================================== */

    .top .avatar:focus-visible,
    .top .logout-btn:focus-visible {
        outline: 2px solid #60a5fa;
        outline-offset: 2px;
    }


    /* =====================================
       REDUCED MOTION
    ===================================== */

    @media (prefers-reduced-motion: reduce) {

        .top .avatar,
        .top .avatar-arrow,
        .top .avatar-dropdown,
        .top .logout-btn {
            transition: none;
        }

    }
</style>


<script>
    document.addEventListener('DOMContentLoaded', function() {

        const avatarButton = document.getElementById('avatarButton');
        const avatarDropdown = document.getElementById('avatarDropdown');

        if (!avatarButton || !avatarDropdown) return;

        const avatarWrapper = avatarButton.closest('.avatar-wrapper');

        if (!avatarWrapper) return;


        // Membuka dan menutup dropdown
        function setDropdown(isOpen) {

            avatarWrapper.classList.toggle('open', isOpen);

            avatarButton.setAttribute(
                'aria-expanded',
                String(isOpen)
            );

            avatarDropdown.inert = !isOpen;
        }


        // Kondisi awal dropdown tertutup
        setDropdown(false);


        // Klik avatar
        avatarButton.addEventListener('click', function() {

            const isOpen = avatarWrapper.classList.contains('open');

            setDropdown(!isOpen);

        });


        // Klik di luar dropdown
        document.addEventListener('click', function(event) {

            if (!avatarWrapper.contains(event.target)) {
                setDropdown(false);
            }

        });


        // Tutup dropdown menggunakan ESC
        document.addEventListener('keydown', function(event) {

            if (
                event.key === 'Escape' &&
                avatarWrapper.classList.contains('open')
            ) {
                setDropdown(false);
                avatarButton.focus();
            }

        });

    });
</script>
