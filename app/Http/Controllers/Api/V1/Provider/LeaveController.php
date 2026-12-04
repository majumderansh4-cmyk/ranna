<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\CookLeave;
use App\Models\Subscription;
use App\Support\Enums\SubscriptionStatus;
use Illuminate\Http\Request;

class LeaveController extends ApiController
{
    public function index(Request $request)
    {
        $leaves = CookLeave::withCount('replacements')
            ->where('cook_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return $this->paginate($leaves, [
            'active_subscriptions' => Subscription::where('provider_id', $request->user()->id)
                ->where('status', SubscriptionStatus::Active->value)
                ->count(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $leave = CookLeave::create([
            'cook_id' => $request->user()->id,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'reason' => $data['reason'] ?? null,
            'status' => 'pending',
        ]);

        return $this->success([
            'leave' => $leave,
        ], 'Leave request submitted. Admin will arrange a replacement cook.', 201);
    }
}