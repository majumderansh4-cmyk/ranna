@extends('layouts.app')

@section('title', 'Users')
@section('heading', 'Users')
@section('subtitle', 'Everyone who uses Ranna Bari — customers, kitchens and delivery partners.')

@section('content')
    <div class="card-rb mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
                <div class="col-sm-5">
                    <label for="q" class="form-label">Search</label>
                    <input type="text" name="q" id="q" value="{{ request('q') }}" class="form-control" placeholder="Name, email or phone">
                </div>
                <div class="col-sm-3">
                    <label for="role" class="form-label">Role</label>
                    <select name="role" id="role" class="form-select">
                        <option value="">All roles</option>
                        @foreach (\App\Support\Enums\Role::cases() as $roleOption)
                            <option value="{{ $roleOption->value }}" @selected(request('role') === $roleOption->value)>{{ $roleOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-2">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Any</option>
                        @foreach (\App\Support\Enums\UserStatus::cases() as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected(request('status') === $statusOption->value)>{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-2">
                    <button type="submit" class="btn btn-rb w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card-rb">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">User directory</h2>
                <span class="badge-soft">{{ $users->total() }}</span>
            </div>

            <div class="table-responsive">
                <table class="table-rb">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th class="text-end">Change status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar-circle sm">{{ $user->initials() }}</span>
                                        <div>
                                            <div class="small fw-bold">{{ $user->providerName() }}</div>
                                            <div class="small text-muted-2">{{ $user->email }}</div>
                                            @if ($user->phone)
                                                <div class="small text-muted-2">{{ $user->phone }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-soft">{{ $user->role->label() }}</span>
                                    @if ($user->isProvider() && ! $user->isVerifiedProvider())
                                        <div class="small text-muted-2 mt-1">Unverified</div>
                                    @endif
                                </td>
                                <td><x-status-badge :status="$user->status" /></td>
                                <td class="small text-muted-2">{{ $user->created_at->format('d M Y') }}</td>
                                <td class="text-end">
                                    @if ((int) $user->id === (int) auth()->id())
                                        <span class="small text-muted-2">You</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.status', $user) }}" class="d-flex gap-2 justify-content-end">
                                            @csrf
                                            <select name="status" class="form-select form-select-sm" style="max-width: 130px" aria-label="Status for {{ $user->name }}">
                                                @foreach (\App\Support\Enums\UserStatus::cases() as $statusOption)
                                                    <option value="{{ $statusOption->value }}" @selected($user->status === $statusOption)>{{ $statusOption->label() }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn-soft btn-sm">Save</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted-2 small py-4">No users match this filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $users->links() }}</div>
        </div>
    </div>
@endsection
