<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\ActivityLogger;
use App\Support\Enums\TicketPriority;
use App\Support\Enums\TicketStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SupportController extends Controller
{
    public const CATEGORIES = [
        'ordering' => 'Ordering',
        'payments' => 'Payments',
        'delivery' => 'Delivery',
        'subscription' => 'Subscription',
        'food_requests' => 'Food requests',
        'refunds' => 'Refunds',
        'account' => 'Account issues',
    ];

    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(Request $request): View
    {
        $tickets = SupportTicket::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('customer.support.index', compact('tickets'));
    }

    public function create(Request $request): View
    {
        return view('customer.support.create', [
            'categories' => self::CATEGORIES,
            'orders' => $request->user()->orders()->latest()->take(10)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(self::CATEGORIES))],
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:3000'],
            'priority' => ['required', 'in:low,medium,high'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
        ]);

        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-'.now()->format('ymd').'-'.strtoupper(Str::random(4)),
            'user_id' => $request->user()->id,
            'order_id' => $data['order_id'] ?? null,
            'category' => $data['category'],
            'subject' => $data['subject'],
            'description' => $data['description'],
            'priority' => TicketPriority::from($data['priority']),
            'status' => TicketStatus::Open,
        ]);

        $this->activity->log('support.created', "Ticket {$ticket->ticket_number} opened", $ticket);

        return redirect()->route('customer.support.show', $ticket)
            ->with('success', 'Support ticket created. Our team will respond soon.');
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        $ticket->load(['messages.sender', 'order', 'assignee']);

        return view('customer.support.show', compact('ticket'));
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $ticket->messages()->create([
            'sender_id' => $request->user()->id,
            'message' => $data['message'],
        ]);

        if ($ticket->status === TicketStatus::Resolved || $ticket->status === TicketStatus::Closed) {
            $ticket->update(['status' => TicketStatus::Open, 'resolved_at' => null]);
        }

        return back()->with('success', 'Reply sent.');
    }
}
