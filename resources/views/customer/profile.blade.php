@extends('layouts.app')

@section('title', 'Profile & addresses')
@section('heading', 'Profile &amp; addresses')
@section('subtitle', 'Keep your contact details and delivery locations up to date.')

@section('content')
    @php
        $profile = $user->customerProfile;
    @endphp

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="avatar-circle lg">{{ $user->initials() }}</span>
                        <div>
                            <div class="fw-bold">{{ $user->name }}</div>
                            <div class="small text-muted-2">{{ $user->email }}</div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('customer.profile.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="name" class="form-label">Full name</label>
                            <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" placeholder="+91 98300 00000">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label for="dietary_preferences" class="form-label">Dietary preferences</label>
                            <input type="text" name="dietary_preferences" id="dietary_preferences" value="{{ old('dietary_preferences', $profile?->dietary_preferences) }}" class="form-control" placeholder="No onion, less spicy, pescatarian…" maxlength="150">
                            <div class="form-text">Shared with kitchens when you place an order.</div>
                        </div>

                        <button type="submit" class="btn btn-rb w-100">Save profile</button>
                    </form>
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted-2 mb-3">Location access</h2>
                    <p class="small text-muted-2 mb-3">
                        Saving coordinates for an address helps us show kitchens that actually deliver to you.
                        Your browser will ask for permission before sharing your location.
                    </p>
                    <button
                        type="button"
                        class="btn btn-soft w-100"
                        data-geolocate-address
                        data-lat-target="#address-latitude-new"
                        data-lng-target="#address-longitude-new"
                    >
                        <i class="bi bi-crosshair me-1"></i> Use my current location for new address
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Saved addresses</h2>
                        <span class="badge-soft">{{ $addresses->count() }}</span>
                    </div>

                    @forelse ($addresses as $address)
                        <div class="border rounded-4 p-3 mb-3" style="border-color: var(--rb-line) !important">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold">{{ $address->label }}</span>
                                        @if ($address->is_default)
                                            <span class="badge-soft success">Default</span>
                                        @endif
                                        @if ($address->hasCoordinates())
                                            <span class="badge-soft info"><i class="bi bi-geo"></i> Located</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted-2">{{ $address->recipient_name }} · {{ $address->phone }}</div>
                                    <div class="small mt-1">{{ $address->fullAddress() }}</div>
                                </div>
                                <div class="d-flex align-items-start gap-1">
                                    @unless ($address->is_default)
                                        <form method="POST" action="{{ route('customer.addresses.default', $address) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-soft btn-sm">Make default</button>
                                        </form>
                                    @endunless
                                    <button class="btn btn-icon btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#edit-address-{{ $address->id }}" aria-label="Edit address">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="{{ route('customer.addresses.destroy', $address) }}" data-confirm="Remove this address?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-icon btn-sm text-danger" aria-label="Delete address"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </div>

                            <div class="collapse mt-3" id="edit-address-{{ $address->id }}">
                                <form method="POST" action="{{ route('customer.addresses.update', $address) }}">
                                    @csrf
                                    @method('PUT')
                                    @include('customer.partials.address-fields', ['address' => $address])
                                    <div class="d-flex gap-2 mt-3">
                                        <button type="submit" class="btn btn-rb btn-sm">Update address</button>
                                        <button type="button" class="btn btn-soft btn-sm" data-bs-toggle="collapse" data-bs-target="#edit-address-{{ $address->id }}">Cancel</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @empty
                        <x-empty icon="📍" title="No addresses yet" text="Add your first delivery address below so you can start ordering." />
                    @endforelse
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h5 mb-3">Add a new address</h2>
                    <form method="POST" action="{{ route('customer.addresses.store') }}">
                        @csrf
                        @include('customer.partials.address-fields', ['address' => null])
                        <button type="submit" class="btn btn-rb mt-3">Save address</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
