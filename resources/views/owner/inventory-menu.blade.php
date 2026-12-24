@extends('layouts.app')

@section('title', 'Menubeheer voorraad')

@section('content')
    <h1 class="mb-8 text-4xl font-bold">Menubeheer en ingrediënten</h1>

    @if($ingredients->isEmpty())
        <div class="rounded-lg border border-stone-200 bg-white p-6">
            <p>Voeg eerst ingrediënten toe op de Voorraad-pagina.</p>
            <a href="{{ route('owner.inventory') }}" class="mt-4 inline-block rounded bg-red-700 px-4 py-2 font-bold text-white">Naar Voorraad</a>
        </div>
    @else
        <div class="space-y-6">
            @foreach($menuItems as $menuItem)
                @php
                    $selected = $menuItem->ingredients->keyBy('id');
                @endphp
                <section class="rounded-lg border border-stone-200 bg-white p-6">
                    <h2 class="mb-4 text-2xl font-bold">{{ $menuItem->name }}</h2>

                    <form method="POST" action="{{ route('owner.inventory-menu.update', $menuItem) }}" class="space-y-3">
                        @csrf
                        @method('PUT')

                        @foreach($ingredients as $index => $ingredient)
                            @php
                                $link = $selected->get($ingredient->id);
                            @endphp
                            <div class="grid gap-3 rounded border border-stone-200 p-3 md:grid-cols-4 md:items-end">
                                <label class="flex items-center gap-2">
                                    <input type="hidden" name="ingredients[{{ $index }}][ingredient_id]" value="{{ $ingredient->id }}">
                                    <input type="hidden" name="ingredients[{{ $index }}][selected]" value="0">
                                    <input type="checkbox" name="ingredients[{{ $index }}][selected]" value="1" @checked($link)>
                                    <strong>{{ $ingredient->name }}</strong>
                                </label>

                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Hoeveelheid per stuk</label>
                                    <input type="number" name="ingredients[{{ $index }}][quantity]" step="0.001" min="0.001" value="{{ $link?->pivot->quantity ?? '1' }}" class="w-full rounded border border-stone-300 px-2 py-2">
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Als dit op is</label>
                                    <select name="ingredients[{{ $index }}][out_of_stock_behavior]" class="w-full rounded border border-stone-300 px-2 py-2">
                                        <option value="whole_dish" @selected(($link?->pivot->out_of_stock_behavior ?? 'whole_dish') === 'whole_dish')>Heel gerecht uitverkocht</option>
                                        <option value="ingredient_only" @selected(($link?->pivot->out_of_stock_behavior ?? 'whole_dish') === 'ingredient_only')>Alleen dit ingrediënt weg</option>
                                    </select>
                                </div>

                                <p class="text-sm text-stone-600">Voorraad: {{ rtrim(rtrim(number_format((float) $ingredient->stock, 3, ',', '.'), '0'), ',') }}</p>
                            </div>
                        @endforeach

                        <button type="submit" class="rounded bg-red-700 px-4 py-3 font-bold text-white">Koppeling opslaan</button>
                    </form>
                </section>
            @endforeach
        </div>
    @endif
@endsection
