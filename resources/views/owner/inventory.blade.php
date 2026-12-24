@extends('layouts.app')

@section('title', 'Voorraad')

@section('content')
    <h1 class="mb-8 text-4xl font-bold">Voorraad</h1>

    @if($errors->any())
        <div class="mb-6 rounded border border-red-300 bg-red-50 px-4 py-3 text-red-800">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="mb-8 rounded-lg border border-stone-200 bg-white p-6">
        <h2 class="mb-4 text-2xl font-bold">Nieuw ingrediënt</h2>
        <form method="POST" action="{{ route('owner.inventory.barcode') }}" class="mb-6 grid gap-3 md:grid-cols-3 md:items-end">
            @csrf
            <div>
                <label for="barcode" class="mb-1 block font-semibold">Streepjescode</label>
                <input id="barcode" name="barcode" type="text" inputmode="numeric" value="{{ session('barcode_lookup_number', old('barcode')) }}" class="w-full rounded border border-stone-300 px-3 py-2">
            </div>
            <button type="submit" class="rounded bg-stone-900 px-4 py-3 font-bold text-white">Naam zoeken</button>
        </form>

        <form method="POST" action="{{ route('owner.inventory.store') }}" class="grid gap-4 md:grid-cols-4 md:items-end">
            @csrf
            <div>
                <label for="ingredient_name" class="mb-1 block font-semibold">Naam</label>
                <input id="ingredient_name" name="name" type="text" value="{{ session('barcode_lookup_name', old('name')) }}" required class="w-full rounded border border-stone-300 px-3 py-2">
            </div>
            <div>
                <label for="ingredient_barcode" class="mb-1 block font-semibold">Streepjescode</label>
                <input id="ingredient_barcode" name="barcode" type="text" inputmode="numeric" value="{{ session('barcode_lookup_number', old('barcode')) }}" class="w-full rounded border border-stone-300 px-3 py-2">
            </div>
            <div>
                <label for="ingredient_stock" class="mb-1 block font-semibold">Voorraad</label>
                <input id="ingredient_stock" name="stock" type="number" step="0.001" min="0" required class="w-full rounded border border-stone-300 px-3 py-2">
            </div>
            <div>
                <label for="ingredient_threshold" class="mb-1 block font-semibold">Bijna op vanaf</label>
                <input id="ingredient_threshold" name="low_stock_threshold" type="number" step="0.001" min="0" value="5" required class="w-full rounded border border-stone-300 px-3 py-2">
            </div>
            <button type="submit" class="rounded bg-red-700 px-4 py-3 font-bold text-white md:col-span-4">Ingrediënt opslaan</button>
        </form>
    </section>

    <section>
        <h2 class="mb-4 text-2xl font-bold">Alle ingrediënten</h2>
        <div class="space-y-3">
            @forelse($ingredients as $ingredient)
                @php
                    $low = (float) $ingredient->stock <= (float) $ingredient->low_stock_threshold;
                @endphp
                <article class="grid gap-3 rounded-lg border border-stone-200 bg-white p-4 md:grid-cols-5 md:items-end">
                    <div>
                        <p class="font-bold">{{ $ingredient->name }}</p>
                        @if($ingredient->barcode)
                            <p class="text-sm text-stone-600">{{ $ingredient->barcode }}</p>
                        @endif
                        @if($low)
                            <p class="mt-1 text-sm font-bold text-amber-700">Bijna op</p>
                        @endif
                    </div>

                    <p><strong>Voorraad:</strong> {{ rtrim(rtrim(number_format((float) $ingredient->stock, 3, ',', '.'), '0'), ',') }}</p>

                    <form method="POST" action="{{ route('owner.inventory.add-stock', $ingredient) }}" class="flex gap-2">
                        @csrf
                        <input name="amount" type="number" step="0.001" min="0.001" required placeholder="Aantal" class="w-full rounded border border-stone-300 px-2 py-2">
                        <button type="submit" class="rounded bg-stone-900 px-3 py-2 text-sm text-white">Levering</button>
                    </form>

                    <form method="POST" action="{{ route('owner.inventory.threshold', $ingredient) }}" class="flex gap-2">
                        @csrf
                        @method('PUT')
                        <input name="low_stock_threshold" type="number" step="0.001" min="0" value="{{ $ingredient->low_stock_threshold }}" class="w-full rounded border border-stone-300 px-2 py-2">
                        <button type="submit" class="rounded border border-stone-300 px-3 py-2 text-sm">Bijna op</button>
                    </form>

                    <p class="text-sm text-stone-600">{{ $ingredient->stockMovements->count() }} mutaties</p>
                </article>
            @empty
                <p>Er zijn nog geen ingrediënten.</p>
            @endforelse
        </div>
    </section>
@endsection
