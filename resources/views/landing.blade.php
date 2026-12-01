<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPALA — Sistem Pengaduan dan Layanan Akademik</title>
    <meta name="description" content="SIPALA adalah sistem layanan dan pengaduan akademik universitas untuk mahasiswa, dosen, tenaga kependidikan, dan alumni.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="preload" as="image" href="{{ asset('images/gedung-kampus.jpg') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @font-face { font-family: 'Plus Jakarta Sans'; src: url('{{ asset('fonts/plus-jakarta-sans/plus-jakarta-sans-latin-400-normal.woff2') }}') format('woff2'); font-weight: 400; font-display: swap; }
        @font-face { font-family: 'Plus Jakarta Sans'; src: url('{{ asset('fonts/plus-jakarta-sans/plus-jakarta-sans-latin-500-normal.woff2') }}') format('woff2'); font-weight: 500; font-display: swap; }
        @font-face { font-family: 'Plus Jakarta Sans'; src: url('{{ asset('fonts/plus-jakarta-sans/plus-jakarta-sans-latin-600-normal.woff2') }}') format('woff2'); font-weight: 600; font-display: swap; }
        @font-face { font-family: 'Plus Jakarta Sans'; src: url('{{ asset('fonts/plus-jakarta-sans/plus-jakarta-sans-latin-700-normal.woff2') }}') format('woff2'); font-weight: 700; font-display: swap; }

        /* Palet & tipografi konsisten dengan dashboard (layouts/app.blade.php) */
        :root {
            --primary: #0A5E3D;
            --primary-hover: #084A30;
            --primary-light: #0D7048;
            --primary-soft: #E2EFE7;
            --accent: #BB8F32;
            --accent-soft: #F4EAD3;
            --accent-ink: #7C5418;
            --cream: #F3E2B5;
            --canvas: #F6F3EA;
            --surface: #FFFFFF;
            --surface-alt: #FAF8F2;
            --sunken: #F1EEE4;
            --line: rgba(14, 66, 62, 0.12);
            --ink: #13261F;
            --muted: #52625A;
            --subtle: #7D8B84;
            --night: #0B0F19;
            --shadow-card: 0 1px 2px rgba(14, 66, 62, 0.04), 0 8px 24px -12px rgba(14, 66, 62, 0.12);
            --radius: 18px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; scroll-padding-top: 32px; }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 15px;
            line-height: 1.6;
            color: var(--ink);
            background-color: var(--canvas);
            background-image:
                radial-gradient(60rem 40rem at -10% -15%, rgba(10, 94, 61, 0.10), transparent 60%),
                radial-gradient(50rem 36rem at 110% 20%, rgba(187, 143, 50, 0.12), transparent 60%);
            background-attachment: fixed;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        a { color: inherit; text-decoration: none; }
        img { display: block; max-width: 100%; }

        .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }

        /* ---------- Buttons ---------- */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 22px; border-radius: 12px;
            font-family: inherit; font-size: 14.5px; font-weight: 600;
            border: 1px solid transparent; cursor: pointer;
            transition: background .15s ease, box-shadow .15s ease, transform .15s ease, filter .15s ease;
        }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-hover); }
        .btn-gold {
            background: linear-gradient(135deg, #ECD18E 0%, #D4AE5A 50%, #BB8F32 100%);
            color: #1A1305; font-weight: 700;
            box-shadow: 0 10px 24px -10px rgba(140, 96, 59, 0.65);
        }
        .btn-gold:hover { filter: brightness(1.05); transform: translateY(-1px); }
        .btn-glass {
            background: rgba(255, 255, 255, 0.10);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #fff; font-weight: 600;
            backdrop-filter: blur(14px) saturate(140%);
            -webkit-backdrop-filter: blur(14px) saturate(140%);
        }
        .btn-glass:hover { background: rgba(255, 255, 255, 0.18); }

        /* ---------- Header + Hero (Gedung Kampus) ---------- */
        .hero-banner {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            background-color: var(--night);
            color: #fff;
        }
        .hero-bg {
            position: absolute;
            inset: 0;
            z-index: -2;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: 60% 40%;
        }
        .hero-overlay {
            position: absolute;
            inset: 0;
            z-index: -1;
            background-image:
                linear-gradient(180deg, rgba(11, 15, 25, 0.58) 0%, rgba(11, 15, 25, 0.38) 35%, rgba(11, 15, 25, 0.88) 100%),
                linear-gradient(90deg, rgba(11, 15, 25, 0.78) 0%, rgba(11, 15, 25, 0.18) 70%);
        }

        .header-inner {
            display: flex; align-items: center; justify-content: space-between;
            height: 76px; gap: 24px;
        }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand-logo {
            width: 40px; height: 40px; border-radius: 12px; padding: 5px;
            background: rgba(255, 255, 255, 0.10);
            border: 1px solid rgba(255, 255, 255, 0.20);
            display: flex; align-items: center; justify-content: center;
        }
        .brand-logo svg { width: 100%; height: 100%; }
        .brand-name { font-size: 16px; font-weight: 700; color: #fff; letter-spacing: .02em; line-height: 1.15; display: block; }
        .brand-sub { font-size: 11.5px; font-weight: 500; color: rgba(255, 255, 255, 0.78); display: block; }

        .main-nav { display: flex; gap: 4px; margin-left: auto; }
        .main-nav a {
            padding: 8px 14px; border-radius: 10px;
            font-size: 14px; font-weight: 600; color: rgba(255, 255, 255, 0.85);
            transition: background .15s ease, color .15s ease;
        }
        .main-nav a:hover { background: rgba(255, 255, 255, 0.12); color: #fff; }

        .hero-content {
            padding: 68px 0 76px;
            max-width: 720px;
        }
        .hero-eyebrow {
            display: flex; align-items: center; gap: 12px;
            font-size: 13.5px; font-weight: 600; color: rgba(255, 255, 255, 0.88);
            margin-bottom: 16px;
        }
        .hero-eyebrow::before {
            content: '';
            width: 38px; height: 2px; border-radius: 999px;
            background: var(--accent);
        }
        .hero-content h1 {
            font-size: 46px; font-weight: 700; line-height: 1.12; letter-spacing: -0.025em;
            color: #fff; margin-bottom: 16px;
        }
        .hero-content h1 span {
            display: block; margin-top: 8px;
            font-size: 26px; font-weight: 600; letter-spacing: -0.01em;
            color: var(--cream); line-height: 1.25;
        }
        .hero-lead {
            font-size: 16px; color: rgba(255, 255, 255, 0.88);
            max-width: 600px; margin-bottom: 28px;
        }
        .hero-actions { display: flex; gap: 12px; flex-wrap: wrap; }

        /* ---------- Section base ---------- */
        .section { padding: 72px 0; }
        .section-white { background: var(--surface); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
        .section-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 24px; margin-bottom: 32px; }
        .section-head h2 { font-size: 28px; font-weight: 700; letter-spacing: -0.02em; line-height: 1.25; margin-bottom: 6px; }
        .section-head p { color: var(--muted); max-width: 560px; font-size: 14.5px; }
        .section-meta { font-size: 13px; color: var(--subtle); white-space: nowrap; }

        /* ---------- Stat cards (pola dashboard) ---------- */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
        .stat-card {
            position: relative; overflow: hidden;
            background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius);
            box-shadow: var(--shadow-card); padding: 20px;
        }
        .stat-card::before { content: ''; position: absolute; inset: 0 0 auto 0; height: 3px; background: var(--c, var(--primary)); }
        .stat-icon {
            width: 40px; height: 40px; border-radius: 12px; margin-bottom: 12px;
            display: flex; align-items: center; justify-content: center; font-size: 15px;
        }
        .stat-value { font-size: 28px; font-weight: 700; letter-spacing: -0.02em; line-height: 1.15; }
        .stat-label { font-size: 13.5px; color: var(--muted); margin-top: 2px; }

        .panel-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .panel {
            background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius);
            box-shadow: var(--shadow-card);
        }
        .panel-head { padding: 18px 22px; border-bottom: 1px solid var(--line); display: flex; align-items: center; justify-content: space-between; }
        .panel-head h3 { font-size: 15.5px; font-weight: 700; }
        .panel-head span { font-size: 12.5px; color: var(--subtle); font-weight: 500; }
        .panel-body { padding: 22px; }

        /* Donut & Interactive Vertical Bar Chart */
        .donut-wrap { display: flex; align-items: center; gap: 28px; }
        @media (max-width: 520px) { .donut-wrap { flex-direction: column; } }
        .donut { position: relative; width: 168px; height: 168px; flex-shrink: 0; }
        .donut svg { width: 100%; height: 100%; transform: rotate(-90deg); overflow: visible; }
        .donut-center {
            position: absolute; inset: 22px; border-radius: 50%;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            text-align: center; padding: 6px; user-select: none;
        }
        .donut-center strong { font-size: 24px; font-weight: 800; line-height: 1.1; transition: color .15s ease; }
        .donut-center span { font-size: 12px; font-weight: 600; color: var(--ink); margin-top: 2px; }
        .donut-center small { font-size: 10.5px; color: var(--muted); margin-top: 1px; }

        .sipala-legend { list-style: none; flex: 1; display: flex; flex-direction: column; gap: 6px; width: 100%; margin: 0; padding: 0; }
        .sipala-legend-item {
            display: flex; align-items: center; gap: 9px; font-size: 13.5px;
            padding: 6px 10px; border-radius: 8px; cursor: pointer;
            border: 1px solid transparent; transition: background .15s ease;
        }
        .sipala-legend-item:hover { background: var(--surface-alt); }
        .sipala-legend-item.is-active { background: var(--primary-soft); border-color: rgba(10, 94, 61, 0.22); font-weight: 600; }
        .sipala-legend-dot { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
        .sipala-legend-name { flex: 1; color: var(--ink); font-weight: 500; }
        .sipala-legend-count { font-weight: 700; color: var(--ink); font-variant-numeric: tabular-nums; }
        .sipala-legend-pct { width: 48px; text-align: right; color: var(--subtle); font-size: 12.5px; font-variant-numeric: tabular-nums; }

        .sipala-vbar-stage {
            display: flex; align-items: flex-end; justify-content: space-around;
            gap: 12px; width: 100%; height: 178px; padding-top: 8px;
        }
        .sipala-vbar-col {
            flex: 1; min-width: 0; height: 100%;
            display: flex; flex-direction: column; align-items: center; justify-content: flex-end;
            cursor: pointer; padding: 6px 4px; border-radius: 10px;
            transition: background .15s ease, opacity .2s ease;
        }
        .sipala-vbar-col:hover, .sipala-vbar-col.is-active { background: var(--surface-alt); }
        .sipala-vbar-col.is-dimmed { opacity: 0.42; }
        .sipala-vbar-val { font-size: 12.5px; font-weight: 700; color: var(--ink); margin-bottom: 5px; font-variant-numeric: tabular-nums; }
        .sipala-vbar-track {
            width: 100%; max-width: 38px; flex: 1; background: var(--sunken);
            border-radius: 8px 8px 4px 4px; display: flex; align-items: flex-end; overflow: hidden;
        }
        .sipala-vbar-fill { width: 100%; border-radius: 8px 8px 4px 4px; transition: height .35s ease; }
        .sipala-vbar-pct { font-size: 11px; font-weight: 600; color: var(--muted); margin-top: 5px; font-variant-numeric: tabular-nums; }
        .sipala-vbar-label {
            font-size: 11.5px; font-weight: 600; color: var(--ink); margin-top: 2px;
            max-width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-align: center;
        }

        .empty { text-align: center; color: var(--subtle); font-size: 14px; padding: 28px 12px; }
        .empty i { display: block; font-size: 22px; margin-bottom: 8px; color: #C3CCC7; }

        /* ---------- Kategori layanan ---------- */
        .category-table {
            display: grid; grid-template-columns: repeat(3, 1fr);
            border: 1px solid var(--line); border-radius: var(--radius); overflow: hidden;
            background: var(--surface);
            box-shadow: var(--shadow-card);
        }
        .category-item {
            padding: 24px; border-right: 1px solid var(--line); border-bottom: 1px solid var(--line);
            display: flex; gap: 16px; transition: background .15s ease;
        }
        .category-item:nth-child(3n) { border-right: 0; }
        .category-item:hover { background: var(--surface-alt); }
        .category-icon {
            width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
            background: var(--primary-soft); color: var(--primary);
            display: flex; align-items: center; justify-content: center; font-size: 16px;
        }
        .category-item h3 { font-size: 15.5px; font-weight: 700; margin-bottom: 4px; }
        .category-item p { font-size: 13.5px; color: var(--muted); margin-bottom: 8px; }
        .category-item small { font-size: 12.5px; font-weight: 600; color: var(--accent-ink); }

        /* ---------- Alur Pengerjaan ---------- */
        .steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0; position: relative; }
        .step { position: relative; padding-right: 24px; }
        .step-marker { display: flex; align-items: center; margin-bottom: 16px; }
        .step-num {
            width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
            background: var(--surface); border: 2px solid var(--c);
            color: var(--c); font-weight: 700; font-size: 14px;
            display: flex; align-items: center; justify-content: center;
        }
        .step-line { flex: 1; height: 2px; background: var(--line); margin-left: 12px; }
        .step:last-child .step-line { display: none; }
        .step-status {
            display: inline-block; font-size: 12px; font-weight: 600; padding: 3px 10px; border-radius: 999px;
            background: var(--bg); color: var(--c); margin-bottom: 8px;
        }
        .step h3 { font-size: 15.5px; font-weight: 700; margin-bottom: 6px; }
        .step p { font-size: 13.5px; color: var(--muted); }

        /* ---------- Ulasan ---------- */
        .reviews-layout { display: grid; grid-template-columns: 290px 1fr; gap: 24px; align-items: start; }
        .rating-summary {
            background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius);
            box-shadow: var(--shadow-card); padding: 26px;
        }
        .rating-big { font-size: 46px; font-weight: 700; letter-spacing: -0.03em; line-height: 1; }
        .rating-big small { font-size: 17px; color: var(--subtle); font-weight: 600; }
        .stars { color: #E0A82E; font-size: 14px; letter-spacing: 2px; margin: 10px 0 6px; }
        .stars .off { color: #DCD6C8; }
        .rating-summary p { font-size: 13.5px; color: var(--muted); }
        .rating-summary hr { border: 0; border-top: 1px solid var(--line); margin: 16px 0; }

        .review-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; }
        .review {
            background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius);
            box-shadow: var(--shadow-card); padding: 22px; display: flex; flex-direction: column; gap: 14px;
        }
        .review-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .review-top .stars { margin: 0; font-size: 13px; }
        .review-service { font-size: 12.5px; font-weight: 600; color: var(--primary); background: var(--primary-soft); padding: 3px 10px; border-radius: 999px; }
        .review blockquote { font-size: 14.5px; color: var(--ink); line-height: 1.6; flex: 1; }
        .review-author { display: flex; align-items: center; gap: 12px; padding-top: 14px; border-top: 1px solid var(--line); }
        .avatar {
            width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
            background: var(--primary); color: #fff; font-size: 12.5px; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
        }
        .review-author strong { display: block; font-size: 13.5px; font-weight: 600; line-height: 1.3; }
        .review-author span { font-size: 12px; color: var(--subtle); }

        /* ---------- CTA ---------- */
        .cta {
            border-radius: 22px; padding: 32px 36px;
            background: linear-gradient(135deg, #0D7048 0%, #0A5E3D 55%, #0E423E 100%);
            color: #fff; display: flex; align-items: center; justify-content: space-between; gap: 28px;
            box-shadow: 0 18px 40px -18px rgba(10, 94, 61, 0.45);
        }
        .cta h2 { font-size: 22px; font-weight: 700; letter-spacing: -0.015em; margin-bottom: 4px; }
        .cta p { color: rgba(255, 255, 255, 0.88); font-size: 14.5px; max-width: 540px; }

        /* ---------- Footer ---------- */
        .site-footer { background: var(--night); color: rgba(255, 255, 255, 0.82); padding: 40px 0 24px; font-size: 14px; }
        .footer-grid { display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 36px; margin-bottom: 28px; }
        .footer-grid p { color: rgba(255, 255, 255, 0.68); margin-top: 10px; max-width: 340px; font-size: 13.5px; }
        .footer-grid h4 { font-size: 13px; font-weight: 700; color: #fff; margin-bottom: 12px; }
        .footer-grid ul { list-style: none; display: flex; flex-direction: column; gap: 8px; font-size: 13.5px; }
        .footer-grid ul a { color: rgba(255, 255, 255, 0.72); }
        .footer-grid ul a:hover { color: #fff; }
        .footer-bottom { border-top: 1px solid rgba(255, 255, 255, 0.10); padding-top: 18px; font-size: 12.5px; color: rgba(255, 255, 255, 0.55); text-align: center; }

        /* ---------- Lacak Tiket (Ticket Tracker) ---------- */
        .tracker-section {
            padding: 44px 0 12px;
        }
        .tracker-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 22px;
            box-shadow: 0 12px 32px -12px rgba(10, 94, 61, 0.14), 0 2px 6px rgba(14, 66, 62, 0.04);
            padding: 28px 30px;
        }
        .tracker-header {
            display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .tracker-header h2 {
            font-size: 22px; font-weight: 700; letter-spacing: -0.015em; color: var(--ink);
            display: flex; align-items: center; gap: 10px; margin-bottom: 4px;
        }
        .tracker-header h2 i { color: var(--primary); }
        .tracker-header p { font-size: 14px; color: var(--muted); }
        .tracker-form {
            display: flex; gap: 12px; align-items: stretch; flex-wrap: wrap;
        }
        .tracker-input-wrap {
            flex: 1; min-width: 240px; position: relative;
        }
        .tracker-input-wrap i {
            position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
            color: var(--subtle); font-size: 15px; pointer-events: none;
        }
        .tracker-input {
            width: 100%; height: 48px; padding: 0 16px 0 44px;
            border-radius: 12px; border: 1.5px solid var(--line);
            background: var(--surface-alt); color: var(--ink);
            font-family: inherit; font-size: 14.5px; font-weight: 600;
            transition: border-color .15s ease, background .15s ease, box-shadow .15s ease;
        }
        .tracker-input:focus {
            outline: none; border-color: var(--primary); background: var(--surface);
            box-shadow: 0 0 0 4px rgba(10, 94, 61, 0.10);
        }
        .tracker-result {
            margin-top: 24px; padding-top: 24px; border-top: 1px solid var(--line);
        }
        .tracker-meta-top {
            display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .tracker-ticket-badge {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 5px 12px; border-radius: 8px;
            background: var(--primary-soft); color: var(--primary);
            font-size: 13px; font-weight: 700; letter-spacing: 0.03em;
        }
        .tracker-service-title {
            font-size: 19px; font-weight: 700; color: var(--ink); margin-top: 8px; line-height: 1.3;
        }
        .tracker-sub-meta {
            font-size: 13px; color: var(--muted); margin-top: 4px;
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
        }
        .tracker-info-grid {
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px;
            background: var(--surface-alt); border: 1px solid var(--line); border-radius: 14px;
            padding: 14px 18px; margin-bottom: 24px;
        }
        .tracker-info-item small {
            display: block; font-size: 11.5px; font-weight: 600; color: var(--subtle);
            text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 3px;
        }
        .tracker-info-item strong {
            display: block; font-size: 13.5px; font-weight: 700; color: var(--ink);
        }

        /* 4-Stage Stepper */
        .track-stepper {
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px;
            margin-bottom: 24px;
        }
        .track-step {
            position: relative; padding: 16px; border-radius: 14px;
            border: 1.5px solid var(--line); background: var(--surface);
            display: flex; flex-direction: column; gap: 8px;
        }
        .track-step.is-done {
            border-color: rgba(30, 158, 99, 0.35); background: #F4FBF7;
        }
        .track-step.is-active {
            border-color: var(--primary); background: var(--primary-soft);
            box-shadow: 0 6px 18px -8px rgba(10, 94, 61, 0.30);
        }
        .track-step.is-rejected {
            border-color: rgba(216, 70, 59, 0.45); background: #FDF3F2;
        }
        .track-step-head {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
        }
        .track-step-icon {
            width: 34px; height: 34px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; font-weight: 700;
            background: var(--sunken); color: var(--subtle);
        }
        .track-step.is-done .track-step-icon { background: #1E9E63; color: #fff; }
        .track-step.is-active .track-step-icon { background: var(--primary); color: #fff; }
        .track-step.is-rejected .track-step-icon { background: #D8463B; color: #fff; }
        .track-step-badge {
            font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px;
            background: var(--sunken); color: var(--subtle);
        }
        .track-step.is-done .track-step-badge { background: #DDEFE4; color: #0A5E3D; }
        .track-step.is-active .track-step-badge { background: var(--primary); color: #fff; }
        .track-step.is-rejected .track-step-badge { background: #FBE2DF; color: #972A22; }
        .track-step-title { font-size: 14.5px; font-weight: 700; color: var(--ink); }
        .track-step-desc { font-size: 12.5px; color: var(--muted); line-height: 1.4; }
        .track-step-time {
            font-size: 11.5px; font-weight: 600; color: var(--primary); margin-top: auto; padding-top: 6px;
            display: flex; align-items: center; gap: 5px;
        }
        .track-step.is-rejected .track-step-time { color: #972A22; }

        /* Timeline Riwayat Update */
        .track-timeline-box {
            background: var(--surface-alt); border: 1px solid var(--line); border-radius: 14px;
            padding: 18px 20px;
        }
        .track-timeline-box h4 {
            font-size: 14px; font-weight: 700; color: var(--ink); margin-bottom: 14px;
            display: flex; align-items: center; gap: 8px;
        }
        .track-timeline-list {
            list-style: none; display: flex; flex-direction: column; gap: 12px;
        }
        .track-timeline-item {
            display: flex; align-items: flex-start; gap: 12px;
            padding-bottom: 12px; border-bottom: 1px dashed var(--line);
        }
        .track-timeline-item:last-child { padding-bottom: 0; border-bottom: 0; }
        .track-timeline-dot {
            width: 10px; height: 10px; border-radius: 50%; background: var(--primary);
            margin-top: 6px; flex-shrink: 0;
        }
        .track-timeline-content { flex: 1; }
        .track-timeline-top {
            display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;
        }
        .track-timeline-top strong { font-size: 13.5px; font-weight: 700; color: var(--ink); }
        .track-timeline-top span { font-size: 12px; font-weight: 600; color: var(--subtle); }
        .track-timeline-note { font-size: 13px; color: var(--muted); margin-top: 2px; }

        /* ---------- Responsive ---------- */
        @media (max-width: 1024px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .tracker-info-grid { grid-template-columns: repeat(2, 1fr); }
            .track-stepper { grid-template-columns: repeat(2, 1fr); }
            .panel-grid { grid-template-columns: 1fr; }
            .category-table { grid-template-columns: repeat(2, 1fr); }
            .category-item:nth-child(3n) { border-right: 1px solid var(--line); }
            .category-item:nth-child(2n) { border-right: 0; }
            .reviews-layout { grid-template-columns: 1fr; }
            .steps { grid-template-columns: repeat(2, 1fr); row-gap: 28px; }
            .step:nth-child(2) .step-line { display: none; }
        }
        @media (max-width: 768px) {
            .main-nav { display: none; }
            .hero-content { padding: 44px 0 56px; }
            .hero-content h1 { font-size: 34px; }
            .hero-content h1 span { font-size: 20px; }
            .tracker-card { padding: 20px 18px; }
            .tracker-info-grid { grid-template-columns: 1fr; }
            .track-stepper { grid-template-columns: 1fr; }
            .section { padding: 52px 0; }
            .section-head { flex-direction: column; align-items: flex-start; }
            .section-head h2 { font-size: 24px; }
            .donut-wrap { flex-direction: column; align-items: stretch; }
            .donut { margin: 0 auto; }
            .category-table { grid-template-columns: 1fr; }
            .category-item { border-right: 0 !important; }
            .steps { grid-template-columns: 1fr; }
            .step-line { display: none; }
            .cta { flex-direction: column; align-items: flex-start; padding: 26px 22px; }
            .footer-grid { grid-template-columns: 1fr; gap: 24px; }
        }
    </style>
</head>
<body>

@php
    $categoryIcons = [
        'monitor'   => 'desktop',
        'book-open' => 'book-open',
        'folder'    => 'folder-open',
        'award'     => 'award',
        'users'     => 'user-graduate',
        'briefcase' => 'briefcase',
    ];
    $fmt = fn ($n) => number_format($n, 0, ',', '.');
@endphp

{{-- ================= HEADER + HERO (GEDUNG KAMPUS) ================= --}}
<section class="hero-banner">
    <img src="{{ asset('images/gedung-kampus.jpg') }}" alt="Gedung UIN Siber Syekh Nurjati Cirebon" class="hero-bg">
    <div class="hero-overlay" aria-hidden="true"></div>

    <header class="container header-inner">
        <a href="{{ route('landing') }}" class="brand">
            <span class="brand-logo"><x-logo /></span>
            <span>
                <span class="brand-name">SIPALA UINSSC</span>
                <span class="brand-sub">Layanan &amp; Pengaduan Akademik</span>
            </span>
        </a>

        <nav class="main-nav">
            <a href="#lacak-tiket">Lacak Tiket</a>
            <a href="#kinerja">Kinerja Layanan</a>
            <a href="#alur">Alur Pengerjaan</a>
            <a href="#layanan">Kategori Layanan</a>
            <a href="#ulasan">Ulasan</a>
        </nav>

        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-gold"><i class="fas fa-gauge"></i> Buka Dashboard</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-gold"><i class="fas fa-arrow-right-to-bracket"></i> Masuk</a>
        @endauth
    </header>

    <div class="container">
        <div class="hero-content">
            <p class="hero-eyebrow">UIN Siber Syekh Nurjati Cirebon</p>
            <h1>
                SIPALA UINSSC
                <span>Satu pintu untuk setiap layanan &amp; pengaduan akademik.</span>
            </h1>
            <p class="hero-lead">
                Ajukan layanan administrasi akademik, dokumen kelulusan, maupun kendala sistem informasi kampus dengan target waktu penyelesaian yang terukur.
            </p>
            <div class="hero-actions">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-gold"><i class="fas fa-gauge"></i> Buka Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-gold"><i class="fas fa-arrow-right-to-bracket"></i> Masuk &amp; Ajukan</a>
                @endauth
                <a href="#lacak-tiket" class="btn btn-glass"><i class="fas fa-magnifying-glass-location"></i> Lacak Status Tiket</a>
                <a href="#kinerja" class="btn btn-glass"><i class="fas fa-chart-pie"></i> Lihat Statistik</a>
            </div>
        </div>
    </div>
</section>

{{-- ================= LACAK STATUS TIKET ================= --}}
<section class="tracker-section" id="lacak-tiket">
    <div class="container">
        <div class="tracker-card">
            <div class="tracker-header">
                <div>
                    <h2><i class="fas fa-magnifying-glass-location"></i> Lacak Status Tiket Pengaduan</h2>
                    <p>Masukkan nomor tiket Anda (contoh: <code>SIPALA-2026-000001</code>) untuk memantau tahapan verifikasi, pengerjaan staf, dan target penyelesaian (SLA).</p>
                </div>
            </div>

            <form method="GET" action="{{ route('landing') }}#lacak-tiket" class="tracker-form">
                <div class="tracker-input-wrap">
                    <i class="fas fa-ticket"></i>
                    <input
                        type="text"
                        name="track"
                        value="{{ $trackQuery ?? '' }}"
                        class="tracker-input"
                        placeholder="Masukkan Nomor Tiket (misal: SIPALA-2026-000001)"
                        aria-label="Nomor Tiket"
                        required
                    >
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Lacak Tiket
                </button>
                @if(!empty($trackQuery))
                    <a href="{{ route('landing') }}#lacak-tiket" class="btn" style="background: var(--sunken); color: var(--ink);">
                        Reset
                    </a>
                @endif
            </form>

            @if(!empty($trackQuery))
                <div class="tracker-result">
                    @if(!empty($trackedData))
                        <div class="tracker-meta-top">
                            <div>
                                <span class="tracker-ticket-badge">
                                    <i class="fas fa-hashtag"></i> {{ $trackedData['ticket_number'] }}
                                </span>
                                <div class="tracker-service-title">{{ $trackedData['service_name'] }}</div>
                                <div class="tracker-sub-meta">
                                    <span><i class="fas fa-folder-open" style="color: var(--primary);"></i> {{ $trackedData['category_name'] }}</span>
                                    <span>&bull;</span>
                                    <span><i class="fas fa-user-shield" style="color: var(--primary);"></i> Pemohon: <strong>{{ $trackedData['masked_requester'] }}</strong> ({{ $trackedData['requester_role'] }})</span>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                @if(!empty($trackedData['can_open_detail']))
                                    <a href="{{ route('user.tickets.show', $trackedData['ticket']) }}" class="btn btn-primary" style="padding: 9px 16px; font-size: 13.5px;">
                                        <i class="fas fa-comments"></i> Buka Detail &amp; Chat
                                    </a>
                                @else
                                    <a href="{{ route('login') }}" class="btn btn-primary" style="padding: 9px 16px; font-size: 13.5px;">
                                        <i class="fas fa-lock"></i> Masuk untuk Detail &amp; Chat
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="tracker-info-grid">
                            <div class="tracker-info-item">
                                <small>Status Saat Ini</small>
                                <strong>{{ $trackedData['status_label'] }}</strong>
                            </div>
                            <div class="tracker-info-item">
                                <small>Waktu Pengajuan</small>
                                <strong>{{ $trackedData['created_at_fmt'] }}</strong>
                            </div>
                            <div class="tracker-info-item">
                                <small>Target Penyelesaian (SLA)</small>
                                <strong>{{ $trackedData['sla_target_text'] }} ({{ $trackedData['deadline_fmt'] }})</strong>
                            </div>
                            <div class="tracker-info-item">
                                <small>Keterangan SLA &amp; Update</small>
                                <strong>{{ $trackedData['sla_badge_label'] }}</strong>
                            </div>
                        </div>

                        {{-- 4-Stage Visual Stepper --}}
                        <div class="track-stepper" aria-label="Tahapan progres tiket">
                            @foreach($trackedData['steps'] as $idx => $step)
                                @php
                                    $stepClass = match($step['state']) {
                                        'done'     => 'is-done',
                                        'active'   => 'is-active',
                                        'rejected' => 'is-rejected',
                                        default    => 'is-pending',
                                    };
                                    $stepBadgeText = match($step['state']) {
                                        'done'     => 'Selesai',
                                        'active'   => 'Tahap Saat Ini',
                                        'rejected' => 'Ditolak',
                                        'skipped'  => 'Dilewati',
                                        default    => 'Menunggu',
                                    };
                                @endphp
                                <div class="track-step {{ $stepClass }}">
                                    <div class="track-step-head">
                                        <span class="track-step-icon">
                                            <i class="fas {{ $step['icon'] }}"></i>
                                        </span>
                                        <span class="track-step-badge">{{ $stepBadgeText }}</span>
                                    </div>
                                    <div class="track-step-title">{{ $idx + 1 }}. {{ $step['label'] }}</div>
                                    <div class="track-step-desc">{{ $step['desc'] }}</div>
                                    <div class="track-step-time">
                                        @if($step['time'])
                                            <i class="fas fa-clock"></i> {{ $step['time'] }}
                                        @else
                                            <span style="color: var(--subtle); font-weight: 500;">Belum mencapai tahap ini</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Riwayat Waktu Update --}}
                        <div class="track-timeline-box">
                            <h4><i class="fas fa-clock-rotate-left" style="color: var(--primary);"></i> Riwayat Waktu Pembaruan Tiket</h4>
                            <ul class="track-timeline-list">
                                @foreach($trackedData['timeline'] as $item)
                                    <li class="track-timeline-item">
                                        <span class="track-timeline-dot"></span>
                                        <div class="track-timeline-content">
                                            <div class="track-timeline-top">
                                                <strong>Status: {{ $item['status_label'] }} <span style="font-weight: 500; color: var(--muted);">({{ $item['actor'] }})</span></strong>
                                                <span>{{ $item['time'] }}</span>
                                            </div>
                                            <div class="track-timeline-note">{{ $item['note'] }}</div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <div class="empty" style="background: #FDF3F2; border: 1px solid rgba(216, 70, 59, 0.30); border-radius: 14px; color: #972A22; padding: 22px;">
                            <i class="fas fa-circle-exclamation" style="color: #D8463B;"></i>
                            <strong>Nomor tiket "{{ $trackQuery }}" tidak ditemukan.</strong>
                            <p style="margin-top: 4px; font-size: 13.5px;">Pastikan nomor tiket yang Anda masukkan sudah sesuai (contoh: <code>SIPALA-2026-000001</code>).</p>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>

{{-- ================= KINERJA & STATISTIK ================= --}}
<section class="section" id="kinerja">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Kinerja layanan</h2>
                <p>Ringkasan penyelesaian tiket dan distribusi layanan yang tercatat di SIPALA.</p>
            </div>
            <span class="section-meta">Diperbarui {{ $updatedAt->translatedFormat('d M Y, H:i') }} WIB</span>
        </div>

        <div class="stats-grid">
            <div class="stat-card" style="--c: var(--primary);">
                <div class="stat-icon" style="background: var(--primary-soft); color: var(--primary);"><i class="fas fa-ticket"></i></div>
                <div class="stat-value">{{ $fmt($totalTickets) }}</div>
                <div class="stat-label">Total tiket masuk</div>
            </div>
            <div class="stat-card" style="--c: #1E9E63;">
                <div class="stat-icon" style="background: #DDEFE4; color: #1E9E63;"><i class="fas fa-circle-check"></i></div>
                <div class="stat-value">{{ $fmt($completed) }}</div>
                <div class="stat-label">Tiket selesai ditangani</div>
            </div>
            <div class="stat-card" style="--c: #3B7DD8;">
                <div class="stat-icon" style="background: #E1ECF8; color: #3B7DD8;"><i class="fas fa-arrows-rotate"></i></div>
                <div class="stat-value">{{ $fmt($inProgress) }}</div>
                <div class="stat-label">Sedang diverifikasi / diproses</div>
            </div>
            <div class="stat-card" style="--c: var(--accent);">
                <div class="stat-icon" style="background: var(--accent-soft); color: var(--accent);"><i class="fas fa-stopwatch"></i></div>
                <div class="stat-value">{{ $slaRate !== null ? $slaRate . '%' : '—' }}</div>
                <div class="stat-label">Selesai sesuai target SLA</div>
            </div>
        </div>

        <div class="panel-grid">
            <div class="panel" id="landingDonutChart">
                <div class="panel-head">
                    <h3>Tiket per kategori</h3>
                    <span data-donut-meta>{{ $fmt($totalTickets) }} tiket</span>
                </div>
                <div class="panel-body">
                    @if($totalTickets > 0)
                        <div class="donut-wrap">
                            <div class="donut">
                                <svg viewBox="0 0 120 120" data-donut-svg aria-label="Diagram Donat Tiket per Kategori"></svg>
                                <div class="donut-center" data-donut-center>
                                    <strong data-donut-value>{{ $fmt($totalTickets) }}</strong>
                                    <span data-donut-label>Total Tiket</span>
                                    <small data-donut-sub>Arahkan kursor</small>
                                </div>
                            </div>
                            <ul class="sipala-legend" data-donut-legend></ul>
                        </div>
                    @else
                        <div class="empty"><i class="fas fa-chart-pie"></i>Belum ada tiket yang tercatat.</div>
                    @endif
                </div>
            </div>

            <div class="panel" id="landingBarChart">
                <div class="panel-head">
                    <h3>Status seluruh tiket</h3>
                    <span data-bar-info>{{ $fmt($totalTickets) }} tiket</span>
                </div>
                <div class="panel-body">
                    @if($totalTickets > 0)
                        <div class="sipala-vbar-stage" data-bar-stage></div>
                    @else
                        <div class="empty"><i class="fas fa-chart-bar"></i>Belum ada data pengajuan layanan.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ================= ALUR PENGERJAAN ================= --}}
<section class="section section-white" id="alur">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Alur pengerjaan</h2>
                <p>Empat langkah mudah dari pengajuan tiket hingga layanan selesai.</p>
            </div>
        </div>

        <div class="steps">
            <div class="step" style="--c: #0A5E3D; --bg: #E2EFE7;">
                <div class="step-marker"><span class="step-num">1</span><span class="step-line"></span></div>
                <span class="step-status">Langkah 1</span>
                <h3>Login akun kampus</h3>
                <p>Masuk ke SIPALA menggunakan akun kampus yang terdaftar (NIM untuk Mahasiswa, NIP untuk Dosen/Pegawai, atau akun Alumni).</p>
            </div>
            <div class="step" style="--c: #D29A1E; --bg: #FBF0D6;">
                <div class="step-marker"><span class="step-num">2</span><span class="step-line"></span></div>
                <span class="step-status">Langkah 2</span>
                <h3>Pilih layanan &amp; ajukan tiket</h3>
                <p>Pilih jenis layanan yang dibutuhkan, isi perihal dan rincian pengajuan, lalu unggah berkas persyaratan.</p>
            </div>
            <div class="step" style="--c: #3B7DD8; --bg: #E1ECF8;">
                <div class="step-marker"><span class="step-num">3</span><span class="step-line"></span></div>
                <span class="step-status">Langkah 3</span>
                <h3>Diproses petugas</h3>
                <p>Admin memverifikasi kelengkapan berkas dan menugaskan staf terkait untuk mengerjakan tiket sesuai target waktu (SLA).</p>
            </div>
            <div class="step" style="--c: #1E9E63; --bg: #DDEFE4;">
                <div class="step-marker"><span class="step-num">4</span><span class="step-line"></span></div>
                <span class="step-status">Langkah 4</span>
                <h3>Selesai &amp; beri rating</h3>
                <p>Terima hasil penyelesaian tiket beserta notifikasi email, lalu berikan penilaian 1 sampai 5 bintang.</p>
            </div>
        </div>
    </div>
</section>

{{-- ================= KATEGORI LAYANAN ================= --}}
<section class="section" id="layanan">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Kategori layanan</h2>
                <p>Setiap kategori memiliki standar persyaratan dan estimasi waktu penanganan masing-masing.</p>
            </div>
        </div>

        @if($categories->isNotEmpty())
            <div class="category-table">
                @foreach($categories as $category)
                    <div class="category-item">
                        <div class="category-icon">
                            <i class="fas fa-{{ $categoryIcons[$category->icon] ?? 'folder-open' }}"></i>
                        </div>
                        <div>
                            <h3>{{ $category->name }}</h3>
                            <p>{{ $category->description ?: 'Layanan administrasi akademik universitas.' }}</p>
                            <small>{{ $category->services_count }} jenis layanan</small>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="panel"><div class="empty"><i class="fas fa-folder-open"></i>Kategori layanan belum tersedia.</div></div>
        @endif
    </div>
</section>

{{-- ================= ULASAN ================= --}}
<section class="section section-white" id="ulasan">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Ulasan pemohon</h2>
                <p>Penilaian positif dari sivitas akademika setelah tiket dinyatakan selesai.</p>
            </div>
        </div>

        <div class="reviews-layout">
            <aside class="rating-summary">
                @if($ratingAvg)
                    <div class="rating-big">{{ number_format($ratingAvg, 1, ',', '.') }} <small>/ 5</small></div>
                    <div class="stars">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="fas fa-star {{ $i <= round($ratingAvg) ? '' : 'off' }}"></i>
                        @endfor
                    </div>
                    <p>Berdasarkan {{ $fmt($ratingCount) }} penilaian dari pemohon layanan.</p>
                @else
                    <div class="rating-big">— <small>/ 5</small></div>
                    <p style="margin-top: 10px;">Belum ada penilaian yang masuk.</p>
                @endif
                <hr>
                <p>Nama pemohon disamarkan untuk menjaga privasi.</p>
            </aside>

            @if($reviews->isNotEmpty())
                <div class="review-grid">
                    @foreach($reviews as $review)
                        <article class="review">
                            <div class="review-top">
                                <span class="review-service">{{ $review['service'] }}</span>
                                <span class="stars">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="fas fa-star {{ $i <= $review['rating'] ? '' : 'off' }}"></i>
                                    @endfor
                                </span>
                            </div>
                            <blockquote>&ldquo;{{ $review['comment'] }}&rdquo;</blockquote>
                            <div class="review-author">
                                <span class="avatar">{{ $review['initial'] }}</span>
                                <div>
                                    <strong>{{ $review['name'] }}</strong>
                                    <span>{{ $review['role'] }} · {{ $review['date'] }}</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="panel"><div class="empty"><i class="fas fa-comment-dots"></i>Ulasan akan tampil di sini setelah pemohon memberikan penilaian.</div></div>
            @endif
        </div>
    </div>
</section>

{{-- ================= CTA ================= --}}
<section class="section">
    <div class="container">
        <div class="cta">
            <div>
                <h2>Butuh layanan atau ingin menyampaikan pengaduan akademik?</h2>
                <p>Masuk menggunakan akun kampus yang terdaftar dan pantau tahapan pengerjaan tiket Anda sampai selesai.</p>
            </div>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-gold"><i class="fas fa-gauge"></i> Buka Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-gold"><i class="fas fa-plus"></i> Buat Pengaduan</a>
            @endauth
        </div>
    </div>
</section>

{{-- ================= FOOTER ================= --}}
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a href="{{ route('landing') }}" class="brand">
                    <span class="brand-logo"><x-logo /></span>
                    <span>
                        <span class="brand-name">SIPALA UINSSC</span>
                        <span class="brand-sub">Layanan &amp; Pengaduan Akademik</span>
                    </span>
                </a>
                <p>Sistem Pengaduan dan Layanan Akademik terpadu UIN Siber Syekh Nurjati Cirebon.</p>
            </div>
            <div>
                <h4>Bagian Halaman</h4>
                <ul>
                    <li><a href="#kinerja">Kinerja layanan</a></li>
                    <li><a href="#alur">Alur pengerjaan</a></li>
                    <li><a href="#layanan">Kategori layanan</a></li>
                    <li><a href="#ulasan">Ulasan pemohon</a></li>
                </ul>
            </div>
            <div>
                <h4>Akses</h4>
                <ul>
                    <li><a href="{{ route('login') }}">Masuk ke SIPALA</a></li>
                    <li><a href="{{ route('login') }}">Pantau status tiket</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; {{ date('Y') }} UIN Siber Syekh Nurjati Cirebon · Sistem Pengaduan dan Layanan Akademik (SIPALA)
        </div>
    </div>
</footer>

<script src="{{ asset('js/sipala-charts.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.SipalaCharts) {
            SipalaCharts.initDonut({
                containerId: 'landingDonutChart',
                totalLabel: 'Total Tiket',
                items: @json($categoryChart ?? [])
            });
            SipalaCharts.initBar({
                containerId: 'landingBarChart',
                defaultBadge: '{{ $fmt($totalTickets) }} tiket',
                items: @json($distribution ?? [])
            });
        }
    });
</script>
</body>
</html>
