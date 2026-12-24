@extends('layouts.app')

@section('title', 'Menu beheren')

@section('content')
    <h1 class="mb-8 text-4xl font-bold">Menu beheren</h1>

    <section class="mb-10 rounded-lg border border-stone-200 bg-white p-6">
        <h2 class="mb-4 text-2xl font-bold">Medewerkeraccount maken</h2>
        <form method="POST" action="{{ route('owner.staff.store') }}" class="grid gap-4 md:grid-cols-2">
            @csrf

            <div>
                <label for="staff_name" class="mb-1 block font-semibold">Naam</label>
                <input id="staff_name" name="name" type="text" required class="w-full rounded border border-stone-300 px-3 py-2">
            </div>

            <div>
                <label for="staff_email" class="mb-1 block font-semibold">E-mail</label>
                <input id="staff_email" name="email" type="email" required class="w-full rounded border border-stone-300 px-3 py-2">
            </div>

            <div>
                <label for="staff_password" class="mb-1 block font-semibold">Wachtwoord</label>
                <input id="staff_password" name="password" type="password" minlength="8" required class="w-full rounded border border-stone-300 px-3 py-2">
            </div>

            <div>
                <label for="staff_role" class="mb-1 block font-semibold">Rol</label>
                <select id="staff_role" name="role" required class="w-full rounded border border-stone-300 px-3 py-2">
                    <option value="kitchen">Keuken</option>
                    <option value="delivery">Bezorger</option>
                </select>
            </div>

            <button type="submit" class="rounded bg-stone-900 px-4 py-3 font-bold text-white md:col-span-2">Account maken</button>
        </form>
    </section>

    <section class="mb-10 rounded-lg border border-stone-200 bg-white p-6">
        <h2 class="mb-4 text-2xl font-bold">Gerecht toevoegen</h2>
        <form method="POST" action="{{ route('owner.menu.store') }}" class="grid gap-4 md:grid-cols-2">
            @csrf

            <div>
                <label for="menu_category_id" class="mb-1 block font-semibold">Groep</label>
                <select id="menu_category_id" name="menu_category_id" required class="w-full rounded border border-stone-300 px-3 py-2">
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="name" class="mb-1 block font-semibold">Naam</label>
                <input id="name" name="name" type="text" required class="w-full rounded border border-stone-300 px-3 py-2">
            </div>

            <div>
                <label for="description" class="mb-1 block font-semibold">Omschrijving</label>
                <input id="description" name="description" type="text" class="w-full rounded border border-stone-300 px-3 py-2">
            </div>

            <div>
                <label for="price" class="mb-1 block font-semibold">Prijs</label>
                <input id="price" name="price" type="number" step="0.01" min="0" required class="w-full rounded border border-stone-300 px-3 py-2">
            </div>

            <div class="md:col-span-2">
                <label for="image" class="mb-1 block font-semibold">Afbeelding (URL)</label>
                <input id="image" name="image" type="url" class="w-full rounded border border-stone-300 px-3 py-2">
            </div>

            <button type="submit" class="rounded bg-red-700 px-4 py-3 font-bold text-white md:col-span-2">Gerecht toevoegen</button>
        </form>
    </section>

    <section>
        <h2 class="mb-4 text-2xl font-bold">Bestaande gerechten</h2>
        <div class="space-y-4">
            @foreach($categories as $category)
                @foreach($category->menuItems as $item)
                    <form method="POST" action="{{ route('owner.menu.update', $item) }}" class="grid gap-3 rounded-lg border border-stone-200 bg-white p-4 md:grid-cols-5 md:items-end">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="mb-1 block text-sm font-semibold">Groep</label>
                            <p>{{ $category->name }}</p>
                        </div>

                        <div>
                            <label for="name-{{ $item->id }}" class="mb-1 block text-sm font-semibold">Naam</label>
                            <input id="name-{{ $item->id }}" name="name" type="text" value="{{ $item->name }}" required class="w-full rounded border border-stone-300 px-2 py-2">
                        </div>

                        <div>
                            <label for="description-{{ $item->id }}" class="mb-1 block text-sm font-semibold">Omschrijving</label>
                            <input id="description-{{ $item->id }}" name="description" type="text" value="{{ $item->description }}" class="w-full rounded border border-stone-300 px-2 py-2">
                        </div>

                        <div>
                            <label for="price-{{ $item->id }}" class="mb-1 block text-sm font-semibold">Prijs</label>
                            <input id="price-{{ $item->id }}" name="price" type="number" step="0.01" min="0" value="{{ $item->price }}" required class="w-full rounded border border-stone-300 px-2 py-2">
                        </div>

                        <div class="flex flex-col gap-2">
                            <label class="flex items-center gap-2 text-sm font-semibold">
                                <input type="hidden" name="is_available" value="0">
                                <input type="checkbox" name="is_available" value="1" @checked($item->is_available)> Beschikbaar
                            </label>
                            <input name="image" type="hidden" value="{{ $item->image }}">
                            <button type="submit" class="rounded bg-stone-900 px-3 py-2 text-sm text-white">Opslaan</button>
                        </div>
                    </form>
                @endforeach
            @endforeach
        </div>
    </section>
@endsection
