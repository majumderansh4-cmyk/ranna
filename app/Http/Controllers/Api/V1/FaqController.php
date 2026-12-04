<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Faq;
use App\Models\FaqCategory;

class FaqController extends ApiController
{
    public function index()
    {
        return $this->success([
            'categories' => FaqCategory::with(['faqs' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')])
                ->orderBy('sort_order')
                ->get(),
            'uncategorized' => Faq::whereNull('faq_category_id')->where('is_active', true)->get(),
        ]);
    }
}
