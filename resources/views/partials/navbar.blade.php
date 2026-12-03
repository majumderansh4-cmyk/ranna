@php
    $user = auth()->user();
@endphp

<nav class="navbar navbar-expand-lg navbar-rb py-2">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 m-0" href="{{ route('home') }}">
            <span class="brand-mark"><i class="bi bi-basket2-fill"></i></span>
            <span class="d-flex flex-column">
                <span class="brand-name bengali">রান্নাবাড়ি</span>
                <span class="brand-sub">Ranna Bari</span>
            </span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#rbNav" aria-controls="rbNav" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list fs-2"></i>
        </button>

        <div class="collapse navbar-collapse" id="rbNav">
            <ul class="navbar-nav mx-auto align-items-lg-center gap-lg-1 py-2 py-lg-0">
                <li class="nav-item"><a class="nav-link-rb {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
                <li class="nav-item"><a class="nav-link-rb {{ request()->routeIs('browse') ? 'active' : '' }}" href="{{ route('browse') }}">Browse kitchens</a></li>
                <li class="nav-item"><a class="nav-link-rb {{ request()->routeIs('how') ? 'active' : '' }}" href="{{ route('how') }}">How it works</a></li>
                <li class="nav-item"><a class="nav-link-rb {{ request()->routeIs('faq') ? 'active' : '' }}" href="{{ route('faq') }}">FAQ</a></li>
                @auth
                    <li class="nav-item d-lg-none"><a class="nav-link-rb" href="{{ route($user->dashboardRoute()) }}">My dashboard</a></li>
                @endauth
            </ul>

            <div class="d-flex align-items-center gap-2 flex-wrap pb-3 pb-lg-0">
                @guest
                    <a href="{{ route('login') }}" class="btn btn-soft">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-rb">Join Ranna Bari</a>
                @endguest

                @auth
                    @if ($user->isCustomer())
                        <a href="{{ route('customer.cart') }}" class="cart-pill">
                            <i class="bi bi-bag"></i>
                            <span>Cart</span>
                            @if (($cartCount ?? 0) > 0)
                                <span class="cart-count">{{ $cartCount }}</span>
                            @endif
                        </a>
                    @endif
                    <div class="dropdown">
                        <button class="btn btn-soft d-flex align-items-center gap-2 dropdown-toggle" data-bs-toggle="dropdown" type="button">
                            <span class="avatar-circle sm">{{ $user->initials() }}</span>
                            <span class="d-none d-sm-inline">{{ $user->name }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                            <li><a class="dropdown-item" href="{{ route($user->dashboardRoute()) }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                            @if ($user->isCustomer())
                                <li><a class="dropdown-item" href="{{ route('customer.orders.index') }}"><i class="bi bi-receipt me-2"></i>My orders</a></li>
                                <li><a class="dropdown-item" href="{{ route('customer.profile.edit') }}"><i class="bi bi-person-gear me-2"></i>Profile &amp; addresses</a></li>
                            @elseif ($user->isProvider())
                                <li><a class="dropdown-item" href="{{ route('provider.orders.index') }}"><i class="bi bi-receipt me-2"></i>Orders</a></li>
                                <li><a class="dropdown-item" href="{{ route('provider.profile.edit') }}"><i class="bi bi-shop me-2"></i>Kitchen profile</a></li>
                            @elseif ($user->isDelivery())
                                <li><a class="dropdown-item" href="{{ route('delivery.assignments.index') }}"><i class="bi bi-truck me-2"></i>My deliveries</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endauth
            </div>
        </div>
    </div>
</nav>
