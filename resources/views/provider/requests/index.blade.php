@extends('layouts.app')

@section('title', 'Special requests')
@section('heading', 'Special requests')
@section('subtitle', 'Customers asking for a dish that is not on your menu.')

@section('content')
    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Sent to your kitchen</h2>
                        <span class="badge-soft">{{ $assigned->total() }}</span>
                    </div>

                    @forelse ($assigned as $foodRequest)
                        <div class="py-3 soft-divider">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="fw-bold">{{ $foodRequest->dish_name }}</span>
                                        <x-status-badge :status="$foodRequest->status" />
                                    </div>
                                    <div class="small text-muted-2">
                                        {{ $foodRequest->request_number }} · {{ $foodRequest->customer?->name }}
                                        · {{ $foodRequest->quantity }} portion(s)
                                    </div>
                                    <div class="small text-muted-2">
                                        {{ $foodRequest->meal_period->label() }} · {{ $foodRequest->requested_date->format('D, d M') }}
                                        @if ($foodRequest->requested_time)
                                            at {{ \Illuminate\Support\Str::substr($foodRequest->requested_time, 0, 5) }}
                                        @endif
                                    </div>
                                    @if ($foodRequest->description)
                                        <p class="small text-muted-2 mt-1 mb-1">{{ \Illuminate\Support\Str::limit($foodRequest->description, 150) }}</p>
                                    @endif
                                    @if ($foodRequest->customer_note)
                                        <div class="small"><i class="bi bi-chat-left-text me-1"></i>{{ $foodRequest->customer_note }}</div>
                                    @endif
                                </div>
                                <div class="text-end">
                                    @if ($foodRequest->price())
                                        <div class="fw-bold">₹{{ number_format($foodRequest->price()) }}</div>
                                        <div class="small text-muted-2">
                                            {{ $foodRequest->final_price ? 'Final' : ($foodRequest->proposed_price ? 'Your proposal' : 'Customer offer') }}
                                        </div>
                                    @else
                                        <div class="small text-muted-2">No price yet</div>
                                    @endif
                                </div>
                            </div>

                            @if ($foodRequest->status === \App\Support\Enums\FoodRequestStatus::Pending)
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <form method="POST" action="{{ route('provider.requests.accept', $foodRequest) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-rb btn-sm">Accept as requested</button>
                                    </form>

                                    <button class="btn btn-soft btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#propose-{{ $foodRequest->id }}">Propose a price</button>

                                    <form method="POST" action="{{ route('provider.requests.reject', $foodRequest) }}" data-confirm="Decline this request?">
                                        @csrf
                                        <button type="submit" class="btn btn-soft btn-sm text-danger">Decline</button>
                                    </form>
                                </div>

                                <div class="collapse mt-2" id="propose-{{ $foodRequest->id }}">
                                    <form method="POST" action="{{ route('provider.requests.propose', $foodRequest) }}" class="row g-2 align-items-end">
                                        @csrf
                                        <div class="col-sm-4">
                                            <label class="form-label">Price per portion (₹)</label>
                                            <input type="number" name="proposed_price" min="1" max="100000" class="form-control form-control-sm" required value="{{ $foodRequest->offered_price }}">
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label">Note (optional)</label>
                                            <input type="text" name="note" class="form-control form-control-sm" maxlength="255" placeholder="Ingredients cost a little more this week">
                                        </div>
                                        <div class="col-sm-2">
                                            <button type="submit" class="btn btn-rb btn-sm w-100">Send</button>
                                        </div>
                                    </form>
                                </div>
                            @elseif ($foodRequest->status === \App\Support\Enums\FoodRequestStatus::PriceProposed)
                                <div class="small text-muted-2 mt-2"><i class="bi bi-hourglass-split me-1"></i>Waiting for the customer to confirm your price.</div>
                            @elseif ($foodRequest->status === \App\Support\Enums\FoodRequestStatus::Accepted)
                                <div class="small text-muted-2 mt-2"><i class="bi bi-check2-circle me-1"></i>You accepted this request. The customer needs to confirm the price to create an order.</div>
                            @endif
                        </div>
                    @empty
                        <x-empty icon="📝" title="No requests yet" text="Customers can send you a special dish request from your kitchen page." />
                    @endforelse

                    <div class="mt-3">{{ $assigned->links() }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card-rb">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Open to any cook</h2>
                        <span class="badge-soft">{{ $open->total() }}</span>
                    </div>
                    <p class="small text-muted-2">These customers did not choose a kitchen. If you can cook it, accept the request.</p>

                    @forelse ($open as $foodRequest)
                        <div class="py-3 soft-divider">
                            <div class="d-flex justify-content-between gap-2">
                                <div class="min-w-0">
                                    <div class="fw-bold">{{ $foodRequest->dish_name }}</div>
                                    <div class="small text-muted-2">
                                        {{ $foodRequest->meal_period->label() }} · {{ $foodRequest->requested_date->format('D, d M') }}
                                        · {{ $foodRequest->quantity }} portion(s)
                                    </div>
                                    @if ($foodRequest->offered_price)
                                        <div class="small">Offered ₹{{ number_format($foodRequest->offered_price) }} per portion</div>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <form method="POST" action="{{ route('provider.requests.accept', $foodRequest) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-rb btn-sm">I can cook this</button>
                                </form>
                                <button class="btn btn-soft btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#open-propose-{{ $foodRequest->id }}">Propose price</button>
                            </div>

                            <div class="collapse mt-2" id="open-propose-{{ $foodRequest->id }}">
                                <form method="POST" action="{{ route('provider.requests.propose', $foodRequest) }}" class="row g-2 align-items-end">
                                    @csrf
                                    <div class="col-5">
                                        <input type="number" name="proposed_price" min="1" max="100000" class="form-control form-control-sm" required placeholder="₹ / portion">
                                    </div>
                                    <div class="col-5">
                                        <input type="text" name="note" class="form-control form-control-sm" maxlength="255" placeholder="Note">
                                    </div>
                                    <div class="col-2">
                                        <button type="submit" class="btn btn-rb btn-sm w-100">Send</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="small text-muted-2 mb-0">No open requests right now.</p>
                    @endforelse

                    <div class="mt-3">{{ $open->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
