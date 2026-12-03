<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') · Ranna Bari</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/app.css') }}" rel="stylesheet">
</head>
<body>
    <div class="auth-wrap">
        <aside class="auth-aside">
            <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 text-white">
                <span class="brand-mark"><i class="bi bi-basket2-fill"></i></span>
                <div>
                    <div class="brand-name text-white bengali">রান্নাবাড়ি</div>
                    <div class="brand-sub" style="color: rgba(255,255,255,.5)">Ranna Bari</div>
                </div>
            </a>

            <div>
                <span class="eyebrow" style="color: var(--rb-saffron)">Ghar-er ranna</span>
                <p class="quote mt-3 mb-3">“The best food in Kolkata is still cooked in someone's home.”</p>
                <p class="mb-0" style="color: rgba(255,255,255,.65); max-width: 24rem">
                    Join a community of home cooks, restaurants and delivery partners bringing
                    warm, honest Bengali meals to families nearby.
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2 small" style="color: rgba(255,255,255,.6)">
                <span class="chip" style="background: rgba(255,255,255,.1); border-color: rgba(255,255,255,.2); color:#fff"><i class="bi bi-patch-check-fill"></i> Verified kitchens</span>
                <span class="chip" style="background: rgba(255,255,255,.1); border-color: rgba(255,255,255,.2); color:#fff"><i class="bi bi-geo-alt"></i> Radius discovery</span>
                <span class="chip" style="background: rgba(255,255,255,.1); border-color: rgba(255,255,255,.2); color:#fff"><i class="bi bi-truck"></i> Live tracking</span>
            </div>
        </aside>

        <main class="auth-panel">
            <div class="auth-card">
                <a href="{{ route('home') }}" class="d-inline-flex d-lg-none align-items-center gap-2 mb-4 text-reset">
                    <span class="brand-mark"><i class="bi bi-basket2-fill"></i></span>
                    <span class="brand-name bengali">রান্নাবাড়ি</span>
                </a>

                @yield('content')
            </div>
        </main>
    </div>

    @include('partials.flash')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
