<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14532d">
    <meta name="user-id" content="{{ auth()->id() }}">
    <meta name="pusher-key" content="{{ config('broadcasting.default') === 'pusher' ? config('broadcasting.connections.pusher.key') : '' }}">
    <meta name="pusher-cluster" content="{{ config('broadcasting.connections.pusher.options.cluster', 'ap2') }}">
    <meta name="pusher-scheme" content="{{ config('broadcasting.connections.pusher.options.scheme', 'https') }}">
    <title>@yield('title', 'Dashboard') · Ranna Bari</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/app.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <div class="dash-shell">
        <aside class="sidebar-rb d-none d-lg-flex flex-column">
            @include('partials.sidebar')
        </aside>

        <div class="dash-main">
            <div class="d-flex align-items-center justify-content-between d-lg-none mb-3">
                <a class="navbar-brand d-flex align-items-center gap-2 m-0" href="{{ route('home') }}">
                    <span class="brand-mark" style="width:36px;height:36px;font-size:1rem"><i class="bi bi-basket2-fill"></i></span>
                    <span class="brand-name bengali" style="font-size:1.1rem">রান্নাবাড়ি</span>
                </a>
                <button class="btn btn-soft" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Open menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
            </div>

            <div class="dash-topbar">
                <div>
                    <h1 class="dash-title">@yield('heading', View::yieldContent('title', 'Dashboard'))</h1>
                    @hasSection('subtitle')
                        <div class="text-muted-2 small mt-1">@yield('subtitle')</div>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-2">
                    @yield('actions')
                    <a href="{{ route('home') }}" class="btn btn-soft d-none d-md-inline-flex align-items-center gap-1">
                        <i class="bi bi-house"></i> Storefront
                    </a>
                </div>
            </div>

            @yield('content')
        </div>
    </div>

    <div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="mobileSidebar" style="background:#0f3d22; max-width: 300px">
        <div class="offcanvas-header">
            <span class="brand-name text-white bengali">রান্নাবাড়ি</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body pt-0">
            @include('partials.sidebar')
        </div>
    </div>

    @include('partials.flash')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
