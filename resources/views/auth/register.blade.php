@extends('layouts.app')

@section('title', 'Account maken')

@section('content')
    <div class="mx-auto max-w-md rounded-lg border border-stone-200 bg-white p-6">
        <h1 class="mb-6 text-3xl font-bold">Account maken</h1>

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="mb-1 block font-semibold">Naam</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required class="w-full rounded border border-stone-300 px-3 py-2">
                @error('name')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="email" class="mb-1 block font-semibold">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="w-full rounded border border-stone-300 px-3 py-2">
                @error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password" class="mb-1 block font-semibold">Wachtwoord</label>
                <input id="password" name="password" type="password" required class="w-full rounded border border-stone-300 px-3 py-2">
                @error('password')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block font-semibold">Wachtwoord opnieuw</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required class="w-full rounded border border-stone-300 px-3 py-2">
            </div>

            <button type="submit" class="w-full rounded bg-red-700 px-4 py-3 font-bold text-white">Account maken</button>
        </form>
    </div>
@endsection
