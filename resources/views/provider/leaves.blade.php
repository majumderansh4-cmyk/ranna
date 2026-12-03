@extends('layouts.app')

@section('title', 'Leave & proxy')
@section('heading', 'Leave & proxy')
@section('subtitle', 'Plan time off and we will arrange a proxy cook for your subscribers.')

@section('content')
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-rb">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Your leave requests</h2>
                        <span class="badge-soft">{{ $leaves->total() }}</span>
                    </div>

                    @forelse ($leaves as $leave)
                        <div class="py-3 soft-divider">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="fw-bold">
                                            {{ $leave->start_date->format('d M') }}
                                            @if (! $leave->start_date->equalTo($leave->end_date))
                                                – {{ $leave->end_date->format('d M Y') }}
                                            @else
                                                {{ $leave->start_date->format('Y') }}
                                            @endif
                                        </span>
                                        <x-status-badge :status="$leave->status" />
                                    </div>
                                    <div class="small text-muted-2">{{ $leave->days() }} day(s)</div>
                                    @if ($leave->reason)
                                        <p class="small text-muted-2 mt-1 mb-0">{{ $leave->reason }}</p>
                                    @endif
                                    @if ($leave->admin_note)
                                        <div class="small mt-1"><i class="bi bi-chat-left-text me-1"></i>{{ $leave->admin_note }}</div>
                                    @endif
                                    @if ($leave->replacements->isNotEmpty())
                                        <div class="small text-muted-2 mt-1">
                                            <i class="bi bi-person-check me-1"></i>
                                            Proxy cook:
                                            @foreach ($leave->replacements as $replacement)
                                                {{ $replacement->replacementCook?->name }}@if (! $loop->last), @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                <div class="small text-muted-2 text-end">
                                    Requested {{ $leave->created_at->diffForHumans() }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-empty icon="🗓️" title="No leave requests" text="When you need a break, submit a request and admin will arrange a proxy cook for your subscribers." />
                    @endforelse

                    <div class="mt-3">{{ $leaves->links() }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-rb mb-4 sticky-summary">
                <div class="card-body">
                    <h2 class="h5 mb-3">Request leave</h2>

                    <div class="alert alert-warning small d-flex gap-2">
                        <i class="bi bi-info-circle"></i>
                        <div>
                            You have <strong>{{ $activeSubscriptions }}</strong> active subscription(s).
                            @if ($activeSubscriptions > 0)
                                Admin will assign a replacement cook to cover the affected meals.
                            @endif
                        </div>
                    </div>

                    <form method="POST" action="{{ route('provider.leaves.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="start_date" class="form-label">From</label>
                            <input type="date" name="start_date" id="start_date" value="{{ old('start_date', today()->toDateString()) }}" min="{{ today()->toDateString() }}" class="form-control @error('start_date') is-invalid @enderror" required>
                            @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="end_date" class="form-label">To</label>
                            <input type="date" name="end_date" id="end_date" value="{{ old('end_date', today()->toDateString()) }}" min="{{ today()->toDateString() }}" class="form-control @error('end_date') is-invalid @enderror" required>
                            @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="reason" class="form-label">Reason (optional)</label>
                            <textarea name="reason" id="reason" rows="3" class="form-control" maxlength="500" placeholder="Family function, travel…">{{ old('reason') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-rb w-100">Submit leave request</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
