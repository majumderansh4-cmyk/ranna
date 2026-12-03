@extends('layouts.app')

@section('title', $menu->title)
@section('heading', $menu->title)
@section('subtitle', $menu->menu_date->format('D, d M Y').' · '.$menu->meal_period->label())

@section('actions')
    <a href="{{ route('provider.menus.index') }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> All menus</a>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-rb mb-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge-soft {{ $menu->is_published ? 'success' : 'warning' }}">{{ $menu->is_published ? 'Published' : 'Draft' }}</span>
                            <span class="badge-soft"><i class="bi bi-{{ $menu->meal_period->icon() }} me-1"></i>{{ $menu->meal_period->label() }}</span>
                            @if ($menu->cutoff_time)
                                <span class="badge-soft info"><i class="bi bi-clock-history me-1"></i>Cutoff {{ \Illuminate\Support\Str::substr($menu->cutoff_time, 0, 5) }}</span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('provider.menus.publish', $menu) }}">
                            @csrf
                            <button type="submit" class="btn {{ $menu->is_published ? 'btn-soft' : 'btn-rb' }} btn-sm">
                                {{ $menu->is_published ? 'Unpublish' : 'Publish menu' }}
                            </button>
                        </form>
                    </div>

                    @if ($menu->description)
                        <p class="text-muted-2">{{ $menu->description }}</p>
                    @endif

                    <hr class="hr-soft">

                    <h2 class="h6 text-uppercase text-muted-2 mb-3">Dishes on this menu</h2>

                    @forelse ($menu->items as $item)
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 soft-divider">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2">
                                    @if ($item->foodItem)
                                        <span class="food-dot {{ $item->foodItem->food_type->dotClass() }}" title="{{ $item->foodItem->food_type->label() }}"></span>
                                    @endif
                                    <span class="fw-bold">{{ $item->name }}</span>
                                    @unless ($item->is_available)
                                        <span class="badge-soft danger">Unavailable</span>
                                    @endunless
                                </div>
                                @if ($item->description)
                                    <div class="small text-muted-2">{{ \Illuminate\Support\Str::limit($item->description, 100) }}</div>
                                @endif
                                <div class="small text-muted-2">{{ $item->remainingQuantity() }} of {{ $item->available_quantity }} portions left</div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="fw-bold">₹{{ number_format($item->price) }}</span>
                                <form method="POST" action="{{ route('provider.menus.items.destroy', [$menu, $item]) }}" data-confirm="Remove {{ $item->name }} from this menu?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-sm text-danger" aria-label="Remove dish"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <x-empty icon="🍛" title="No dishes yet" text="Add the first dish using the form beside this panel." />
                    @endforelse
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h5 mb-3">Menu settings</h2>
                    <form method="POST" action="{{ route('provider.menus.update', $menu) }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label">Date</label>
                                <input type="date" name="menu_date" value="{{ old('menu_date', $menu->menu_date->toDateString()) }}" min="{{ today()->toDateString() }}" class="form-control" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">Meal</label>
                                <select name="meal_period" class="form-select" required>
                                    @foreach (\App\Support\Enums\MealPeriod::cases() as $period)
                                        <option value="{{ $period->value }}" @selected($menu->meal_period === $period)>{{ $period->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Title</label>
                                <input type="text" name="title" value="{{ old('title', $menu->title) }}" class="form-control" required maxlength="150">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" rows="2" class="form-control" maxlength="1000">{{ old('description', $menu->description) }}</textarea>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">Cutoff time</label>
                                <input type="time" name="cutoff_time" value="{{ old('cutoff_time', $menu->cutoff_time ? \Illuminate\Support\Str::substr($menu->cutoff_time, 0, 5) : '') }}" class="form-control">
                            </div>
                            <div class="col-sm-6 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_published" id="update-published" value="1" @checked($menu->is_published)>
                                    <label class="form-check-label small" for="update-published">Published</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-rb mt-3">Save changes</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-rb sticky-summary">
                <div class="card-body">
                    <h2 class="h5 mb-3">Add a dish</h2>
                    <form method="POST" action="{{ route('provider.menus.items.store', $menu) }}">
                        @csrf

                        <div class="mb-3">
                            <label for="food_item_id" class="form-label">Start from a known dish (optional)</label>
                            <select name="food_item_id" id="food_item_id" class="form-select" data-dish-picker>
                                <option value="">Custom dish</option>
                                @foreach ($categories as $category)
                                    @if ($category->foodItems->isNotEmpty())
                                        <optgroup label="{{ $category->name }}">
                                            @foreach ($category->foodItems as $foodItem)
                                                <option
                                                    value="{{ $foodItem->id }}"
                                                    data-name="{{ $foodItem->name }}"
                                                    data-description="{{ $foodItem->description }}"
                                                    data-price="{{ $foodItem->base_price }}"
                                                >{{ $foodItem->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="dish-name" class="form-label">Dish name</label>
                            <input type="text" name="name" id="dish-name" value="{{ old('name') }}" class="form-control" required maxlength="150" placeholder="Shorshe Ilish">
                        </div>

                        <div class="mb-3">
                            <label for="dish-description" class="form-label">Description</label>
                            <textarea name="description" id="dish-description" rows="2" class="form-control" maxlength="500" placeholder="Two pieces, mustard gravy, steamed rice">{{ old('description') }}</textarea>
                        </div>

                        <div class="row g-3">
                            <div class="col-6">
                                <label for="dish-price" class="form-label">Price (₹)</label>
                                <input type="number" name="price" id="dish-price" value="{{ old('price') }}" min="1" max="100000" step="1" class="form-control" required placeholder="320">
                            </div>
                            <div class="col-6">
                                <label for="dish-quantity" class="form-label">Portions</label>
                                <input type="number" name="available_quantity" id="dish-quantity" value="{{ old('available_quantity', 10) }}" min="1" max="1000" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" name="is_available" id="dish-available" value="1" checked>
                            <label class="form-check-label small" for="dish-available">Available to order</label>
                        </div>

                        <button type="submit" class="btn btn-rb w-100 mt-3">Add dish</button>
                    </form>

                    <div class="small text-muted-2 mt-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Portions are decremented as orders come in. Sold-out dishes show as unavailable.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const picker = document.querySelector('[data-dish-picker]');
            if (!picker) return;

            picker.addEventListener('change', () => {
                const option = picker.selectedOptions[0];
                if (!option || !option.value) return;

                document.getElementById('dish-name').value = option.dataset.name || '';
                document.getElementById('dish-description').value = option.dataset.description || '';
                document.getElementById('dish-price').value = option.dataset.price || '';
            });
        })();
    </script>
@endpush
