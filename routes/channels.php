<?php

use App\Models\DeliveryAssignment;
use App\Models\Order;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| All channels are private. Laravel authorizes every subscription using the
| callbacks below, so location and order data are never exposed publicly.
|
*/

Broadcast::channel('users.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

Broadcast::channel('orders.{orderId}', function ($user, $orderId) {
    $order = Order::find($orderId);

    if (! $order) {
        return false;
    }

    if ($user->role->value === 'admin') {
        return true;
    }

    if ((int) $user->id === (int) $order->customer_id || (int) $user->id === (int) $order->provider_id) {
        return true;
    }

    return $order->deliveryAssignment
        && (int) $order->deliveryAssignment->delivery_partner_id === (int) $user->id;
});

Broadcast::channel('delivery.{deliveryId}', function ($user, $deliveryId) {
    if ($user->role->value === 'admin') {
        return true;
    }

    return (int) DeliveryAssignment::whereKey($deliveryId)->value('delivery_partner_id') === (int) $user->id;
});

Broadcast::channel('cooks.{cookId}', function ($user, $cookId) {
    return $user->role->value === 'admin' || (int) $user->id === (int) $cookId;
});
