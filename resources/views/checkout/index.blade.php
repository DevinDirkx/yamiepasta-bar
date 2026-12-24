@extends('layouts.app')

@section('title', 'Bestellen')

@section('content')
    <h1 class="mb-8 text-4xl font-bold">Afrekenen</h1>

    @if($errors->any())
        <div class="mb-6 rounded border border-red-300 bg-red-50 px-4 py-3 text-red-800">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-lg border border-stone-200 bg-white p-6">
            <h2 class="mb-4 text-2xl font-bold">Bezorgadres</h2>

            <form method="POST" action="{{ route('checkout.address') }}" class="grid gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <label for="postcode" class="mb-1 block font-semibold">Postcode</label>
                    <input id="postcode" name="postcode" type="text" value="{{ old('postcode') }}" placeholder="1012 JS" required class="w-full rounded border border-stone-300 px-3 py-2">
                </div>

                <div>
                    <label for="house_number" class="mb-1 block font-semibold">Huisnummer</label>
                    <input id="house_number" name="house_number" type="text" value="{{ old('house_number') }}" placeholder="1" required class="w-full rounded border border-stone-300 px-3 py-2">
                </div>

                <button type="submit" class="rounded bg-stone-900 px-4 py-3 font-bold text-white sm:col-span-2">Adres zoeken</button>
            </form>

            @if($address)
                <div class="mt-6 rounded border border-green-300 bg-green-50 p-4">
                    <p class="font-bold">{{ $address['street'] }} {{ $address['house_number'] }}</p>
                    <p>{{ $address['postcode'] }} {{ $address['city'] }}</p>
                </div>

                @if(!$delivery)
                    <form method="POST" action="{{ route('checkout.delivery') }}" class="mt-4">
                        @csrf
                        <button type="submit" class="rounded bg-red-700 px-4 py-3 font-bold text-white">Bezorgkosten berekenen</button>
                    </form>
                @endif
            @endif

            @if($delivery)
                <div class="mt-6 rounded border border-stone-300 p-4">
                    <p>Afstand op de fiets: <strong>{{ number_format($delivery['distance_km'], 1, ',', '.') }} km</strong></p>
                    <p>Bezorgkosten: <strong>€ {{ number_format($delivery['delivery_fee'], 2, ',', '.') }}</strong></p>
                </div>
            @endif
        </section>

        <section class="rounded-lg border border-stone-200 bg-white p-6">
            <h2 class="mb-4 text-2xl font-bold">Jouw bestelling</h2>
            <div class="space-y-3">
                @foreach($cart as $item)
                    <div class="flex justify-between gap-4">
                        <p>{{ $item['quantity'] }} x {{ $item['name'] }}</p>
                        <p>€ {{ number_format($item['price'] * $item['quantity'], 2, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 border-t border-stone-200 pt-4 space-y-2">
                <div class="flex justify-between"><span>Gerechten</span><strong>€ {{ number_format($subtotal, 2, ',', '.') }}</strong></div>
                @if($delivery)
                    <div class="flex justify-between"><span>Bezorging</span><strong>€ {{ number_format($delivery['delivery_fee'], 2, ',', '.') }}</strong></div>
                    <div class="flex justify-between text-xl"><span>Totaal</span><strong>€ {{ number_format($subtotal + $delivery['delivery_fee'], 2, ',', '.') }}</strong></div>
                @endif
            </div>

            @if($address && $delivery)
                <form method="POST" action="{{ route('checkout.store') }}" class="mt-6">
                    @csrf
                    <button type="submit" class="w-full rounded bg-red-700 px-4 py-3 font-bold text-white">Bestelling plaatsen</button>
                </form>
            @endif
        </section>
    </div>
@endsection
