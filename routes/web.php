<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer;
use App\Http\Controllers\Delivery;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Provider;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/browse', [HomeController::class, 'browse'])->name('browse');
Route::get('/providers/{provider}', [HomeController::class, 'provider'])->name('providers.show');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/how-it-works', [HomeController::class, 'howItWorks'])->name('how');
Route::get('/faq', [HomeController::class, 'faq'])->name('faq');
Route::get('/contact', [HomeController::class, 'contact'])->name('contact');

Route::get('/api/providers/nearby', [HomeController::class, 'nearbyApi'])->name('api.providers.nearby');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Customer
|--------------------------------------------------------------------------
*/

Route::prefix('customer')->name('customer.')->middleware(['auth', 'active', 'role:customer'])->group(function () {
    Route::get('/', [Customer\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/cart', [Customer\CartController::class, 'index'])->name('cart');
    Route::post('/cart/{menuItem}', [Customer\CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/{menuItem}', [Customer\CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{menuItem}', [Customer\CartController::class, 'remove'])->name('cart.remove');

    Route::get('/checkout', [Customer\CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout', [Customer\CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/orders', [Customer\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Customer\OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/review', [Customer\OrderController::class, 'review'])->name('orders.review');
    Route::post('/orders/{order}/cancel', [Customer\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/upi', [Customer\OrderController::class, 'submitUpi'])->name('orders.upi');

    Route::get('/requests', [Customer\FoodRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/create', [Customer\FoodRequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [Customer\FoodRequestController::class, 'store'])->name('requests.store');
    Route::post('/requests/{foodRequest}/confirm', [Customer\FoodRequestController::class, 'confirm'])->name('requests.confirm');

    Route::get('/subscriptions', [Customer\SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/subscriptions/create', [Customer\SubscriptionController::class, 'create'])->name('subscriptions.create');
    Route::post('/subscriptions', [Customer\SubscriptionController::class, 'store'])->name('subscriptions.store');
    Route::post('/subscriptions/{subscription}/pause', [Customer\SubscriptionController::class, 'pause'])->name('subscriptions.pause');
    Route::post('/subscriptions/{subscription}/resume', [Customer\SubscriptionController::class, 'resume'])->name('subscriptions.resume');
    Route::post('/subscriptions/{subscription}/cancel', [Customer\SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
    Route::post('/subscriptions/meals/{meal}/skip', [Customer\SubscriptionController::class, 'skip'])->name('subscriptions.skip');

    Route::get('/support', [Customer\SupportController::class, 'index'])->name('support.index');
    Route::get('/support/create', [Customer\SupportController::class, 'create'])->name('support.create');
    Route::post('/support', [Customer\SupportController::class, 'store'])->name('support.store');
    Route::get('/support/{ticket}', [Customer\SupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [Customer\SupportController::class, 'reply'])->name('support.reply');

    Route::get('/profile', [Customer\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Customer\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/addresses', [Customer\ProfileController::class, 'storeAddress'])->name('addresses.store');
    Route::put('/addresses/{address}', [Customer\ProfileController::class, 'updateAddress'])->name('addresses.update');
    Route::delete('/addresses/{address}', [Customer\ProfileController::class, 'destroyAddress'])->name('addresses.destroy');
    Route::post('/addresses/{address}/default', [Customer\ProfileController::class, 'setDefaultAddress'])->name('addresses.default');
});

/*
|--------------------------------------------------------------------------
| Provider (Cook / Restaurant)
|--------------------------------------------------------------------------
*/

Route::prefix('provider')->name('provider.')->middleware(['auth', 'active', 'role:cook,restaurant'])->group(function () {
    Route::get('/', [Provider\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/menus', [Provider\MenuController::class, 'index'])->name('menus.index');
    Route::post('/menus', [Provider\MenuController::class, 'store'])->name('menus.store');
    Route::get('/menus/{menu}', [Provider\MenuController::class, 'show'])->name('menus.show');
    Route::put('/menus/{menu}', [Provider\MenuController::class, 'update'])->name('menus.update');
    Route::post('/menus/{menu}/publish', [Provider\MenuController::class, 'publish'])->name('menus.publish');
    Route::post('/menus/{menu}/items', [Provider\MenuController::class, 'storeItem'])->name('menus.items.store');
    Route::delete('/menus/{menu}/items/{item}', [Provider\MenuController::class, 'destroyItem'])->name('menus.items.destroy');

    Route::get('/orders', [Provider\OrderController::class, 'index'])->name('orders.index');
    Route::post('/orders/{order}/{action}', [Provider\OrderController::class, 'transition'])->name('orders.transition');

    Route::get('/requests', [Provider\FoodRequestController::class, 'index'])->name('requests.index');
    Route::post('/requests/{foodRequest}/accept', [Provider\FoodRequestController::class, 'accept'])->name('requests.accept');
    Route::post('/requests/{foodRequest}/propose', [Provider\FoodRequestController::class, 'propose'])->name('requests.propose');
    Route::post('/requests/{foodRequest}/reject', [Provider\FoodRequestController::class, 'reject'])->name('requests.reject');

    Route::get('/earnings', [Provider\EarningsController::class, 'index'])->name('earnings.index');

    Route::get('/leaves', [Provider\LeaveController::class, 'index'])->name('leaves.index');
    Route::post('/leaves', [Provider\LeaveController::class, 'store'])->name('leaves.store');

    Route::get('/profile', [Provider\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Provider\ProfileController::class, 'update'])->name('profile.update');
});

/*
|--------------------------------------------------------------------------
| Delivery Partner
|--------------------------------------------------------------------------
*/

Route::prefix('delivery')->name('delivery.')->middleware(['auth', 'active', 'role:delivery'])->group(function () {
    Route::get('/', [Delivery\DashboardController::class, 'index'])->name('dashboard');
    Route::post('/availability', [Delivery\DashboardController::class, 'toggleAvailability'])->name('availability.toggle');
    Route::get('/earnings', [Delivery\DashboardController::class, 'earnings'])->name('earnings.index');

    Route::get('/assignments', [Delivery\AssignmentController::class, 'index'])->name('assignments.index');
    Route::post('/assignments/{assignment}/accept', [Delivery\AssignmentController::class, 'accept'])->name('assignments.accept');
    Route::post('/assignments/{assignment}/pickup', [Delivery\AssignmentController::class, 'pickup'])->name('assignments.pickup');
    Route::post('/assignments/{assignment}/complete', [Delivery\AssignmentController::class, 'complete'])->name('assignments.complete');
    Route::post('/assignments/{assignment}/location', [Delivery\AssignmentController::class, 'location'])->name('assignments.location');
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'role:admin'])->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/status', [Admin\UserController::class, 'updateStatus'])->name('users.status');

    Route::get('/providers', [Admin\ProviderController::class, 'index'])->name('providers.index');
    Route::post('/providers/{user}/verify', [Admin\ProviderController::class, 'verify'])->name('providers.verify');

    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::post('/orders/{order}/assign', [Admin\OrderController::class, 'assign'])->name('orders.assign');

    Route::get('/subscriptions', [Admin\SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/subscriptions/generate', [Admin\SubscriptionController::class, 'generateMeals'])->name('subscriptions.generate');

    Route::get('/leaves', [Admin\LeaveController::class, 'index'])->name('leaves.index');
    Route::post('/leaves/{leave}/approve', [Admin\LeaveController::class, 'approve'])->name('leaves.approve');
    Route::post('/leaves/{leave}/reject', [Admin\LeaveController::class, 'reject'])->name('leaves.reject');
    Route::post('/leaves/{leave}/assign', [Admin\LeaveController::class, 'assign'])->name('leaves.assign');

    Route::get('/payments', [Admin\FinanceController::class, 'payments'])->name('payments.index');
    Route::post('/payments/{payment}/verify', [Admin\FinanceController::class, 'verifyPayment'])->name('payments.verify');
    Route::post('/payments/{payment}/refund', [Admin\FinanceController::class, 'refundPayment'])->name('payments.refund');
    Route::get('/ledger', [Admin\FinanceController::class, 'ledger'])->name('ledger.index');
    Route::get('/settlements', [Admin\FinanceController::class, 'settlements'])->name('settlements.index');
    Route::post('/settlements', [Admin\FinanceController::class, 'storeSettlement'])->name('settlements.store');
    Route::post('/settlements/{settlement}/pay', [Admin\FinanceController::class, 'paySettlement'])->name('settlements.pay');

    Route::get('/tickets', [Admin\SupportController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [Admin\SupportController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [Admin\SupportController::class, 'reply'])->name('tickets.reply');
    Route::post('/tickets/{ticket}/status', [Admin\SupportController::class, 'updateStatus'])->name('tickets.status');

    Route::get('/faqs', [Admin\ContentController::class, 'faqs'])->name('faqs.index');
    Route::post('/faqs', [Admin\ContentController::class, 'storeFaq'])->name('faqs.store');
    Route::post('/faqs/categories', [Admin\ContentController::class, 'storeCategory'])->name('faqs.categories.store');
    Route::put('/faqs/{faq}', [Admin\ContentController::class, 'updateFaq'])->name('faqs.update');
    Route::delete('/faqs/{faq}', [Admin\ContentController::class, 'destroyFaq'])->name('faqs.destroy');

    Route::get('/settings', [Admin\ContentController::class, 'settings'])->name('settings.index');
    Route::put('/settings', [Admin\ContentController::class, 'updateSettings'])->name('settings.update');
});

/*
|--------------------------------------------------------------------------
| Tracking fallback (polling when Pusher is not configured)
|--------------------------------------------------------------------------
*/

Route::get('/api/orders/{order}/tracking', [Customer\OrderController::class, 'tracking'])
    ->middleware(['auth', 'active'])
    ->name('api.orders.tracking');
