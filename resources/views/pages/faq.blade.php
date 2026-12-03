@extends('layouts.public')

@section('title', 'Frequently asked questions — Ranna Bari')

@section('content')
    <div class="container py-4 py-lg-5">
        <div class="text-center mb-5" style="max-width: 42rem; margin-inline: auto">
            <span class="eyebrow">Help centre</span>
            <h1 class="section-title mt-2">Frequently asked questions</h1>
            <p class="text-muted-2 mb-0">Everything about ordering, payments, subscriptions and cooking with Ranna Bari.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-3">
                <div class="card-rb sticky-summary">
                    <div class="card-body">
                        <div class="mini-label mb-2">Jump to</div>
                        <div class="d-flex flex-column gap-1">
                            @foreach ($categories as $category)
                                <a href="#cat-{{ $category->id }}" class="sidebar-link" style="color: var(--rb-ink); padding: .45rem .6rem">{{ $category->name }}</a>
                            @endforeach
                        </div>
                        <hr class="hr-soft">
                        <div class="small text-muted-2">Still stuck?</div>
                        <a href="{{ route('contact') }}" class="btn btn-soft btn-sm w-100 mt-2">Contact support</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-9">
                @forelse ($categories as $category)
                    <div id="cat-{{ $category->id }}" class="mb-4">
                        <h2 class="h4 mb-3">{{ $category->name }}</h2>
                        <div class="accordion" id="faq-{{ $category->id }}">
                            @foreach ($category->faqs as $faq)
                                <div class="accordion-item border-0 mb-2 card-rb overflow-hidden">
                                    <h3 class="accordion-header">
                                        <button class="accordion-button collapsed bg-white shadow-none fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq-item-{{ $faq->id }}" aria-expanded="false">
                                            {{ $faq->question }}
                                        </button>
                                    </h3>
                                    <div id="faq-item-{{ $faq->id }}" class="accordion-collapse collapse" data-bs-parent="#faq-{{ $category->id }}">
                                        <div class="accordion-body text-muted-2">{{ $faq->answer }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="card-rb">
                        <x-empty icon="❓" title="No FAQs published yet" text="Our help centre is being written. Contact support for now." :action-route="route('contact')" action-label="Contact us" />
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
