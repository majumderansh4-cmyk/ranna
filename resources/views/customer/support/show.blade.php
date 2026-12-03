@extends('layouts.app')

@section('title', $ticket->ticket_number)
@section('heading', $ticket->subject)
@section('subtitle', $ticket->ticket_number.' · '.ucfirst(str_replace('_', ' ', $ticket->category)))

@section('actions')
    <a href="{{ route('customer.support.index') }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> All tickets</a>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <div class="d-flex gap-2 flex-wrap">
                            <x-status-badge :status="$ticket->status" />
                            <x-status-badge :status="$ticket->priority" label="Priority: {{ $ticket->priority->label() }}" />
                        </div>
                        <span class="small text-muted-2">Opened {{ $ticket->created_at->format('d M Y, h:i A') }}</span>
                    </div>

                    <div class="p-3 rounded-4" style="background: var(--rb-cream)">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="avatar-circle sm">{{ $ticket->user->initials() }}</span>
                            <div class="fw-bold small">{{ $ticket->user->name }}</div>
                            <span class="small text-muted-2 ms-auto">{{ $ticket->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="small" style="white-space: pre-line">{{ $ticket->description }}</div>
                    </div>

                    @foreach ($ticket->messages->where('is_internal', false) as $message)
                        <div class="d-flex gap-2 mt-3 {{ $message->sender_id === $ticket->user_id ? '' : 'flex-row-reverse' }}">
                            <span class="avatar-circle sm" style="background: {{ $message->sender_id === $ticket->user_id ? 'var(--rb-green)' : 'var(--rb-terracotta)' }}">{{ $message->sender?->initials() ?? 'RB' }}</span>
                            <div class="flex-grow-1" style="max-width: 85%">
                                <div class="small text-muted-2 mb-1 {{ $message->sender_id === $ticket->user_id ? '' : 'text-end' }}">
                                    {{ $message->sender?->name ?? 'Ranna Bari support' }} · {{ $message->created_at->diffForHumans() }}
                                </div>
                                <div class="p-3 rounded-4 small" style="white-space: pre-line; background: {{ $message->sender_id === $ticket->user_id ? '#fff' : '#f0fdf4' }}; border: 1px solid var(--rb-line)">
                                    {{ $message->message }}
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <hr class="hr-soft my-4">

                    @if (in_array($ticket->status, [\App\Support\Enums\TicketStatus::Resolved, \App\Support\Enums\TicketStatus::Closed], true))
                        <div class="alert alert-info small mb-3">
                            This ticket is {{ $ticket->status->label() }}. Replying will reopen it.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('customer.support.reply', $ticket) }}">
                        @csrf
                        <label for="message" class="form-label">Reply</label>
                        <textarea name="message" id="message" rows="3" class="form-control @error('message') is-invalid @enderror" required maxlength="3000" placeholder="Add more details or ask a follow-up question…"></textarea>
                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <button type="submit" class="btn btn-rb mt-3">Send reply</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted-2 mb-3">Ticket details</h2>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Category</span><span class="small fw-bold">{{ ucfirst(str_replace('_', ' ', $ticket->category)) }}</span></div>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Priority</span><span class="small fw-bold">{{ $ticket->priority->label() }}</span></div>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Status</span><span class="small fw-bold">{{ $ticket->status->label() }}</span></div>
                    @if ($ticket->assignee)
                        <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Assigned to</span><span class="small fw-bold">{{ $ticket->assignee->name }}</span></div>
                    @endif
                    @if ($ticket->resolved_at)
                        <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Resolved</span><span class="small fw-bold">{{ $ticket->resolved_at->format('d M Y') }}</span></div>
                    @endif
                </div>
            </div>

            @if ($ticket->order)
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted-2 mb-3">Related order</h2>
                        <a href="{{ route('customer.orders.show', $ticket->order) }}" class="d-flex justify-content-between align-items-center text-reset">
                            <div>
                                <div class="fw-bold">{{ $ticket->order->order_number }}</div>
                                <div class="small text-muted-2">{{ $ticket->order->provider->providerName() }}</div>
                            </div>
                            <span class="fw-bold">₹{{ number_format($ticket->order->total) }}</span>
                        </a>
                    </div>
                </div>
            @endif

            <div class="card-rb">
                <div class="card-body small text-muted-2">
                    <div class="fw-bold text-dark mb-1">Need urgent help?</div>
                    Call <a href="tel:{{ $supportPhone }}">{{ $supportPhone }}</a> during support hours. For live orders, mention your order number.
                </div>
            </div>
        </div>
    </div>
@endsection
