
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="robots" content="noindex, nofollow">

    <title>Maintenance | Sistem Pembukuan</title>

    <style>
        /* RESET */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        /* MAIN BODY */
        body {
            width: 100%;
            height: 100vh;
            height: 100dvh;

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 24px;

            font-family: 'Segoe UI', Arial, sans-serif;

            background: radial-gradient(
                ellipse at top,
                #1e3a5f 0%,
                #0f172a 45%,
                #020617 100%
            );

            color: #f8fafc;
        }

        /* CONTAINER */
        .container {
            width: 100%;
            max-width: 650px;
            max-height: 100%;

            text-align: center;

            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: #334155 transparent;
        }

        /* BRAND */
        .brand {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 4px;
            color: #cbd5e1;
            margin-bottom: 30px;
        }

        /* ICON */
        .icon-box {
            width: 90px;
            height: 90px;

            margin: 0 auto 24px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: rgba(30, 41, 59, 0.8);
            border: 1px solid #334155;
            border-radius: 25px;

            box-shadow: 0 10px 40px
                rgba(0, 0, 0, 0.2);
        }

        .gear {
            width: 48px;
            height: 48px;
            color: #60a5fa;

            animation: rotate 12s linear infinite;
        }

        /* STATUS */
        .status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;

            padding: 8px 16px;

            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.25);

            color: #fbbf24;

            border-radius: 50px;

            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
        }

        .status-dot {
            width: 8px;
            height: 8px;

            border-radius: 50%;
            background: #fbbf24;

            animation: pulse 1.5s infinite;
        }

        /* TITLE */
        h1 {
            font-size: clamp(28px, 5vw, 44px);
            line-height: 1.2;
            font-weight: 700;
            letter-spacing: -1.5px;

            margin: 22px 0 16px;
        }

        /* DESCRIPTION */
        .description {
            width: 100%;
            max-width: 490px;

            margin: 0 auto;

            font-size: 15px;
            line-height: 1.8;

            color: #94a3b8;
        }

        /* LOADING */
        .progress {
            width: 220px;
            max-width: 100%;
            height: 5px;

            margin: 28px auto 12px;

            border-radius: 10px;
            background: #1e293b;

            overflow: hidden;
        }

        .progress-bar {
            width: 40%;
            height: 100%;

            border-radius: 10px;

            background: linear-gradient(
                90deg,
                #2563eb,
                #60a5fa
            );

            animation: loading 2s
                ease-in-out infinite alternate;
        }

        .progress-text {
            color: #94a3b8;
            font-size: 12px;
            line-height: 1.5;
        }

        /* BUTTON */
        .refresh-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;

            margin-top: 26px;
            padding: 13px 25px;

            background: #2563eb;
            border: none;
            border-radius: 10px;

            color: #ffffff;

            font-family: inherit;
            font-size: 14px;
            font-weight: 600;

            cursor: pointer;

            transition: all 0.2s ease;
        }

        .refresh-button:hover {
            background: #1d4ed8;
            transform: translateY(-2px);

            box-shadow: 0 8px 25px
                rgba(37, 99, 235, 0.25);
        }

        .refresh-button:active {
            transform: translateY(0);
        }

        .refresh-button:focus-visible {
            outline: 3px solid #93c5fd;
            outline-offset: 4px;
        }

        /* FOOTER */
        footer {
            margin-top: 32px;
            padding-top: 20px;

            border-top: 1px solid #1e293b;

            font-size: 12px;
            line-height: 1.8;

            color: #94a3b8;
        }

        /* ANIMATION */
        @keyframes rotate {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }

            50% {
                opacity: 0.4;
            }
        }

        @keyframes loading {
            from {
                transform: translateX(-40%);
            }

            to {
                transform: translateX(190%);
            }
        }

        /* RESPONSIVE HEIGHT */
        @media (max-height: 800px) {

            .brand {
                margin-bottom: 20px;
            }

            .icon-box {
                width: 75px;
                height: 75px;
                margin-bottom: 16px;
                border-radius: 20px;
            }

            .gear {
                width: 40px;
                height: 40px;
            }

            h1 {
                font-size: clamp(26px, 5vw, 34px);
                margin: 16px 0 12px;
            }

            .description {
                font-size: 14px;
                line-height: 1.7;
            }

            .progress {
                margin-top: 20px;
            }

            .refresh-button {
                margin-top: 20px;
                padding: 11px 22px;
            }

            footer {
                margin-top: 24px;
                padding-top: 16px;
            }
        }

        /* RESPONSIVE MOBILE */
        @media (max-width: 480px) {

            body {
                padding: 20px;
            }

            .brand {
                font-size: 10px;
                letter-spacing: 2.5px;
            }

            h1 {
                font-size: 28px;
                letter-spacing: -0.8px;
            }

            .description {
                font-size: 13px;
            }

            .status {
                font-size: 9px;
                letter-spacing: 0.7px;
            }

            .progress-text {
                font-size: 11px;
            }

            footer {
                font-size: 11px;
            }
        }

        /* EXTRA SMALL HEIGHT */
        @media (max-height: 600px) {

            body {
                padding: 12px;
            }

            .brand {
                margin-bottom: 12px;
            }

            .icon-box {
                width: 58px;
                height: 58px;
                margin-bottom: 12px;
                border-radius: 16px;
            }

            .gear {
                width: 32px;
                height: 32px;
            }

            h1 {
                font-size: 26px;
                margin: 12px 0 10px;
            }

            .description {
                font-size: 12px;
                line-height: 1.6;
            }

            .progress {
                margin-top: 16px;
                margin-bottom: 8px;
            }

            .refresh-button {
                margin-top: 16px;
                padding: 10px 18px;
                font-size: 12px;
            }

            footer {
                margin-top: 18px;
                padding-top: 12px;
                font-size: 10px;
            }
        }

        /* ACCESSIBILITY */
        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>

</head>

<body>

    <main class="container">

        <!-- BRAND -->
        <div class="brand">
            DAHA DIGITAL KREASI
        </div>

        <!-- MAINTENANCE ICON -->
        <div class="icon-box">

            <svg class="gear"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.5"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <circle cx="12" cy="12" r="3.5"/>

                <path d="
                    M19.4 15
                    a1.65 1.65 0 0 0 .33 1.82
                    l.06.06
                    a2 2 0 0 1-2.83 2.83
                    l-.06-.06
                    a1.65 1.65 0 0 0-1.82-.33
                    a1.65 1.65 0 0 0-1 1.51
                    V21
                    a2 2 0 0 1-4 0
                    v-.08
                    A1.65 1.65 0 0 0 9 19.4
                    a1.65 1.65 0 0 0-1.82.33
                    l-.06.06
                    a2 2 0 0 1-2.83-2.83
                    l.06-.06
                    A1.65 1.65 0 0 0 4.68 15
                    a1.65 1.65 0 0 0-1.51-1
                    H3
                    a2 2 0 0 1 0-4
                    h.08
                    A1.65 1.65 0 0 0 4.6 9
                    a1.65 1.65 0 0 0-.33-1.82
                    l-.06-.06
                    a2 2 0 0 1 2.83-2.83
                    l.06.06
                    A1.65 1.65 0 0 0 9 4.68
                    a1.65 1.65 0 0 0 1-1.51
                    V3
                    a2 2 0 0 1 4 0
                    v.08
                    A1.65 1.65 0 0 0 15 4.6
                    a1.65 1.65 0 0 0 1.82-.33
                    l.06-.06
                    a2 2 0 0 1 2.83 2.83
                    l-.06.06
                    A1.65 1.65 0 0 0 19.4 9
                    a1.65 1.65 0 0 0 1.51 1
                    H21
                    a2 2 0 0 1 0 4
                    h-.08
                    A1.65 1.65 0 0 0 19.4 15Z
                "/>

            </svg>

        </div>

        <!-- STATUS -->
        <div class="status">

            <span class="status-dot"
                  aria-hidden="true"></span>

            MAINTENANCE IN PROGRESS

        </div>

        <!-- TITLE -->
        <h1>
            Sistem Sedang<br>
            Dalam Pemeliharaan
        </h1>

        <!-- DESCRIPTION -->
        <p class="description">

            Kami sedang melakukan pemeliharaan dan
            peningkatan sistem untuk memberikan
            pengalaman yang lebih baik, cepat, dan stabil.

            <br><br>

            Mohon maaf atas ketidaknyamanan ini.
            Silakan kembali beberapa saat lagi.

        </p>

        <!-- LOADING ANIMATION -->
        <div class="progress" aria-hidden="true">
            <div class="progress-bar"></div>
        </div>

        <div class="progress-text">
            Tim IT sedang melakukan pembaruan sistem
        </div>

        <!-- REFRESH BUTTON -->
        <button type="button"
                class="refresh-button"
                onclick="window.location.reload()">

            <svg width="17"
                 height="17"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <path d="M20 7v5h-5"/>
                <path d="M4 17v-5h5"/>
                <path d="M6 8a7 7 0 0 1 12-2l2 6"/>
                <path d="M18 16a7 7 0 0 1-12 2l-2-6"/>

            </svg>

            Muat Ulang Halaman

        </button>

        <!-- FOOTER -->
        <footer>

            &copy; {{ date('Y') }} PT. Daha Digital Kreasi

            <br>

            Sistem Pembukuan &amp; Manajemen Operasional

        </footer>

    </main>

</body>

</html>
