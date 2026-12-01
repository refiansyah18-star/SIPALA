<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem Sedang Dalam Pemeliharaan — SIPALA</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <link rel="icon" type="image/x-icon" href="/favicon.ico?v=2">
    <style>
        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url('/fonts/plus-jakarta-sans/plus-jakarta-sans-latin-400-normal.woff2') format('woff2');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url('/fonts/plus-jakarta-sans/plus-jakarta-sans-latin-500-normal.woff2') format('woff2');
            font-weight: 500;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url('/fonts/plus-jakarta-sans/plus-jakarta-sans-latin-600-normal.woff2') format('woff2');
            font-weight: 600;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url('/fonts/plus-jakarta-sans/plus-jakarta-sans-latin-700-normal.woff2') format('woff2');
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            /* Menyatu persis dengan warna latar public/images/maintenance.png */
            background-color: #F3F3E9;
            color: #1E2923;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 24px 20px 32px;
            text-align: center;
            -webkit-font-smoothing: antialiased;
            border-top: 3px solid #0A5E3D;
        }

        .maint-wrap {
            width: 100%;
            max-width: 540px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* Kontainer ilustrasi dengan rasio terkunci 1422/2110 agar tetap HD & lampu LED presisi */
        .illustration-stage {
            position: relative;
            aspect-ratio: 1422 / 2110;
            width: min(82vw, calc(55vh * 1422 / 2110));
            width: min(82vw, calc(55dvh * 1422 / 2110));
            max-height: 55vh;
            max-height: 55dvh;
            margin: 0 auto 14px;
            user-select: none;
            animation: imageEnter 0.55s ease-out both;
        }

        .scene-base {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: contain;
        }

        /* 4 titik lampu indikator server tepat pada koordinat rak server gambar HD */
        .server-led {
            position: absolute;
            width: 1.38%;
            aspect-ratio: 1 / 1;
            border-radius: 50%;
            transform: translate(-50%, -50%);
            pointer-events: none;
            animation: ledBlink 1.8s ease-in-out infinite;
        }

        .led-1 {
            left: 26.55%;
            top: 41.26%;
            background: #22C55E;
            box-shadow: 0 0 6px rgba(34, 197, 94, 0.7);
            animation-duration: 1.6s;
            animation-delay: 0.1s;
        }

        .led-2 {
            left: 28.74%;
            top: 50.08%;
            background: #FACC15;
            box-shadow: 0 0 6px rgba(250, 204, 21, 0.7);
            animation-duration: 2.1s;
            animation-delay: 0.5s;
        }

        .led-3 {
            left: 31.11%;
            top: 58.78%;
            background: #EF4444;
            box-shadow: 0 0 6px rgba(239, 68, 68, 0.7);
            animation-duration: 1.5s;
            animation-delay: 0.9s;
        }

        .led-4 {
            left: 26.55%;
            top: 67.54%;
            background: #22C55E;
            box-shadow: 0 0 6px rgba(34, 197, 94, 0.7);
            animation-duration: 2.3s;
            animation-delay: 0.3s;
        }

        @keyframes ledBlink {
            0%, 100% { opacity: 0.25; }
            50% { opacity: 1; }
        }

        @keyframes imageEnter {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Badge kecil SIPALA di atas judul */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 13px;
            background: #FAF9F3;
            border: 1px solid #DCDCD0;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 600;
            color: #0A5E3D;
            margin-bottom: 12px;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #0A5E3D;
        }

        h1 {
            font-size: clamp(1.4rem, 4.5vw, 1.85rem);
            font-weight: 700;
            color: #14221A;
            margin-bottom: 8px;
            letter-spacing: -0.02em;
            line-height: 1.28;
        }

        p {
            font-size: 15px;
            line-height: 1.6;
            color: #4A574F;
            max-width: 470px;
            margin: 0 auto 22px;
        }

        .btn-reload {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            padding: 11px 26px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            font-family: inherit;
            color: #FFFFFF;
            background: #0A5E3D;
            border: 1px solid #0A5E3D;
            cursor: pointer;
            transition: background 0.18s ease, transform 0.15s ease;
            text-decoration: none;
        }

        .btn-reload:hover {
            background: #07442C;
            border-color: #07442C;
            transform: translateY(-1px);
        }

        .btn-reload:active {
            transform: translateY(0);
        }

        @media (max-height: 640px) {
            .illustration-stage {
                width: min(76vw, calc(42vh * 1422 / 2110));
                width: min(76vw, calc(42dvh * 1422 / 2110));
                max-height: 42vh;
                max-height: 42dvh;
            }
        }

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
    <main class="maint-wrap" role="main">
        <div class="illustration-stage">
            <img src="/images/maintenance.png?v=3"
                 alt="Teknisi sedang melakukan pemeliharaan server SIPALA"
                 class="scene-base">
            <span class="server-led led-1" aria-hidden="true"></span>
            <span class="server-led led-2" aria-hidden="true"></span>
            <span class="server-led led-3" aria-hidden="true"></span>
            <span class="server-led led-4" aria-hidden="true"></span>
        </div>

        <div class="status-pill">
            <span class="status-dot" aria-hidden="true"></span>
            <span>SIPALA &middot; Pemeliharaan Sistem</span>
        </div>

        <h1>Sistem Sedang Dalam Pemeliharaan</h1>
        <p>
            Kami sedang melakukan pemeliharaan server agar layanan akademik tetap berjalan optimal. Data pengaduan yang sudah masuk tetap tersimpan dengan aman.
        </p>

        <button type="button" onclick="window.location.reload()" class="btn-reload">
            Muat Ulang Halaman
        </button>
    </main>
</body>
</html>
