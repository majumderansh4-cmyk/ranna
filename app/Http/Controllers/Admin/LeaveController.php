<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CookLeave;
use App\Models\ReplacementAssignment;
use App\Models\Setting;
use App\Models\SubscriptionMeal;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\LedgerService;
use App\Support\Enums\LeaveStatus;
use App\Support\Enums\ReplacementStatus;
use App\Support\Enums\SubscriptionMealStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __construct(
        private LedgerService $ledger,
        private ActivityLogger $activity,
    ) {
    }

    public function index(Request $request): View
    {
        $leaves = CookLeave::with(['cook.cookProfile', 'reviewer', 'replacements.replacementCook'])
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $replacementCooks = User::where('role', 'cook')
            ->where('status', 'active')
            ->with('cookProfile')
            ->get();

        return view('admin.leaves.index', compact('leaves', 'replacementCooks'));
    }

    public function approve(Request $request, CookLeave $leave): RedirectResponse
    {
        $leave->update([
            'status' => LeaveStatus::Approved,
            'reviewed_by' => $request->user()->id,
            'admin_note' => $request->input('admin_note'),
        ]);

        $this->activity->log('leave.approved', "Leave #{$leave->id} approved", $leave);

        return back()->with('success', 'Leave approved. Assign a replacement cook for the affected meals.');
    }

    public function reject(Request $request, CookLeave $leave): RedirectResponse
    {
        $leave->update([
            'status' => LeaveStatus::Rejected,
            'reviewed_by' => $request->user()->id,
            'admin_note' => $request->input('admin_note'),
        ]);

        return back()->with('success', 'Leave request rejected.');
    }

    public function assign(Request $request, CookLeave $leave): RedirectResponse
    {
        $data = $request->validate([
            'replacement_cook_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $replacement = User::where('role', 'cook')->findOrFail($data['replacement_cook_id']);

        if ((int) $replacement->id === (int) $leave->cook_id) {
            return back()->with('error', 'Choose a different cook as the replacement.');
        }

        $perMeal = (float) Setting::get('replacement_compensation_per_meal', 40);
        $created = 0;

        DB::transaction(function () use ($leave, $replacement, $perMeal, &$created) {
            $meals = SubscriptionMeal::query()
                ->whereHas('subscription', function ($query) use ($leave) {
                    $query->where('provider_id', $leave->cook_id)
                        ->where('status', 'active');
                })
                ->whereBetween('scheduled_date', [$leave->start_date->toDateString(), $leave->end_date->toDateString()])
                ->where('status', SubscriptionMealStatus::Scheduled->value)
                ->get();

            foreach ($meals as $meal) {
                $assignment = ReplacementAssignment::firstOrCreate(
                    [
                        'cook_leave_id' => $leave->id,
                        'subscription_meal_id' => $meal->id,
                        'replacement_cook_id' => $replacement->id,
                    ],
                    [
                        'original_cook_id' => $leave->cook_id,
                        'status' => ReplacementStatus::Accepted,
                        'compensation' => $perMeal,
                        'note' => 'Assigned by admin as proxy cook.',
                    ],
                );

                if ($assignment->wasRecentlyCreated) {
                    $created++;
                }
            }

            $total = round($created * $perMeal, 2);

            if ($total > 0) {
                $this->ledger->recordCompensation(
                    $replacement,
                    $total,
                    null,
                    null,
                    "Proxy cooking compensation for leave #{$leave->id}",
                    ['cook_leave_id' => $leave->id, 'meals' => $created],
                );
            }

            $leave->update([
                'status' => LeaveStatus::Approved,
                'reviewed_by' => auth()->id(),
            ]);
        });

        $this->activity->log('leave.replacement', "Replacement cook {$replacement->name} assigned to leave #{$leave->id}", $leave, [
            'meals' => $created,
        ]);

        return back()->with('success', "{$replacement->name} assigned to {$created} meal(s). Compensation recorded in the ledger.");
    }
}
