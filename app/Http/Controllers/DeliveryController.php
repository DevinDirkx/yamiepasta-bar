<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Order;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        DB::transaction(function () use ($order, $data) {
            if ($data['status'] === 'delivered' && $order->status !== 'delivered') {
                $order->load('items');

                foreach ($order->items as $orderItem) {
                    $menuItem = $orderItem->menuItem;

                    if (! $menuItem) {
                        continue;
                    }

                    foreach ($menuItem->ingredients as $ingredient) {
                        $amount = (float) $ingredient->pivot->quantity * $orderItem->quantity;
                        $ingredient = Ingredient::lockForUpdate()->findOrFail($ingredient->id);
                        $newStock = max(0, (float) $ingredient->stock - $amount);

                        $ingredient->update(['stock' => $newStock]);

                        StockMovement::create([
                            'ingredient_id' => $ingredient->id,
                            'order_id' => $order->id,
                            'change' => -$amount,
                            'stock_after' => $newStock,
                            'reason' => 'Bezorgde bestelling '.$order->id,
                        ]);
                    }
                }
            }

            $order->update(['status' => $data['status']]);
        });

        return redirect()->route('delivery.orders')->with('success', 'Bezorgstatus aangepast.');
    }
}
