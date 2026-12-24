@extends('layouts.app')

@section('title', 'Winkelmandje')

@section('content')
    <h1 class="mb-8 text-4xl font-bold">Winkelmandje</h1>

    @if($cart === [])
        <div class="rounded-lg border border-stone-200 bg-white p-6">
            <p>Je winkelmandje is leeg.</p>
            <a href="{{ route('menu') }}" class="mt-4 inline-block rounded bg-red-700 px-4 py-2 font-bold text-white">Naar het menu</a>
        </div>
    @else
        <div class="space-y-4">
            @foreach($cart as $item)
                <article class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-stone-200 bg-white p-4">
                    <div>
                        <h2 class="font-bold">{{ $item['name'] }}</h2>
                        <p class="text-sm text-stone-600">€ {{ number_format($item['price'], 2, ',', '.') }} per stuk</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <form method="POST" action="{{ route('cart.update', $item['menu_item_id']) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PUT')
                            <label for="quantity-{{ $item['menu_item_id'] }}" class="text-sm font-semibold">Aantal</label>
                            <input id="quantity-{{ $item['menu_item_id'] }}" name="quantity" type="number" min="1" max="10" value="{{ $item['quantity'] }}" class="w-20 rounded border border-stone-300 px-2 py-2">
                            <button type="submit" class="rounded bg-stone-900 px-3 py-2 text-sm text-white">Opslaan</button>
                        </form>

                        <form method="POST" action="{{ route('cart.remove', $item['menu_item_id']) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded border border-red-700 px-3 py-2 text-sm font-bold text-red-700">Verwijder</button>
                        </form>
                    </div>

                    <p class="font-bold">€ {{ number_format($item['price'] * $item['quantity'], 2, ',', '.') }}</p>
                </article>
            @endforeach
        </div>

        <div class="mt-6 flex items-center justify-between rounded-lg border border-stone-200 bg-white p-5">
            <p class="text-xl font-bold">Totaal gerechten</p>
            <p class="text-xl font-bold text-red-700">€ {{ number_format($subtotal, 2, ',', '.') }}</p>
        </div>

        <a href="{{ route('checkout.index') }}" class="mt-6 inline-block rounded bg-red-700 px-5 py-3 font-bold text-white">Bestellen</a>
    @endif
@endsection
