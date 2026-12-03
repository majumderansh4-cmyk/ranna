@extends('layouts.auth')

@section('title', 'Create your account')

@section('content')
    <h1 class="h3 mb-1">Join Ranna Bari</h1>
    <p class="text-muted-2 mb-4">One account for ordering, cooking or delivering.</p>

    <form method="POST" action="{{ route('register.store') }}">
        @csrf

        <div class="mb-3">
            <label class="form-label d-block">I want to join as</label>
            <div class="row g-2">
                @foreach ($roles as $role)
                    <div class="col-6">
                        <label class="role-option">
                            <input type="radio" name="role" value="{{ $role->value }}" class="form-check-input mt-1" @checked(old('role', 'customer') === $role->value)>
                            <span>
                                <span class="r-title d-block">{{ $role->label() }}</span>
                                <span class="r-desc">
                                    @switch($role->value)
                                        @case('customer') Order home-cooked meals @break
                                        @case('cook') Sell from your home kitchen @break
                                        @case('restaurant') List your restaurant @break
                                        @case('delivery') Deliver meals nearby @break
                                    @endswitch
                                </span>
                            </span>
                        </label>
                    </div>
                @endforeach
            </div>
            @error('role')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="row g-3">
            <div class="col-sm-6">
                <label for="name" class="form-label">Full name</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required placeholder="Ananya Sen">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label for="phone" class="form-label">Phone</label>
                <input type="text" name="phone" id="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" required placeholder="+91 98300 00000">
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="mb-3 mt-3">
            <label for="email" class="form-label">Email address</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required placeholder="you@example.com">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="row g-3">
            <div class="col-sm-6">
                <label for="password" class="form-label">Password</label>
                <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password" placeholder="At least 8 characters">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label for="password_confirmation" class="form-label">Confirm password</label>
                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required autocomplete="new-password" placeholder="Repeat password">
            </div>
        </div>

        <div class="form-check my-4">
            <input class="form-check-input" type="checkbox" name="terms" id="terms" value="1" required>
            <label class="form-check-label small" for="terms">
                I agree to the terms of service and understand that UPI payments are verified manually.
            </label>
            @error('terms')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-rb w-100 py-2">Create my account</button>
    </form>

    <p class="text-center text-muted-2 mt-4 mb-0">
        Already have an account? <a href="{{ route('login') }}" class="fw-bold">Sign in</a>
    </p>
@endsection
