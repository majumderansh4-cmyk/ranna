@extends('layouts.app')

@section('title', 'Support inbox')
@section('heading', 'Support inbox')
@section('subtitle', 'Customer issues, ordered by priority and recency.')

@section('content')
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.tickets.index') }}" class="chip {{ ! request('status') ? 'active' : '' }}">All tickets</a>
        @foreach (\App\Support\Enums\TicketStatus::cases() as $statusOption)
            <a href="{{ route('admin.tickets.index', ['status' => $statusOption->value]) }}" class="chip {{ request('status') === $statusOption->value ? 'active' : '' }}">{{ $statusOption->label() }}</a>
        @endforeach
        <a href="{{ route('admin.tickets.index', ['priority' => 'high']) }}" class="chip {{ request('priority') === 'high' ? 'active' : '' }}">High priority</a>
    </div>

    <div class="card-rb">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Tickets</h2>
                <span class="badge-soft">{{ $tickets->total() }}</span>
            </div>

            <div class="table-responsive">
                <table class="table-rb">
                    <thead>
                        <tr>
                            <th>Ticket</th>
                            <th>Customer</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Assigned</th>
                            <th class="text-end">Opened</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tickets as $ticket)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="fw-bold small text-reset">{{ $ticket->ticket_number }}</a>
                                    <div class="small text-muted-2">{{ \Illuminate\Support\Str::limit($ticket->subject, 50) }}</div>
                                </td>
                                <td>
                                    <div class="small">{{ $ticket->user?->name }}</div>
                                    <div class="small text-muted-2">{{ $ticket->user?->email }}</div>
                                </td>
                                <td class="small">{{ ucfirst(str_replace('_', ' ', $ticket->category)) }}</td>
                                <td><x-status-badge :status="$ticket->priority" /></td>
                                <td><x-status-badge :status="$ticket->status" /></td>
                                <td class="small text-muted-2">{{ $ticket->assignee?->name ?? 'Unassigned' }}</td>
                                <td class="text-end small text-muted-2">{{ $ticket->created_at->format('d M, H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted-2 small py-4">No tickets in this view.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $tickets->links() }}</div>
        </div>
    </div>
@endsection
