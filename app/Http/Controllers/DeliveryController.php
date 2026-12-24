<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function index()
    {
        $orders = Order::with('items')
            ->whereIn('status', ['ready', 'on_way', 'delivered'])
            ->latest()
            ->get();

        return view('delivery.index', compact('orders'));
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', 'in:on_way,delivered'],
        ]);

        $order->update(['status' => $data['status']]);

        return redirect()->route('delivery.orders')->with('success', 'Bezorgstatus aangepast.');
    }
}
