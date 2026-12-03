<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    public function index(Request $request): View
    {
        $orders = Order::with(['customer', 'provider.cookProfile', 'provider.restaurantProfile', 'deliveryAssignment.deliveryPartner'])
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('q'), fn ($query, $search) => $query->where('order_number', 'like', "%{$search}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $partners = User::where('role', 'delivery')->where('status', 'active')->with('deliveryProfile')->get();

        return view('admin.orders.index', compact('orders', 'partners'));
    }

    public function assign(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'delivery_partner_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $partner = User::where('role', 'delivery')->findOrFail($data['delivery_partner_id']);

        try {
            $this->orders->assignDelivery($order, $partner);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "Delivery assigned to {$partner->name}.");
    }
}
