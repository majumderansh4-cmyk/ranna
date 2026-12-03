@extends('layouts.app')

@section('title', $ticket->ticket_number)
@section('heading', $ticket->subject)
@section('subtitle', $ticket->ticket_number.' · '.$ticket->user?->name.' · '.$ticket->created_at->format('d M Y, h:i A'))

@section('actions')
    <a href="{{ route('admin.tickets.index') }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> Inbox</a>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <x-status-badge :status="$ticket->status" />
                        <x-status-badge :status="$ticket->priority" label="Priority: {{ $ticket->priority->label() }}" />
                        <span class="badge-soft">{{ ucfirst(str_replace('_', ' ', $ticket->category)) }}</span>
                    </div>

                    <div class="p-3 rounded-4 mb-4" style="background: var(--rb-cream)">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="avatar-circle sm">{{ $ticket->user?->initials() ?? 'RB' }}</span>
                            <div class="fw-bold small">{{ $ticket->user?->name }}</div>
                            <span class="small text-muted-2 ms-auto">{{ $ticket->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="small" style="white-space: pre-line">{{ $ticket->description }}</div>
                    </div>

                    @foreach ($ticket->messages as $message)
                        <div class="d-flex gap-2 mt-3 {{ $message->sender_id === $ticket->user_id ? '' : 'flex-row-reverse' }}">
                            <span class="avatar-circle sm" style="background: {{ $message->sender_id === $ticket->user_id ? 'var(--rb-green)' : 'var(--rb-terracotta)' }}">{{ $message->sender?->initials() ?? 'RB' }}</span>
                            <div class="flex-grow-1" style="max-width: 85%">
                                <div class="small text-muted-2 mb-1 {{ $message->sender_id === $ticket->user_id ? '' : 'text-end' }}">
                                    {{ $message->sender?->name ?? 'Customer' }} · {{ $message->created_at->diffForHumans() }}
                                    @if ($message->is_internal)
                                        · <span class="badge-soft warning">Internal note</span>
                                    @endif
                                </div>
                                <div class="p-3 rounded-4 small" style="white-space: pre-line; background: {{ $message->is_internal ? '#fef3c7' : ($message->sender_id === $ticket->user_id ? '#fff' : '#f0fdf4') }}; border: 1px solid var(--rb-line)">
                                    {{ $message->message }}
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <hr class="hr-soft my-4">

                    <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}">
                        @csrf
                        <label for="message" class="form-label">Reply to customer</label>
                        <textarea name="message" id="message" rows="4" class="form-control @error('message') is-invalid @enderror" required maxlength="3000" placeholder="Write a helpful reply…"></textarea>
                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="d-flex flex-wrap gap-3 align-items-center mt-3">
                            <button type="submit" class="btn btn-rb">Send reply</button>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_internal" id="is_internal" value="1">
                                <label class="form-check-label small" for="is_internal">Internal note (customer cannot see this)</label>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted-2 mb-3">Update status</h2>
                    <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}">
                        @csrf
                        <select name="status" class="form-select mb-2" aria-label="Ticket status">
                            @foreach (\App\Support\Enums\TicketStatus::cases() as $statusOption)
                                <option value="{{ $statusOption->value }}" @selected($ticket->status === $statusOption)>{{ $statusOption->label() }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-rb w-100">Save status</button>
                    </form>
                </div>
            </div>

            <div class="card-rb mb-4">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted-2 mb-3">Ticket details</h2>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Customer</span><span class="small fw-bold">{{ $ticket->user?->name }}</span></div>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Email</span><span class="small fw-bold">{{ $ticket->user?->email }}</span></div>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Phone</span><span class="small fw-bold">{{ $ticket->user?->phone ?? '—' }}</span></div>
                    <div class="d-flex justify-content-between py-2 soft-divider"><span class="text-muted-2 small">Assigned</span><span class="small fw-bold">{{ $ticket->assignee?->name ?? 'Unassigned' }}</span></div>
                    <div class="d-flex justify-content-between py-2"><span class="text-muted-2 small">Resolved</span><span class="small fw-bold">{{ $ticket->resolved_at?->format('d M Y') ?? '—' }}</span></div>
                </div>
            </div>

            @if ($ticket->order)
                <div class="card-rb">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted-2 mb-3">Related order</h2>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold">{{ $ticket->order->order_number }}</div>
                                <div class="small text-muted-2">{{ $ticket->order->provider?->providerName() }}</div>
                            </div>
                            <span class="fw-bold">₹{{ number_format($ticket->order->total) }}</span>
                        </div>
                        <div class="mt-2"><x-status-badge :status="$ticket->order->status" /></div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
