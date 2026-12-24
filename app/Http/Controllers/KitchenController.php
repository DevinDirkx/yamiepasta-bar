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

        if ($data['status'] === 'preparing' && $order->status === 'received') {
            $order->update([
                'status' => 'preparing',
                'kitchen_user_id' => $request->user()->id,
                'preparing_at' => now(),
            ]);
        } elseif ($data['status'] === 'ready' && $order->status === 'preparing') {
            $order->update([
                'status' => 'ready',
                'ready_at' => now(),
            ]);
        }

        return redirect()->route('kitchen.orders')->with('success', 'Bestellingstatus aangepast.');
    }
}
