<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIPALA') — Sistem Pengaduan dan Layanan Akademik</title>
    <meta name="description" content="SIPALA - Sistem Pengaduan dan Layanan Akademik Terintegrasi">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* =============================================
           SELF-HOSTED PLUS JAKARTA SANS
           ============================================= */
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 400;
            font-display: swap;
            src: url('{{ asset('fonts/plus-jakarta-sans/plus-jakarta-sans-latin-400-normal.woff2') }}') format('woff2');
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 500;
            font-display: swap;
            src: url('{{ asset('fonts/plus-jakarta-sans/plus-jakarta-sans-latin-500-normal.woff2') }}') format('woff2');
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 600;
            font-display: swap;
            src: url('{{ asset('fonts/plus-jakarta-sans/plus-jakarta-sans-latin-600-normal.woff2') }}') format('woff2');
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 700;
            font-display: swap;
            src: url('{{ asset('fonts/plus-jakarta-sans/plus-jakarta-sans-latin-700-normal.woff2') }}') format('woff2');
        }

        /* =============================================
           SIPALA DESIGN SYSTEM — Academic Modern Theme
           Inspired by UINSSC Helpdesk Fakultas Terpadu
           ============================================= */

        :root {
            /* Brand — Deep Islamic Green */
            --primary: #0A5E3D;
            --primary-hover: #084A30;
            --primary-dark: #07452C;
            --primary-light: #0D7048;
            --primary-soft: #E2EFE7;
            --primary-50: #F2F8F5;
            --primary-100: #E2EFE7;
            --primary-200: #C6E0D0;
            --on-primary: #FFFFFF;
            --shadow-xl: 0 20px 25px -5px rgba(14, 66, 62, 0.14);

            /* Accent — Golden Amber */
            --accent: #BB8F32;
            --accent-hover: #A57D28;
            --accent-light: #D4AE5A;
            --accent-dark: #8C603B;
            --accent-soft: #F4EAD3;
            --accent-ink: #7C5418;
            --cream: #F3E2B5;
            --on-cta: #1A1305;

            /* Canvas & Surfaces (Warm Ivory) */
            --canvas: #F6F3EA;
            --surface: #FFFFFF;
            --surface-alt: #FAF8F2;
            --sunken: #F1EEE4;
            --line: rgba(14, 66, 62, 0.12);
            --line-subtle: rgba(14, 66, 62, 0.06);
            --line-strong: #7D8A83;
            --bg: #F6F3EA;

            /* Text */
            --ink: #13261F;
            --muted: #52625A;

            /* Neutrals */
            --gray-50: #FAF8F2;
            --gray-100: #F1EEE4;
            --gray-200: #E5E1D5;
            --gray-300: #D1CCC0;
            --gray-400: #9C9688;
            --gray-500: #6B685E;
            --gray-600: #52625A;
            --gray-700: #373A34;
            --gray-800: #1F2420;
            --gray-900: #13261F;

            /* Status Colors (Soft Tinted Badges with Dot Indicators) */
            --status-diajukan: #D29A1E;
            --status-diajukan-bg: #FBF0D6;
            --status-diajukan-fg: #7A4E0E;
            --status-diajukan-dot: #D29A1E;

            --status-diverifikasi: #7C3AED;
            --status-diverifikasi-bg: #EDE9FE;
            --status-diverifikasi-fg: #5B21B6;
            --status-diverifikasi-dot: #7C3AED;

            --status-diproses: #3B7DD8;
            --status-diproses-bg: #E1ECF8;
            --status-diproses-fg: #1B4C82;
            --status-diproses-dot: #3B7DD8;

            --status-selesai: #1E9E63;
            --status-selesai-bg: #DDEFE4;
            --status-selesai-fg: #0A5E3D;
            --status-selesai-dot: #1E9E63;

            --status-ditolak: #D8463B;
            --status-ditolak-bg: #FBE2DF;
            --status-ditolak-fg: #972A22;
            --status-ditolak-dot: #D8463B;

            /* SLA Colors */
            --sla-normal: #1E9E63;
            --sla-near: #D29A1E;
            --sla-overdue: #D8463B;

            /* Shadows */
            --shadow-sm: 0 1px 2px rgba(14, 66, 62, 0.04);
            --shadow-md: 0 4px 12px -2px rgba(14, 66, 62, 0.08), 0 2px 4px -2px rgba(14, 66, 62, 0.04);
            --shadow-lg: 0 10px 24px -4px rgba(14, 66, 62, 0.10);
            --shadow-card: 0 1px 2px rgba(14, 66, 62, 0.05), 0 10px 30px -12px rgba(14, 66, 62, 0.14);
            --shadow-pop: 0 20px 50px -20px rgba(14, 66, 62, 0.28);
            --shadow-primary: 0 10px 24px -10px rgba(10, 94, 61, 0.45);
            --shadow-cta: 0 12px 28px -12px rgba(140, 96, 59, 0.55);

            /* Borders */
            --radius-sm: 6px;
            --radius-md: 12px;
            --radius-lg: 18px;
            --radius-xl: 20px;
            --radius-panel: 24px;
            --radius-full: 9999px;

            /* Transitions */
            --transition: all 0.15s ease;
            --transition-slow: all 0.25s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--canvas);
            background-image:
                radial-gradient(60rem 40rem at -10% -15%, rgba(10, 94, 61, 0.12), transparent 60%),
                radial-gradient(50rem 36rem at 110% 20%, rgba(187, 143, 50, 0.14), transparent 60%);
            background-attachment: fixed;
            color: var(--ink);
            font-size: 15px;
            font-weight: 400;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            min-height: 100vh;
        }

        a { text-decoration: none; color: inherit; }

        /* =============================================
           LAYOUT
           ============================================= */

        .app-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar — Clean Light Panel with Academic Identity */
        .sidebar {
            width: 260px;
            background: var(--surface);
            border-right: 1px solid var(--line);
            color: var(--ink);
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
            transition: var(--transition-slow);
            overflow-y: auto;
            box-shadow: 2px 0 16px rgba(14, 66, 62, 0.04);
        }

        .sidebar-brand {
            padding: 18px 20px 16px;
            border-bottom: 1px solid var(--line);
        }

        .sidebar-brand-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
        }

        .sidebar-brand-logo {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(145deg, #071A0E 0%, #11361E 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(10, 94, 61, 0.22);
            padding: 5px;
            border: 1px solid rgba(212, 168, 67, 0.25);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .sidebar-brand-wrap:hover .sidebar-brand-logo {
            transform: scale(1.05);
            box-shadow: 0 6px 16px rgba(10, 94, 61, 0.32);
        }

        .sidebar-brand-logo svg {
            width: 100%;
            height: 100%;
        }

        .sidebar-brand-text h1 {
            font-size: 20px;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: 0.04em;
            margin: 0;
            line-height: 1.1;
        }

        .sidebar-brand-text p {
            font-size: 10px;
            font-weight: 700;
            color: var(--muted);
            margin: 3px 0 0;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .sidebar-nav {
            flex: 1;
            padding: 18px 14px;
        }

        .nav-section {
            margin-bottom: 22px;
        }

        .nav-section-title {
            font-size: 11px;
            font-weight: 700;
            color: var(--gray-400);
            padding: 0 12px;
            margin-bottom: 6px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 44px;
            padding: 10px 14px;
            border-radius: var(--radius-md);
            color: var(--muted);
            font-size: 14px;
            font-weight: 600;
            transition: var(--transition);
            margin-bottom: 3px;
            position: relative;
        }

        .nav-link:hover {
            background: var(--sunken);
            color: var(--ink);
        }

        .nav-link.active {
            background: var(--primary-soft);
            color: var(--primary);
            font-weight: 700;
        }

        /* Gold indicator on the left for active menu */
        .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 8px;
            bottom: 8px;
            width: 4px;
            border-radius: 0 4px 4px 0;
            background: var(--accent);
        }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 16px;
            color: inherit;
        }

        .nav-link.active i {
            color: var(--primary);
        }

        .nav-link .badge {
            margin-left: auto;
            background: var(--sunken);
            color: var(--ink);
            font-size: 12px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: var(--radius-full);
            min-width: 22px;
            text-align: center;
        }

        /* Sidebar User Info */
        .sidebar-user {
            padding: 14px 16px;
            border-top: 1px solid var(--line);
            background: var(--surface-alt);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-user-avatar {
            width: 38px;
            height: 38px;
            border-radius: var(--radius-full);
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13px;
            color: #FFFFFF;
            flex-shrink: 0;
            border: 2px solid var(--accent);
            box-shadow: 0 2px 6px rgba(10, 94, 61, 0.2);
        }

        .sidebar-user-info {
            flex: 1;
            min-width: 0;
        }

        .sidebar-user-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--ink);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-user-role {
            font-size: 12px;
            font-weight: 500;
            color: var(--muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-user button {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--muted);
            padding: 6px;
            border-radius: var(--radius-sm);
            transition: var(--transition);
        }

        .sidebar-user button:hover {
            color: var(--status-ditolak);
            background: var(--status-ditolak-bg);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        /* Topbar — Solid Opaque Header that never collides with scrolling content */
        .topbar {
            height: 64px;
            background: var(--surface);
            border-bottom: 1px solid var(--line);
            padding: 0 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 1px 3px rgba(14, 66, 62, 0.05);
        }

        .topbar-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--ink);
            letter-spacing: -0.015em;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
        }

        /* =============================================
           TOPBAR NOTIFICATION BELL & DROPDOWN
           ============================================= */
        .notif-dropdown-wrapper {
            position: relative;
            display: inline-block;
        }

        .notif-btn {
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--surface);
            border: 1px solid var(--line);
            color: var(--ink);
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .notif-btn:hover,
        .notif-btn.has-unread {
            background: var(--surface-alt);
            color: var(--primary);
            border-color: rgba(10, 94, 61, 0.28);
        }

        .notif-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #DC2626;
            color: #FFFFFF;
            font-size: 10.5px;
            font-weight: 700;
            min-width: 18px;
            height: 18px;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 5px;
            border: 2px solid var(--surface);
            box-shadow: 0 2px 4px rgba(220, 38, 38, 0.3);
            font-variant-numeric: tabular-nums;
        }

        .notif-dropdown-menu {
            display: none;
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 370px;
            max-width: 92vw;
            background: var(--surface);
            border-radius: 14px;
            border: 1px solid var(--line);
            box-shadow: 0 14px 32px rgba(14, 66, 62, 0.14), 0 4px 12px rgba(0,0,0,0.06);
            z-index: 1050;
            overflow: hidden;
            animation: notifSlideDown 0.16s ease-out;
        }

        @keyframes notifSlideDown {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .notif-dropdown-menu.show {
            display: block;
        }

        .notif-header {
            padding: 13px 16px;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            background: var(--surface-alt);
        }

        .notif-pill {
            background: #FEE2E2;
            color: #B91C1C;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 9999px;
        }

        .notif-mark-read-btn {
            background: none;
            border: none;
            color: var(--primary);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            padding: 3px 6px;
            border-radius: 6px;
            font-family: inherit;
        }

        .notif-mark-read-btn:hover {
            background: var(--primary-soft);
        }

        .notif-body {
            max-height: 350px;
            overflow-y: auto;
        }

        .notif-item {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 12px 16px;
            text-decoration: none;
            border-bottom: 1px solid var(--line-subtle);
            transition: background 0.15s ease;
            position: relative;
        }

        .notif-item:hover {
            background: var(--surface-alt);
        }

        .notif-item.unread {
            background: rgba(10, 94, 61, 0.045);
        }

        .notif-item.unread .notif-item-title {
            font-weight: 700;
            color: var(--ink);
        }

        .notif-item:not(.unread) .notif-item-title {
            font-weight: 600;
            color: var(--gray-700);
        }

        .notif-item:not(.unread) {
            opacity: 0.82;
        }

        .notif-unread-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #DC2626;
            flex-shrink: 0;
            margin-top: 6px;
            display: none;
        }

        .notif-item.unread .notif-unread-dot {
            display: inline-block;
        }

        .notif-status-tag {
            display: inline-block;
            font-size: 10.5px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 999px;
            margin-left: 4px;
            vertical-align: middle;
        }

        .notif-item-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .notif-item-text {
            flex: 1;
            min-width: 0;
        }

        .notif-item-title {
            font-size: 12.5px;
            font-weight: 700;
            color: var(--gray-900);
            line-height: 1.35;
            margin-bottom: 2px;
        }

        .notif-item-desc {
            font-size: 12px;
            color: var(--gray-600);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.35;
        }

        .notif-item-time {
            font-size: 11px;
            color: var(--gray-400);
            margin-top: 3px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .notif-empty {
            padding: 32px 20px;
            text-align: center;
        }

        .notif-footer {
            padding: 11px 18px;
            text-align: center;
            background: var(--surface-alt);
            border-top: 1px solid var(--line);
        }

        .notif-footer-link {
            font-size: 12px;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: gap 0.15s ease;
        }

        .notif-footer-link:hover {
            color: var(--primary-hover);
            gap: 9px;
        }

        .content-area {
            flex: 1;
            padding: 24px 32px 48px;
            max-width: 1400px;
            width: 100%;
            margin: 0 auto;
        }

        /* =============================================
           COMPONENTS
           ============================================= */

        /* Dashboard Hero Greeting Banner */
        .dashboard-hero {
            position: relative;
            overflow: hidden;
            margin-bottom: 24px;
            padding: 24px 28px;
            border-radius: 20px;
            background: linear-gradient(135deg, #0D7048 0%, #0A5E3D 55%, #0E423E 100%);
            color: #FFFFFF;
            box-shadow: var(--shadow-primary);
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        @media (min-width: 768px) {
            .dashboard-hero {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                padding: 28px 32px;
            }
        }

        .dashboard-hero .hero-content {
            flex: 1;
            min-width: 0;
            position: relative;
            z-index: 1;
        }

        .dashboard-hero .hero-date {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.85);
            margin-bottom: 6px;
        }

        .dashboard-hero .hero-title {
            font-size: 24px;
            font-weight: 700;
            color: #FFFFFF;
            line-height: 1.25;
            letter-spacing: -0.015em;
        }

        .dashboard-hero .hero-title .highlight-name {
            color: var(--cream);
        }

        .dashboard-hero .hero-desc {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.90);
            margin-top: 6px;
            line-height: 1.5;
        }

        .dashboard-hero .hero-badges {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
        }

        .dashboard-hero .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: var(--radius-full);
            background: rgba(255, 255, 255, 0.16);
            color: #FFFFFF;
            font-size: 12px;
            font-weight: 600;
            backdrop-filter: blur(4px);
        }

        .dashboard-hero .hero-action {
            flex-shrink: 0;
            position: relative;
            z-index: 1;
        }

        .dashboard-hero .hero-stars {
            position: absolute;
            top: 14px;
            right: 28px;
            display: flex;
            gap: 12px;
            color: var(--accent-light);
            opacity: 0.25;
            pointer-events: none;
            font-size: 16px;
        }

        .dashboard-hero .hero-watermark {
            position: absolute;
            right: 20px;
            bottom: -20px;
            width: 175px;
            height: 175px;
            opacity: 0.14;
            pointer-events: none;
            z-index: 0;
        }

        .dashboard-hero .hero-watermark svg {
            width: 100%;
            height: 100%;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 20px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--line);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--stat-color, var(--primary));
        }

        .stat-card:hover {
            box-shadow: 0 4px 14px rgba(14, 66, 62, 0.08), 0 14px 32px -10px rgba(14, 66, 62, 0.16);
            transform: translateY(-2px);
        }

        .stat-card .stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin-bottom: 12px;
        }

        .stat-card .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum";
        }

        .stat-card .stat-label {
            font-size: 13px;
            color: var(--muted);
            margin-top: 4px;
            font-weight: 600;
        }

        /* Cards */
        .card {
            background: var(--surface);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-card);
            border: 1px solid var(--line);
            overflow: hidden;
        }

        .card-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-header h2 {
            font-size: 18px;
            font-weight: 700;
            color: var(--ink);
        }

        .card-body {
            padding: 24px;
        }

        /* Tables */
        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            background: var(--sunken);
            padding: 12px 18px;
            font-size: 12px;
            font-weight: 700;
            color: var(--muted);
            text-align: left;
            border-bottom: 1px solid var(--line);
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        tbody td {
            padding: 14px 18px;
            font-size: 14px;
            border-bottom: 1px solid var(--line-subtle);
            color: var(--ink);
        }

        tbody tr:hover {
            background: var(--surface-alt);
        }

        .ticket-num {
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum";
            font-weight: 700;
            color: var(--accent-ink);
        }

        /* Status Badge (Refined with Dot Indicator) */
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: var(--radius-full);
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .badge-status::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
        }

        .badge-status.diajukan {
            background: var(--status-diajukan-bg);
            color: var(--status-diajukan-fg);
        }
        .badge-status.diajukan::before { background: var(--status-diajukan-dot); }

        .badge-status.diverifikasi {
            background: var(--status-diverifikasi-bg);
            color: var(--status-diverifikasi-fg);
        }
        .badge-status.diverifikasi::before { background: var(--status-diverifikasi-dot); }

        .badge-status.diproses {
            background: var(--status-diproses-bg);
            color: var(--status-diproses-fg);
        }
        .badge-status.diproses::before { background: var(--status-diproses-dot); }

        .badge-status.selesai {
            background: var(--status-selesai-bg);
            color: var(--status-selesai-fg);
        }
        .badge-status.selesai::before { background: var(--status-selesai-dot); }

        .badge-status.ditolak {
            background: var(--status-ditolak-bg);
            color: var(--status-ditolak-fg);
        }
        .badge-status.ditolak::before { background: var(--status-ditolak-dot); }

        /* SLA Badge */
        .badge-sla {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: var(--radius-full);
            font-size: 12px;
            font-weight: 700;
        }

        .badge-sla.normal, .badge-sla.completed { background: var(--status-selesai-bg); color: var(--status-selesai-fg); }
        .badge-sla.near_deadline, .badge-sla.near { background: var(--status-diajukan-bg); color: var(--status-diajukan-fg); }
        .badge-sla.overdue { background: var(--status-ditolak-bg); color: var(--status-ditolak-fg); }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            font-family: inherit;
            white-space: nowrap;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0D7048 0%, #0A5E3D 55%, #0E423E 100%);
            color: #FFFFFF;
            box-shadow: 0 4px 14px rgba(10, 94, 61, 0.35);
        }

        .btn-primary:hover {
            box-shadow: 0 6px 18px rgba(10, 94, 61, 0.45);
            transform: translateY(-1px);
            color: #FFFFFF;
        }

        /* Gold CTA Button (from Reference) */
        .btn-cta, .btn-gold {
            background: linear-gradient(135deg, #ECD18E 0%, #D4AE5A 50%, #BB8F32 100%);
            color: #1A1305;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(187, 143, 50, 0.35);
        }

        .btn-cta:hover, .btn-gold:hover {
            box-shadow: 0 6px 18px rgba(187, 143, 50, 0.45);
            transform: translateY(-1px);
            color: #1A1305;
        }

        .btn-secondary {
            background: var(--sunken);
            color: var(--ink);
            border: 1px solid var(--line);
        }

        .btn-secondary:hover {
            background: #EAE6DB;
            color: var(--ink);
        }

        .btn-outline {
            background: transparent;
            border: 1.5px solid var(--line);
            color: var(--ink);
        }

        .btn-outline:hover {
            background: var(--sunken);
            border-color: var(--accent);
            color: var(--ink);
        }

        .btn-success {
            background: linear-gradient(135deg, #1E9E63, #0A5E3D);
            color: white;
            box-shadow: 0 4px 12px rgba(30, 158, 99, 0.3);
        }

        .btn-warning {
            background: linear-gradient(135deg, #D4AE5A, #BB8F32);
            color: #1A1305;
            font-weight: 700;
        }

        .btn-danger {
            background: linear-gradient(135deg, #E53E3E, #972A22);
            color: white;
            box-shadow: 0 4px 12px rgba(229, 62, 62, 0.3);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 8px;
        }

        .btn-link {
            background: none;
            border: none;
            color: var(--primary);
            padding: 0;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-link:hover {
            text-decoration: underline;
        }

        .btn-block {
            width: 100%;
        }

        /* Back Link */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--primary) !important;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
        }

        .back-link i {
            font-size: 13px;
            color: var(--primary) !important;
            transition: transform 0.15s ease;
        }

        .back-link:hover {
            color: var(--primary-dark) !important;
            text-decoration: none;
        }

        .back-link:hover i {
            transform: translateX(-3px);
            color: var(--primary-dark) !important;
        }

        /* Forms */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--ink);
            margin-bottom: 6px;
        }

        .form-label .required {
            color: var(--status-ditolak);
        }

        .form-control {
            width: 100%;
            padding: 11px 16px;
            border: 1.5px solid var(--line);
            border-radius: 12px;
            font-size: 15px;
            font-family: inherit;
            color: var(--ink);
            background: var(--surface);
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(187, 143, 50, 0.18);
        }

        .form-control.is-invalid {
            border-color: var(--status-ditolak);
        }

        .invalid-feedback {
            color: var(--status-ditolak);
            font-size: 12px;
            font-weight: 500;
            margin-top: 4px;
        }

        select.form-control,
        .form-select,
        select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-color: var(--surface);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%230A5E3D' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            background-size: 16px 16px;
            padding-right: 42px;
            cursor: pointer;
            transition: var(--transition);
        }

        select.form-control:hover:not(:disabled),
        .form-select:hover:not(:disabled),
        select:hover:not(:disabled) {
            border-color: var(--primary);
            background-color: #FAFDFB;
        }

        select.form-control:focus,
        .form-select:focus,
        select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(10, 94, 61, 0.12);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%23D4A843' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
        }

        select:disabled,
        select.form-control:disabled,
        .form-select:disabled {
            background-color: var(--gray-100);
            color: var(--gray-400);
            cursor: not-allowed;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%239CA3AF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
        }

        select option {
            padding: 10px 14px;
            background: #ffffff;
            color: var(--ink);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        /* Alerts */
        .alert {
            padding: 14px 20px;
            border-radius: 14px;
            font-size: 14px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid transparent;
        }

        .alert-success {
            background: var(--status-selesai-bg);
            color: var(--status-selesai-fg);
            border-color: rgba(30, 158, 99, 0.3);
        }

        .alert-danger {
            background: var(--status-ditolak-bg);
            color: var(--status-ditolak-fg);
            border-color: rgba(216, 70, 59, 0.3);
        }

        .alert-warning {
            background: var(--status-diajukan-bg);
            color: var(--status-diajukan-fg);
            border-color: rgba(210, 154, 30, 0.3);
        }

        .alert-info {
            background: var(--status-diproses-bg);
            color: var(--status-diproses-fg);
            border-color: rgba(59, 125, 216, 0.3);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--muted);
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.4;
            color: var(--accent);
        }

        .empty-state h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 8px;
        }

        .empty-state p {
            font-size: 14px;
        }

        /* =============================================
           MOBILE MENU & BOTTOM NAV
           ============================================= */

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 18px;
            color: var(--ink);
            cursor: pointer;
            padding: 6px;
            border-radius: var(--radius-sm);
            transition: var(--transition);
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(19, 38, 31, 0.4);
            backdrop-filter: blur(4px);
            z-index: 99;
        }

        .sidebar-overlay.active {
            display: block;
        }

        .mobile-bottom-nav {
            display: none;
        }

        @media (max-width: 767px) {
            /* Sembunyikan sidebar di mobile */
            .sidebar { display: none !important; }
            .sidebar-overlay { display: none !important; }
            .mobile-menu-btn { display: none !important; }

            /* Konten penuh lebar */
            .main-content { margin-left: 0; }
            .content-area {
                padding: 14px;
                padding-bottom: 84px; /* Ruang untuk bottom nav */
            }

            /* Topbar mobile */
            .topbar {
                padding: 0 16px;
                height: 56px;
                background: rgba(255, 255, 255, 0.95);
                border-bottom: 1px solid var(--line);
            }
            .topbar-title { font-size: 16px; }
            .notif-dropdown-menu { width: calc(100vw - 32px); right: -8px; }

            /* Mobile Bottom Nav */
            .mobile-bottom-nav {
                display: flex;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                z-index: 100;
                background: var(--surface);
                border-top: 1px solid var(--line);
                box-shadow: 0 -4px 20px rgba(14, 66, 62, 0.08);
                border-radius: 20px 20px 0 0;
                padding-bottom: env(safe-area-inset-bottom, 0px);
            }

            .mobile-bottom-nav a,
            .mobile-bottom-nav button {
                flex: 1;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 3px;
                min-height: 60px;
                padding: 8px 4px;
                font-size: 10px;
                font-weight: 600;
                color: var(--muted);
                background: none;
                border: none;
                cursor: pointer;
                font-family: inherit;
                text-decoration: none;
                transition: color 0.15s ease;
                position: relative;
            }

            .mobile-bottom-nav a.active,
            .mobile-bottom-nav a:hover {
                color: var(--primary);
                font-weight: 700;
            }

            .mobile-bottom-nav a i,
            .mobile-bottom-nav button i {
                font-size: 20px;
                line-height: 1;
            }

            .mobile-bottom-nav a.active i {
                color: var(--primary);
            }

            /* FAB tombol tengah (Buat Pengaduan) */
            .mobile-bottom-nav .fab-btn {
                position: relative;
            }

            .mobile-bottom-nav .fab-btn .fab-circle {
                width: 52px;
                height: 52px;
                border-radius: 18px;
                background: linear-gradient(135deg, #ECD18E 0%, #D4AE5A 50%, #BB8F32 100%);
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 8px 20px -4px rgba(187, 143, 50, 0.5);
                border: 4px solid var(--surface);
                margin-top: -24px;
                margin-bottom: 2px;
            }

            .mobile-bottom-nav .fab-btn .fab-circle i {
                font-size: 22px;
                color: #1A1305;
            }

            .mobile-bottom-nav .fab-btn span {
                font-size: 10px;
                color: var(--ink);
                font-weight: 700;
            }

            .mobile-bottom-nav .nav-spacer {
                flex: 1;
            }

            .mobile-bottom-nav .nav-form {
                flex: 1;
                display: flex;
            }

            .mobile-bottom-nav .nav-form button:hover {
                color: var(--status-ditolak);
            }

            /* Responsive grids */
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .stat-card { padding: 14px; border-radius: 14px; }
            .stat-card .stat-value { font-size: 22px; }
            .stat-card .stat-icon { width: 36px; height: 36px; font-size: 14px; margin-bottom: 8px; border-radius: 10px; }
            .card { border-radius: 14px; }
            .card-header { padding: 14px 16px; }
            .card-body { padding: 16px; }
            thead th { padding: 10px 12px; font-size: 11px; }
            tbody td { padding: 10px 12px; font-size: 13px; }
            .btn { padding: 8px 16px; font-size: 14px; }
            .btn-sm { padding: 5px 10px; font-size: 12px; }
            input, select, textarea, .form-control {
                font-size: 16px !important;
            }
        }

        @media (min-width: 768px) and (max-width: 1023px) {
            .sidebar { width: 240px; }
            .main-content { margin-left: 240px; }
            .topbar { padding: 0 20px; }
            .content-area { padding: 20px; }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .content-area { padding: 10px; padding-bottom: 84px; }
            .stat-card { padding: 12px; }
            .stat-card .stat-value { font-size: 18px; }
            .stat-card .stat-label { font-size: 12px; }
        }

        /* =============================================
           ANIMATIONS
           ============================================= */

        .animate-in {
            opacity: 1;
        }

        /* =============================================
           SIPALA PAGINATION SYSTEM
           ============================================= */
        .sipala-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 8px 4px;
            font-size: 13px;
            color: var(--gray-600);
        }
        .sipala-pagination .pagination-info {
            font-size: 13px;
            color: var(--gray-600);
        }
        .sipala-pagination .pagination-bold {
            font-weight: 700;
            color: var(--gray-900);
        }
        .sipala-pagination .pagination-links {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            list-style: none;
            margin: 0;
            padding: 0;
            flex-wrap: wrap;
        }
        .sipala-pagination .page-item {
            display: inline-block;
            margin: 0;
        }
        .sipala-pagination .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            padding: 0 10px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: var(--surface);
            color: var(--gray-700);
            text-decoration: none;
            transition: all 0.15s ease;
            cursor: pointer;
        }
        .sipala-pagination .page-link:hover {
            background: var(--primary-soft);
            color: var(--primary);
            border-color: var(--primary);
        }
        .sipala-pagination .page-item.active .page-link {
            background: var(--primary);
            color: #ffffff;
            border-color: var(--primary);
            cursor: default;
            box-shadow: 0 2px 4px rgba(10, 94, 61, 0.25);
        }
        .sipala-pagination .page-item.disabled .page-link {
            background: var(--gray-50);
            color: var(--gray-300);
            border-color: var(--line-subtle);
            cursor: not-allowed;
        }
        .sipala-pagination .page-link.dots {
            border: none;
            background: transparent;
            cursor: default;
            color: var(--gray-400);
        }

        /* SVG safety cap to prevent unconstrained icon expansion anywhere */
        svg.w-5, svg.h-5, .w-5, .h-5 {
            width: 18px !important;
            height: 18px !important;
            max-width: 18px !important;
            max-height: 18px !important;
        }

        /* =============================================
           INTERACTIVE CHARTS (DONUT & VERTICAL BAR)
           ============================================= */
        .sipala-charts-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 24px;
        }
        @media (max-width: 960px) {
            .sipala-charts-grid {
                grid-template-columns: 1fr;
            }
        }
        .sipala-chart-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--radius-lg, 14px);
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
        }
        .sipala-chart-head {
            padding: 15px 20px;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .sipala-chart-head h3 {
            font-size: 15px;
            font-weight: 700;
            color: var(--ink);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .sipala-chart-meta {
            font-size: 12px;
            color: var(--muted);
            background: var(--surface-alt);
            padding: 3px 10px;
            border-radius: 999px;
            border: 1px solid var(--line);
            white-space: nowrap;
        }
        .sipala-chart-body {
            padding: 20px;
            flex: 1;
            display: flex;
            align-items: center;
        }
        .sipala-donut-wrap {
            display: flex;
            align-items: center;
            gap: 24px;
            width: 100%;
        }
        @media (max-width: 520px) {
            .sipala-donut-wrap {
                flex-direction: column;
            }
        }
        .sipala-donut-box {
            position: relative;
            width: 168px;
            height: 168px;
            flex-shrink: 0;
        }
        .sipala-donut-box svg {
            width: 100%;
            height: 100%;
            transform: rotate(-90deg);
            overflow: visible;
        }
        .sipala-donut-center {
            position: absolute;
            inset: 22px;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 6px;
            user-select: none;
        }
        .sipala-donut-center strong {
            font-size: 23px;
            font-weight: 800;
            line-height: 1.1;
            color: var(--ink);
            letter-spacing: -0.02em;
            transition: color 0.15s ease;
        }
        .sipala-donut-center span {
            font-size: 12px;
            font-weight: 600;
            color: var(--ink);
            margin-top: 2px;
        }
        .sipala-donut-center small {
            font-size: 10.5px;
            color: var(--muted);
            margin-top: 1px;
        }
        .sipala-legend {
            list-style: none;
            margin: 0;
            padding: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 6px;
            width: 100%;
        }
        .sipala-legend-item {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 6px 10px;
            border-radius: 8px;
            font-size: 13px;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.15s ease;
            border: 1px solid transparent;
        }
        .sipala-legend-item:hover {
            background: var(--surface-alt);
        }
        .sipala-legend-item.is-active {
            background: var(--primary-soft);
            border-color: rgba(10, 94, 61, 0.22);
            font-weight: 600;
        }
        .sipala-legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 3px;
            flex-shrink: 0;
        }
        .sipala-legend-name {
            flex: 1;
            color: var(--ink);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sipala-legend-count {
            font-weight: 700;
            color: var(--ink);
            font-variant-numeric: tabular-nums;
        }
        .sipala-legend-pct {
            width: 46px;
            text-align: right;
            font-size: 12px;
            color: var(--muted);
            font-variant-numeric: tabular-nums;
        }

        /* Vertical Bar Chart */
        .sipala-vbar-stage {
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            gap: 12px;
            width: 100%;
            height: 182px;
            padding-top: 10px;
        }
        .sipala-vbar-col {
            flex: 1;
            min-width: 0;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            cursor: pointer;
            padding: 6px 4px;
            border-radius: 10px;
            transition: background 0.15s ease, opacity 0.2s ease;
        }
        .sipala-vbar-col:hover,
        .sipala-vbar-col.is-active {
            background: var(--surface-alt);
        }
        .sipala-vbar-col.is-dimmed {
            opacity: 0.42;
        }
        .sipala-vbar-val {
            font-size: 12.5px;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 5px;
            font-variant-numeric: tabular-nums;
        }
        .sipala-vbar-track {
            width: 100%;
            max-width: 38px;
            flex: 1;
            background: var(--sunken, #F1EEE4);
            border-radius: 8px 8px 4px 4px;
            display: flex;
            align-items: flex-end;
            overflow: hidden;
        }
        .sipala-vbar-fill {
            width: 100%;
            border-radius: 8px 8px 4px 4px;
            transition: height 0.35s ease;
        }
        .sipala-vbar-pct {
            font-size: 11px;
            font-weight: 600;
            color: var(--muted);
            margin-top: 5px;
            font-variant-numeric: tabular-nums;
        }
        .sipala-vbar-label {
            font-size: 11.5px;
            font-weight: 600;
            color: var(--ink);
            margin-top: 2px;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-align: center;
        }

        /* Report export buttons */
        .report-btn-group {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn-report {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid var(--line);
            background: var(--surface);
            color: var(--ink);
            cursor: pointer;
            transition: all 0.15s ease;
            text-decoration: none;
        }
        .btn-report:hover {
            border-color: var(--primary);
            background: var(--primary-soft);
            color: var(--primary);
        }
        .btn-report-pdf i { color: #D8463B; }
        .btn-report-csv i { color: #1E9E63; }

        /* =============================================
           TICKET DETAIL 2-COLUMN LAYOUT (ADMIN & STAFF)
           ============================================= */
        .ticket-detail-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            align-items: stretch;
        }

        .ticket-detail-main,
        .ticket-detail-sidebar {
            display: flex;
            flex-direction: column;
            gap: 24px;
            min-width: 0;
        }

        .ticket-detail-main > .card,
        .ticket-detail-sidebar > .card {
            margin-bottom: 0 !important;
        }

        .ticket-chat-slot {
            flex: 1 1 auto;
            min-height: 360px;
            position: relative;
        }

        .ticket-chat-card {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
        }

        .ticket-chat-card > .card-header {
            flex-shrink: 0;
            gap: 8px;
            flex-wrap: wrap;
        }

        .ticket-chat-body {
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
        }

        .ticket-chat-messages {
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
            gap: 14px;
            overflow-y: auto;
            padding-right: 6px;
        }

        .ticket-chat-messages > div {
            flex-shrink: 0;
        }

        .ticket-chat-empty {
            margin: auto;
            text-align: center;
            color: var(--gray-400);
            padding: 24px;
            font-size: 14px;
        }

        .ticket-chat-form {
            display: flex;
            gap: 10px;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid var(--line-subtle);
            flex-shrink: 0;
        }

        .ticket-chat-form .form-control {
            flex: 1;
            min-width: 0;
        }

        .ticket-chat-locked {
            margin-top: 16px;
            padding: 12px 14px;
            background: var(--surface-alt);
            border: 1px solid var(--gray-200);
            border-radius: 8px;
            text-align: center;
            font-size: 12px;
            color: var(--gray-500);
            flex-shrink: 0;
        }

        @media (max-width: 960px) {
            .ticket-detail-grid {
                grid-template-columns: 1fr;
            }

            .ticket-chat-slot {
                position: static;
                min-height: 0;
            }

            .ticket-chat-card {
                position: static;
                inset: auto;
            }

            .ticket-chat-messages {
                max-height: 400px;
            }
        }

        /* =============================================
           SIPALA INTERACTIVE APP TOUR (ONBOARDING)
           ============================================= */
        .tour-guide-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            height: 40px;
            padding: 0 14px;
            border-radius: 10px;
            background: var(--primary-50);
            border: 1px solid rgba(10, 94, 61, 0.22);
            color: var(--primary);
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.16s ease;
            white-space: nowrap;
        }

        .tour-guide-btn i {
            font-size: 14px;
            color: var(--primary);
            transition: transform 0.25s ease;
        }

        .tour-guide-btn:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(10, 94, 61, 0.22);
        }

        .tour-guide-btn:hover i {
            color: var(--accent-light);
            transform: rotate(22deg);
        }

        @media (max-width: 480px) {
            .tour-guide-btn {
                height: 36px;
                padding: 0 10px;
                font-size: 12px;
                gap: 5px;
            }
        }

        .sipala-tour-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9996;
            background: transparent;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.22s ease, background 0.22s ease;
        }

        .sipala-tour-backdrop.is-active {
            opacity: 1;
            pointer-events: none;
        }

        .sipala-tour-backdrop.is-modal-step {
            background: rgba(13, 30, 23, 0.64);
            backdrop-filter: blur(2.5px);
            pointer-events: auto;
        }

        .sipala-tour-shield {
            position: fixed;
            z-index: 9997;
            background: transparent;
            pointer-events: none;
            display: none;
        }

        .sipala-tour-shield.is-active {
            display: block;
            pointer-events: auto;
        }

        .sipala-tour-spotlight {
            position: fixed;
            z-index: 9998;
            pointer-events: none;
            border-radius: 14px;
            box-shadow:
                0 0 0 9999px rgba(13, 30, 23, 0.64),
                0 0 0 3px #BB8F32,
                0 0 0 7px rgba(187, 143, 50, 0.24),
                0 12px 32px rgba(0, 0, 0, 0.28);
            opacity: 0;
            transition:
                top 0.26s cubic-bezier(0.22, 1, 0.36, 1),
                left 0.26s cubic-bezier(0.22, 1, 0.36, 1),
                width 0.26s cubic-bezier(0.22, 1, 0.36, 1),
                height 0.26s cubic-bezier(0.22, 1, 0.36, 1),
                opacity 0.2s ease;
        }

        .sipala-tour-spotlight.is-visible {
            opacity: 1;
        }

        .sipala-tour-popover {
            position: fixed;
            z-index: 9999;
            width: min(390px, calc(100vw - 24px));
            background: var(--surface);
            color: var(--ink);
            border-radius: 18px;
            border: 1px solid rgba(10, 94, 61, 0.18);
            box-shadow:
                0 24px 48px -12px rgba(13, 30, 23, 0.38),
                0 0 0 1px rgba(187, 143, 50, 0.24);
            overflow: hidden;
            opacity: 0;
            transform: translateY(6px) scale(0.985);
            pointer-events: none;
            transition:
                opacity 0.2s ease,
                transform 0.22s cubic-bezier(0.22, 1, 0.36, 1),
                top 0.24s cubic-bezier(0.22, 1, 0.36, 1),
                left 0.24s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .sipala-tour-popover.is-active {
            opacity: 1;
            transform: translateY(0) scale(1);
            pointer-events: auto;
        }

        .sipala-tour-popover.is-centered {
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) scale(1) !important;
            width: min(430px, calc(100vw - 24px));
        }

        .sipala-tour-head {
            padding: 13px 16px 11px;
            background: linear-gradient(135deg, #0A5E3D 0%, #07452C 100%);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .sipala-tour-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.02em;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(236, 209, 142, 0.35);
            color: #F8E7B9;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .sipala-tour-meta {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .sipala-tour-step-num {
            font-size: 12px;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.88);
            font-variant-numeric: tabular-nums;
        }

        .sipala-tour-close {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            border: none;
            background: rgba(255, 255, 255, 0.12);
            color: #FFFFFF;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            transition: background 0.15s ease;
        }

        .sipala-tour-close:hover {
            background: rgba(255, 255, 255, 0.24);
        }

        .sipala-tour-progress {
            height: 4px;
            width: 100%;
            background: var(--sunken);
            overflow: hidden;
        }

        .sipala-tour-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #BB8F32 0%, #0A5E3D 100%);
            width: 0%;
            transition: width 0.25s ease;
        }

        .sipala-tour-body {
            padding: 18px 20px 16px;
        }

        .sipala-tour-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--ink);
            margin: 0 0 8px;
            display: flex;
            align-items: center;
            gap: 9px;
            line-height: 1.35;
        }

        .sipala-tour-title-icon {
            width: 30px;
            height: 30px;
            border-radius: 9px;
            background: var(--primary-soft);
            color: var(--primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }

        .sipala-tour-desc {
            font-size: 13.5px;
            line-height: 1.62;
            color: var(--muted);
            margin: 0;
        }

        .sipala-tour-desc strong {
            color: var(--ink);
            font-weight: 700;
        }

        .sipala-tour-goto-wrap {
            margin-top: 13px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .sipala-tour-goto-btn {
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            width: 100%;
            font-size: 13px;
            font-weight: 700;
            color: #FFFFFF;
            background: linear-gradient(135deg, #0D7048 0%, #0A5E3D 100%);
            border: 1px solid rgba(187, 143, 50, 0.42);
            padding: 9px 13px;
            border-radius: 10px;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(10, 94, 61, 0.2);
            transition: all 0.16s ease;
        }

        .sipala-tour-goto-btn:hover {
            filter: brightness(1.06);
            transform: translateY(-1px);
            color: #FFFFFF;
        }

        .sipala-tour-goto-btn span {
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .sipala-tour-click-hint {
            font-size: 11.5px;
            color: var(--primary);
            background: var(--primary-50);
            border: 1px dashed rgba(10, 94, 61, 0.24);
            border-radius: 8px;
            padding: 6px 10px;
            line-height: 1.4;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .sipala-tour-dashboard-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--primary);
            background: var(--primary-50);
            border: 1px solid rgba(10, 94, 61, 0.2);
            padding: 6px 11px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .sipala-tour-dashboard-link:hover {
            background: var(--primary-soft);
        }

        .sipala-tour-mute-bar {
            padding: 6px 20px;
            background: var(--surface);
            border-top: 1px dashed var(--line-subtle);
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }

        .sipala-tour-mute-btn {
            background: none;
            border: none;
            color: var(--gray-500);
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            padding: 2px 4px;
            text-decoration: underline;
            text-underline-offset: 2px;
            transition: color 0.15s ease;
        }

        .sipala-tour-mute-btn:hover {
            color: var(--ink);
        }

        .sipala-tour-foot {
            padding: 12px 20px 15px;
            border-top: 1px solid var(--line-subtle);
            background: var(--surface-alt);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .sipala-tour-skip {
            background: none;
            border: none;
            color: var(--muted);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            padding: 6px 8px;
            border-radius: 8px;
            transition: all 0.15s ease;
        }

        .sipala-tour-skip:hover {
            color: var(--ink);
            background: var(--sunken);
        }

        .sipala-tour-nav-btns {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-left: auto;
        }

        .sipala-tour-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 36px;
            padding: 0 14px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
            border: 1px solid transparent;
        }

        .sipala-tour-btn-prev {
            background: var(--surface);
            border-color: var(--line);
            color: var(--ink);
        }

        .sipala-tour-btn-prev:hover {
            background: var(--sunken);
        }

        .sipala-tour-btn-next {
            background: var(--primary);
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(10, 94, 61, 0.25);
        }

        .sipala-tour-btn-next:hover {
            background: var(--primary-hover);
        }

        .sipala-tour-btn-finish {
            background: linear-gradient(135deg, #0A5E3D 0%, #0D7048 100%);
            color: #FFFFFF;
            border-color: rgba(187, 143, 50, 0.4);
            box-shadow: 0 4px 14px rgba(10, 94, 61, 0.3);
        }

        .sipala-tour-btn-finish:hover {
            filter: brightness(1.05);
        }
    </style>
    @stack('styles')
</head>
<body>
    @auth
        <div class="app-wrapper">
            @include('layouts.sidebar')

            {{-- Mobile overlay --}}
            <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

            <div class="main-content">
                <div class="topbar">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <button class="mobile-menu-btn" id="mobileMenuBtn" onclick="toggleSidebar()">
                            <i class="fas fa-bars"></i>
                        </button>
                        <h1 class="topbar-title">@yield('page-title', 'Dashboard')</h1>
                    </div>
                    <div class="topbar-actions">
                        @php
                            $authUser = auth()->user();
                            $notifItems = [];
                            $notifCount = 0;
                            $allTicketsUrl = route('dashboard');

                            $resolveStatusStyle = function (string $statusName): array {
                                return match ($statusName) {
                                    \App\Models\Status::SELESAI => [
                                        'label' => 'Selesai',
                                        'icon' => 'fas fa-check-circle',
                                        'bg' => '#DCFCE7',
                                        'color' => '#16A34A',
                                        'note_user' => 'Pengaduan telah selesai ditangani',
                                        'note_staff' => 'Penanganan tiket telah diselesaikan',
                                    ],
                                    \App\Models\Status::DIPROSES => [
                                        'label' => 'Diproses',
                                        'icon' => 'fas fa-sync-alt',
                                        'bg' => '#DBEAFE',
                                        'color' => '#2563EB',
                                        'note_user' => 'Pengaduan sedang dikerjakan oleh petugas',
                                        'note_staff' => 'Tiket sedang dalam tahap pengerjaan',
                                    ],
                                    \App\Models\Status::DIVERIFIKASI => [
                                        'label' => 'Diverifikasi',
                                        'icon' => 'fas fa-clipboard-check',
                                        'bg' => '#EDE9FE',
                                        'color' => '#7C3AED',
                                        'note_user' => 'Berkas pengaduan telah diverifikasi Admin',
                                        'note_staff' => 'Tiket telah diverifikasi & siap ditindaklanjuti',
                                    ],
                                    \App\Models\Status::DITOLAK => [
                                        'label' => 'Ditolak',
                                        'icon' => 'fas fa-times-circle',
                                        'bg' => '#FEE2E2',
                                        'color' => '#DC2626',
                                        'note_user' => 'Pengaduan ditolak — cek alasan penolakan',
                                        'note_staff' => 'Pengaduan ditolak',
                                    ],
                                    default => [
                                        'label' => 'Diajukan',
                                        'icon' => 'fas fa-paper-plane',
                                        'bg' => '#FEF3C7',
                                        'color' => '#D97706',
                                        'note_user' => 'Pengaduan berhasil diajukan & menunggu verifikasi',
                                        'note_staff' => 'Pengaduan baru diajukan oleh pemohon',
                                    ],
                                };
                            };

                            if ($authUser) {
                                if ($authUser->isEndUser()) {
                                    $allTicketsUrl = route('user.tickets.index');
                                    // Ambil seluruh tiket user beserta riwayat perubahan statusnya agar setiap status punya notifikasi
                                    $userTickets = \App\Models\Ticket::with(['status', 'service', 'statusHistories.toStatus'])
                                        ->where('user_id', $authUser->id)
                                        ->latest('updated_at')
                                        ->take(8)
                                        ->get();

                                    $events = collect();
                                    foreach ($userTickets as $t) {
                                        if ($t->statusHistories && $t->statusHistories->isNotEmpty()) {
                                            foreach ($t->statusHistories as $hist) {
                                                $stName = $hist->toStatus?->name ?? ($t->status?->name ?? \App\Models\Status::DIAJUKAN);
                                                $events->push([
                                                    'id' => "u{$authUser->id}_t{$t->id}_h{$hist->id}_{$stName}",
                                                    'ticket' => $t,
                                                    'status_name' => $stName,
                                                    'custom_note' => $hist->note,
                                                    'timestamp' => $hist->created_at ?? $t->updated_at,
                                                ]);
                                            }
                                        } else {
                                            $stName = $t->status?->name ?? \App\Models\Status::DIAJUKAN;
                                            $events->push([
                                                'id' => "u{$authUser->id}_t{$t->id}_s_{$stName}",
                                                'ticket' => $t,
                                                'status_name' => $stName,
                                                'custom_note' => null,
                                                'timestamp' => $t->updated_at ?? $t->created_at,
                                            ]);
                                        }
                                    }

                                    foreach ($events->sortByDesc('timestamp')->take(8) as $ev) {
                                        $t = $ev['ticket'];
                                        $stStyle = $resolveStatusStyle($ev['status_name']);
                                        $notifItems[] = [
                                            'id' => $ev['id'],
                                            'title' => $t->ticket_number,
                                            'status_label' => $stStyle['label'],
                                            'desc' => $t->subject . ' — ' . ($ev['custom_note'] ?: $stStyle['note_user']),
                                            'time' => $ev['timestamp'] ? $ev['timestamp']->diffForHumans() : 'Baru saja',
                                            'url' => route('user.tickets.show', $t),
                                            'icon' => $stStyle['icon'],
                                            'icon_bg' => $stStyle['bg'],
                                            'icon_color' => $stStyle['color'],
                                        ];
                                    }
                                    $notifCount = count($notifItems);

                                } elseif ($authUser->isStaff()) {
                                    $allTicketsUrl = route('staff.tickets.index');
                                    $staffTickets = \App\Models\Ticket::assignedTo($authUser->id)
                                        ->with(['status', 'service', 'user', 'statusHistories.toStatus'])
                                        ->latest('updated_at')
                                        ->take(8)
                                        ->get();

                                    foreach ($staffTickets as $t) {
                                        $stName = $t->status?->name ?? \App\Models\Status::DIAJUKAN;
                                        $stStyle = $resolveStatusStyle($stName);
                                        $ts = $t->updated_at ? $t->updated_at->timestamp : 0;
                                        $notifItems[] = [
                                            'id' => "staff{$authUser->id}_t{$t->id}_{$stName}_{$ts}",
                                            'title' => $t->ticket_number,
                                            'status_label' => $stStyle['label'],
                                            'desc' => $t->subject . ' (' . ($t->user?->nama ?? 'Pemohon') . ') — ' . $stStyle['note_staff'],
                                            'time' => $t->updated_at ? $t->updated_at->diffForHumans() : 'Baru saja',
                                            'url' => route('staff.tickets.show', $t),
                                            'icon' => $stStyle['icon'],
                                            'icon_bg' => $stStyle['bg'],
                                            'icon_color' => $stStyle['color'],
                                        ];
                                    }
                                    $notifCount = count($notifItems);

                                } else { // Admin & Super Admin
                                    $allTicketsUrl = route('admin.tickets.index');
                                    $pendingAlumniNotif = \App\Models\AlumniRegistration::pending()->count();
                                    if ($pendingAlumniNotif > 0) {
                                        $notifItems[] = [
                                            'id' => "admin_alumni_pending_{$pendingAlumniNotif}",
                                            'title' => 'Verifikasi Akun Alumni',
                                            'status_label' => "{$pendingAlumniNotif} Pending",
                                            'desc' => "{$pendingAlumniNotif} pengajuan pendaftaran alumni menunggu verifikasi Admin",
                                            'time' => 'Menunggu',
                                            'url' => route('admin.alumni.index'),
                                            'icon' => 'fas fa-user-graduate',
                                            'icon_bg' => '#E2EFE7',
                                            'icon_color' => '#0A5E3D',
                                        ];
                                    }

                                    $adminTickets = \App\Models\Ticket::with(['status', 'service', 'user'])
                                        ->latest('updated_at')
                                        ->take(7)
                                        ->get();

                                    foreach ($adminTickets as $t) {
                                        $stName = $t->status?->name ?? \App\Models\Status::DIAJUKAN;
                                        $stStyle = $resolveStatusStyle($stName);
                                        $ts = $t->updated_at ? $t->updated_at->timestamp : 0;
                                        $notifItems[] = [
                                            'id' => "adm_t{$t->id}_{$stName}_{$ts}",
                                            'title' => $t->ticket_number,
                                            'status_label' => $stStyle['label'],
                                            'desc' => $t->subject . ' (' . ($t->user?->nama ?? 'Pengguna') . ')',
                                            'time' => $t->updated_at ? $t->updated_at->diffForHumans() : 'Baru saja',
                                            'url' => route('admin.tickets.show', $t),
                                            'icon' => $stStyle['icon'],
                                            'icon_bg' => $stStyle['bg'],
                                            'icon_color' => $stStyle['color'],
                                        ];
                                    }
                                    $notifCount = count($notifItems);
                                }
                            }

                            $currentPageKey = request()->route()?->getName() ?: 'unknown';
                            $tourMuteAll = false;
                            $tourSeenPages = [];
                            if ($authUser) {
                                try {
                                    $rawTourState = \App\Models\Setting::getValue('tour_state_user_' . $authUser->id);
                                    if (is_string($rawTourState) && $rawTourState !== '') {
                                        $decodedTourState = json_decode($rawTourState, true);
                                        if (is_array($decodedTourState)) {
                                            $tourMuteAll = !empty($decodedTourState['mute_all']);
                                            if (is_array($decodedTourState['pages'] ?? null)) {
                                                $tourSeenPages = array_values(array_unique(array_map('strval', $decodedTourState['pages'])));
                                            }
                                        }
                                    } elseif (\App\Models\Setting::getValue('tour_seen_user_' . $authUser->id)) {
                                        $tourSeenPages = ['dashboard'];
                                    }
                                } catch (\Throwable $e) {
                                    $tourMuteAll = false;
                                    $tourSeenPages = [];
                                }
                            }
                            $tourAutoStart = !$tourMuteAll && !in_array($currentPageKey, $tourSeenPages, true);
                        @endphp

                        <button type="button" class="tour-guide-btn" id="replayTourBtn" onclick="if(window.SipalaTour){window.SipalaTour.start(true);}" aria-label="Putar Panduan Aplikasi" title="Putar Ulang Panduan Penggunaan SIPALA">
                            <i class="fas fa-compass"></i>
                            <span>Panduan</span>
                        </button>

                        <div class="notif-dropdown-wrapper" data-notif-storage-key="sipala_notif_read_u{{ $authUser?->id ?? 0 }}">
                            <button type="button" class="notif-btn {{ $notifCount > 0 ? 'has-unread' : '' }}" id="notifDropdownBtn" onclick="toggleNotifDropdown(event)" aria-label="Notifikasi Layanan" title="Notifikasi Layanan">
                                <i class="far fa-bell"></i>
                                <span class="notif-badge" id="notifBadge" style="{{ $notifCount > 0 ? '' : 'display: none;' }}">{{ $notifCount }}</span>
                            </button>

                            <!-- Notification Dropdown Menu -->
                            <div class="notif-dropdown-menu" id="notifDropdownMenu">
                                <div class="notif-header">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <h4 style="margin: 0; font-size: 14px; font-weight: 700; color: var(--ink);">Notifikasi</h4>
                                        <span class="notif-pill" id="notifUnreadPill" style="{{ $notifCount > 0 ? '' : 'display: none;' }}">{{ $notifCount }} belum dibaca</span>
                                    </div>
                                    @if(count($notifItems) > 0)
                                        <button type="button" class="notif-mark-read-btn" id="markAllNotifsBtn" onclick="markAllNotifsRead(event)">
                                            Tandai dibaca
                                        </button>
                                    @endif
                                </div>

                                <div class="notif-body" id="notifListBody">
                                    @forelse($notifItems as $item)
                                        <a href="{{ $item['url'] }}"
                                           class="notif-item unread"
                                           data-notif-id="{{ $item['id'] }}"
                                           data-notif-url="{{ $item['url'] }}"
                                           onclick="markNotifItemRead(this.dataset.notifId)">
                                            <div class="notif-item-icon" style="background: {{ $item['icon_bg'] }}; color: {{ $item['icon_color'] }};">
                                                <i class="{{ $item['icon'] }}"></i>
                                            </div>
                                            <div class="notif-item-text">
                                                <div class="notif-item-title">
                                                    {{ $item['title'] }}
                                                    <span class="notif-status-tag" style="background: {{ $item['icon_bg'] }}; color: {{ $item['icon_color'] }};">
                                                        {{ $item['status_label'] }}
                                                    </span>
                                                </div>
                                                <div class="notif-item-desc">{{ $item['desc'] }}</div>
                                                <div class="notif-item-time"><i class="far fa-clock"></i> {{ $item['time'] }}</div>
                                            </div>
                                            <span class="notif-unread-dot" title="Belum dibaca"></span>
                                        </a>
                                    @empty
                                        <div class="notif-empty">
                                            <i class="far fa-bell-slash" style="font-size: 26px; color: var(--gray-400); margin-bottom: 8px; display: block;"></i>
                                            <p style="margin: 0; font-size: 13px; color: var(--muted);">Belum ada notifikasi status tiket.</p>
                                        </div>
                                    @endforelse
                                </div>

                                <div class="notif-footer">
                                    <a href="{{ $allTicketsUrl }}" class="notif-footer-link">
                                        Lihat Semua Tiket <i class="fas fa-arrow-right" style="font-size: 11px;"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="content-area">
                    @if(session('success'))
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            {{ session('success') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i>
                            {{ session('error') }}
                        </div>
                    @elseif(request()->query('upload_error') === 'too_large')
                        @php
                            $rawSize = request()->query('size');
                            $rawLimit = request()->query('limit');
                            $sizeLabel = is_numeric($rawSize) ? number_format((float) $rawSize, 1, ',', '.') . ' MB' : null;
                            $limitNum = is_numeric($rawLimit) ? (float) $rawLimit : 40.0;
                            $limitLabel = fmod($limitNum, 1.0) === 0.0
                                ? number_format($limitNum, 0, ',', '.') . ' MB'
                                : number_format($limitNum, 1, ',', '.') . ' MB';
                        @endphp
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <strong>Gagal Mengunggah Berkas:</strong>
                                @if($sizeLabel)
                                    Total ukuran berkas yang dikirim (<strong>{{ $sizeLabel }}</strong>) melebihi batas maksimal server (<strong>{{ $limitLabel }}</strong>).
                                @else
                                    Total ukuran berkas melebihi batas maksimal server (<strong>{{ $limitLabel }}</strong>).
                                @endif
                                Dilarang mengunggah berkas selain format yang tertera pada keterangan dan pastikan ukuran tiap berkas tidak melebihi batas maksimal (MB).
                            </div>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>

            {{-- Mobile Bottom Navigation Bar (< 768px only) --}}
            <nav class="mobile-bottom-nav" aria-label="Menu mobile" data-tour="mobile-nav">

                @if(auth()->user()->isEndUser())
                    {{-- Dashboard --}}
                    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" data-tour="mobile-home-btn">
                        <i class="fas fa-home"></i>
                        <span>Beranda</span>
                    </a>

                    {{-- Tiket Saya --}}
                    <a href="{{ route('user.tickets.index') }}" class="{{ request()->routeIs('user.tickets.index') || request()->routeIs('user.tickets.show') ? 'active' : '' }}" data-tour="mobile-my-tickets-btn">
                        <i class="fas fa-ticket-alt"></i>
                        <span>Tiket Saya</span>
                    </a>

                    {{-- FAB Buat Pengaduan --}}
                    <a href="{{ route('user.tickets.create') }}" class="fab-btn {{ request()->routeIs('user.tickets.create') ? 'active' : '' }}" data-tour="mobile-create-btn">
                        <span class="fab-circle"><i class="fas fa-plus"></i></span>
                        <span>Buat</span>
                    </a>

                    {{-- Rating Layanan --}}
                    <a href="{{ route('user.ratings.index') }}" class="{{ request()->routeIs('user.ratings.*') ? 'active' : '' }}" data-tour="mobile-ratings-btn">
                        <i class="fas fa-star"></i>
                        <span>Rating</span>
                    </a>

                    {{-- Logout --}}
                    <form action="{{ route('logout') }}" method="POST" class="nav-form">
                        @csrf
                        <button type="submit">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Keluar</span>
                        </button>
                    </form>

                @elseif(auth()->user()->isStaff())
                    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" data-tour="mobile-home-btn">
                        <i class="fas fa-home"></i>
                        <span>Beranda</span>
                    </a>
                    <a href="{{ route('staff.tickets.index') }}" class="{{ request()->routeIs('staff.tickets.*') ? 'active' : '' }}" data-tour="mobile-staff-tasks-btn">
                        <i class="fas fa-tasks"></i>
                        <span>Tugas</span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST" class="nav-form">
                        @csrf
                        <button type="submit">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Keluar</span>
                        </button>
                    </form>

                @elseif(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
                    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" data-tour="mobile-home-btn">
                        <i class="fas fa-home"></i>
                        <span>Beranda</span>
                    </a>
                    <a href="{{ route('admin.tickets.index') }}" class="{{ request()->routeIs('admin.tickets.*') ? 'active' : '' }}" data-tour="mobile-admin-tickets-btn">
                        <i class="fas fa-inbox"></i>
                        <span>Tiket</span>
                    </a>
                    <a href="{{ route('admin.staff.index') }}" class="{{ request()->routeIs('admin.staff.*') ? 'active' : '' }}" data-tour="mobile-admin-staff-btn">
                        <i class="fas fa-user-tie"></i>
                        <span>Staf</span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST" class="nav-form">
                        @csrf
                        <button type="submit">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Keluar</span>
                        </button>
                    </form>
                @endif

            </nav>

        </div>
    @else
        @yield('content')
    @endauth

    @stack('scripts')
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('active');
        }
        function closeSidebar() {
            document.getElementById('sidebar').classList.remove('open');
            document.getElementById('sidebarOverlay').classList.remove('active');
        }

        // Topbar Notification Dropdown & Read Tracking
        function getNotifStorageKey() {
            const wrapper = document.querySelector('.notif-dropdown-wrapper');
            return (wrapper && wrapper.dataset.notifStorageKey) ? wrapper.dataset.notifStorageKey : 'sipala_notif_read';
        }

        function getReadNotifSet() {
            try {
                const raw = localStorage.getItem(getNotifStorageKey());
                const arr = raw ? JSON.parse(raw) : [];
                return new Set(Array.isArray(arr) ? arr : []);
            } catch (e) {
                return new Set();
            }
        }

        function saveReadNotifSet(readSet) {
            try {
                const arr = Array.from(readSet).slice(-150);
                localStorage.setItem(getNotifStorageKey(), JSON.stringify(arr));
            } catch (e) {}
        }

        function syncNotifReadState() {
            const readSet = getReadNotifSet();
            const currentUrl = window.location.href.split('?')[0].split('#')[0];
            let changed = false;
            let unreadCount = 0;

            document.querySelectorAll('.notif-item[data-notif-id]').forEach(function (item) {
                const id = item.dataset.notifId;
                const itemUrl = (item.dataset.notifUrl || '').split('?')[0];

                // Otomatis tandai dibaca jika pengguna sedang membuka halaman detail tiket tersebut
                if (itemUrl && itemUrl === currentUrl && !readSet.has(id)) {
                    readSet.add(id);
                    changed = true;
                }

                if (readSet.has(id)) {
                    item.classList.remove('unread');
                } else {
                    item.classList.add('unread');
                    unreadCount++;
                }
            });

            if (changed) {
                saveReadNotifSet(readSet);
            }

            const badge = document.getElementById('notifBadge');
            const pill = document.getElementById('notifUnreadPill');
            const btn = document.getElementById('notifDropdownBtn');
            const markBtn = document.getElementById('markAllNotifsBtn');

            if (badge) {
                badge.textContent = unreadCount;
                badge.style.display = unreadCount > 0 ? 'flex' : 'none';
            }
            if (pill) {
                pill.textContent = unreadCount + ' belum dibaca';
                pill.style.display = unreadCount > 0 ? 'inline-block' : 'none';
            }
            if (btn) {
                btn.classList.toggle('has-unread', unreadCount > 0);
            }
            if (markBtn) {
                markBtn.style.display = unreadCount > 0 ? 'inline-block' : 'none';
            }
        }

        function markNotifItemRead(notifId) {
            if (!notifId) return;
            const readSet = getReadNotifSet();
            readSet.add(notifId);
            saveReadNotifSet(readSet);
            syncNotifReadState();
        }

        function markAllNotifsRead(event) {
            if (event) event.stopPropagation();
            const readSet = getReadNotifSet();
            document.querySelectorAll('.notif-item[data-notif-id]').forEach(function (item) {
                if (item.dataset.notifId) {
                    readSet.add(item.dataset.notifId);
                }
            });
            saveReadNotifSet(readSet);
            syncNotifReadState();
        }

        function toggleNotifDropdown(event) {
            event.stopPropagation();
            const menu = document.getElementById('notifDropdownMenu');
            if (menu) {
                menu.classList.toggle('show');
            }
        }
        document.addEventListener('DOMContentLoaded', function() {
            syncNotifReadState();
            document.querySelectorAll('.ticket-chat-messages').forEach(function(el) {
                el.scrollTop = el.scrollHeight;
            });
        });
        document.addEventListener('click', function(e) {
            const wrapper = document.querySelector('.notif-dropdown-wrapper');
            const menu = document.getElementById('notifDropdownMenu');
            if (menu && wrapper && !wrapper.contains(e.target)) {
                menu.classList.remove('show');
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const menu = document.getElementById('notifDropdownMenu');
                if (menu) menu.classList.remove('show');
            }
        });
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        function syncAppCsrfToken() {
            fetch('{{ route('csrf.token') }}', {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store'
            })
            .then(function(res) { return res.ok ? res.json() : null; })
            .then(function(data) {
                if (data && data.token) {
                    document.querySelectorAll('input[name="_token"]').forEach(function(el) {
                        el.value = data.token;
                    });
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) meta.setAttribute('content', data.token);
                }
            })
            .catch(function() {});
        }
        window.addEventListener('focus', syncAppCsrfToken);
        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible') {
                syncAppCsrfToken();
            }
        });
    </script>
    @auth
        @php
            $sipalaTourPayload = [
                'userId' => $authUser?->id ?? 0,
                'userName' => $authUser?->nama ?? 'Pengguna',
                'roleName' => $authUser?->userType?->name ?? 'MAHASISWA',
                'roleLabel' => $authUser?->userType?->label ?? 'Pengguna',
                'pageKey' => $currentPageKey ?? 'unknown',
                'isDashboard' => request()->routeIs('dashboard'),
                'autoStart' => (bool) ($tourAutoStart ?? false),
                'muteAll' => (bool) ($tourMuteAll ?? false),
                'seenPages' => $tourSeenPages ?? [],
                'completeUrl' => url('/tour/complete'),
                'fallbackCompleteUrl' => url('/dashboard') . '?complete_tour=1',
                'dashboardTourUrl' => url('/dashboard') . '?tour=1',
            ];
        @endphp
        <script>
            window.SIPALA_TOUR_CONFIG = @json($sipalaTourPayload);
        </script>
        <script src="{{ asset('js/sipala-tour.js') }}?v=20261201v2"></script>
    @endauth
</body>
</html>
