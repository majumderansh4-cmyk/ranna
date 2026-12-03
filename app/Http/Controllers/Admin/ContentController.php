<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ContentController extends Controller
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

    public function faqs(): View
    {
        return view('admin.content.faqs', [
            'categories' => FaqCategory::with(['faqs' => fn ($query) => $query->orderBy('sort_order')])->orderBy('sort_order')->get(),
            'uncategorized' => Faq::whereNull('faq_category_id')->get(),
        ]);
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'faq_category_id' => ['nullable', 'integer', 'exists:faq_categories,id'],
            'question' => ['required', 'string', 'max:200'],
            'answer' => ['required', 'string', 'max:4000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Faq::create([
            'faq_category_id' => $data['faq_category_id'] ?? FaqCategory::first()?->id,
            'question' => $data['question'],
            'answer' => $data['answer'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'FAQ added.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        FaqCategory::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(3)),
        ]);

        return back()->with('success', 'FAQ category added.');
    }

    public function updateFaq(Request $request, Faq $faq): RedirectResponse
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

        return back()->with('success', 'FAQ updated.');
    }

    public function destroyFaq(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return back()->with('success', 'FAQ removed.');
    }

    public function settings(): View
    {
        $values = collect(self::SETTING_KEYS)
            ->mapWithKeys(fn ($label, $key) => [$key => Setting::get($key, '')])
            ->all();

        return view('admin.content.settings', [
            'keys' => self::SETTING_KEYS,
            'values' => $values,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $settings = $request->input('settings', []);

        foreach (array_keys(self::SETTING_KEYS) as $key) {
            if (array_key_exists($key, $settings)) {
                Setting::set($key, $settings[$key], 'platform');
            }
        }

        Setting::flush();

        return back()->with('success', 'Platform settings saved.');
    }
}
