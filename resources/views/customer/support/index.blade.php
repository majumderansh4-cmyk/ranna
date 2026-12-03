@extends('layouts.app')

@section('title', 'Support')
@section('heading', 'Support')
@section('subtitle', 'We are a small team, but we read everything.')

@section('actions')
    <a href="{{ route('customer.support.create') }}" class="btn btn-rb"><i class="bi bi-plus-lg me-1"></i> New ticket</a>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            @forelse ($tickets as $ticket)
                <a href="{{ route('customer.support.show', $ticket) }}" class="card-rb d-block mb-3 text-reset">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-bold">{{ $ticket->subject }}</span>
                                    <x-status-badge :status="$ticket->status" />
                                    <x-status-badge :status="$ticket->priority" />
                                </div>
                                <div class="small text-muted-2">
                                    {{ $ticket->ticket_number }} · {{ ucfirst(str_replace('_', ' ', $ticket->category)) }}
                                    @if ($ticket->order)
                                        · Order {{ $ticket->order->order_number }}
                                    @endif
                                </div>
                                <p class="small text-muted-2 mt-2 mb-0">{{ \Illuminate\Support\Str::limit($ticket->description, 140) }}</p>
                            </div>
                            <div class="text-end small text-muted-2 flex-shrink-0">
                                <div>{{ $ticket->created_at->diffForHumans() }}</div>
                                <div>{{ $ticket->messages()->count() }} message{{ $ticket->messages()->count() === 1 ? '' : 's' }}</div>
                            </div>
                        </div>
                    </div>
                </a>
            @empty
                <div class="card-rb">
                    <x-empty icon="🎧" title="No support tickets" text="Something not right with an order or payment? Open a ticket and we will help." :action-route="route('customer.support.create')" action-label="Open a ticket" />
                </div>
            @endforelse

            <div class="mt-3">{{ $tickets->links() }}</div>
        </div>

        <div class="col-lg-4">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Faster answers</h2>
                    <div class="d-flex flex-column gap-2">
                        <a href="{{ route('faq') }}" class="chip"><i class="bi bi-question-circle"></i> Read the FAQ</a>
                        <a href="{{ route('how') }}" class="chip"><i class="bi bi-signpost-split"></i> How ordering works</a>
                        <a href="{{ route('contact') }}" class="chip"><i class="bi bi-envelope"></i> Contact the team</a>
                    </div>
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted-2 mb-3">Talk to us</h2>
                    <div class="small text-muted-2 d-flex flex-column gap-2">
                        <span><i class="bi bi-telephone me-2"></i>{{ $supportPhone }}</span>
                        <span><i class="bi bi-envelope me-2"></i>{{ $supportEmail }}</span>
                        <span><i class="bi bi-clock me-2"></i>Mon–Sat, 9am – 9pm</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
