<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\CartService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer([
            'layouts.*',
            'partials.*',
            'home',
            'browse',
            'provider-profile',
            'pages.*',
            'customer.checkout',
            'customer.orders.show',
        ], function ($view) {
            $user = auth()->user();

            $cartCount = 0;
            if ($user && $user->isCustomer()) {
                try {
                    $cartCount = app(CartService::class)->count();
                } catch (\Throwable $e) {
                    $cartCount = 0;
                }
            }

            $view->with([
                'cartCount' => $cartCount,
                'upiId' => Setting::get('upi_id', 'rannabari@upi'),
                'upiName' => Setting::get('upi_name', 'Ranna Bari'),
                'supportPhone' => Setting::get('support_phone', '+91 98300 00000'),
                'supportEmail' => Setting::get('support_email', 'hello@rannabari.in'),
            ]);
        });
    }
}
