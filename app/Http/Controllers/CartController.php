<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = $this->cart($request);

        $subtotal = collect($cart)->sum(fn (array $item) => (float) $item['price'] * $item['quantity']);

        return view('cart.index', compact('cart', 'subtotal'));
    }

    public function add(Request $request, MenuItem $menuItem)
    {
        $menuItem->load('ingredients');

        if (! $menuItem->is_available) {
            return redirect()->route('menu')->withErrors(['cart' => 'Dit gerecht is niet meer beschikbaar.']);
        }

        $stockStatus = $menuItem->stockStatus();

        if (! $stockStatus['available']) {
            return redirect()->route('menu')->withErrors(['cart' => 'Dit gerecht is uitverkocht.']);
        }

        if ($stockStatus['missing_ingredients'] !== []) {
            return redirect()->route('menu')->withErrors(['cart' => implode(', ', $stockStatus['missing_ingredients']).' uitverkocht.']);
        }

        $cart = $this->cart($request);
        $key = (string) $menuItem->id;
        $desiredQuantity = isset($cart[$key]) ? min(10, $cart[$key]['quantity'] + 1) : 1;
        $stockStatus = $menuItem->stockStatus($desiredQuantity);

        if (! $stockStatus['available']) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Dit gerecht is uitverkocht.']);
        }

        if ($stockStatus['missing_ingredients'] !== []) {
            return redirect()->route('cart.index')->withErrors(['cart' => implode(', ', $stockStatus['missing_ingredients']).' uitverkocht.']);
        }

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] = $desiredQuantity;
        } else {
            $cart[$key] = [
                'menu_item_id' => $menuItem->id,
                'name' => $menuItem->name,
                'price' => (float) $menuItem->price,
                'quantity' => 1,
            ];
        }

        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Gerecht aan het mandje toegevoegd.');
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'between:1,10'],
        ]);

        $menuItem->load('ingredients');
        $stockStatus = $menuItem->stockStatus($data['quantity']);

        if (! $stockStatus['available']) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Dit gerecht is uitverkocht.']);
        }

        if ($stockStatus['missing_ingredients'] !== []) {
            return redirect()->route('cart.index')->withErrors(['cart' => implode(', ', $stockStatus['missing_ingredients']).' uitverkocht.']);
        }

        $cart = $this->cart($request);
        $key = (string) $menuItem->id;

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] = $data['quantity'];
            $request->session()->put('cart', $cart);
        }

        return redirect()->route('cart.index');
    }

    public function remove(Request $request, MenuItem $menuItem)
    {
        $cart = $this->cart($request);
        unset($cart[(string) $menuItem->id]);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index');
    }

    private function cart(Request $request): array
    {
        return $request->session()->get('cart', []);
    }
}
