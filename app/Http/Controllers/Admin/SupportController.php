<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\ActivityLogger;
use App\Support\Enums\TicketStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(Request $request): View
    {
        $tickets = SupportTicket::with(['user', 'order', 'assignee'])
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('priority'), fn ($query, $priority) => $query->where('priority', $priority))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.support.index', compact('tickets'));
    }

    public function show(SupportTicket $ticket): View
    {
        $ticket->load(['messages.sender', 'user', 'order', 'assignee']);

        return view('admin.support.show', compact('ticket'));
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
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

        return back()->with('success', 'Reply added to the ticket.');
    }

    public function updateStatus(Request $request, SupportTicket $ticket): RedirectResponse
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

        return back()->with('success', 'Ticket status updated.');
    }
}
