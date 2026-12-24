<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Order;
use App\Services\AddressLookupService;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function index(Request $request)
    {
        $cart = $request->session()->get('cart', []);

        if ($cart === []) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Je winkelmandje is leeg.']);
        }

        $subtotal = collect($cart)->sum(fn (array $item) => (float) $item['price'] * $item['quantity']);

        return view('checkout.index', [
            'cart' => $cart,
            'subtotal' => $subtotal,
            'address' => $request->session()->get('checkout_address'),
            'delivery' => $request->session()->get('checkout_delivery'),
        ]);
    }

    public function lookupAddress(Request $request, AddressLookupService $addressLookup)
    {
        $data = $request->validate([
            'postcode' => ['required', 'regex:/^[1-9][0-9]{3}[ ]?[A-Za-z]{2}$/'],
            'house_number' => ['required', 'string', 'max:20'],
        ], [
            'postcode.regex' => 'Vul een geldige Nederlandse postcode in, bijvoorbeeld 1012 JS.',
        ]);

        $address = $addressLookup->lookup($data['postcode'], $data['house_number']);

        if (! $address) {
            return back()->withErrors([
                'postcode' => 'Deze postcode en dit huisnummer zijn niet gevonden.',
            ])->withInput();
        }

        $request->session()->put('checkout_address', $address);
        $request->session()->forget('checkout_delivery');

        return redirect()->route('checkout.index');
    }

    public function calculateDelivery(Request $request, DeliveryService $deliveryService)
    {
        $address = $request->session()->get('checkout_address');

        if (! $address) {
            return redirect()->route('checkout.index')->withErrors(['postcode' => 'Vul eerst postcode en huisnummer in.']);
        }

        $delivery = $deliveryService->calculate((float) $address['latitude'], (float) $address['longitude']);

        if (! $delivery) {
            return back()->withErrors(['postcode' => 'De routeberekening werkt tijdelijk niet. Probeer het opnieuw.']);
        }

        $request->session()->put('checkout_delivery', $delivery);

        if (! $delivery['deliverable']) {
            return back()->withErrors(['postcode' => 'Wij bezorgen hier niet. De afstand is groter dan 6 kilometer.']);
        }

        return redirect()->route('checkout.index');
    }

    public function store(Request $request, DeliveryService $deliveryService)
    {
        $cart = $request->session()->get('cart', []);
        $address = $request->session()->get('checkout_address');
        $delivery = $request->session()->get('checkout_delivery');

        if ($cart === []) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Je winkelmandje is leeg.']);
        }

        if (! $address || ! $delivery || ! $delivery['deliverable']) {
            return redirect()->route('checkout.index')->withErrors(['postcode' => 'Controleer eerst het adres en de bezorgkosten.']);
        }

        $delivery = $deliveryService->calculate((float) $address['latitude'], (float) $address['longitude']);

        if (! $delivery || ! $delivery['deliverable']) {
            return redirect()->route('checkout.index')->withErrors(['postcode' => 'Wij kunnen op dit adres niet bezorgen.']);
        }

        try {
            $order = DB::transaction(function () use ($request, $cart, $address, $delivery) {
                $subtotal = 0;

                foreach ($cart as $item) {
                    $menuItem = MenuItem::find($item['menu_item_id']);

                    if (! $menuItem || ! $menuItem->is_available) {
                        throw new \RuntimeException('Een gerecht in je mandje is niet meer beschikbaar.');
                    }

                    $menuItem->load('ingredients');
                    $stockStatus = $menuItem->stockStatus((int) $item['quantity']);

                    if (! $stockStatus['available']) {
                        throw new \RuntimeException($menuItem->name.' is uitverkocht.');
                    }

                    if ($stockStatus['missing_ingredients'] !== []) {
                        throw new \RuntimeException($menuItem->name.', '.implode(', ', $stockStatus['missing_ingredients']).' uitverkocht.');
                    }

                    $subtotal += (float) $menuItem->price * $item['quantity'];
                }

                $order = Order::create([
                    'user_id' => $request->user()->id,
                    'postcode' => $address['postcode'],
                    'house_number' => $address['house_number'],
                    'street' => $address['street'],
                    'city' => $address['city'],
                    'latitude' => $address['latitude'],
                    'longitude' => $address['longitude'],
                    'distance_km' => $delivery['distance_km'],
                    'delivery_fee' => $delivery['delivery_fee'],
                    'subtotal' => $subtotal,
                    'total' => $subtotal + $delivery['delivery_fee'],
                    'status' => 'received',
                ]);

                foreach ($cart as $item) {
                    $menuItem = MenuItem::findOrFail($item['menu_item_id']);
                    $price = (float) $menuItem->price;

                    $order->items()->create([
                        'menu_item_id' => $menuItem->id,
                        'name' => $menuItem->name,
                        'price' => $price,
                        'quantity' => $item['quantity'],
                        'line_total' => $price * $item['quantity'],
                    ]);
                }

                return $order;
            });
        } catch (\RuntimeException $exception) {
            return redirect()->route('cart.index')->withErrors(['cart' => $exception->getMessage()]);
        }

        $request->session()->forget(['cart', 'checkout_address', 'checkout_delivery']);

        return redirect()->route('orders.show', $order)->with('success', 'Je bestelling is geplaatst!');
    }
}
