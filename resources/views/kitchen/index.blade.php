@extends('layouts.app')

@section('title', 'Keukenscherm')

@section('content')
    <h1 class="mb-8 text-4xl font-bold">Keukenscherm</h1>

    @forelse($orders as $order)
        <section class="mb-5 rounded-lg border border-stone-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold">Bestelling {{ $order->id }}</h2>
                    <p class="text-sm text-stone-600">{{ $order->created_at->format('H:i') }}</p>
                </div>

                <div class="flex gap-2">
                    @if($order->status === 'received')
                        <form method="POST" action="{{ route('kitchen.orders.update', $order) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="preparing">
                            <button type="submit" class="rounded bg-amber-600 px-4 py-2 font-bold text-white">In de keuken zetten</button>
                        </form>
                    @elseif($order->status === 'preparing')
                        <form method="POST" action="{{ route('kitchen.orders.update', $order) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="ready">
                            <button type="submit" class="rounded bg-green-700 px-4 py-2 font-bold text-white">Klaar zetten</button>
                        </form>
                    @else
                        <p class="rounded bg-stone-100 px-4 py-2 font-bold">Wacht op bezorger</p>
                    @endif
                </div>
            </div>

            <div class="mt-4 border-t border-stone-200 pt-4">
                @foreach($order->items as $item)
                    <p>{{ $item->quantity }} x {{ $item->name }}</p>
                @endforeach
            </div>
        </section>
    @empty
        <p>Er zijn op dit moment geen nieuwe bestellingen.</p>
    @endforelse
@endsection
