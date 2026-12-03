<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\CookLeave;
use App\Models\Subscription;
use App\Support\Enums\SubscriptionStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isCook(), 403);

        $leaves = CookLeave::withCount('replacements')
            ->where('cook_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        $activeSubscriptions = Subscription::where('provider_id', $request->user()->id)
            ->where('status', SubscriptionStatus::Active->value)
            ->count();

        return view('provider.leaves', compact('leaves', 'activeSubscriptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isCook(), 403);

        $data = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        CookLeave::create([
            'cook_id' => $request->user()->id,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'reason' => $data['reason'] ?? null,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Leave request submitted. Admin will arrange a replacement cook.');
    }
}
