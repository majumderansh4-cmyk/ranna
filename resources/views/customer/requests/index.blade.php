@extends('layouts.app')

@section('title', 'Special requests')
@section('heading', 'Special requests')
@section('subtitle', 'Ask a home cook for a dish that is not on the menu.')

@section('actions')
    <a href="{{ route('customer.requests.create') }}" class="btn btn-rb"><i class="bi bi-plus-lg me-1"></i> New request</a>
@endsection

@section('content')
    @forelse ($requests as $foodRequest)
        <div class="card-rb mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold">{{ $foodRequest->dish_name }}</span>
                            <x-status-badge :status="$foodRequest->status" />
                        </div>
                        <div class="small text-muted-2">
                            {{ $foodRequest->request_number }} · {{ $foodRequest->meal_period->label() }} · {{ $foodRequest->requested_date->format('D, d M') }}
                            @if ($foodRequest->requested_time)
                                at {{ \Illuminate\Support\Str::substr($foodRequest->requested_time, 0, 5) }}
                            @endif
                        </div>
                        <div class="small text-muted-2">
                            For {{ $foodRequest->quantity }} portion(s)
                            · {{ $foodRequest->provider?->providerName() ?? 'Open to any verified cook' }}
                        </div>
                        @if ($foodRequest->cook_note)
                            <div class="small mt-2"><i class="bi bi-chat-left-text me-1"></i>{{ $foodRequest->cook_note }}</div>
                        @endif
                    </div>

                    <div class="text-end">
                        @if ($foodRequest->price())
                            <div class="fs-5 fw-bold">₹{{ number_format($foodRequest->price()) }}</div>
                            <div class="small text-muted-2">
                                {{ $foodRequest->final_price ? 'Final price' : ($foodRequest->proposed_price ? 'Proposed by cook' : 'Your offer') }}
                            </div>
                        @else
                            <div class="small text-muted-2">Price to be agreed</div>
                        @endif

                        <div class="d-flex gap-2 justify-content-end mt-2 flex-wrap">
                            @if (in_array($foodRequest->status, [\App\Support\Enums\FoodRequestStatus::PriceProposed, \App\Support\Enums\FoodRequestStatus::Accepted], true) && $foodRequest->price())
                                <form method="POST" action="{{ route('customer.requests.confirm', $foodRequest) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-rb btn-sm">Confirm &amp; order</button>
                                </form>
                            @elseif ($foodRequest->status === \App\Support\Enums\FoodRequestStatus::Converted && $foodRequest->order)
                                <a href="{{ route('customer.orders.show', $foodRequest->order) }}" class="btn btn-soft btn-sm">View order</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card-rb">
            <x-empty icon="📝" title="No special requests yet" text="Ask for a family recipe or a dish you miss. Cooks need at least 12 hours' notice." :action-route="route('customer.requests.create')" action-label="Make a request" />
        </div>
    @endforelse

    <div class="mt-3">{{ $requests->links() }}</div>
@endsection
