@extends('layouts.app')

@section('title', 'Mijn bestellingen')

@section('content')
    <h1 class="mb-8 text-4xl font-bold">Mijn bestellingen</h1>

    @if($orders->isEmpty())
        <p>Je hebt nog niets besteld.</p>
    @else
        <div class="space-y-4">
            @foreach($orders as $order)
                @php
                    $statuses = [
                        'received' => 'Ontvangen',
                        'preparing' => 'In de keuken',
                        'ready' => 'Klaar',
                        'on_way' => 'Onderweg',
                        'delivered' => 'Bezorgd',
                    ];
                @endphp
                <a href="{{ route('orders.show', $order) }}" class="block rounded-lg border border-stone-200 bg-white p-5">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="font-bold">Bestelling {{ $order->id }}</p>
                            <p class="text-sm text-stone-600">{{ $order->created_at->format('d-m-Y H:i') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-red-700">{{ $statuses[$order->status] ?? $order->status }}</p>
                            <p>€ {{ number_format((float) $order->total, 2, ',', '.') }}</p>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
@endsection
