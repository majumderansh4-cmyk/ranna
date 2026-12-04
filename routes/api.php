<?php

use App\Http\Controllers\Api\V1\Admin\ContentController as AdminContentController;
use App\Http\Controllers\Api\V1\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\FinanceController as AdminFinanceController;
use App\Http\Controllers\Api\V1\Admin\LeaveController as AdminLeaveController;
use App\Http\Controllers\Api\V1\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\ProviderController as AdminProviderController;
use App\Http\Controllers\Api\V1\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Api\V1\Admin\SupportController as AdminSupportController;
use App\Http\Controllers\Api\V1\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\V1\AddressController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerProfileController;
use App\Http\Controllers\Api\V1\DeliveryController;
use App\Http\Controllers\Api\V1\FaqController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PlanController;
use App\Http\Controllers\Api\V1\Provider\DashboardController as ProviderDashboardController;
use App\Http\Controllers\Api\V1\Provider\EarningsController as ProviderEarningsController;
use App\Http\Controllers\Api\V1\Provider\FoodRequestController as ProviderFoodRequestController;
use App\Http\Controllers\Api\V1\Provider\LeaveController as ProviderLeaveController;
use App\Http\Controllers\Api\V1\Provider\MenuController as ProviderMenuController;
use App\Http\Controllers\Api\V1\Provider\OrderController as ProviderOrderController;
use App\Http\Controllers\Api\V1\Provider\ProfileController as ProviderProfileController;
use App\Http\Controllers\Api\V1\ProviderController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\SupportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 — JSON API for mobile app / SPA frontend
|--------------------------------------------------------------------------
|
| Authentication is via the `api_token` column on the users table.
| Send the token as a Bearer header: Authorization: Bearer <token>
|
*/

Route::prefix('v1')->name('api.v1.')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Authentication (no token required)
    |--------------------------------------------------------------------------
    */

    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->name('register');
        Route::post('/login', [AuthController::class, 'login'])->name('login');
        Route::post('/logout', [AuthController::class, 'logout'])->middleware('api.auth')->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->middleware('api.auth')->name('me');
    });

    /*
    |--------------------------------------------------------------------------
    | Providers & Menus (public read)
    |--------------------------------------------------------------------------
    */

    Route::get('/providers', [ProviderController::class, 'index'])->name('providers.index');
    Route::get('/providers/{provider}', [ProviderController::class, 'show'])->name('providers.show');

    Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
    Route::get('/menus/{menu}', [MenuController::class, 'show'])->name('menus.show');

    Route::get('/subscription-plans', [PlanController::class, 'index'])->name('plans.index');
    Route::get('/faqs', [FaqController::class, 'index'])->name('faqs.index');

    /*
    |--------------------------------------------------------------------------
    | Customer endpoints (token + customer role)
    |--------------------------------------------------------------------------
    */

    Route::middleware(['api.auth', 'api.role:customer'])->prefix('customer')->name('customer.')->group(function () {
        Route::get('/profile', [CustomerProfileController::class, 'show'])->name('profile');
        Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');

        Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
        Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
        Route::put('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
        Route::post('/addresses/{address}/default', [AddressController::class, 'setDefault'])->name('addresses.default');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('/orders/{order}/tracking', [OrderController::class, 'tracking'])->name('orders.tracking');

        Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('/subscriptions', [SubscriptionController::class, 'store'])->name('subscriptions.store');
        Route::get('/subscriptions/{subscription}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
        Route::post('/subscriptions/{subscription}/pause', [SubscriptionController::class, 'pause'])->name('subscriptions.pause');
        Route::post('/subscriptions/{subscription}/resume', [SubscriptionController::class, 'resume'])->name('subscriptions.resume');
        Route::post('/subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
        Route::post('/subscriptions/meals/{meal}/skip', [SubscriptionController::class, 'skipMeal'])->name('subscriptions.skipMeal');

        Route::get('/support', [SupportController::class, 'index'])->name('support.index');
        Route::post('/support', [SupportController::class, 'store'])->name('support.store');
        Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('support.show');
        Route::post('/support/{ticket}/reply', [SupportController::class, 'reply'])->name('support.reply');
    });

    /*
    |--------------------------------------------------------------------------
    | Delivery partner endpoints (token + delivery role)
    |--------------------------------------------------------------------------
    */

    Route::middleware(['api.auth', 'api.role:delivery'])->prefix('delivery')->name('delivery.')->group(function () {
        Route::get('/assignments', [DeliveryController::class, 'assignments'])->name('assignments.index');
        Route::post('/assignments/{assignment}/accept', [DeliveryController::class, 'accept'])->name('assignments.accept');
        Route::post('/assignments/{assignment}/pickup', [DeliveryController::class, 'pickup'])->name('assignments.pickup');
        Route::post('/assignments/{assignment}/complete', [DeliveryController::class, 'complete'])->name('assignments.complete');
        Route::post('/assignments/{assignment}/location', [DeliveryController::class, 'location'])->name('assignments.location');
        Route::get('/earnings', [DeliveryController::class, 'earnings'])->name('earnings.index');
    });

    /*
    |--------------------------------------------------------------------------
    | Home cook / Restaurant endpoints (token + cook or restaurant role)
    |--------------------------------------------------------------------------
    */

    Route::middleware(['api.auth', 'api.role:cook,restaurant'])->prefix('provider')->name('provider.')->group(function () {
        Route::get('/dashboard', [ProviderDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [ProviderProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [ProviderProfileController::class, 'update'])->name('profile.update');

        // Menus
        Route::get('/menus', [ProviderMenuController::class, 'index'])->name('menus.index');
        Route::post('/menus', [ProviderMenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{menu}', [ProviderMenuController::class, 'show'])->name('menus.show');
        Route::put('/menus/{menu}', [ProviderMenuController::class, 'update'])->name('menus.update');
        Route::post('/menus/{menu}/publish', [ProviderMenuController::class, 'publish'])->name('menus.publish');
        Route::post('/menus/{menu}/items', [ProviderMenuController::class, 'storeItem'])->name('menus.items.store');
        Route::delete('/menus/{menu}/items/{item}', [ProviderMenuController::class, 'destroyItem'])->name('menus.items.destroy');

        // Orders
        Route::get('/orders', [ProviderOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [ProviderOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/{action}', [ProviderOrderController::class, 'transition'])
            ->whereIn('action', ['accept', 'preparing', 'ready', 'reject', 'cancel'])
            ->name('orders.transition');

        // Advance food requests
        Route::get('/food-requests', [ProviderFoodRequestController::class, 'index'])->name('food-requests.index');
        Route::post('/food-requests/{foodRequest}/accept', [ProviderFoodRequestController::class, 'accept'])->name('food-requests.accept');
        Route::post('/food-requests/{foodRequest}/propose', [ProviderFoodRequestController::class, 'propose'])->name('food-requests.propose');
        Route::post('/food-requests/{foodRequest}/reject', [ProviderFoodRequestController::class, 'reject'])->name('food-requests.reject');

        // Earnings & leave (leave is cook-only)
        Route::get('/earnings', [ProviderEarningsController::class, 'index'])->name('earnings.index');
        Route::middleware('api.role:cook')->group(function () {
            Route::get('/leaves', [ProviderLeaveController::class, 'index'])->name('leaves.index');
            Route::post('/leaves', [ProviderLeaveController::class, 'store'])->name('leaves.store');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Admin endpoints (token + admin role)
    |--------------------------------------------------------------------------
    */

    Route::middleware(['api.auth', 'api.role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Users
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus'])->name('users.status');

        // Providers
        Route::get('/providers', [AdminProviderController::class, 'index'])->name('providers.index');
        Route::post('/providers/{user}/verify', [AdminProviderController::class, 'verify'])->name('providers.verify');

        // Orders
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/assign', [AdminOrderController::class, 'assign'])->name('orders.assign');

        // Finance
        Route::get('/payments', [AdminFinanceController::class, 'payments'])->name('payments.index');
        Route::post('/payments/{payment}/verify', [AdminFinanceController::class, 'verifyPayment'])->name('payments.verify');
        Route::post('/payments/{payment}/refund', [AdminFinanceController::class, 'refundPayment'])->name('payments.refund');
        Route::get('/ledger', [AdminFinanceController::class, 'ledger'])->name('ledger.index');
        Route::get('/settlements', [AdminFinanceController::class, 'settlements'])->name('settlements.index');
        Route::post('/settlements', [AdminFinanceController::class, 'storeSettlement'])->name('settlements.store');
        Route::post('/settlements/{settlement}/pay', [AdminFinanceController::class, 'paySettlement'])->name('settlements.pay');

        // Subscriptions
        Route::get('/subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('/subscriptions/generate-meals', [AdminSubscriptionController::class, 'generateMeals'])->name('subscriptions.generate');

        // Cook leave & replacement
        Route::get('/leaves', [AdminLeaveController::class, 'index'])->name('leaves.index');
        Route::post('/leaves/{leave}/approve', [AdminLeaveController::class, 'approve'])->name('leaves.approve');
        Route::post('/leaves/{leave}/reject', [AdminLeaveController::class, 'reject'])->name('leaves.reject');
        Route::post('/leaves/{leave}/assign', [AdminLeaveController::class, 'assign'])->name('leaves.assign');

        // Support
        Route::get('/support', [AdminSupportController::class, 'index'])->name('support.index');
        Route::get('/support/{ticket}', [AdminSupportController::class, 'show'])->name('support.show');
        Route::post('/support/{ticket}/reply', [AdminSupportController::class, 'reply'])->name('support.reply');
        Route::patch('/support/{ticket}/status', [AdminSupportController::class, 'updateStatus'])->name('support.status');

        // Content (FAQ + settings)
        Route::get('/faqs', [AdminContentController::class, 'faqs'])->name('faqs.index');
        Route::post('/faqs/categories', [AdminContentController::class, 'storeCategory'])->name('faqs.categories.store');
        Route::post('/faqs', [AdminContentController::class, 'storeFaq'])->name('faqs.store');
        Route::put('/faqs/{faq}', [AdminContentController::class, 'updateFaq'])->name('faqs.update');
        Route::delete('/faqs/{faq}', [AdminContentController::class, 'destroyFaq'])->name('faqs.destroy');
        Route::get('/settings', [AdminContentController::class, 'settings'])->name('settings.index');
        Route::put('/settings', [AdminContentController::class, 'updateSettings'])->name('settings.update');
    });
});