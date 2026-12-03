@php
    $prefix = $address?->id ?? 'new';
@endphp

<div class="row g-3">
    <div class="col-sm-4">
        <label for="label-{{ $prefix }}" class="form-label">Label</label>
        <input type="text" name="label" id="label-{{ $prefix }}" value="{{ old('label', $address?->label ?? 'Home') }}" class="form-control" required maxlength="30" placeholder="Home, Office…">
    </div>
    <div class="col-sm-4">
        <label for="recipient_name-{{ $prefix }}" class="form-label">Recipient</label>
        <input type="text" name="recipient_name" id="recipient_name-{{ $prefix }}" value="{{ old('recipient_name', $address?->recipient_name ?? auth()->user()->name) }}" class="form-control" required maxlength="120">
    </div>
    <div class="col-sm-4">
        <label for="address_phone-{{ $prefix }}" class="form-label">Phone</label>
        <input type="text" name="phone" id="address_phone-{{ $prefix }}" value="{{ old('phone', $address?->phone ?? auth()->user()->phone) }}" class="form-control" required maxlength="20">
    </div>

    <div class="col-12">
        <label for="address_line-{{ $prefix }}" class="form-label">Address line</label>
        <input type="text" name="address_line" id="address_line-{{ $prefix }}" value="{{ old('address_line', $address?->address_line) }}" class="form-control" required maxlength="255" placeholder="Flat, house number, street">
    </div>

    <div class="col-sm-4">
        <label for="area-{{ $prefix }}" class="form-label">Area</label>
        <input type="text" name="area" id="area-{{ $prefix }}" value="{{ old('area', $address?->area) }}" class="form-control" required maxlength="120" placeholder="Salt Lake">
    </div>
    <div class="col-sm-4">
        <label for="city-{{ $prefix }}" class="form-label">City</label>
        <input type="text" name="city" id="city-{{ $prefix }}" value="{{ old('city', $address?->city ?? 'Kolkata') }}" class="form-control" required maxlength="80">
    </div>
    <div class="col-sm-4">
        <label for="pincode-{{ $prefix }}" class="form-label">Pincode</label>
        <input type="text" name="pincode" id="pincode-{{ $prefix }}" value="{{ old('pincode', $address?->pincode) }}" class="form-control" required maxlength="10">
    </div>

    <div class="col-sm-5">
        <label for="state-{{ $prefix }}" class="form-label">State</label>
        <input type="text" name="state" id="state-{{ $prefix }}" value="{{ old('state', $address?->state ?? 'West Bengal') }}" class="form-control" required maxlength="80">
    </div>
    <div class="col-sm-3">
        <label for="address-latitude-{{ $prefix }}" class="form-label">Latitude</label>
        <input type="text" name="latitude" id="address-latitude-{{ $prefix }}" value="{{ old('latitude', $address?->latitude) }}" class="form-control" placeholder="optional">
    </div>
    <div class="col-sm-4">
        <label for="address-longitude-{{ $prefix }}" class="form-label">Longitude</label>
        <div class="d-flex gap-2">
            <input type="text" name="longitude" id="address-longitude-{{ $prefix }}" value="{{ old('longitude', $address?->longitude) }}" class="form-control" placeholder="optional">
            <button
                type="button"
                class="btn btn-icon"
                title="Use my current location"
                data-geolocate-address
                data-lat-target="#address-latitude-{{ $prefix }}"
                data-lng-target="#address-longitude-{{ $prefix }}"
            ><i class="bi bi-crosshair"></i></button>
        </div>
    </div>

    <div class="col-12">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_default" id="is_default-{{ $prefix }}" value="1" @checked(old('is_default', $address?->is_default))>
            <label class="form-check-label small" for="is_default-{{ $prefix }}">Use as my default delivery address</label>
        </div>
    </div>
</div>

@if ($errors->any())
    <div class="text-danger small mt-2">Please correct the highlighted fields above.</div>
@endif
