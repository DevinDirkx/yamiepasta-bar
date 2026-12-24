@extends('layouts.app')

@section('title', 'Openingstijden')

@section('content')
    <h1 class="mb-2 text-4xl font-bold">Openingstijden</h1>
    <p class="mb-8 text-lg font-bold text-red-700">{{ $status['label'] }}</p>

    @if($errors->any())
        <div class="mb-6 rounded border border-red-300 bg-red-50 px-4 py-3 text-red-800">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="mb-8 rounded-lg border border-stone-200 bg-white p-6">
        <h2 class="mb-4 text-2xl font-bold">Tijden per dag</h2>
        <form method="POST" action="{{ route('owner.opening-hours.week') }}" class="space-y-3">
            @csrf
            @method('PUT')

            @foreach(['Maandag', 'Dinsdag', 'Woensdag', 'Donderdag', 'Vrijdag', 'Zaterdag', 'Zondag'] as $dayIndex => $dayName)
                @php
                    $hours = $openingHours->get($dayIndex);
                @endphp
                <div class="grid gap-3 rounded border border-stone-200 p-3 md:grid-cols-4 md:items-end">
                    <strong>{{ $dayName }}</strong>

                    <label class="flex items-center gap-2">
                        <input type="hidden" name="opening_hours[{{ $dayIndex }}][is_open]" value="0">
                        <input type="checkbox" name="opening_hours[{{ $dayIndex }}][is_open]" value="1" @checked(!$hours || $hours->is_open)> Open
                    </label>

                    <div>
                        <label class="mb-1 block text-sm font-semibold">Van</label>
                        <input name="opening_hours[{{ $dayIndex }}][opens_at]" type="time" value="{{ $hours?->opens_at ? substr($hours->opens_at, 0, 5) : '16:00' }}" class="w-full rounded border border-stone-300 px-2 py-2">
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold">Tot</label>
                        <input name="opening_hours[{{ $dayIndex }}][closes_at]" type="time" value="{{ $hours?->closes_at ? substr($hours->closes_at, 0, 5) : '22:00' }}" class="w-full rounded border border-stone-300 px-2 py-2">
                    </div>
                </div>
            @endforeach

            <button type="submit" class="rounded bg-stone-900 px-4 py-3 font-bold text-white">Openingstijden opslaan</button>
        </form>
    </section>

    <section class="mb-8 rounded-lg border border-stone-200 bg-white p-6">
        <h2 class="mb-4 text-2xl font-bold">Aangepaste datum</h2>
        <form method="POST" action="{{ route('owner.opening-hours.special') }}" class="grid gap-4 md:grid-cols-2">
            @csrf

            <div>
                <label for="special_date" class="mb-1 block font-semibold">Datum</label>
                <input id="special_date" name="date" type="date" required class="w-full rounded border border-stone-300 px-3 py-2">
            </div>

            <div>
                <label for="special_reason" class="mb-1 block font-semibold">Reden</label>
                <input id="special_reason" name="reason" type="text" required placeholder="Oudejaarsavond" class="w-full rounded border border-stone-300 px-3 py-2">
            </div>

            <label class="flex items-center gap-2">
                <input type="hidden" name="is_open" value="0">
                <input type="checkbox" name="is_open" value="1"> Open op deze datum
            </label>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1 block text-sm font-semibold">Van</label>
                    <input name="opens_at" type="time" value="16:00" class="w-full rounded border border-stone-300 px-2 py-2">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">Tot</label>
                    <input name="closes_at" type="time" value="20:00" class="w-full rounded border border-stone-300 px-2 py-2">
                </div>
            </div>

            <button type="submit" class="rounded bg-red-700 px-4 py-3 font-bold text-white md:col-span-2">Aangepaste datum opslaan</button>
        </form>

        @if($specialOpeningHours->isNotEmpty())
            <div class="mt-6 space-y-2">
                @foreach($specialOpeningHours as $special)
                    <div class="flex justify-between gap-4 rounded border border-stone-200 p-3">
                        <div>
                            <strong>{{ $special->date->format('d-m-Y') }}</strong>
                            <span>{{ $special->reason }}</span>
                        </div>
                        <span>{{ $special->is_open ? substr($special->opens_at, 0, 5).' - '.substr($special->closes_at, 0, 5) : 'Dicht' }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="rounded-lg border border-stone-200 bg-white p-6">
        <div class="mb-4 flex items-center justify-between gap-4">
            <h2 class="text-2xl font-bold">Feestdagen</h2>
            <form method="POST" action="{{ route('owner.opening-hours.holidays.sync') }}">
                @csrf
                <button type="submit" class="rounded bg-stone-900 px-4 py-2 font-bold text-white">Feestdagen ophalen</button>
            </form>
        </div>

        @if($holidays->isEmpty())
            <p>Er zijn nog geen feestdagen opgehaald.</p>
        @else
            <div class="space-y-3">
                @foreach($holidays as $holiday)
                    <form method="POST" action="{{ route('owner.opening-hours.holidays.update', $holiday) }}" class="flex items-center justify-between gap-4 rounded border border-stone-200 p-3">
                        @csrf
                        @method('PUT')
                        <div>
                            <strong>{{ $holiday->date->format('d-m-Y') }}</strong>
                            <span>{{ $holiday->name }}</span>
                        </div>
                        <div class="flex gap-2">
                            <input type="hidden" name="is_open" value="0">
                            <button type="submit" name="is_open" value="0" class="rounded border border-stone-300 px-3 py-2">Dicht</button>
                            <button type="submit" name="is_open" value="1" class="rounded bg-red-700 px-3 py-2 text-white">Open</button>
                        </div>
                    </form>
                @endforeach
            </div>
        @endif
    </section>
@endsection
