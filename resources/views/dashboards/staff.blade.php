@extends('layouts.app')

@section('title', $roleName)

@section('content')
    <div class="rounded-lg border border-stone-200 bg-white p-8">
        <p class="mb-2 text-sm font-semibold uppercase text-red-700">{{ $roleName }}</p>
        <h1 class="text-3xl font-bold">Hallo {{ auth()->user()->name }}</h1>
        <p class="mt-3 text-stone-600">Dit scherm wordt in een volgende stap uitgebreid.</p>
    </div>
@endsection
