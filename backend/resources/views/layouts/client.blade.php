<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'BarberBook — Precision Grooming, Booked Effortlessly')</title>
    <meta name="description" content="@yield('meta_description', 'Discover premier local barbershops by city and specialty. Reserve a chair online, pay a transparent no-show deposit, and receive automatic SMS & email reminders.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:title" content="@yield('title', 'BarberBook — Precision Grooming, Booked Effortlessly')">
    <meta property="og:description" content="@yield('meta_description', 'Discover premier local barbershops and book your next cut online.')">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @stack('head')
    @livewireStyles
    <style>
        :root {
            --bg: #0b0b0e;
            --bg-elevated: #121216;
            --surface: #17171d;
            --surface-hover: #1e1e26;
            --border: rgba(255, 255, 255, 0.09);
            --border-gold: rgba(212, 175, 106, 0.42);
            --text: #f5f5f4;
            --muted: #a1a1aa;
            --accent: #d4af6a;
            --accent-hover: #e5c483;
            --accent-ink: #12100a;
            --danger: #f87171;
            --danger-bg: rgba(239, 68, 68, 0.12);
            --success: #34d399;
            --success-bg: rgba(16, 185, 129, 0.12);
            --font-display: "Playfair Display", Georgia, serif;
            --font-sans: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --radius: 16px;
            --radius-sm: 10px;
            --shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: var(--font-sans);
            background:
                radial-gradient(circle at 85% 0%, rgba(212, 175, 106, 0.08), transparent 40%),
                radial-gradient(circle at 10% 20%, rgba(212, 175, 106, 0.05), transparent 35%),
                var(--bg);
            color: var(--text);
            line-height: 1.55;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, .serif { font-family: var(--font-display); letter-spacing: -0.015em; }
        a { color: var(--accent); transition: color 0.18s ease; }
        a:hover { color: var(--accent-hover); }
        .skip-link {
            position: absolute;
            left: -9999px;
            top: 0;
            background: var(--accent);
            color: var(--accent-ink);
            font-weight: 700;
            padding: 10px 18px;
            z-index: 200;
            border-radius: 0 0 8px 0;
        }
        .skip-link:focus { left: 0; top: 0; }
        .container { max-width: 1140px; margin: 0 auto; padding: 0 24px; }

        /* Glass Header */
        header.site-header {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(11, 11, 14, 0.78);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--border);
        }
        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 0;
            flex-wrap: wrap;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-family: var(--font-display);
            font-weight: 700;
            font-size: 1.35rem;
            color: var(--text);
            text-decoration: none;
            letter-spacing: 0.01em;
        }
        .brand-mark {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: linear-gradient(135deg, #e5c483, #b58d46);
            color: var(--accent-ink);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-family: var(--font-sans);
            font-weight: 800;
            font-size: 0.95rem;
            box-shadow: 0 6px 20px rgba(212, 175, 106, 0.28);
        }
        nav.main-nav { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        nav.main-nav a, nav.main-nav button {
            color: #d4d4d8;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            background: transparent;
            border: 1px solid transparent;
            cursor: pointer;
            padding: 8px 14px;
            border-radius: 999px;
            transition: all 0.18s ease;
            font-family: var(--font-sans);
        }
        nav.main-nav a:hover, nav.main-nav button:hover {
            color: var(--text);
            background: rgba(255, 255, 255, 0.06);
        }
        nav.main-nav a.nav-cta {
            background: linear-gradient(135deg, #e5c483, #c49b52);
            color: var(--accent-ink);
            font-weight: 700;
        }
        nav.main-nav a.nav-cta:hover {
            filter: brightness(1.06);
            color: var(--accent-ink);
        }
        nav.main-nav a.nav-ghost-gold {
            border-color: var(--border-gold);
            color: var(--accent);
        }
        nav.main-nav a.nav-ghost-gold:hover {
            background: rgba(212, 175, 106, 0.1);
            color: var(--accent-hover);
        }

        main { padding: 28px 0 72px; min-height: 72vh; }

        /* Hero */
        .hero {
            position: relative;
            overflow: hidden;
            border-radius: 24px;
            border: 1px solid var(--border);
            background:
                linear-gradient(105deg, rgba(11, 11, 14, 0.94) 0%, rgba(11, 11, 14, 0.78) 52%, rgba(11, 11, 14, 0.42) 100%),
                url('/images/hero-barber.jpg') center/cover no-repeat,
                linear-gradient(135deg, #1b1710 0%, #0d0d11 100%);
            padding: 58px 44px;
            margin-bottom: 32px;
            box-shadow: var(--shadow);
        }
        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--accent);
            border: 1px solid var(--border-gold);
            background: rgba(212, 175, 106, 0.08);
            padding: 6px 14px;
            border-radius: 999px;
            margin-bottom: 18px;
        }
        .hero h1 {
            margin: 0 0 14px;
            font-size: clamp(2.1rem, 4.4vw, 3.45rem);
            line-height: 1.08;
            max-width: 650px;
            color: #fafaf9;
        }
        .hero p {
            margin: 0 0 26px;
            max-width: 560px;
            font-size: 1.05rem;
            color: #d4d4d8;
        }
        .hero-trust {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 26px;
            padding-top: 22px;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            font-size: 0.875rem;
            color: #d4d4d8;
        }
        .hero-trust span { display: inline-flex; align-items: center; gap: 8px; }
        .dot-gold {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: var(--accent);
            display: inline-block;
        }

        /* Cards & Grids */
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }
        .card-hover:hover {
            border-color: var(--border-gold);
            transform: translateY(-3px);
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.45);
        }
        .shop-card {
            padding: 0;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .shop-card-media {
            height: 186px;
            background:
                linear-gradient(to top, rgba(23, 23, 29, 0.92), rgba(23, 23, 29, 0.12)),
                url('/images/shop-fade.jpg') center/cover no-repeat,
                linear-gradient(135deg, #272219, #151519);
            position: relative;
            padding: 14px;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
        }
        .shop-card-body { padding: 18px 20px 20px; display: flex; flex-direction: column; flex: 1; }
        .grid { display: grid; gap: 20px; grid-template-columns: repeat(auto-fill, minmax(310px, 1fr)); }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
            padding: 0 20px;
            border-radius: 10px;
            border: 1px solid transparent;
            font-weight: 600;
            font-size: 0.92rem;
            cursor: pointer;
            text-decoration: none;
            font-family: var(--font-sans);
            transition: all 0.18s ease;
        }
        .btn-primary {
            background: linear-gradient(135deg, #e5c483, #c49b52);
            color: var(--accent-ink);
            font-weight: 700;
        }
        .btn-primary:hover {
            filter: brightness(1.06);
            color: var(--accent-ink);
            transform: translateY(-1px);
        }
        .btn-primary:disabled { opacity: 0.45; cursor: not-allowed; transform: none; }
        .btn-outline {
            background: rgba(255, 255, 255, 0.03);
            color: var(--text);
            border-color: var(--border);
        }
        .btn-outline:hover {
            border-color: var(--border-gold);
            background: rgba(212, 175, 106, 0.08);
            color: var(--accent-hover);
        }
        .btn-danger {
            background: rgba(239, 68, 68, 0.16);
            color: #fca5a5;
            border-color: rgba(239, 68, 68, 0.4);
        }
        .btn-danger:hover { background: rgba(239, 68, 68, 0.28); color: #fff; }

        /* Forms */
        label {
            display: block;
            font-weight: 600;
            font-size: 0.84rem;
            color: #d4d4d8;
            margin-bottom: 6px;
            letter-spacing: 0.02em;
        }
        input[type="text"], input[type="email"], input[type="password"], input[type="date"], input[type="tel"], select, textarea {
            width: 100%;
            min-height: 46px;
            padding: 10px 14px;
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            font-size: 0.95rem;
            background: var(--bg-elevated);
            color: var(--text);
            font-family: var(--font-sans);
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(212, 175, 106, 0.18);
        }
        input::placeholder, textarea::placeholder { color: #71717a; }
        input[type="date"] { color-scheme: dark; }

        /* Badges & Chips */
        .chip {
            display: inline-flex;
            align-items: center;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.06);
            color: #e4e4e7;
            border: 1px solid var(--border);
            margin: 0 6px 6px 0;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .chip:hover { border-color: var(--border-gold); color: var(--accent); }
        .chip-active {
            background: rgba(212, 175, 106, 0.18);
            color: var(--accent-hover);
            border-color: var(--border-gold);
        }
        .badge-city {
            background: rgba(11, 11, 14, 0.78);
            backdrop-filter: blur(8px);
            color: var(--text);
            border: 1px solid rgba(255, 255, 255, 0.14);
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            background: rgba(212, 175, 106, 0.14);
            color: var(--accent);
            border: 1px solid rgba(212, 175, 106, 0.3);
        }
        .status-pill.is-cancelled, .status-pill.is-expired {
            background: rgba(239, 68, 68, 0.12);
            color: #fca5a5;
            border-color: rgba(239, 68, 68, 0.28);
        }
        .status-pill.is-completed, .status-pill.is-confirmed, .status-pill.is-booked {
            background: rgba(16, 185, 129, 0.12);
            color: #6ee7b7;
            border-color: rgba(16, 185, 129, 0.28);
        }

        /* Alerts */
        .alert { padding: 14px 18px; border-radius: var(--radius-sm); margin-bottom: 18px; font-size: 0.92rem; }
        .alert-error { background: var(--danger-bg); color: #fecaca; border: 1px solid rgba(239, 68, 68, 0.35); }
        .alert-success { background: var(--success-bg); color: #a7f3d0; border: 1px solid rgba(16, 185, 129, 0.35); }

        .muted { color: var(--muted); }
        .step-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.09em;
            color: var(--accent);
            margin-bottom: 8px;
        }
        .step-num {
            width: 22px;
            height: 22px;
            border-radius: 999px;
            background: rgba(212, 175, 106, 0.16);
            border: 1px solid var(--border-gold);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
        }

        /* Footer */
        footer.site-footer {
            border-top: 1px solid var(--border);
            background: #08080a;
            padding: 32px 0;
            font-size: 0.875rem;
            color: var(--muted);
        }
        .footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }
        .footer-links { display: flex; gap: 18px; flex-wrap: wrap; }
        .footer-links a { color: var(--muted); text-decoration: none; }
        .footer-links a:hover { color: var(--accent); }

        @media (max-width: 640px) {
            .hero { padding: 36px 24px; }
            .container { padding: 0 16px; }
        }
    </style>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('shops.index') }}">
                <span class="brand-mark" aria-hidden="true">BB</span>
                <span>BarberBook</span>
            </a>
            <nav class="main-nav" aria-label="Main navigation">
                <a href="{{ route('shops.index') }}">Explore Shops</a>
                @auth
                    <a href="{{ route('web.bookings') }}">My Bookings</a>
                    <a href="{{ route('web.account') }}">Account</a>
                    @if(auth()->user()->role->canAccessBarberDashboard())
                        <a class="nav-ghost-gold" href="/barber">Barber Dashboard</a>
                    @endif
                    @if(auth()->user()->isAdmin())
                        <a class="nav-ghost-gold" href="/admin">Admin Dashboard</a>
                    @endif
                    <form method="POST" action="{{ route('web.logout') }}" style="display:inline;">
                        @csrf
                        <button type="submit">Sign out</button>
                    </form>
                @else
                    <a href="{{ route('web.login') }}">Client Login</a>
                    <a class="nav-ghost-gold" href="/barber/login">Barber Dashboard</a>
                    <a href="/admin/login">Admin Dashboard</a>
                    <a class="nav-cta" href="{{ route('web.register') }}">Create Account</a>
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
                <strong class="serif" style="color: var(--text); font-size: 1.05rem;">BarberBook</strong>
                <span style="margin-left: 10px;">&copy; {{ date('Y') }} · Precision barbershop booking</span>
            </div>
            <div class="footer-links">
                <a href="{{ route('shops.index') }}">Explore</a>
                <a href="/barber/login">Barber Portal</a>
                <a href="/admin/login">Admin</a>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
