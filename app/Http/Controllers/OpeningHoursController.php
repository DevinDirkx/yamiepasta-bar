<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Models\OpeningHour;
use App\Models\SpecialOpeningHour;
use App\Services\OpeningStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class OpeningHoursController extends Controller
{
    public function index(OpeningStatusService $openingStatus)
    {
        $openingHours = OpeningHour::orderBy('day_of_week')->get()->keyBy('day_of_week');
        $specialOpeningHours = SpecialOpeningHour::orderBy('date')->get();
        $holidays = Holiday::orderBy('date')->get();

        $status = $openingStatus->statusAt();

        return view('owner.opening-hours', compact(
            'openingHours',
            'specialOpeningHours',
            'holidays',
            'status',
        ));
    }

    public function updateWeek(Request $request)
    {
        $week = $request->validate([
            'opening_hours' => ['required', 'array', 'size:7'],
            'opening_hours.*.is_open' => ['required', 'boolean'],
            'opening_hours.*.opens_at' => ['required_if:opening_hours.*.is_open,1', 'nullable', 'date_format:H:i'],
            'opening_hours.*.closes_at' => ['required_if:opening_hours.*.is_open,1', 'nullable', 'date_format:H:i'],
        ]);

        foreach ($week['opening_hours'] as $dayOfWeek => $hours) {
            OpeningHour::updateOrCreate(
                ['day_of_week' => (int) $dayOfWeek],
                [
                    'is_open' => (bool) $hours['is_open'],
                    'opens_at' => $hours['is_open'] ? $hours['opens_at'] : null,
                    'closes_at' => $hours['is_open'] ? $hours['closes_at'] : null,
                ],
            );
        }

        return redirect()->route('owner.opening-hours')->with('success', 'De openingstijden zijn aangepast.');
    }

    public function storeSpecial(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'unique:special_opening_hours,date'],
            'is_open' => ['required', 'boolean'],
            'opens_at' => ['required_if:is_open,1', 'nullable', 'date_format:H:i'],
            'closes_at' => ['required_if:is_open,1', 'nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        SpecialOpeningHour::create([
            'date' => $data['date'],
            'is_open' => (bool) $data['is_open'],
            'opens_at' => $data['is_open'] ? $data['opens_at'] : null,
            'closes_at' => $data['is_open'] ? $data['closes_at'] : null,
            'reason' => $data['reason'],
        ]);

        return redirect()->route('owner.opening-hours')->with('success', 'De aangepaste datum is toegevoegd.');
    }

    public function syncHolidays()
    {
        foreach ([now()->year, now()->year + 1] as $year) {
            $response = Http::connectTimeout(3)
                ->timeout(8)
                ->get("https://nagerholidays.com/api/v4/Holidays/NL/{$year}");

            if (! $response->successful()) {
                return redirect()->route('owner.opening-hours')->withErrors([
                    'holidays' => 'Feestdagen konden tijdelijk niet worden opgehaald.',
                ]);
            }

            foreach ($response->json() as $holiday) {
                if (! isset($holiday['date'], $holiday['name'])) {
                    continue;
                }

                Holiday::updateOrCreate(
                    ['date' => $holiday['date']],
                    ['name' => (string) $holiday['name']],
                );
            }
        }

        return redirect()->route('owner.opening-hours')->with('success', 'Feestdagen zijn opgehaald.');
    }

    public function updateHoliday(Request $request, Holiday $holiday)
    {
        $data = $request->validate([
            'is_open' => ['required', 'boolean'],
        ]);

        $holiday->update(['is_open' => (bool) $data['is_open']]);

        return redirect()->route('owner.opening-hours')->with('success', 'De feestdagkeuze is opgeslagen.');
    }
}
