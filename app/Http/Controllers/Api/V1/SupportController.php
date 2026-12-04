<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SupportController extends ApiController
{
    public function index(Request $request)
    {
        $tickets = SupportTicket::with(['messages', 'order'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return $this->paginate($tickets);
    }

    public function show(SupportTicket $ticket, Request $request)
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        $ticket->load(['messages.sender', 'order']);

        return $this->success([
            'ticket' => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'category' => $ticket->category,
                'subject' => $ticket->subject,
                'description' => $ticket->description,
                'priority' => $ticket->priority?->value,
                'status' => $ticket->status?->value,
                'resolved_at' => $ticket->resolved_at?->toIso8601String(),
                'created_at' => $ticket->created_at?->toIso8601String(),
                'messages' => $ticket->messages->map(function ($m) {
                    return [
                        'id' => $m->id,
                        'message' => $m->message,
                        'is_internal' => $m->is_internal,
                        'sender' => $m->sender?->name,
                        'created_at' => $m->created_at?->toIso8601String(),
                    ];
                }),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:2000'],
            'priority' => ['nullable', 'in:low,medium,high'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
        ]);

        try {
            $ticket = SupportTicket::create([
                'user_id' => $request->user()->id,
                'order_id' => $data['order_id'] ?? null,
                'category' => $data['category'],
                'subject' => $data['subject'],
                'description' => $data['description'],
                'priority' => $data['priority'] ?? 'medium',
                'status' => 'open',
                'ticket_number' => 'ST-' . now()->format('ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(5)),
            ]);

            \App\Models\SupportMessage::create([
                'support_ticket_id' => $ticket->id,
                'sender_id' => $request->user()->id,
                'message' => $data['description'],
                'is_internal' => false,
            ]);
        } catch (\Throwable $e) {
            return $this->error('Unable to create ticket.', 422);
        }

        return $this->success([
            'ticket' => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'status' => $ticket->status,
            ],
        ], 'Support ticket created.', 201);
    }

    public function reply(SupportTicket $ticket, Request $request)
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        \App\Models\SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_id' => $request->user()->id,
            'message' => $data['message'],
            'is_internal' => false,
        ]);

        return $this->success(null, 'Reply sent.');
    }
}
