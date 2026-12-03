@extends('layouts.app')

@section('title', 'Subscriptions')
@section('heading', 'Tiffin subscriptions')
@section('subtitle', 'Regular meals from a kitchen you trust.')

@section('actions')
    <a href="{{ route('customer.subscriptions.create') }}" class="btn btn-rb"><i class="bi bi-plus-lg me-1"></i> New plan</a>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            @forelse ($subscriptions as $subscription)
                <div class="card-rb mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-3">
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-bold">{{ $subscription->provider->providerName() }}</span>
                                    <x-status-badge :status="$subscription->status" />
                                </div>
                                <div class="small text-muted-2">
                                    {{ $subscription->subscription_number }} · {{ $subscription->plan?->name ?? 'Custom plan' }}
                                </div>
                                <div class="small text-muted-2">
                                    {{ $subscription->meal_period->label() }} · {{ $subscription->start_date->format('d M') }} – {{ $subscription->end_date->format('d M Y') }}
                                </div>
                                @if ($subscription->address)
                                    <div class="small text-muted-2"><i class="bi bi-geo-alt me-1"></i>{{ $subscription->address->area }}</div>
                                @endif
                            </div>
                            <div class="text-end">
                                <div class="fs-5 fw-bold">₹{{ number_format($subscription->price_per_meal) }}<span class="small text-muted-2 fw-normal"> / meal</span></div>
                                <div class="small text-muted-2">{{ $subscription->meals->count() }} meals scheduled</div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-3">
                            @if ($subscription->status === \App\Support\Enums\SubscriptionStatus::Active)
                                <button class="btn btn-soft btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#pause-{{ $subscription->id }}">
                                    <i class="bi bi-pause-circle me-1"></i> Pause
                                </button>
                            @elseif ($subscription->status === \App\Support\Enums\SubscriptionStatus::Paused)
                                <form method="POST" action="{{ route('customer.subscriptions.resume', $subscription) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-rb btn-sm"><i class="bi bi-play-circle me-1"></i> Resume</button>
                                </form>
                            @endif

                            @if (in_array($subscription->status, [\App\Support\Enums\SubscriptionStatus::Active, \App\Support\Enums\SubscriptionStatus::Paused], true))
                                <form method="POST" action="{{ route('customer.subscriptions.cancel', $subscription) }}" data-confirm="Cancel this subscription? Future meals will be cancelled.">
                                    @csrf
                                    <button type="submit" class="btn btn-soft btn-sm text-danger">Cancel plan</button>
                                </form>
                            @endif
                        </div>

                        @if ($subscription->status === \App\Support\Enums\SubscriptionStatus::Active)
                            <div class="collapse mt-3" id="pause-{{ $subscription->id }}">
                                <form method="POST" action="{{ route('customer.subscriptions.pause', $subscription) }}" class="row g-2 align-items-end">
                                    @csrf
                                    <div class="col-sm-4">
                                        <label class="form-label">Pause from</label>
                                        <input type="date" name="start_date" class="form-control" min="{{ today()->toDateString() }}" required>
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="form-label">Until</label>
                                        <input type="date" name="end_date" class="form-control" min="{{ today()->toDateString() }}" required>
                                    </div>
                                    <div class="col-sm-3">
                                        <label class="form-label">Reason</label>
                                        <input type="text" name="reason" class="form-control" maxlength="255" placeholder="Travelling">
                                    </div>
                                    <div class="col-sm-1">
                                        <button type="submit" class="btn btn-rb w-100">Go</button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="card-rb">
                    <x-empty icon="📅" title="No subscriptions yet" text="A tiffin plan makes lunch or dinner one less thing to think about." :action-route="route('customer.subscriptions.create')" action-label="Start a plan" />
                </div>
            @endforelse

            <div class="mt-3">{{ $subscriptions->links() }}</div>
        </div>

        <div class="col-lg-4">
            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h5 mb-3">Upcoming meals</h2>
                    @forelse ($upcomingMeals as $meal)
                        <div class="d-flex justify-content-between align-items-center gap-2 py-2 soft-divider">
                            <div class="min-w-0">
                                <div class="fw-semibold small">{{ $meal->scheduled_date->format('D, d M') }}</div>
                                <div class="small text-muted-2 text-truncate">{{ $meal->subscription->provider->providerName() }}</div>
                            </div>
                            <form method="POST" action="{{ route('customer.subscriptions.skip', $meal) }}">
                                @csrf
                                <button type="submit" class="btn btn-soft btn-sm">Skip</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-muted-2 small mb-0">No scheduled meals in the next few days.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
