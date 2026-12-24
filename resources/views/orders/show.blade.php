@extends('layouts.app')

@section('title', 'Bestelling '.$order->id)

@section('content')
    @php
        $statuses = [
            'received' => 'Ontvangen',
            'preparing' => 'In de keuken',
            'ready' => 'Klaar',
            'on_way' => 'Onderweg',
            'delivered' => 'Bezorgd',
        ];
    @endphp

    <h1 class="mb-2 text-4xl font-bold">Bestelling {{ $order->id }}</h1>
    <p class="mb-8 text-xl font-bold text-red-700">Status: {{ $statuses[$order->status] ?? $order->status }}</p>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-lg border border-stone-200 bg-white p-6">
            <h2 class="mb-4 text-2xl font-bold">Gerechten</h2>
            <div class="space-y-3">
                @foreach($order->items as $item)
                    <div class="flex justify-between gap-4">
                        <p>{{ $item->quantity }} x {{ $item->name }}</p>
                        <p>€ {{ number_format((float) $item->line_total, 2, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 border-t border-stone-200 pt-4 space-y-2">
                <div class="flex justify-between"><span>Gerechten</span><strong>€ {{ number_format((float) $order->subtotal, 2, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span>Bezorging</span><strong>€ {{ number_format((float) $order->delivery_fee, 2, ',', '.') }}</strong></div>
                <div class="flex justify-between text-xl"><span>Totaal</span><strong>€ {{ number_format((float) $order->total, 2, ',', '.') }}</strong></div>
            </div>
        </section>

        <section class="rounded-lg border border-stone-200 bg-white p-6">
            <h2 class="mb-4 text-2xl font-bold">Adres</h2>
            <p>{{ $order->street }} {{ $order->house_number }}</p>
            <p>{{ $order->postcode }} {{ $order->city }}</p>
            <p class="mt-4 text-stone-600">Afstand: {{ number_format((float) $order->distance_km, 1, ',', '.') }} km</p>
        </section>
    </div>
@endsection
