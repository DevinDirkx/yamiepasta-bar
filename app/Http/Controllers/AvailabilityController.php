<?php

namespace App\Http\Controllers;

use App\Models\RecurringUnavailability;
use App\Models\StaffAvailability;
use App\Models\WorkShift;
use App\Services\RosterService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AvailabilityController extends Controller
{
    public function index(Request $request, RosterService $rosterService)
    {
        $weekStart = $rosterService->nextWeekStart();
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
        $dates = [];

        for ($date = $weekStart->copy(); $date->lte($weekEnd); $date->addDay()) {
            $dates[] = $date->copy();
        }

        $availability = StaffAvailability::where('user_id', $request->user()->id)
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get()
            ->keyBy(fn (StaffAvailability $row) => $row->date->toDateString());
        $recurring = RecurringUnavailability::where('user_id', $request->user()->id)
            ->get()
            ->keyBy('day_of_week');

        return view('staff.availability', compact('dates', 'availability', 'recurring'));
    }

    public function store(Request $request, RosterService $rosterService)
    {
        $data = $request->validate([
            'availability' => ['nullable', 'array'],
            'availability.*.selected' => ['nullable', 'boolean'],
            'availability.*.starts_at' => ['nullable', 'date_format:H:i'],
            'availability.*.ends_at' => ['nullable', 'date_format:H:i'],
        ]);

        $weekStart = $rosterService->nextWeekStart();
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
        $dates = [];

        for ($date = $weekStart->copy(); $date->lte($weekEnd); $date->addDay()) {
            $dates[] = $date->toDateString();
        }

        $recurringDays = RecurringUnavailability::where('user_id', $request->user()->id)
            ->pluck('day_of_week')
            ->all();

        foreach ($data['availability'] ?? [] as $date => $slot) {
            if (! in_array($date, $dates, true) || empty($slot['selected'])) {
                continue;
            }

            if (in_array(Carbon::parse($date)->dayOfWeek, $recurringDays, true)) {
                throw ValidationException::withMessages([
                    'availability' => 'Je hebt deze weekdag als vaste verhindering opgegeven.',
                ]);
            }

            if (empty($slot['starts_at']) || empty($slot['ends_at']) || $slot['starts_at'] >= $slot['ends_at']) {
                throw ValidationException::withMessages([
                    'availability' => 'Kies voor elke beschikbare dag een begintijd en een latere eindtijd.',
                ]);
            }
        }

        DB::transaction(function () use ($request, $data, $weekStart, $weekEnd, $dates) {
            StaffAvailability::where('user_id', $request->user()->id)
                ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->delete();

            foreach ($data['availability'] ?? [] as $date => $slot) {
                if (! in_array($date, $dates, true) || empty($slot['selected'])) {
                    continue;
                }

                StaffAvailability::create([
                    'user_id' => $request->user()->id,
                    'date' => $date,
                    'starts_at' => $slot['starts_at'],
                    'ends_at' => $slot['ends_at'],
                ]);
            }
        });

        return redirect()->route('staff.availability')->with('success', 'Je beschikbaarheid is opgeslagen.');
    }

    public function storeRecurring(Request $request, RosterService $rosterService)
    {
        $data = $request->validate([
            'days' => ['nullable', 'array'],
            'days.*.selected' => ['nullable', 'boolean'],
            'days.*.reason' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $data, $rosterService) {
            $weekStart = $rosterService->nextWeekStart();
            $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
            $unavailableDays = [];

            foreach (range(0, 6) as $dayOfWeek) {
                $day = $data['days'][$dayOfWeek] ?? [];

                if (empty($day['selected'])) {
                    RecurringUnavailability::where('user_id', $request->user()->id)
                        ->where('day_of_week', $dayOfWeek)
                        ->delete();

                    continue;
                }

                $reason = trim((string) ($day['reason'] ?? ''));

                if ($reason === '') {
                    throw ValidationException::withMessages([
                        'days' => 'Vul een reden in voor elke vaste verhindering.',
                    ]);
                }

                RecurringUnavailability::updateOrCreate(
                    ['user_id' => $request->user()->id, 'day_of_week' => $dayOfWeek],
                    ['reason' => $reason],
                );

                $unavailableDays[] = $dayOfWeek;
            }

            $nextWeekAvailability = StaffAvailability::where('user_id', $request->user()->id)
                ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->get();

            foreach ($nextWeekAvailability as $availability) {
                if (in_array($availability->date->dayOfWeek, $unavailableDays, true)) {
                    WorkShift::where('user_id', $request->user()->id)
                        ->whereDate('date', $availability->date->toDateString())
                        ->delete();
                    $availability->delete();
                }
            }
        });

        return redirect()->route('staff.availability')->with('success', 'Je vaste verhinderingen zijn opgeslagen.');
    }
}
