<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\SupportTicket;
use App\Services\ActivityLogger;
use App\Support\Enums\TicketStatus;
use Illuminate\Http\Request;

class SupportController extends ApiController
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(Request $request)
    {
        $tickets = SupportTicket::with(['user', 'order', 'assignee'])
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('priority'), fn ($query, $priority) => $query->where('priority', $priority))
            ->latest()
            ->paginate(20);

        return $this->paginate($tickets);
    }

    public function show(SupportTicket $ticket)
    {
        $ticket->load(['messages.sender', 'user', 'order', 'assignee']);

        return $this->success([
            'ticket' => $ticket,
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:3000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        $ticket->messages()->create([
            'sender_id' => $request->user()->id,
            'message' => $data['message'],
            'is_internal' => $request->boolean('is_internal'),
        ]);

        $ticket->update([
            'assigned_to' => $ticket->assigned_to ?? $request->user()->id,
            'status' => $ticket->status === TicketStatus::Open ? TicketStatus::InProgress : $ticket->status,
        ]);

        return $this->success(['ticket' => $ticket->fresh(['messages.sender'])], 'Reply added to the ticket.');
    }

    public function updateStatus(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
        ]);

        $status = TicketStatus::from($data['status']);

        $ticket->update([
            'status' => $status,
            'resolved_at' => in_array($status, [TicketStatus::Resolved, TicketStatus::Closed], true) ? now() : null,
        ]);

        $this->activity->log('support.status', "Ticket {$ticket->ticket_number} set to {$status->value}", $ticket);

        return $this->success(['ticket' => $ticket->fresh()], 'Ticket status updated.');
    }
}