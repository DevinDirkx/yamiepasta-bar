@extends('layouts.app')

@section('title', 'Beschikbaarheid')

@section('content')
    @php
        $dayNames = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'];
    @endphp

    <h1 class="mb-2 text-4xl font-bold">Beschikbaarheid</h1>
    <p class="mb-8 text-stone-600">Geef door wanneer je volgende week kunt werken.</p>

    @if($errors->any())
        <div class="mb-6 rounded border border-red-300 bg-red-50 px-4 py-3 text-red-800">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="mb-8 rounded-lg border border-stone-200 bg-white p-6">
        <h2 class="mb-4 text-2xl font-bold">Volgende week</h2>
        <form method="POST" action="{{ route('staff.availability.store') }}" class="space-y-3">
            @csrf

            @foreach($dates as $date)
                @php
                    $key = $date->toDateString();
                    $saved = $availability->get($key);
                    $fixedUnavailable = $recurring->has($date->dayOfWeek);
                @endphp
                <div class="grid gap-3 rounded border border-stone-200 p-3 md:grid-cols-4 md:items-end">
                    <div>
                        <strong class="capitalize">{{ $dayNames[$date->dayOfWeek] }}</strong>
                        <p class="text-sm text-stone-600">{{ $date->format('d-m-Y') }}</p>
                    </div>

                    <label class="flex items-center gap-2">
                        <input type="hidden" name="availability[{{ $key }}][selected]" value="0">
                        <input type="checkbox" name="availability[{{ $key }}][selected]" value="1" @checked($saved) @disabled($fixedUnavailable)>
                        @if($fixedUnavailable)
                            Vast verhinderd: {{ $recurring->get($date->dayOfWeek)->reason }}
                        @else
                            Ik kan werken
                        @endif
                    </label>

                    <div>
                        <label for="start-{{ $key }}" class="mb-1 block text-sm font-semibold">Van</label>
                        <input id="start-{{ $key }}" name="availability[{{ $key }}][starts_at]" type="time" value="{{ $saved ? substr($saved->starts_at, 0, 5) : '16:00' }}" class="w-full rounded border border-stone-300 px-2 py-2" @disabled($fixedUnavailable)>
                    </div>

                    <div>
                        <label for="end-{{ $key }}" class="mb-1 block text-sm font-semibold">Tot</label>
                        <input id="end-{{ $key }}" name="availability[{{ $key }}][ends_at]" type="time" value="{{ $saved ? substr($saved->ends_at, 0, 5) : '22:00' }}" class="w-full rounded border border-stone-300 px-2 py-2" @disabled($fixedUnavailable)>
                    </div>
                </div>
            @endforeach

            <button type="submit" class="rounded bg-red-700 px-4 py-3 font-bold text-white">Beschikbaarheid opslaan</button>
        </form>
    </section>

    <section class="rounded-lg border border-stone-200 bg-white p-6">
        <h2 class="mb-2 text-2xl font-bold">Vaste verhinderingen</h2>
        <p class="mb-4 text-stone-600">Deze weekdagen worden elke week als niet beschikbaar getoond.</p>

        <form method="POST" action="{{ route('staff.availability.recurring') }}" class="space-y-3">
            @csrf
            @foreach([1 => 'Maandag', 2 => 'Dinsdag', 3 => 'Woensdag', 4 => 'Donderdag', 5 => 'Vrijdag', 6 => 'Zaterdag', 0 => 'Zondag'] as $dayIndex => $dayName)
                @php
                    $saved = $recurring->get($dayIndex);
                @endphp
                <div class="grid gap-3 rounded border border-stone-200 p-3 md:grid-cols-2 md:items-center">
                    <label class="flex items-center gap-2 font-semibold">
                        <input type="hidden" name="days[{{ $dayIndex }}][selected]" value="0">
                        <input type="checkbox" name="days[{{ $dayIndex }}][selected]" value="1" @checked($saved)>
                        {{ $dayName }} kan ik nooit werken
                    </label>
                    <input type="text" name="days[{{ $dayIndex }}][reason]" value="{{ $saved?->reason }}" placeholder="Reden, bijvoorbeeld school of sport" class="w-full rounded border border-stone-300 px-3 py-2">
                </div>
            @endforeach

            <button type="submit" class="rounded bg-stone-900 px-4 py-3 font-bold text-white">Vaste verhinderingen opslaan</button>
        </form>
    </section>
@endsection
