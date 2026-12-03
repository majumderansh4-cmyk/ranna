@extends('layouts.app')

@section('title', 'Kitchen profile')
@section('heading', 'Kitchen profile')
@section('subtitle', 'This is what customers see when they discover your kitchen.')

@section('content')
    <form method="POST" action="{{ route('provider.profile.update') }}">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-xl-7">
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Owner details</h2>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="name" class="form-label">Your name</label>
                                <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="120">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" maxlength="20" placeholder="+91 98300 00000">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                @if ($user->isCook())
                    <div class="card-rb mb-4">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Home kitchen</h2>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="kitchen_name" class="form-label">Kitchen name</label>
                                    <input type="text" name="kitchen_name" id="kitchen_name" value="{{ old('kitchen_name', $profile?->kitchen_name) }}" class="form-control @error('kitchen_name') is-invalid @enderror" required maxlength="120" placeholder="Ma's Kitchen">
                                    @error('kitchen_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="tagline" class="form-label">Tagline</label>
                                    <input type="text" name="tagline" id="tagline" value="{{ old('tagline', $profile?->tagline) }}" class="form-control" maxlength="150" placeholder="Everyday Bengali home cooking, made with mustard oil">
                                </div>
                                <div class="col-sm-6">
                                    <label for="cuisine_type" class="form-label">Cuisine</label>
                                    <input type="text" name="cuisine_type" id="cuisine_type" value="{{ old('cuisine_type', $profile?->cuisine_type) }}" class="form-control @error('cuisine_type') is-invalid @enderror" required maxlength="100" placeholder="Bengali home-style">
                                    @error('cuisine_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="capacity_per_day" class="form-label">Capacity per day</label>
                                    <input type="number" name="capacity_per_day" id="capacity_per_day" value="{{ old('capacity_per_day', $profile?->capacity_per_day ?? 20) }}" class="form-control @error('capacity_per_day') is-invalid @enderror" min="1" max="500" required>
                                    @error('capacity_per_day')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="bio" class="form-label">About your kitchen</label>
                                    <textarea name="bio" id="bio" rows="4" class="form-control" maxlength="2000" placeholder="Tell customers about your cooking, ingredients and specialities.">{{ old('bio', $profile?->bio) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label for="address" class="form-label">Kitchen address</label>
                                    <input type="text" name="address" id="address" value="{{ old('address', $profile?->address) }}" class="form-control" maxlength="255" placeholder="Area, city">
                                </div>
                                <div class="col-sm-4">
                                    <label for="service_radius_km" class="form-label">Service radius (km)</label>
                                    <input type="number" name="service_radius_km" id="service_radius_km" value="{{ old('service_radius_km', $profile?->service_radius_km ?? 5) }}" class="form-control @error('service_radius_km') is-invalid @enderror" min="1" max="50" step="0.5" required>
                                    @error('service_radius_km')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-sm-4">
                                    <label for="latitude" class="form-label">Latitude</label>
                                    <input type="text" name="latitude" id="latitude" value="{{ old('latitude', $profile?->latitude) }}" class="form-control" placeholder="22.5726">
                                </div>
                                <div class="col-sm-4">
                                    <label for="longitude" class="form-label">Longitude</label>
                                    <div class="d-flex gap-2">
                                        <input type="text" name="longitude" id="longitude" value="{{ old('longitude', $profile?->longitude) }}" class="form-control" placeholder="88.3639">
                                        <button type="button" class="btn btn-icon" title="Use my current location" data-geolocate-address data-lat-target="#latitude" data-lng-target="#longitude"><i class="bi bi-crosshair"></i></button>
                                    </div>
                                </div>
                            </div>

                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="is_available" id="is_available" value="1" @checked(old('is_available', $profile?->is_available ?? true))>
                                <label class="form-check-label small" for="is_available">Accept new orders (show as available)</label>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($user->isRestaurant())
                    <div class="card-rb mb-4">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Restaurant details</h2>
                            <p class="small text-muted-2">The name above is shown as your restaurant name. Add the rest of your details here.</p>
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label for="cuisine" class="form-label">Cuisine</label>
                                    <input type="text" name="cuisine" id="cuisine" value="{{ old('cuisine', $profile?->cuisine) }}" class="form-control" maxlength="100" placeholder="Bengali, Mughlai">
                                </div>
                                <div class="col-sm-6">
                                    <label for="service_radius_km" class="form-label">Service radius (km)</label>
                                    <input type="number" name="service_radius_km" id="service_radius_km" value="{{ old('service_radius_km', $profile?->service_radius_km ?? 5) }}" class="form-control" min="1" max="50" step="0.5" required>
                                </div>
                                <div class="col-12">
                                    <label for="description" class="form-label">About the restaurant</label>
                                    <textarea name="description" id="description" rows="3" class="form-control" maxlength="2000">{{ old('description', $profile?->description) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label for="address" class="form-label">Address</label>
                                    <input type="text" name="address" id="address" value="{{ old('address', $profile?->address) }}" class="form-control @error('address') is-invalid @enderror" required maxlength="255">
                                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="opening_time" class="form-label">Opens at</label>
                                    <input type="time" name="opening_time" id="opening_time" value="{{ old('opening_time', $profile?->opening_time ? \Illuminate\Support\Str::substr($profile->opening_time, 0, 5) : '08:00') }}" class="form-control">
                                </div>
                                <div class="col-sm-6">
                                    <label for="closing_time" class="form-label">Closes at</label>
                                    <input type="time" name="closing_time" id="closing_time" value="{{ old('closing_time', $profile?->closing_time ? \Illuminate\Support\Str::substr($profile->closing_time, 0, 5) : '22:00') }}" class="form-control">
                                </div>
                                <div class="col-sm-4">
                                    <label for="latitude" class="form-label">Latitude</label>
                                    <input type="text" name="latitude" id="latitude" value="{{ old('latitude', $profile?->latitude) }}" class="form-control">
                                </div>
                                <div class="col-sm-4">
                                    <label for="longitude" class="form-label">Longitude</label>
                                    <div class="d-flex gap-2">
                                        <input type="text" name="longitude" id="longitude" value="{{ old('longitude', $profile?->longitude) }}" class="form-control">
                                        <button type="button" class="btn btn-icon" title="Use my current location" data-geolocate-address data-lat-target="#latitude" data-lng-target="#longitude"><i class="bi bi-crosshair"></i></button>
                                    </div>
                                </div>
                                <div class="col-sm-4 d-flex align-items-end">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="is_open" id="is_open" value="1" @checked(old('is_open', $profile?->is_open ?? true))>
                                        <label class="form-check-label small" for="is_open">Currently open</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <button type="submit" class="btn btn-rb">Save kitchen profile</button>
            </div>

            <div class="col-xl-5">
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="avatar-circle lg">{{ $user->initials() }}</span>
                            <div>
                                <div class="fw-bold">{{ $user->providerName() }}</div>
                                <div class="small text-muted-2">{{ $user->email }}</div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @if ($profile?->is_verified)
                                <span class="badge-soft success"><i class="bi bi-patch-check me-1"></i>Verified kitchen</span>
                            @else
                                <span class="badge-soft warning"><i class="bi bi-hourglass-split me-1"></i>Verification pending</span>
                            @endif
                            <span class="badge-soft">{{ $user->role->label() }}</span>
                        </div>
                        @if ($profile?->rating_count)
                            <hr class="hr-soft">
                            <x-stars :rating="$profile->rating_avg" :count="$profile->rating_count" />
                        @endif
                    </div>
                </div>

                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted-2 mb-3">Why these details matter</h2>
                        <ul class="small text-muted-2 ps-3 d-flex flex-column gap-2 mb-0">
                            <li><strong>Service radius</strong> decides which customers see you in nearby search.</li>
                            <li><strong>Coordinates</strong> power distance sorting. Use the crosshair to fill them from your browser.</li>
                            <li><strong>Capacity</strong> helps you avoid more orders than you can cook in a day.</li>
                            <li>Changes to verification status are reviewed by the Ranna Bari team.</li>
                        </ul>
                    </div>
                </div>

                @if ($user->isCook())
                    <div class="card-rb">
                        <div class="card-body">
                            <h2 class="h6 text-uppercase text-muted-2 mb-2">Subscriptions &amp; leave</h2>
                            <p class="small text-muted-2 mb-3">Active subscribers depend on your daily meals. If you need time off, request leave early so a proxy cook can be arranged.</p>
                            <a href="{{ route('provider.leaves.index') }}" class="btn btn-soft btn-sm w-100"><i class="bi bi-calendar-x me-1"></i> Manage leave</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </form>
@endsection
