@extends('layouts.app')

@section('title', 'Cook leaves')
@section('heading', 'Cook leaves')
@section('subtitle', 'Approve time off and assign proxy cooks to cover subscriptions.')

@section('content')
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.leaves.index') }}" class="chip {{ ! request('status') ? 'active' : '' }}">All requests</a>
        @foreach (\App\Support\Enums\LeaveStatus::cases() as $statusOption)
            <a href="{{ route('admin.leaves.index', ['status' => $statusOption->value]) }}" class="chip {{ request('status') === $statusOption->value ? 'active' : '' }}">{{ $statusOption->label() }}</a>
        @endforeach
    </div>

    @forelse ($leaves as $leave)
        <div class="card-rb mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold">{{ $leave->cook?->providerName() }}</span>
                            <x-status-badge :status="$leave->status" />
                        </div>
                        <div class="small text-muted-2">
                            {{ $leave->start_date->format('D, d M Y') }}
                            @if (! $leave->start_date->equalTo($leave->end_date))
                                – {{ $leave->end_date->format('D, d M Y') }}
                            @endif
                            · {{ $leave->days() }} day(s)
                        </div>
                        <div class="small text-muted-2">Requested {{ $leave->created_at->diffForHumans() }}</div>
                        @if ($leave->reason)
                            <p class="small mt-2 mb-1">{{ $leave->reason }}</p>
                        @endif
                        @if ($leave->admin_note)
                            <div class="small text-muted-2"><i class="bi bi-chat-left-text me-1"></i>{{ $leave->admin_note }}</div>
                        @endif
                        @if ($leave->reviewer)
                            <div class="small text-muted-2">Reviewed by {{ $leave->reviewer->name }}</div>
                        @endif
                    </div>

                    <div class="text-end">
                        @if ($leave->status === \App\Support\Enums\LeaveStatus::Pending)
                            <div class="d-flex flex-wrap gap-2 justify-content-end">
                                <form method="POST" action="{{ route('admin.leaves.approve', $leave) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-rb btn-sm">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.leaves.reject', $leave) }}" data-confirm="Reject this leave request?">
                                    @csrf
                                    <button type="submit" class="btn btn-soft btn-sm text-danger">Reject</button>
                                </form>
                            </div>
                        @elseif ($leave->status === \App\Support\Enums\LeaveStatus::Approved)
                            <span class="badge-soft success">Approved</span>
                        @else
                            <span class="badge-soft danger">Rejected</span>
                        @endif
                    </div>
                </div>

                @if ($leave->status === \App\Support\Enums\LeaveStatus::Approved)
                    <hr class="hr-soft">

                    @if ($leave->replacements->isNotEmpty())
                        <div class="mb-3">
                            <div class="small text-uppercase text-muted-2 fw-bold mb-2">Proxy assignments</div>
                            @foreach ($leave->replacements as $replacement)
                                <div class="d-flex justify-content-between align-items-center py-1 small">
                                    <span>
                                        <i class="bi bi-person-check me-1"></i>
                                        {{ $replacement->replacementCook?->name }}
                                        @if ($replacement->subscriptionMeal?->scheduled_date)
                                            · {{ $replacement->subscriptionMeal->scheduled_date->format('d M') }}
                                        @endif
                                    </span>
                                    <span class="text-muted-2">₹{{ number_format($replacement->compensation) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.leaves.assign', $leave) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-sm-6">
                            <label class="form-label" for="replacement-{{ $leave->id }}">Assign a replacement cook</label>
                            <select name="replacement_cook_id" id="replacement-{{ $leave->id }}" class="form-select form-select-sm" required>
                                <option value="">Choose a cook…</option>
                                @foreach ($replacementCooks as $cook)
                                    @if ((int) $cook->id !== (int) $leave->cook_id)
                                        <option value="{{ $cook->id }}">{{ $cook->providerName() }} — {{ $cook->cookProfile?->address ?? $cook->email }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <button type="submit" class="btn btn-rb btn-sm">Assign proxy</button>
                        </div>
                        <div class="col-sm-2 text-sm-end small text-muted-2">
                            ₹{{ number_format((float) \App\Models\Setting::get('replacement_compensation_per_meal', 40)) }} / meal
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="card-rb">
            <x-empty icon="🌴" title="No leave requests" text="When a cook asks for time off, it will show up here for approval." />
        </div>
    @endforelse

    <div class="mt-3">{{ $leaves->links() }}</div>
@endsection
