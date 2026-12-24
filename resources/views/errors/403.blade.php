@extends('layouts.app')

@section('title', 'Niet toegestaan')

@section('content')
    <div class="mx-auto max-w-lg rounded-lg border border-red-200 bg-white p-8 text-center">
        <h1 class="text-3xl font-bold">Hier mag je niet komen.</h1>
        <p class="mt-3 text-stone-600">Je hebt geen toestemming om deze pagina te bekijken.</p>
        <a href="{{ route('dashboard') }}" class="mt-6 inline-block rounded bg-stone-900 px-4 py-2 text-white">Naar mijn scherm</a>
    </div>
@endsection
