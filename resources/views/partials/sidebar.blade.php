
@php
    $user = auth()->user();
    $role = $user->role->value;

    $links = [];

    if ($role === 'customer') {
        $links = [
            ['label' => 'My Ranna Bari'],
            ['route' => 'customer.dashboard', 'icon' => 'bi-speedometer2', 'text' => 'Dashboard'],
            ['route' => 'customer.orders.index', 'icon' => 'bi-receipt', 'text' => 'My orders'],
            ['route' => 'customer.requests.index', 'icon' => 'bi-chat-square-text', 'text' => 'Special requests'],
            ['route' => 'customer.subscriptions.index', 'icon' => 'bi-calendar2-week', 'text' => 'Subscriptions'],

            ['label' => 'Account'],
            ['route' => 'customer.cart', 'icon' => 'bi-bag', 'text' => 'Cart', 'badge' => $cartCount ?? 0],
            ['route' => 'customer.profile.edit', 'icon' => 'bi-person-gear', 'text' => 'Profile & addresses'],
            ['route' => 'customer.support.index', 'icon' => 'bi-life-preserver', 'text' => 'Support'],
        ];
    }

    if (in_array($role, ['cook', 'restaurant'], true)) {
        $links = [
            ['label' => 'Kitchen'],
            ['route' => 'provider.dashboard', 'icon' => 'bi-speedometer2', 'text' => 'Dashboard'],
            ['route' => 'provider.orders.index', 'icon' => 'bi-receipt', 'text' => 'Orders'],
            ['route' => 'provider.menus.index', 'icon' => 'bi-journal-text', 'text' => 'Daily menus'],
            ['route' => 'provider.requests.index', 'icon' => 'bi-chat-square-text', 'text' => 'Special requests'],

            ['label' => 'Business'],
            ['route' => 'provider.earnings.index', 'icon' => 'bi-graph-up-arrow', 'text' => 'Earnings'],
            $role === 'cook'
                ? ['route' => 'provider.leaves.index', 'icon' => 'bi-calendar-x', 'text' => 'Leave & proxy']
                : null,
            ['route' => 'provider.profile.edit', 'icon' => 'bi-shop', 'text' => 'Kitchen profile'],
        ];

        $links = array_values(array_filter($links));
    }

    if ($role === 'delivery') {
        $links = [
            ['label' => 'Deliveries'],
            ['route' => 'delivery.dashboard', 'icon' => 'bi-speedometer2', 'text' => 'Dashboard'],
            ['route' => 'delivery.assignments.index', 'icon' => 'bi-truck', 'text' => 'My deliveries'],
            ['route' => 'delivery.earnings.index', 'icon' => 'bi-wallet2', 'text' => 'Earnings'],
        ];
    }

    if ($role === 'admin') {
        $links = [
            ['label' => 'Overview'],
            ['route' => 'admin.dashboard', 'icon' => 'bi-speedometer2', 'text' => 'Dashboard'],
            ['route' => 'admin.orders.index', 'icon' => 'bi-receipt', 'text' => 'Orders'],
            ['route' => 'admin.subscriptions.index', 'icon' => 'bi-calendar2-week', 'text' => 'Subscriptions'],

            ['label' => 'People'],
            ['route' => 'admin.users.index', 'icon' => 'bi-people', 'text' => 'Users'],
            ['route' => 'admin.providers.index', 'icon' => 'bi-shop', 'text' => 'Kitchens'],
            ['route' => 'admin.leaves.index', 'icon' => 'bi-calendar-x', 'text' => 'Cook leaves'],

            ['label' => 'Money'],
            ['route' => 'admin.payments.index', 'icon' => 'bi-credit-card', 'text' => 'Payments'],
            ['route' => 'admin.ledger.index', 'icon' => 'bi-journal-bookmark', 'text' => 'Ledger'],
            ['route' => 'admin.settlements.index', 'icon' => 'bi-cash-stack', 'text' => 'Settlements'],

            ['label' => 'Operations'],
            ['route' => 'admin.tickets.index', 'icon' => 'bi-life-preserver', 'text' => 'Support tickets'],
            ['route' => 'admin.faqs.index', 'icon' => 'bi-question-circle', 'text' => 'FAQ content'],
            ['route' => 'admin.settings.index', 'icon' => 'bi-sliders', 'text' => 'Platform settings'],
        ];
    }
@endphp

<div class="side-brand">
    <span class="brand-mark"><i class="bi bi-basket2-fill"></i></span>
    <div>
        <div class="brand-name text-white bengali">রান্নাবাড়ি</div>
        <div class="brand-sub" style="color: rgba(255,255,255,.45)">Ranna Bari</div>
    </div>
</div>

<div class="flex-grow-1">
    @foreach ($links as $link)
        @if (isset($link['label']))
            <div class="side-label">{{ $link['label'] }}</div>
        @else
            <a href="{{ route($link['route']) }}"
               class="sidebar-link {{ request()->routeIs($link['route'].'*') ? 'active' : '' }}">
                <i class="bi {{ $link['icon'] }}"></i>
                <span class="flex-grow-1">{{ $link['text'] }}</span>

                @if (!empty($link['badge']))
                    <span class="badge rounded-pill"
                          style="background: var(--rb-saffron); color:#422006">
                        {{ $link['badge'] }}
                    </span>
                @endif
            </a>
        @endif
    @endforeach
</div>

<div class="sidebar-user">
    <div class="d-flex align-items-center gap-2 mb-2">
        <span class="avatar-circle sm" style="background: rgba(255,255,255,.16)">
            {{ $user->initials() }}
        </span>

        <div class="min-w-0">
            <div class="name text-truncate">{{ $user->name }}</div>
            <div class="role">{{ $user->role->label() }}</div>
        </div>
    </div>

    <a href="{{ route('home') }}"
       class="sidebar-link mb-0"
       style="padding-left:0">
        <i class="bi bi-house"></i> Storefront
    </a>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit"
                class="sidebar-link border-0 bg-transparent w-100 mb-0"
                style="padding-left:0">
            <i class="bi bi-box-arrow-right"></i> Sign out
        </button>
    </form>
</div>

