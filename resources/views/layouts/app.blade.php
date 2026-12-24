<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Yamie Pasta Bar')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 text-stone-900">
    <header class="border-b border-stone-200 bg-white">
        <nav class="mx-auto flex max-w-6xl items-center justify-between px-5 py-4">
            <a href="{{ route('menu') }}" class="text-xl font-bold">Yamie Pasta Bar</a>
            <div class="flex items-center gap-3 text-sm">
                @auth
                    @if(auth()->user()->role === 'customer')
                        <a href="{{ route('menu') }}" class="hover:underline">Menu</a>
                        <a href="{{ route('cart.index') }}" class="hover:underline">Mandje</a>
                        <a href="{{ route('orders.index') }}" class="hover:underline">Mijn bestellingen</a>
                    @endif
                    @if(auth()->user()->role === 'owner')
                        <a href="{{ route('owner.roster') }}" class="hover:underline">Rooster</a>
                        <a href="{{ route('owner.menu') }}" class="hover:underline">Menu beheren</a>
                        <a href="{{ route('owner.inventory-menu') }}" class="hover:underline">Menubeheer</a>
                        <a href="{{ route('owner.inventory') }}" class="hover:underline">Voorraad</a>
                        <a href="{{ route('owner.opening-hours') }}" class="hover:underline">Openingstijden</a>
                    @endif
                    @if(auth()->user()->role === 'kitchen')
                        <a href="{{ route('kitchen.orders') }}" class="hover:underline">Keuken</a>
                        <a href="{{ route('staff.availability') }}" class="hover:underline">Beschikbaarheid</a>
                    @endif
                    @if(auth()->user()->role === 'delivery')
                        <a href="{{ route('delivery.orders') }}" class="hover:underline">Bezorgingen</a>
                        <a href="{{ route('staff.availability') }}" class="hover:underline">Beschikbaarheid</a>
                    @endif
                    <span>Hoi {{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded bg-stone-900 px-3 py-2 text-white">Uitloggen</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hover:underline">Inloggen</a>
                    <a href="{{ route('register') }}" class="rounded bg-red-700 px-3 py-2 text-white">Account maken</a>
                @endauth
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-5 py-10">
        @if(session('success'))
            <div class="mb-6 rounded border border-green-300 bg-green-50 px-4 py-3 text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
