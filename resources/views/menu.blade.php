@extends('layouts.app')

@section('title', 'Menu - Yamie Pasta Bar')

@section('content')
    <div class="mb-8">
        <p class="mb-2 text-sm font-semibold uppercase text-red-700">Ons menu</p>
        <h1 class="text-4xl font-bold">Echte pasta. Vandaag gemaakt.</h1>
    </div>

    @forelse($categories as $category)
        @if($category->menuItems->isNotEmpty())
            <section class="mb-10">
                <h2 class="mb-4 border-b border-stone-300 pb-2 text-2xl font-bold">{{ $category->name }}</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach($category->menuItems as $item)
                        <article class="flex overflow-hidden rounded-lg border border-stone-200 bg-white">
                            @if($item->image)
                                <img src="{{ $item->image }}" alt="{{ $item->name }}" class="h-32 w-32 shrink-0 object-cover">
                            @else
                                <div class="flex h-32 w-32 shrink-0 items-center justify-center bg-amber-100 text-sm font-bold text-amber-900">Pasta bar</div>
                            @endif
                            <div class="flex flex-1 flex-col justify-between p-4">
                                <div>
                                    <h3 class="font-bold">{{ $item->name }}</h3>
                                    @if($item->description)
                                        <p class="mt-1 text-sm text-stone-600">{{ $item->description }}</p>
                                    @endif
                                </div>
                                <div class="mt-3 flex items-center justify-between">
                                    <p class="font-bold text-red-700">€ {{ number_format((float) $item->price, 2, ',', '.') }}</p>
                                    @auth
                                        @if(auth()->user()->role === 'customer')
                                            <form method="POST" action="{{ route('cart.add', $item) }}">
                                                @csrf
                                                <button type="submit" class="rounded bg-red-700 px-3 py-2 text-sm font-bold text-white">Toevoegen</button>
                                            </form>
                                        @endif
                                    @endauth
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    @empty
        <p>Het menu is nog leeg.</p>
    @endforelse
@endsection
