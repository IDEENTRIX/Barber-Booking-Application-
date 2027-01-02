<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'BarberBook — The Fade')</title>
    <meta name="description" content="@yield('meta_description', 'Discover local barbershops by city and specialty. Drag to pick an open time, lock your chair with a transparent deposit, and get automatic SMS & email reminders.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:title" content="@yield('title', 'BarberBook — The Fade')">
    <meta property="og:description" content="@yield('meta_description', 'Book local barbershops online with transparent deposits and reminders.')">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta name="theme-color" content="#0B5FA5">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/images/icon-fade.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/fade-tokens.css">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('fade-theme');
                if (saved === 'dark' || saved === 'light') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
            } catch (e) {}
        })();
    </script>
    @stack('head')
    @livewireStyles
    <style>
        /* Semantic aliases mapped strictly to shared /css/fade-tokens.css ("The Fade") */
        :root {
            --paper: var(--fade-bg);
            --paper-deep: var(--fade-surface-subtle);
            --surface: var(--fade-surface);
            --ink: var(--fade-ink);
            --ink-soft: var(--fade-ink-muted);
            --ink-mute: var(--fade-ink-muted);
            --rule: var(--fade-border);
            --rule-strong: var(--fade-border-strong);
            --accent: var(--fade-primary);
            --accent-deep: var(--fade-danger);
            --forest: var(--fade-on-open-slot);
            --forest-bg: var(--fade-open-slot);
            --danger-bg: var(--fade-danger-surface);
            --font-display: var(--fade-font-display);
            --font-sans: var(--fade-font-body);
            --font-mono: var(--fade-font-body);
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: var(--font-sans);
            background: var(--paper);
            color: var(--ink);
            line-height: 1.5;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }
        .mono {
            font-family: var(--font-mono);
            font-variant-numeric: tabular-nums;
        }
        .serif {
            font-family: var(--font-display);
            font-weight: 400;
            letter-spacing: -0.02em;
        }
        .serif-italic { font-family: var(--font-display); font-style: italic; font-weight: 400; }
        a { color: inherit; transition: color 0.16s ease, opacity 0.16s ease; }

        .skip-link {
            position: absolute;
            left: -9999px;
            top: 0;
            background: var(--ink);
            color: var(--paper);
            font-weight: 600;
            padding: 10px 18px;
            z-index: 200;
        }
        .skip-link:focus { left: 0; top: 0; }

        .container { max-width: 1220px; margin: 0 auto; padding: 0 28px; }

        /* Editorial Top Bar */
        header.site-header {
            position: sticky;
            top: 0;
            z-index: 50;
            background: var(--fade-bg);
            border-bottom: 1px solid var(--fade-border);
        }
        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            min-height: 72px;
            padding: 10px 0;
            flex-wrap: wrap;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--ink);
            flex-shrink: 0;
        }
        .brand-dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: var(--accent);
            display: inline-block;
            flex-shrink: 0;
        }
        .brand-word {
            font-family: var(--font-display);
            font-size: 1.75rem;
            line-height: 1;
            letter-spacing: -0.02em;
        }
        .brand-tag {
            font-family: var(--font-mono);
            font-size: 0.64rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--ink-mute);
            border-left: 1px solid var(--rule-strong);
            padding-left: 10px;
            line-height: 1.1;
        }
        nav.main-nav {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        nav.main-nav form.nav-logout-form {
            display: inline-flex;
            align-items: center;
            margin: 0;
            padding: 0;
        }
        nav.main-nav a,
        nav.main-nav button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 36px;
            color: var(--ink-soft);
            text-decoration: none;
            font-size: 0.84rem;
            font-weight: 500;
            line-height: 1;
            background: transparent;
            border: 1px solid transparent;
            cursor: pointer;
            padding: 0 12px;
            border-radius: 0;
            font-family: var(--font-sans);
            letter-spacing: 0.01em;
            white-space: nowrap;
            transition: color 0.16s ease, background 0.16s ease, border-color 0.16s ease;
        }
        nav.main-nav a:hover,
        nav.main-nav button:hover {
            color: var(--ink);
            background: rgba(18, 17, 15, 0.05);
        }
        nav.main-nav a.is-active {
            color: var(--ink);
            font-weight: 600;
            border-bottom: 2px solid var(--accent);
        }
        nav.main-nav a.nav-pill {
            border-color: var(--ink);
            color: var(--ink);
            font-weight: 600;
            background: var(--surface);
            margin-left: 4px;
        }
        nav.main-nav a.nav-pill:hover {
            background: var(--ink);
            color: var(--paper);
            border-color: var(--ink);
        }
        nav.main-nav a.nav-solid {
            background: var(--ink);
            color: var(--paper);
            border-color: var(--ink);
            font-weight: 600;
            margin-left: 4px;
        }
        nav.main-nav a.nav-solid:hover {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        nav.main-nav button.nav-signout {
            color: var(--ink-mute);
            border-color: transparent;
            margin-left: 2px;
        }
        nav.main-nav button.nav-signout:hover {
            color: var(--accent-deep);
            background: var(--danger-bg);
            border-color: rgba(200, 75, 49, 0.35);
        }
        .nav-role-chip {
            display: inline-flex;
            align-items: center;
            height: 22px;
            padding: 0 7px;
            font-family: var(--font-mono);
            font-size: 0.62rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--fade-ink-muted);
            border: 1px solid var(--fade-border);
            background: var(--fade-surface-subtle);
            white-space: nowrap;
        }
        /* Profile avatar circle & dropdown menu */
        .profile-menu {
            position: relative;
            display: inline-flex;
            align-items: center;
            margin-left: 6px;
        }
        nav.main-nav button.avatar-trigger {
            width: 42px;
            height: 42px;
            min-height: 42px;
            padding: 0;
            border-radius: 9999px;
            background: var(--fade-primary);
            color: #ffffff;
            border: 2px solid transparent;
            font-family: var(--font-sans);
            font-size: 0.85rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.14s ease, border-color 0.14s ease, box-shadow 0.14s ease;
        }
        nav.main-nav button.avatar-trigger:hover,
        nav.main-nav button.avatar-trigger[aria-expanded="true"] {
            background: var(--fade-primary);
            color: #ffffff;
            border-color: var(--fade-ink);
            box-shadow: 0 0 0 2px var(--fade-bg), 0 0 0 4px var(--fade-primary);
        }
        .profile-dropdown {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 276px;
            max-width: calc(100vw - 32px);
            background: var(--fade-surface);
            border: 1px solid var(--fade-border-strong);
            border-radius: 4px;
            box-shadow: 0 12px 28px rgba(20, 33, 43, 0.14);
            z-index: 120;
            overflow: hidden;
        }
        .profile-dropdown[hidden] { display: none; }
        .profile-dd-head {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            background: var(--fade-surface-subtle);
            border-bottom: 1px solid var(--fade-border);
        }
        .profile-dd-avatar {
            width: 44px;
            height: 44px;
            border-radius: 9999px;
            background: var(--fade-primary);
            color: #ffffff;
            font-size: 0.92rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .profile-dd-meta { min-width: 0; flex: 1; }
        .profile-dd-name {
            font-size: 0.94rem;
            font-weight: 700;
            color: var(--fade-ink);
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .profile-dd-line {
            font-size: 0.78rem;
            color: var(--fade-ink-muted);
            line-height: 1.35;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .profile-dd-role {
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .profile-dd-links {
            padding: 6px 0;
            display: flex;
            flex-direction: column;
        }
        nav.main-nav .profile-dd-links a {
            height: auto;
            min-height: 42px;
            padding: 9px 16px;
            border: 0;
            justify-content: flex-start;
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--fade-ink);
            text-decoration: none;
        }
        nav.main-nav .profile-dd-links a:hover {
            background: var(--fade-surface-subtle);
            color: var(--fade-primary);
        }
        .profile-dd-footer {
            border-top: 1px solid var(--fade-border);
            padding: 6px;
        }
        nav.main-nav button.profile-dd-logout {
            width: 100%;
            min-height: 42px;
            padding: 9px 12px;
            justify-content: flex-start;
            border: 0;
            border-radius: 3px;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--fade-danger);
            background: transparent;
            cursor: pointer;
        }
        nav.main-nav button.profile-dd-logout:hover {
            background: var(--fade-danger-surface);
            color: var(--fade-danger);
        }

        main { padding: 36px 0 88px; min-height: 74vh; }

        /* Editorial Split Hero */
        .atelier-hero {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(0, 0.9fr);
            gap: 44px;
            align-items: center;
            padding-bottom: 44px;
        }
        .eyebrow {
            font-family: var(--font-mono);
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--accent);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
        }
        .eyebrow::before {
            content: "";
            width: 24px;
            height: 1px;
            background: var(--accent);
            display: inline-block;
        }
        .atelier-hero h1 {
            font-family: var(--font-display);
            font-weight: 400;
            font-size: clamp(3rem, 5.6vw, 5rem);
            line-height: 0.96;
            letter-spacing: -0.025em;
            margin: 0 0 22px;
        }
        .atelier-hero h1 em {
            font-style: italic;
            color: var(--accent);
        }
        .hero-lead {
            font-size: 1.05rem;
            color: var(--ink-soft);
            max-width: 520px;
            margin: 0 0 28px;
        }
        .hero-metrics {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            padding-top: 26px;
            margin-top: 30px;
            border-top: 1px solid var(--rule);
            max-width: 520px;
        }
        .metric-val {
            font-family: var(--font-display);
            font-size: 2rem;
            line-height: 1;
            color: var(--ink);
        }
        .metric-lbl {
            font-family: var(--font-mono);
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--ink-mute);
            margin-top: 6px;
        }
        .hero-media-wrap {
            position: relative;
        }
        .hero-frame {
            aspect-ratio: 4 / 5;
            width: 100%;
            border: 1px solid var(--rule-strong);
            overflow: hidden;
            background:
                url('/images/editorial-hero.jpg') center/cover no-repeat,
                linear-gradient(160deg, #ded7c8, #b8ad99);
            position: relative;
        }
        .hero-ticket {
            position: absolute;
            left: -24px;
            bottom: 24px;
            background: var(--surface);
            border: 1px solid var(--ink);
            padding: 16px 20px;
            min-width: 240px;
            text-decoration: none;
            display: block;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 8px 8px 0 var(--ink);
        }
        .hero-ticket:hover {
            transform: translate(-2px, -2px);
            box-shadow: 11px 11px 0 var(--accent);
        }
        .ticket-kicker {
            font-family: var(--font-mono);
            font-size: 0.66rem;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--accent);
        }
        .ticket-name {
            font-family: var(--font-display);
            font-size: 1.4rem;
            line-height: 1.1;
            margin: 4px 0 4px;
            color: var(--ink);
        }
        .ticket-meta {
            font-family: var(--font-mono);
            font-size: 0.72rem;
            color: var(--ink-mute);
        }

        /* Editorial Marquee Ticker */
        .ticker {
            border-top: 1px solid var(--ink);
            border-bottom: 1px solid var(--ink);
            overflow: hidden;
            white-space: nowrap;
            padding: 12px 0;
            margin: 12px 0 56px;
            background: var(--paper-deep);
        }
        .ticker-track {
            display: inline-block;
            font-family: var(--font-mono);
            font-size: 0.74rem;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--ink);
            animation: marquee 34s linear infinite;
        }
        .ticker-track span { margin: 0 22px; }
        .ticker-track b { color: var(--accent); font-weight: 400; }
        @keyframes marquee {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }

        /* 3-Step Process Strip */
        .process-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            border-top: 1px solid var(--rule-strong);
            border-bottom: 1px solid var(--rule-strong);
            margin-bottom: 60px;
        }
        .process-cell {
            padding: 26px 24px 28px 0;
            border-right: 1px solid var(--rule);
        }
        .process-cell + .process-cell { padding-left: 24px; }
        .process-cell:last-child { border-right: 0; padding-right: 0; }
        .process-num {
            font-family: var(--font-mono);
            font-size: 0.72rem;
            color: var(--accent);
            letter-spacing: 0.1em;
            margin-bottom: 10px;
        }
        .process-title {
            font-family: var(--font-display);
            font-size: 1.55rem;
            margin: 0 0 6px;
        }
        .process-desc {
            margin: 0;
            font-size: 0.9rem;
            color: var(--ink-soft);
        }

        /* Section Head */
        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            flex-wrap: wrap;
            padding-bottom: 18px;
            border-bottom: 1px solid var(--ink);
            margin-bottom: 24px;
        }
        .section-head h2 {
            font-family: var(--font-display);
            font-weight: 400;
            font-size: clamp(2rem, 3.6vw, 2.8rem);
            margin: 0;
            line-height: 1;
        }

        /* Cards & Shop Gallery */
        .card {
            background: var(--surface);
            border: 1px solid var(--rule-strong);
            padding: 26px;
        }
        .grid {
            display: grid;
            gap: 24px;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        }
        .shop-card {
            background: var(--surface);
            border: 1px solid var(--rule-strong);
            display: flex;
            flex-direction: column;
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }
        .shop-card:hover {
            transform: translate(-3px, -3px);
            box-shadow: 9px 9px 0 var(--ink);
        }
        .shop-card-img {
            aspect-ratio: 16 / 10;
            background:
                url('/images/atelier-station.jpg') center/cover no-repeat,
                linear-gradient(135deg, #dcd5c6, #bfb5a2);
            border-bottom: 1px solid var(--rule);
            padding: 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .shop-card-body {
            padding: 20px 22px 22px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        .card-foot {
            margin-top: auto;
            padding-top: 16px;
            border-top: 1px solid var(--rule);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
            padding: 0 22px;
            border: 1px solid var(--ink);
            font-weight: 600;
            font-size: 0.88rem;
            letter-spacing: 0.02em;
            cursor: pointer;
            text-decoration: none;
            font-family: var(--font-sans);
            transition: all 0.16s ease;
        }
        .btn-primary {
            background: var(--ink);
            color: var(--paper);
            border-color: var(--ink);
        }
        .btn-primary:hover {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .btn-primary:disabled { opacity: 0.4; cursor: not-allowed; }
        .btn-outline {
            background: transparent;
            color: var(--ink);
            border-color: var(--rule-strong);
        }
        .btn-outline:hover {
            border-color: var(--ink);
            background: var(--ink);
            color: var(--paper);
        }
        .btn-danger {
            background: transparent;
            color: var(--accent-deep);
            border-color: rgba(200, 75, 49, 0.5);
        }
        .btn-danger:hover {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }

        /* Form Elements */
        label {
            display: block;
            font-family: var(--font-mono);
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--ink-mute);
            margin-bottom: 6px;
        }
        input[type="text"], input[type="email"], input[type="password"], input[type="date"], input[type="datetime-local"], input[type="tel"], select, textarea {
            width: 100%;
            min-height: 46px;
            padding: 10px 14px;
            border: 1px solid var(--rule-strong);
            font-size: 0.94rem;
            background: var(--surface);
            color: var(--ink);
            font-family: var(--font-sans);
            border-radius: 0;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 2px rgba(200, 75, 49, 0.16);
        }

        /* Chips & Tags */
        .tag-mono {
            font-family: var(--font-mono);
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 4px 10px;
            background: rgba(255, 255, 255, 0.92);
            color: var(--ink);
            border: 1px solid var(--ink);
        }
        .chip {
            display: inline-flex;
            align-items: center;
            min-height: 30px;
            padding: 4px 11px;
            font-family: var(--fade-font-body);
            font-size: 0.78rem;
            font-weight: 500;
            letter-spacing: 0.01em;
            background: var(--fade-surface-subtle);
            color: var(--fade-ink);
            border: 1px solid var(--fade-border);
            border-radius: var(--fade-radius-sm);
            margin: 0 6px 6px 0;
            cursor: pointer;
            transition: border-color 0.15s ease, background 0.15s ease;
        }
        .chip:hover { border-color: var(--fade-border-strong); color: var(--fade-ink); }
        .chip-active {
            background: var(--fade-open-slot);
            color: var(--fade-on-open-slot);
            border-color: var(--fade-border-strong);
            font-weight: 600;
        }
        .status-pill {
            font-family: var(--font-mono);
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            font-size: 0.68rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            background: var(--paper-deep);
            color: var(--ink);
            border: 1px solid var(--rule-strong);
        }
        .status-pill.is-booked, .status-pill.is-confirmed, .status-pill.is-completed {
            background: var(--forest-bg);
            color: var(--forest);
            border-color: rgba(29, 60, 52, 0.35);
        }
        .status-pill.is-cancelled, .status-pill.is-expired {
            background: var(--danger-bg);
            color: var(--accent-deep);
            border-color: rgba(200, 75, 49, 0.4);
        }

        /* Dotted Atelier Service Menu */
        .menu-row {
            display: flex;
            align-items: baseline;
            gap: 10px;
            padding: 16px 0;
            border-bottom: 1px solid var(--rule);
        }
        .menu-leader {
            flex: 1;
            border-bottom: 1px dotted var(--rule-strong);
            min-width: 18px;
        }

        /* Appointment Pass (Booking Card) */
        .pass-card {
            background: var(--surface);
            border: 1px solid var(--ink);
            box-shadow: 10px 10px 0 var(--paper-deep), 10px 10px 0 1px var(--ink);
            padding: 26px;
        }
        .pass-head {
            border-bottom: 1px dashed var(--rule-strong);
            padding-bottom: 16px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }
        .step-label {
            font-family: var(--font-mono);
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--accent);
            margin-bottom: 8px;
            display: block;
        }

        input.fade-range {
            -webkit-appearance: none;
            appearance: none;
            width: 100%;
            height: 50px;
            min-height: 50px;
            padding: 0;
            margin: 0;
            border: 0;
            background: transparent;
            cursor: pointer;
        }
        input.fade-range:focus-visible {
            outline: 3px solid var(--fade-focus-ring);
            outline-offset: 2px;
        }
        input.fade-range::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 24px;
            height: 50px;
            background: var(--fade-primary);
            border: 2px solid var(--fade-bg);
            border-radius: var(--fade-radius-xs);
        }
        input.fade-range::-moz-range-thumb {
            width: 24px;
            height: 50px;
            background: var(--fade-primary);
            border: 2px solid var(--fade-bg);
            border-radius: var(--fade-radius-xs);
        }

        /* Alerts */
        .alert { padding: 14px 18px; border: 1px solid; margin-bottom: 18px; font-size: 0.9rem; }
        .alert-error { background: var(--danger-bg); color: var(--accent-deep); border-color: var(--accent); }
        .alert-success { background: var(--forest-bg); color: var(--forest); border-color: var(--forest); }
        .muted { color: var(--ink-mute); }

        /* Footer */
        footer.site-footer {
            border-top: 1px solid var(--ink);
            background: var(--ink);
            color: #d6d2c8;
            padding: 40px 0;
        }
        .footer-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        .footer-links { display: flex; gap: 22px; flex-wrap: wrap; }
        .footer-links a {
            font-family: var(--font-mono);
            font-size: 0.74rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #d6d2c8;
            text-decoration: none;
        }
        .footer-links a:hover { color: var(--accent); }

        @media (max-width: 900px) {
            .atelier-hero { grid-template-columns: 1fr; gap: 32px; }
            .hero-ticket { left: 16px; bottom: 16px; }
            .process-strip { grid-template-columns: 1fr; }
            .process-cell, .process-cell + .process-cell {
                padding: 20px 0;
                border-right: 0;
                border-bottom: 1px solid var(--rule);
            }
            .process-cell:last-child { border-bottom: 0; }
            .brand-tag { display: none; }
        }
    </style>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('shops.index') }}">
                <span class="brand-dot" aria-hidden="true"></span>
                <span class="brand-word">BarberBook</span>
                <span class="brand-tag">The Fade</span>
            </a>
            <nav class="main-nav" aria-label="Main navigation">
                <a href="{{ route('shops.index') }}" class="{{ request()->routeIs('shops.*') ? 'is-active' : '' }}">Directory</a>
                @auth('web')
                    @php
                        $navUser = auth('web')->user();
                        $nameParts = preg_split('/\s+/', trim($navUser->name)) ?: [];
                        $initials = count($nameParts) >= 2
                            ? strtoupper(mb_substr($nameParts[0], 0, 1).mb_substr($nameParts[count($nameParts) - 1], 0, 1))
                            : strtoupper(mb_substr(trim($navUser->name), 0, 2));
                    @endphp
                    <a href="{{ route('web.bookings') }}" class="{{ request()->routeIs('web.bookings*') ? 'is-active' : '' }}">My Bookings</a>
                    <a href="{{ route('web.payments') }}" class="{{ request()->routeIs('web.payments*') ? 'is-active' : '' }}">Payments</a>
                    <button type="button" id="fade-theme-toggle" class="nav-pill" aria-label="Toggle light or dark mode" onclick="(function(b){var r=document.documentElement;var n=r.getAttribute('data-theme')==='dark'?'light':'dark';r.setAttribute('data-theme',n);try{localStorage.setItem('fade-theme',n);}catch(e){}b.textContent=n==='dark'?'Light':'Dark';})(this)">Dark</button>
                    <div class="profile-menu" data-profile-menu>
                        <button
                            type="button"
                            class="avatar-trigger"
                            id="profile-menu-button"
                            aria-label="Open profile menu for {{ $navUser->name }}"
                            aria-haspopup="menu"
                            aria-expanded="false"
                            aria-controls="profile-menu-panel"
                            title="{{ $navUser->name }} ({{ $navUser->email }})"
                        >{{ $initials }}</button>
                        <div class="profile-dropdown" id="profile-menu-panel" role="menu" aria-labelledby="profile-menu-button" hidden>
                            <div class="profile-dd-head">
                                <div class="profile-dd-avatar" aria-hidden="true">{{ $initials }}</div>
                                <div class="profile-dd-meta">
                                    <div class="profile-dd-name">{{ $navUser->name }}</div>
                                    <div class="profile-dd-line">{{ $navUser->email }}</div>
                                    @if($navUser->phone_e164)
                                        <div class="profile-dd-line">{{ $navUser->phone_e164 }}</div>
                                    @endif
                                    <div class="profile-dd-role">
                                        <span class="nav-role-chip">{{ $navUser->role->label() }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="profile-dd-links">
                                <a href="{{ route('web.bookings') }}" role="menuitem">My Bookings</a>
                                <a href="{{ route('web.payments') }}" role="menuitem">Payments &amp; Deposits</a>
                                <a href="{{ route('web.account') }}" role="menuitem">Account Settings</a>
                                @if($navUser->role->canAccessBarberDashboard())
                                    <a href="/barber" role="menuitem">Barber Studio</a>
                                @endif
                                @if($navUser->isAdmin())
                                    <a href="/admin" role="menuitem">Admin Dashboard</a>
                                @endif
                            </div>
                            <div class="profile-dd-footer">
                                <form method="POST" action="{{ route('web.logout') }}">
                                    @csrf
                                    <button type="submit" class="profile-dd-logout" role="menuitem">Sign out / Log out</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ route('web.login') }}" class="{{ request()->routeIs('web.login') ? 'is-active' : '' }}">Client Login</a>
                    <a class="nav-pill" href="/barber/login">Barber Studio</a>
                    <a href="/admin/login">Admin</a>
                    <a class="nav-solid" href="{{ route('web.register') }}">Join Free</a>
                    <button type="button" id="fade-theme-toggle" class="nav-pill" aria-label="Toggle light or dark mode" onclick="(function(b){var r=document.documentElement;var n=r.getAttribute('data-theme')==='dark'?'light':'dark';r.setAttribute('data-theme',n);try{localStorage.setItem('fade-theme',n);}catch(e){}b.textContent=n==='dark'?'Light':'Dark';})(this)">Dark</button>
                @endauth
            </nav>
        </div>
    </header>

    <main id="main-content" class="container">
        @if(session('status'))
            <div class="alert alert-success" role="status" aria-live="polite">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>
                <div class="serif" style="font-size: 1.8rem; color: #f4f1ea; line-height: 1;">BarberBook</div>
                <div class="mono" style="font-size: 0.7rem; letter-spacing: 0.1em; color: #9c968b; margin-top: 6px;">
                    &copy; {{ date('Y') }} · CRAFT-FIRST BARBERSHOP BOOKING
                </div>
            </div>
            <div class="footer-links">
                <a href="{{ route('shops.index') }}">Directory</a>
                <a href="/barber/login">For Barbers</a>
                <a href="/admin/login">Admin</a>
                <a href="{{ route('web.login') }}">Client Login</a>
                <a href="{{ route('legal.privacy') }}">Privacy</a>
                <a href="{{ route('legal.terms') }}">Terms</a>
                <a href="{{ route('legal.refund') }}">Refund Policy</a>
            </div>
        </div>
    </footer>

    @livewireScripts
    <script>
        (function () {
            var btn = document.getElementById('fade-theme-toggle');
            if (btn) {
                btn.textContent = document.documentElement.getAttribute('data-theme') === 'dark' ? 'Light' : 'Dark';
            }

            var menuRoot = document.querySelector('[data-profile-menu]');
            if (menuRoot) {
                var trigger = document.getElementById('profile-menu-button');
                var panel = document.getElementById('profile-menu-panel');
                if (trigger && panel) {
                    function setOpen(open) {
                        panel.hidden = !open;
                        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
                    }
                    trigger.addEventListener('click', function (e) {
                        e.stopPropagation();
                        setOpen(panel.hidden);
                    });
                    document.addEventListener('click', function (e) {
                        if (!panel.hidden && !menuRoot.contains(e.target)) {
                            setOpen(false);
                        }
                    });
                    document.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape' && !panel.hidden) {
                            setOpen(false);
                            trigger.focus();
                        }
                    });
                }
            }
        })();
    </script>
</body>
</html>
