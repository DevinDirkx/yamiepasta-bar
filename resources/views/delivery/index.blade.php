@extends('layouts.app')

@section('title', 'Bezorgscherm')

@section('content')
    <h1 class="mb-8 text-4xl font-bold">Bezorgscherm</h1>

    @forelse($orders as $order)
        <section class="mb-5 rounded-lg border border-stone-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold">Bestelling {{ $order->id }}</h2>
                    <p>{{ $order->street }} {{ $order->house_number }}</p>
                    <p>{{ $order->postcode }} {{ $order->city }}</p>
                </div>

                <div class="flex gap-2">
                    @if($order->status === 'ready')
                        <form method="POST" action="{{ route('delivery.orders.update', $order) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="on_way">
                            <button type="submit" class="rounded bg-amber-600 px-4 py-2 font-bold text-white">Onderweg zetten</button>
                        </form>
                    @elseif($order->status === 'on_way')
                        <form method="POST" action="{{ route('delivery.orders.update', $order) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="delivered">
                            <button type="submit" class="rounded bg-green-700 px-4 py-2 font-bold text-white">Bezorgd zetten</button>
                        </form>
                    @else
                        <p class="rounded bg-green-100 px-4 py-2 font-bold text-green-800">Bezorgd</p>
                    @endif
                </div>
            </div>
        </section>
    @empty
        <p>Er zijn op dit moment geen bezorgingen.</p>
    @endforelse
@endsection
