@extends('layouts.app')

@section('title', 'Rooster')

@section('content')
    @php
        $roleNames = ['kitchen' => 'Keuken', 'delivery' => 'Koeriers'];
        $dayNames = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'];
    @endphp

    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-4xl font-bold">Rooster</h1>
            <p class="mt-2 text-stone-600">{{ $overview['week_start']->format('d-m-Y') }} t/m {{ $overview['week_end']->format('d-m-Y') }}</p>
        </div>
        <form method="POST" action="{{ route('owner.roster.generate') }}">
            @csrf
            <button type="submit" class="rounded bg-red-700 px-4 py-3 font-bold text-white">Rooster maken</button>
        </form>
    </div>

    @if($errors->any())
        <div class="mb-6 rounded border border-red-300 bg-red-50 px-4 py-3 text-red-800">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="space-y-6">
        @foreach($overview['days'] as $day)
            <section class="rounded-lg border border-stone-200 bg-white p-5">
                <div class="mb-5 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-2xl font-bold capitalize">{{ $dayNames[$day['date']->dayOfWeek] }} {{ $day['date']->format('d-m-Y') }}</h2>
                    <p class="text-sm text-stone-600">Gemiddeld {{ number_format($day['average_orders'], 1, ',', '.') }} bestellingen per vergelijkbare dag in de afgelopen 4 weken</p>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                    @foreach(['kitchen', 'delivery'] as $role)
                        @php
                            $available = $day['availability']->where('user.role', $role)->values();
                            $shifts = $day['shifts'][$role];
                            $needed = $day['required'][$role];
                        @endphp
                        <div>
                            <div class="mb-3 flex items-center justify-between border-b border-stone-200 pb-2">
                                <h3 class="text-lg font-bold">{{ $roleNames[$role] }}</h3>
                                <p class="text-sm">Nodig: <strong>{{ $needed }}</strong> · Beschikbaar: <strong>{{ $available->count() }}</strong></p>
                            </div>

                            @if($available->isEmpty())
                                <p class="text-sm text-stone-600">Niemand heeft zich beschikbaar gemeld.</p>
                            @endif

                            <div class="space-y-3">
                                @foreach($shifts as $shift)
                                    <form method="POST" action="{{ route('owner.roster.update', $shift) }}" class="grid gap-2 rounded border border-stone-200 p-3 sm:grid-cols-4 sm:items-end">
                                        @csrf
                                        @method('PUT')

                                        <div class="sm:col-span-2">
                                            <label class="mb-1 block text-sm font-semibold">Medewerker</label>
                                            <select name="user_id" class="w-full rounded border border-stone-300 px-2 py-2">
                                                @foreach($available as $candidate)
                                                    <option value="{{ $candidate->user_id }}" @selected($candidate->user_id === $shift->user_id)>
                                                        {{ $candidate->user->name }} ({{ substr($candidate->starts_at, 0, 5) }}-{{ substr($candidate->ends_at, 0, 5) }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label for="start-{{ $shift->id }}" class="mb-1 block text-sm font-semibold">Van</label>
                                            <input id="start-{{ $shift->id }}" type="time" name="starts_at" value="{{ substr($shift->starts_at, 0, 5) }}" class="w-full rounded border border-stone-300 px-2 py-2">
                                        </div>

                                        <div>
                                            <label for="end-{{ $shift->id }}" class="mb-1 block text-sm font-semibold">Tot</label>
                                            <input id="end-{{ $shift->id }}" type="time" name="ends_at" value="{{ substr($shift->ends_at, 0, 5) }}" class="w-full rounded border border-stone-300 px-2 py-2">
                                        </div>

                                        <button type="submit" class="rounded bg-stone-900 px-3 py-2 text-sm font-bold text-white sm:col-span-4">Dienst opslaan</button>
                                    </form>
                                @endforeach
                            </div>

                            @if($shifts->count() < $needed)
                                <p class="mt-3 rounded bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800">
                                    Nog {{ $needed - $shifts->count() }} {{ $needed - $shifts->count() === 1 ? 'medewerker' : 'medewerkers' }} nodig.
                                </p>
                            @elseif($needed === 0)
                                <p class="mt-3 text-sm text-stone-600">Op basis van eerdere bestellingen is geen dienst nodig.</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endsection
