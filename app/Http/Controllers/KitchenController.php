<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class KitchenController extends Controller
{
    public function index()
    {
        $orders = Order::with('items')
            ->whereIn('status', ['received', 'preparing', 'ready'])
            ->latest()
            ->get();

        return view('kitchen.index', compact('orders'));
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', 'in:preparing,ready'],
        ]);

        $order->update(['status' => $data['status']]);

        return redirect()->route('kitchen.orders')->with('success', 'Bestellingstatus aangepast.');
    }
}
