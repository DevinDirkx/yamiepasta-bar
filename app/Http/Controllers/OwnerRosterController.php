<?php

namespace App\Http\Controllers;

use App\Models\StaffAvailability;
use App\Models\User;
use App\Models\WorkShift;
use App\Services\RosterService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OwnerRosterController extends Controller
{
    public function index(RosterService $rosterService)
    {
        $overview = $rosterService->weekOverview();

        return view('owner.roster', compact('overview'));
    }

    public function generate(RosterService $rosterService)
    {
        $rosterService->generateNextWeek();

        return redirect()->route('owner.roster')->with('success', 'Het rooster voor volgende week is gemaakt. Controleer en pas het zo nodig aan.');
    }

    public function updateShift(Request $request, WorkShift $workShift)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i'],
        ]);

        if ($data['starts_at'] >= $data['ends_at']) {
            throw ValidationException::withMessages(['starts_at' => 'De eindtijd moet na de begintijd liggen.']);
        }

        $employee = User::findOrFail($data['user_id']);
        $availability = StaffAvailability::where('user_id', $employee->id)
            ->whereDate('date', $workShift->date->toDateString())
            ->first();

        if ($employee->role !== $workShift->role || ! $availability) {
            throw ValidationException::withMessages(['user_id' => 'Kies iemand met de juiste rol die op deze dag beschikbaar is.']);
        }

        if ($data['starts_at'] < substr($availability->starts_at, 0, 5)
            || $data['ends_at'] > substr($availability->ends_at, 0, 5)) {
            throw ValidationException::withMessages(['starts_at' => 'De dienst moet binnen de opgegeven beschikbaarheid vallen.']);
        }

        $alreadyAssigned = WorkShift::where('user_id', $employee->id)
            ->whereDate('date', $workShift->date->toDateString())
            ->where('role', $workShift->role)
            ->where('id', '<>', $workShift->id)
            ->exists();

        if ($alreadyAssigned) {
            throw ValidationException::withMessages(['user_id' => 'Deze medewerker is die dag al ingepland.']);
        }

        $workShift->update($data);

        return redirect()->route('owner.roster')->with('success', 'Dienst aangepast.');
    }
}
