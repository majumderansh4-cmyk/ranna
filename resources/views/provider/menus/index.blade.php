@extends('layouts.app')

@section('title', 'Daily menus')
@section('heading', 'Daily menus')
@section('subtitle', 'Publish what you are cooking, set portions and let the neighbourhood order.')

@section('content')
    <div class="row g-4">
        <div class="col-xl-7">
            @forelse ($menus as $menu)
                <div class="card-rb mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-bold">{{ $menu->title }}</span>
                                    <span class="badge-soft {{ $menu->is_published ? 'success' : 'warning' }}">{{ $menu->is_published ? 'Published' : 'Draft' }}</span>
                                    <span class="badge-soft"><i class="bi bi-{{ $menu->meal_period->icon() }} me-1"></i>{{ $menu->meal_period->label() }}</span>
                                </div>
                                <div class="small text-muted-2">
                                    {{ $menu->menu_date->format('D, d M Y') }}
                                    @if ($menu->cutoff_time)
                                        · order by {{ \Illuminate\Support\Str::substr($menu->cutoff_time, 0, 5) }}
                                    @endif
                                </div>
                                <div class="small text-muted-2">
                                    {{ $menu->items->count() }} dish(es)
                                    @if ($menu->lowestPrice() !== null)
                                        · from ₹{{ number_format($menu->lowestPrice()) }}
                                    @endif
                                </div>
                            </div>
                            <div class="text-end">
                                <a href="{{ route('provider.menus.show', $menu) }}" class="btn btn-soft btn-sm">Open menu <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card-rb">
                    <x-empty icon="📖" title="No menus yet" text="Create your first daily menu using the form on the right." />
                </div>
            @endforelse

            <div class="mt-3">{{ $menus->links() }}</div>
        </div>

        <div class="col-xl-5">
            <div class="card-rb sticky-summary">
                <div class="card-body">
                    <h2 class="h5 mb-3">Create a menu</h2>
                    <form method="POST" action="{{ route('provider.menus.store') }}">
                        @csrf

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="menu_date" class="form-label">Date</label>
                                <input type="date" name="menu_date" id="menu_date" value="{{ old('menu_date', today()->toDateString()) }}" min="{{ today()->toDateString() }}" class="form-control @error('menu_date') is-invalid @enderror" required>
                                @error('menu_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label for="meal_period" class="form-label">Meal</label>
                                <select name="meal_period" id="meal_period" class="form-select @error('meal_period') is-invalid @enderror" required>
                                    @foreach (\App\Support\Enums\MealPeriod::cases() as $period)
                                        <option value="{{ $period->value }}" @selected(old('meal_period', 'lunch') === $period->value)>{{ $period->label() }}</option>
                                    @endforeach
                                </select>
                                @error('meal_period')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mt-3">
                            <label for="title" class="form-label">Menu title</label>
                            <input type="text" name="title" id="title" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror" required maxlength="150" placeholder="Sunday Bengali thali">
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mt-3">
                            <label for="description" class="form-label">Description (optional)</label>
                            <textarea name="description" id="description" rows="2" class="form-control" maxlength="1000" placeholder="What makes today's menu special?">{{ old('description') }}</textarea>
                        </div>

                        <div class="mt-3">
                            <label for="cutoff_time" class="form-label">Order cutoff time</label>
                            <input type="time" name="cutoff_time" id="cutoff_time" value="{{ old('cutoff_time', '11:00') }}" class="form-control">
                            <div class="form-text">Orders stop at this time on the menu date.</div>
                        </div>

                        <div class="form-check my-3">
                            <input class="form-check-input" type="checkbox" name="is_published" id="is_published" value="1" @checked(old('is_published'))>
                            <label class="form-check-label small" for="is_published">Publish immediately (you can still add dishes)</label>
                        </div>

                        <button type="submit" class="btn btn-rb w-100">Create menu</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
