<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ContentController extends ApiController
{
    public const SETTING_KEYS = [
        'delivery_fee' => 'Delivery fee (₹)',
        'free_delivery_above' => 'Free delivery above (₹)',
        'platform_fee_percent' => 'Platform fee (%)',
        'min_order_value' => 'Minimum order value (₹)',
        'default_service_radius_km' => 'Default service radius (km)',
        'default_commission_rate' => 'Default commission (%)',
        'request_advance_hours' => 'Special request advance (hours)',
        'replacement_compensation_per_meal' => 'Proxy cook compensation per meal (₹)',
        'upi_id' => 'UPI ID',
        'upi_name' => 'UPI display name',
        'support_phone' => 'Support phone',
        'support_email' => 'Support email',
    ];

    public function faqs()
    {
        return $this->success([
            'categories' => FaqCategory::with(['faqs' => fn ($query) => $query->orderBy('sort_order')])->orderBy('sort_order')->get(),
            'uncategorized' => Faq::whereNull('faq_category_id')->get(),
        ]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $category = FaqCategory::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(3)),
        ]);

        return $this->success(['category' => $category], 'FAQ category added.', 201);
    }

    public function storeFaq(Request $request)
    {
        $data = $request->validate([
            'faq_category_id' => ['nullable', 'integer', 'exists:faq_categories,id'],
            'question' => ['required', 'string', 'max:200'],
            'answer' => ['required', 'string', 'max:4000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $faq = Faq::create([
            'faq_category_id' => $data['faq_category_id'] ?? FaqCategory::first()?->id,
            'question' => $data['question'],
            'answer' => $data['answer'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return $this->success(['faq' => $faq], 'FAQ added.', 201);
    }

    public function updateFaq(Request $request, Faq $faq)
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:200'],
            'answer' => ['required', 'string', 'max:4000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $faq->update([
            'question' => $data['question'],
            'answer' => $data['answer'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return $this->success(['faq' => $faq->fresh()], 'FAQ updated.');
    }

    public function destroyFaq(Faq $faq)
    {
        $faq->delete();

        return $this->success(null, 'FAQ removed.');
    }

    public function settings()
    {
        $values = collect(self::SETTING_KEYS)
            ->mapWithKeys(fn ($label, $key) => [$key => Setting::get($key, '')])
            ->all();

        return $this->success([
            'keys' => self::SETTING_KEYS,
            'values' => $values,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $settings = $request->input('settings', []);

        foreach (array_keys(self::SETTING_KEYS) as $key) {
            if (array_key_exists($key, $settings)) {
                Setting::set($key, $settings[$key], 'platform');
            }
        }

        Setting::flush();

        return $this->success([
            'values' => collect(self::SETTING_KEYS)->mapWithKeys(fn ($label, $key) => [$key => Setting::get($key, '')])->all(),
        ], 'Platform settings saved.');
    }
}