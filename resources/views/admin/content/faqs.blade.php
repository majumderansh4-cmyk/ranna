@extends('layouts.app')

@section('title', 'FAQ content')
@section('heading', 'FAQ content')
@section('subtitle', 'Questions customers see on the public FAQ page.')

@section('content')
    <div class="row g-4">
        <div class="col-xl-8">
            @forelse ($categories as $category)
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 mb-0">{{ $category->name }}</h2>
                            <span class="badge-soft">{{ $category->faqs->count() }}</span>
                        </div>

                        @forelse ($category->faqs as $faq)
                            <div class="py-3 soft-divider">
                                <div class="d-flex justify-content-between gap-2">
                                    <div class="min-w-0">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="fw-semibold">{{ $faq->question }}</span>
                                            @unless ($faq->is_active)
                                                <span class="badge-soft secondary">Hidden</span>
                                            @endunless
                                        </div>
                                        <p class="small text-muted-2 mt-1 mb-0">{{ \Illuminate\Support\Str::limit($faq->answer, 180) }}</p>
                                    </div>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <button class="btn btn-soft btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#faq-edit-{{ $faq->id }}">Edit</button>
                                        <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" data-confirm="Delete this FAQ?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-icon btn-sm text-danger" aria-label="Delete FAQ"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </div>

                                <div class="collapse mt-3" id="faq-edit-{{ $faq->id }}">
                                    <form method="POST" action="{{ route('admin.faqs.update', $faq) }}" class="row g-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-12">
                                            <input type="text" name="question" value="{{ $faq->question }}" class="form-control form-control-sm" maxlength="200" required>
                                        </div>
                                        <div class="col-12">
                                            <textarea name="answer" rows="3" class="form-control form-control-sm" maxlength="4000" required>{{ $faq->answer }}</textarea>
                                        </div>
                                        <div class="col-12 d-flex justify-content-between align-items-center">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_active" id="faq-active-{{ $faq->id }}" value="1" @checked($faq->is_active)>
                                                <label class="form-check-label small" for="faq-active-{{ $faq->id }}">Visible on site</label>
                                            </div>
                                            <button type="submit" class="btn btn-rb btn-sm">Save</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="small text-muted-2 mb-0">No questions in this category yet.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="card-rb mb-4">
                    <x-empty icon="❓" title="No FAQ categories" text="Create your first category on the right, then add questions." />
                </div>
            @endforelse

            @if ($uncategorized->isNotEmpty())
                <div class="card-rb mb-4">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Uncategorised</h2>
                        @foreach ($uncategorized as $faq)
                            <div class="py-2 soft-divider">
                                <div class="fw-semibold small">{{ $faq->question }}</div>
                                <p class="small text-muted-2 mb-0">{{ \Illuminate\Support\Str::limit($faq->answer, 140) }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="col-xl-4">
            <div class="card-rb mb-4 sticky-summary">
                <div class="card-body">
                    <h2 class="h5 mb-3">Add a question</h2>
                    <form method="POST" action="{{ route('admin.faqs.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="faq_category_id" class="form-label">Category</label>
                            <select name="faq_category_id" id="faq_category_id" class="form-select">
                                <option value="">Uncategorised</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="question" class="form-label">Question</label>
                            <input type="text" name="question" id="question" class="form-control @error('question') is-invalid @enderror" maxlength="200" required>
                            @error('question')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="answer" class="form-label">Answer</label>
                            <textarea name="answer" id="answer" rows="4" class="form-control @error('answer') is-invalid @enderror" maxlength="4000" required></textarea>
                            @error('answer')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="sort_order" class="form-label">Sort order</label>
                                <input type="number" name="sort_order" id="sort_order" value="0" min="0" class="form-control">
                            </div>
                            <div class="col-6 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" checked>
                                    <label class="form-check-label small" for="is_active">Visible</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-rb w-100">Add FAQ</button>
                    </form>
                </div>
            </div>

            <div class="card-rb">
                <div class="card-body">
                    <h2 class="h5 mb-3">Add a category</h2>
                    <form method="POST" action="{{ route('admin.faqs.categories.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="name" class="form-label">Category name</label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" maxlength="80" required placeholder="Payments & refunds">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-soft w-100">Create category</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
