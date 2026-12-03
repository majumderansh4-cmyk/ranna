@extends('layouts.app')

@section('title', 'New support ticket')
@section('heading', 'Open a support ticket')
@section('subtitle', 'Tell us what happened and we will look into it.')

@section('content')
    <form method="POST" action="{{ route('customer.support.store') }}">
        @csrf
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="category" class="form-label">Category</label>
                                <select name="category" id="category" class="form-select @error('category') is-invalid @enderror" required>
                                    @foreach ($categories as $value => $label)
                                        <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label for="priority" class="form-label">Priority</label>
                                <select name="priority" id="priority" class="form-select @error('priority') is-invalid @enderror" required>
                                    <option value="low" @selected(old('priority') === 'low')>Low — a general question</option>
                                    <option value="medium" @selected(old('priority', 'medium') === 'medium')>Medium — affects an order</option>
                                    <option value="high" @selected(old('priority') === 'high')>High — urgent problem</option>
                                </select>
                                @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="subject" class="form-label">Subject</label>
                                <input type="text" name="subject" id="subject" value="{{ old('subject') }}" class="form-control @error('subject') is-invalid @enderror" required maxlength="150" placeholder="A short summary">
                                @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="order_id" class="form-label">Related order (optional)</label>
                                <select name="order_id" id="order_id" class="form-select">
                                    <option value="">Not about a specific order</option>
                                    @foreach ($orders as $order)
                                        <option value="{{ $order->id }}" @selected(old('order_id') == $order->id)>
                                            {{ $order->order_number }} — {{ $order->provider->providerName() }} — ₹{{ number_format($order->total) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label">What happened?</label>
                                <textarea name="description" id="description" rows="6" class="form-control @error('description') is-invalid @enderror" required maxlength="3000" placeholder="Include what you ordered, when it happened and what you would like us to do.">{{ old('description') }}</textarea>
                                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-rb">Submit ticket</button>
                    <a href="{{ route('customer.support.index') }}" class="btn btn-soft">Cancel</a>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card-rb">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted-2 mb-3">What happens next</h2>
                        <ol class="small text-muted-2 ps-3 d-flex flex-column gap-2 mb-0">
                            <li>Your ticket is logged with a reference number.</li>
                            <li>Our team replies on the ticket thread, usually within one working day.</li>
                            <li>For payment issues, keep your UPI reference handy.</li>
                            <li>You can reply any time from the ticket page.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
