@extends('layouts.app')

@section('title', 'Subscriptions')
@section('heading', 'Subscriptions')
@section('subtitle', 'Recurring meal plans and the daily meals generated from them.')

@section('actions')
    <form method="POST" action="{{ route('admin.subscriptions.generate') }}">
        @csrf
        <button type="submit" class="btn btn-rb"><i class="bi bi-arrow-repeat me-1"></i> Generate today's meals</button>
    </form>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="stat-card">
                <div class="label">Active subscriptions</div>
                <div class="value">{{ $totalActive }}</div>
                <div class="hint">Currently receiving daily meals</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="stat-card">
                <div class="label">Meals scheduled today</div>
                <div class="value">{{ $mealsScheduled }}</div>
                <div class="hint">Across all active plans</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="stat-card">
                <div class="label">Total subscriptions</div>
                <div class="value">{{ $subscriptions->total() }}</div>
                <div class="hint">Including paused and cancelled</div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.subscriptions.index') }}" class="chip {{ ! request('status') ? 'active' : '' }}">All</a>
        @foreach (\App\Support\Enums\SubscriptionStatus::cases() as $statusOption)
            <a href="{{ route('admin.subscriptions.index', ['status' => $statusOption->value]) }}" class="chip {{ request('status') === $statusOption->value ? 'active' : '' }}">{{ $statusOption->label() }}</a>
        @endforeach
    </div>

    <div class="card-rb">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table-rb">
                    <thead>
                        <tr>
                            <th>Subscription</th>
                            <th>Customer</th>
                            <th>Kitchen</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th class="text-end">Price / meal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($subscriptions as $subscription)
                            <tr>
                                <td>
                                    <div class="small fw-bold">{{ $subscription->subscription_number }}</div>
                                    <div class="small text-muted-2">
                                        {{ $subscription->start_date?->format('d M') }} – {{ $subscription->end_date?->format('d M Y') }}
                                    </div>
                                </td>
                                <td>
                                    <div class="small">{{ $subscription->customer?->name }}</div>
                                    <div class="small text-muted-2">{{ $subscription->address?->area }}</div>
                                </td>
                                <td class="small">{{ $subscription->provider?->providerName() }}</td>
                                <td>
                                    <div class="small">{{ $subscription->plan?->name }}</div>
                                    <div class="small text-muted-2">{{ $subscription->meal_period->label() }} · {{ $subscription->meals_count }} meals</div>
                                </td>
                                <td><x-status-badge :status="$subscription->status" /></td>
                                <td class="text-end fw-bold">₹{{ number_format($subscription->price_per_meal) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted-2 small py-4">No subscriptions in this view.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $subscriptions->links() }}</div>
        </div>
    </div>
@endsection
