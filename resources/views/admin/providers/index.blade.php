@extends('layouts.app')

@section('title', 'Kitchens')
@section('heading', 'Kitchens')
@section('subtitle', 'Verify home cooks and restaurants before they go live.')

@section('content')
    <div class="d-flex flex-wrap gap-2 mb-4">
        @foreach (['all' => 'All kitchens', 'pending' => 'Awaiting verification', 'verified' => 'Verified'] as $value => $label)
            <a href="{{ route('admin.providers.index', array_filter(['verified' => $value === 'all' ? null : $value])) }}" class="chip {{ request('verified', 'all') === $value ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card-rb mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.providers.index') }}" class="row g-2 align-items-end">
                <div class="col-sm-8">
                    <label for="q" class="form-label">Search kitchens</label>
                    <input type="text" name="q" id="q" value="{{ request('q') }}" class="form-control" placeholder="Kitchen or owner name, email">
                </div>
                <div class="col-sm-4">
                    <button type="submit" class="btn btn-rb w-100">Search</button>
                </div>
                @if (request('verified'))
                    <input type="hidden" name="verified" value="{{ request('verified') }}">
                @endif
            </form>
        </div>
    </div>

    <div class="row g-4">
        @forelse ($providers as $provider)
            @php
                $profile = $provider->providerProfile();
            @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card-rb h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-circle">{{ $provider->initials() }}</span>
                                <div>
                                    <div class="fw-bold">{{ $provider->providerName() }}</div>
                                    <div class="small text-muted-2">{{ $provider->role->label() }}</div>
                                </div>
                            </div>
                            @if ($profile?->is_verified)
                                <span class="badge-soft success"><i class="bi bi-patch-check"></i></span>
                            @else
                                <span class="badge-soft warning">Pending</span>
                            @endif
                        </div>

                        <div class="small text-muted-2 mb-1">
                            <i class="bi bi-envelope me-1"></i>{{ $provider->email }}
                        </div>
                        @if ($provider->phone)
                            <div class="small text-muted-2 mb-1"><i class="bi bi-telephone me-1"></i>{{ $provider->phone }}</div>
                        @endif
                        @if ($profile?->address)
                            <div class="small text-muted-2 mb-2"><i class="bi bi-geo-alt me-1"></i>{{ $profile->address }}</div>
                        @endif

                        <div class="row g-2 small text-muted-2 mt-1">
                            <div class="col-6">
                                <div class="fw-bold text-dark">{{ $profile?->service_radius_km ?? '—' }} km</div>
                                <div>Service radius</div>
                            </div>
                            <div class="col-6">
                                <div class="fw-bold text-dark">
                                    @if ($provider->isCook())
                                        {{ $profile?->capacity_per_day ?? '—' }} / day
                                    @else
                                        {{ $profile?->opening_time ? \Illuminate\Support\Str::substr($profile->opening_time, 0, 5).'–'.\Illuminate\Support\Str::substr($profile->closing_time ?? '', 0, 5) : '—' }}
                                    @endif
                                </div>
                                <div>{{ $provider->isCook() ? 'Capacity' : 'Hours' }}</div>
                            </div>
                            <div class="col-6">
                                <div class="fw-bold text-dark">{{ $profile?->rating_count ? number_format($profile->rating_avg, 1) : 'New' }}</div>
                                <div>Rating</div>
                            </div>
                            <div class="col-6">
                                <div class="fw-bold text-dark">{{ number_format($profile?->commission_rate ?? 15, 1) }}%</div>
                                <div>Commission</div>
                            </div>
                        </div>

                        @if ($provider->isCook())
                            <div class="mt-2">
                                @if ($profile?->is_available)
                                    <span class="badge-soft success">Available</span>
                                @else
                                    <span class="badge-soft danger">Not accepting orders</span>
                                @endif
                            </div>
                        @endif

                        <div class="mt-auto pt-3 d-flex gap-2">
                            <form method="POST" action="{{ route('admin.providers.verify', $provider) }}" class="flex-grow-1">
                                @csrf
                                <button type="submit" class="btn {{ $profile?->is_verified ? 'btn-soft' : 'btn-rb' }} btn-sm w-100">
                                    {{ $profile?->is_verified ? 'Remove verification' : 'Verify kitchen' }}
                                </button>
                            </form>
                            <a href="{{ route('providers.show', $provider) }}" class="btn btn-soft btn-sm" target="_blank" rel="noopener" title="View public page"><i class="bi bi-box-arrow-up-right"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card-rb">
                    <x-empty icon="🏠" title="No kitchens found" text="Try a different filter or search term." />
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $providers->links() }}</div>
@endsection
