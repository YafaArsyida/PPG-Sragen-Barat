<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <title>@yield('title', 'Portal Generus') | TemanGenerus</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal Generus TemanGenerus" />
    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.ico') }}">

    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/custom.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/libs/alertifyjs/build/css/alertify.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/libs/alertifyjs/build/css/themes/default.min.css') }}" rel="stylesheet" type="text/css" />

    <style>
        :root {
            --portal-bg: #f4f6fb;
            --portal-border: #e8edf5;
            --portal-primary: #405189;
            --portal-primary-soft: rgba(64, 81, 137, .1);
            --portal-success: #0ab39c;
            --portal-text-muted: #878a99;
        }

        body.portal-body {
            background-color: var(--portal-bg);
            color: #212529;
            padding-bottom: 5rem;
        }

        .portal-top-header {
            background-color: #fff;
            border-bottom: 1px solid var(--portal-border);
            box-shadow: 0 2px 10px rgba(15, 23, 42, .04);
        }

        .portal-brand-logo {
            height: 30px;
            width: auto;
        }

        .portal-nav-link {
            border-radius: 999px;
            color: var(--portal-text-muted);
            font-size: .8125rem;
            font-weight: 500;
            padding: .5rem .9rem;
            text-decoration: none;
            transition: background-color .15s ease, color .15s ease;
            white-space: nowrap;
        }

        .portal-nav-link i {
            font-size: 1rem;
        }

        .portal-nav-link:hover {
            background-color: rgba(64, 81, 137, .06);
            color: var(--portal-primary);
        }

        .portal-nav-link.active {
            background-color: var(--portal-primary-soft);
            color: var(--portal-primary);
            font-weight: 600;
        }

        .portal-bottom-nav {
            background-color: rgba(255, 255, 255, .98);
            border-top: 1px solid var(--portal-border);
            bottom: 0;
            box-shadow: 0 -4px 18px rgba(15, 23, 42, .08);
            left: 0;
            padding-bottom: env(safe-area-inset-bottom);
            position: fixed;
            right: 0;
            z-index: 1030;
        }

        .portal-bottom-nav a {
            color: #8a94a6;
            font-size: .68rem;
            font-weight: 500;
            line-height: 1.1;
            padding: .6rem .25rem;
            text-decoration: none;
            transition: color .15s ease;
        }

        .portal-bottom-nav a i {
            display: block;
            font-size: 1.3rem;
            margin-bottom: .15rem;
        }

        .portal-bottom-nav a.active {
            color: var(--portal-primary);
            font-weight: 600;
        }

        .portal-bottom-nav a.active i {
            transform: translateY(-1px);
        }

        .portal-icon-btn {
            align-items: center;
            display: inline-flex;
            height: 34px;
            justify-content: center;
            padding: 0;
            width: 34px;
        }

        .avatar-initial {
            align-items: center;
            background: linear-gradient(135deg, rgba(64, 81, 137, .14), rgba(64, 81, 137, .06));
            border-radius: 50%;
            color: var(--portal-primary);
            display: inline-flex;
            font-weight: 700;
            height: 38px;
            justify-content: center;
            width: 38px;
        }

        .portal-page {
            margin-left: auto;
            margin-right: auto;
            max-width: 1140px;
        }

        .portal-page-head {
            align-items: center;
            display: flex;
            gap: .75rem;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .portal-page-title {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: .15rem;
        }

        .portal-page-subtitle {
            color: var(--portal-text-muted);
            font-size: .8125rem;
        }

        .portal-soft-card {
            background-color: #fff;
            border: 0;
            border-radius: 1rem;
            box-shadow: 0 .125rem .375rem rgba(15, 23, 42, .06);
        }

        .portal-icon-box {
            align-items: center;
            background-color: rgba(64, 81, 137, .08);
            border-radius: .75rem;
            color: var(--portal-primary);
            display: inline-flex;
            height: 40px;
            justify-content: center;
            width: 40px;
        }

        .portal-muted {
            color: var(--portal-text-muted);
        }

        .fs-12 {
            font-size: .75rem;
        }

        .fs-13 {
            font-size: .8125rem;
        }

        .min-w-0 {
            min-width: 0;
        }

        @media (min-width: 768px) {
            body.portal-body {
                padding-bottom: 1rem;
            }
        }
    </style>

    @livewireStyles
</head>

<body class="portal-body">
    @php
        $portalUser = Auth::user();
        $portalGenerus = $portalUser ? $portalUser->generus : null;
        $portalName = $portalGenerus->nama_generus ?? ($portalUser->nama ?? 'Generus');
        $portalInitial = strtoupper(substr($portalName, 0, 1)) ?: 'G';
        $isInvalidAccountPage = request()->routeIs('generus.akun-tidak-valid');
    @endphp

    <header class="portal-top-header sticky-top">
        <div class="container">
            <div class="d-flex align-items-center justify-content-between gap-2 py-2">
                <a href="{{ route('generus.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                    <img src="{{ asset('assets/images/logo-sm.png') }}" alt="TemanGenerus" class="portal-brand-logo">
                    <span class="d-none d-sm-inline lh-1">
                        <span class="d-block fw-bold text-dark">TemanGenerus</span>
                        <span class="d-block portal-muted fs-12">Portal Generus</span>
                    </span>
                </a>

                <div class="d-flex align-items-center gap-2">
                    <div class="text-end d-none d-sm-block lh-sm">
                        <div class="fw-semibold fs-13 text-dark text-truncate" style="max-width: 160px;">{{ $portalName }}</div>
                        <div class="portal-muted fs-12 font-monospace">{{ $portalUser->username ?? '-' }}</div>
                    </div>
                    <div class="avatar-initial">{{ $portalInitial }}</div>

                    <button type="button" id="portal-fullscreen-toggle"
                        class="btn btn-light border-0 btn-sm rounded-circle portal-icon-btn"
                        title="Layar penuh" aria-label="Layar penuh" aria-pressed="false">
                        <i class="ri-fullscreen-line"></i>
                    </button>

                    <form id="portal-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                    <button type="submit" form="portal-logout-form"
                        class="btn btn-light border-0 btn-sm rounded-pill px-3 text-danger" title="Keluar">
                        <i class="ri-logout-box-r-line"></i>
                        <span class="d-none d-sm-inline ms-1">Keluar</span>
                    </button>
                </div>
            </div>

            @unless($isInvalidAccountPage)
            <nav class="d-none d-md-flex gap-1 pb-2 overflow-auto">
                <a href="{{ route('generus.dashboard') }}"
                    class="portal-nav-link {{ request()->routeIs('generus.dashboard') ? 'active' : '' }}">
                    <i class="ri-home-5-line me-1"></i>Beranda
                </a>
                <a href="{{ route('generus.riwayat') }}"
                    class="portal-nav-link {{ request()->routeIs('generus.riwayat*') ? 'active' : '' }}">
                    <i class="ri-history-line me-1"></i>Riwayat Presensi
                </a>
                <a href="{{ route('generus.scan') }}"
                    class="portal-nav-link {{ request()->routeIs('generus.scan*') ? 'active' : '' }}">
                    <i class="ri-qr-scan-2-line me-1"></i>Scan Presensi
                </a>
                <a href="{{ route('generus.profil') }}"
                    class="portal-nav-link {{ request()->routeIs('generus.profil') ? 'active' : '' }}">
                    <i class="ri-user-3-line me-1"></i>Profil
                </a>
                <a href="{{ route('generus.pengaturan-akun') }}"
                    class="portal-nav-link {{ request()->routeIs('generus.pengaturan-akun') ? 'active' : '' }}">
                    <i class="ri-settings-3-line me-1"></i>Pengaturan Akun
                </a>
            </nav>
            @endunless
        </div>
    </header>

    <main class="container py-3 py-md-4">
        <div class="portal-page">
            @yield('content')
        </div>
    </main>

    <footer class="container pb-4 text-center">
        <small class="portal-muted">
            &copy; {{ now()->year }} TemanGenerus &middot; Portal Generus
        </small>
    </footer>

    @unless($isInvalidAccountPage)
    <nav class="portal-bottom-nav d-md-none">
        <div class="d-flex">
            <a href="{{ route('generus.dashboard') }}"
                class="flex-fill text-center {{ request()->routeIs('generus.dashboard') ? 'active' : '' }}">
                <i class="ri-home-5-line"></i>
                Beranda
            </a>
            <a href="{{ route('generus.riwayat') }}"
                class="flex-fill text-center {{ request()->routeIs('generus.riwayat*') ? 'active' : '' }}">
                <i class="ri-history-line"></i>
                Riwayat
            </a>
            <a href="{{ route('generus.scan') }}"
                class="flex-fill text-center {{ request()->routeIs('generus.scan*') ? 'active' : '' }}">
                <i class="ri-qr-scan-2-line"></i>
                Scan
            </a>
            <a href="{{ route('generus.profil') }}"
                class="flex-fill text-center {{ request()->routeIs('generus.profil') ? 'active' : '' }}">
                <i class="ri-user-3-line"></i>
                Profil
            </a>
            <a href="{{ route('generus.pengaturan-akun') }}"
                class="flex-fill text-center {{ request()->routeIs('generus.pengaturan-akun') ? 'active' : '' }}">
                <i class="ri-settings-3-line"></i>
                Akun
            </a>
        </div>
    </nav>
    @endunless

    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/libs/alertifyjs/build/alertify.min.js') }}"></script>
    @livewireScripts

    <script>
        window.addEventListener('alertify-success', event => {
            alertify.set('notifier', 'position', 'top-right');
            alertify.success(event.detail.message);
        });

        window.addEventListener('alertify-error', event => {
            alertify.set('notifier', 'position', 'top-right');
            alertify.error(event.detail.message);
        });

        window.addEventListener('alertify-warning', event => {
            alertify.set('notifier', 'position', 'top-right');
            alertify.warning(event.detail.message);
        });

        window.addEventListener('alertify-message', event => {
            alertify.set('notifier', 'position', 'top-right');
            alertify.message(event.detail.message);
        });

        (function () {
            const button = document.getElementById('portal-fullscreen-toggle');

            if (!button) {
                return;
            }

            const fullscreenElement = () => document.fullscreenElement
                || document.webkitFullscreenElement
                || document.msFullscreenElement;

            const isSupported = document.fullscreenEnabled
                || document.webkitFullscreenEnabled
                || document.msFullscreenEnabled;

            if (!isSupported) {
                button.classList.add('d-none');
                return;
            }

            const updateButton = () => {
                const isFullscreen = Boolean(fullscreenElement());
                const icon = button.querySelector('i');
                const label = isFullscreen ? 'Keluar dari layar penuh' : 'Layar penuh';

                if (icon) {
                    icon.className = isFullscreen ? 'ri-fullscreen-exit-line' : 'ri-fullscreen-line';
                }

                button.title = label;
                button.setAttribute('aria-label', label);
                button.setAttribute('aria-pressed', isFullscreen ? 'true' : 'false');
            };

            button.addEventListener('click', async () => {
                try {
                    if (fullscreenElement()) {
                        if (document.exitFullscreen) {
                            await document.exitFullscreen();
                        } else if (document.webkitExitFullscreen) {
                            document.webkitExitFullscreen();
                        } else if (document.msExitFullscreen) {
                            document.msExitFullscreen();
                        }
                    } else {
                        const target = document.documentElement;

                        if (target.requestFullscreen) {
                            await target.requestFullscreen();
                        } else if (target.webkitRequestFullscreen) {
                            target.webkitRequestFullscreen();
                        } else if (target.msRequestFullscreen) {
                            target.msRequestFullscreen();
                        }
                    }
                } catch (error) {
                    updateButton();
                }
            });

            ['fullscreenchange', 'webkitfullscreenchange', 'MSFullscreenChange'].forEach(eventName => {
                document.addEventListener(eventName, updateButton);
            });

            updateButton();
        })();
    </script>
</body>

</html>
