@extends('layouts.auth')

@section('title', 'Sign in')

@section('content')
    <h1 class="h3 mb-1">Welcome back</h1>
    <p class="text-muted-2 mb-4">Sign in to order, manage your kitchen or deliver.</p>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="email" placeholder="you@example.com">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label for="password" class="form-label">Password</label>
                <a href="#" class="small">Forgot password?</a>
            </div>
            <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password" placeholder="••••••••">
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
            <label class="form-check-label small" for="remember">Keep me signed in on this device</label>
        </div>

        <button type="submit" class="btn btn-rb w-100 py-2">Sign in</button>
    </form>

    <p class="text-center text-muted-2 mt-4 mb-0">
        New to Ranna Bari? <a href="{{ route('register') }}" class="fw-bold">Create an account</a>
    </p>

    <div class="card-rb mt-4">
        <div class="card-body py-3">
            <div class="mini-label mb-2">Demo accounts (after seeding)</div>
            <div class="small text-muted-2">
                <div><strong>admin@rannabari.test</strong> · password</div>
                <div><strong>customer@rannabari.test</strong> · password</div>
                <div><strong>cook@rannabari.test</strong> · password</div>
            </div>
        </div>
    </div>
@endsection
