<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StaffAvailability;
use App\Models\User;
use App\Models\WorkShift;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RosterService
{
    public function nextWeekStart(): Carbon
    {
        return now()->startOfWeek(Carbon::MONDAY)->addWeek();
    }

    public function generateNextWeek(): array
    {
        $weekStart = $this->nextWeekStart();
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
        $availability = StaffAvailability::with('user')
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get()
            ->groupBy(fn (StaffAvailability $row) => $row->date->toDateString());

        $shiftsThisWeek = [];
        $summary = [];

        DB::transaction(function () use ($weekStart, $weekEnd, $availability, &$shiftsThisWeek, &$summary) {
            WorkShift::whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])->delete();

            for ($day = $weekStart->copy(); $day->lte($weekEnd); $day->addDay()) {
                $date = $day->toDateString();
                $ordersPerDay = $this->averageOrdersForWeekday($day);
                $required = (int) ceil($ordersPerDay / 10);
                $daySummary = [
                    'date' => $day->copy(),
                    'average_orders' => $ordersPerDay,
                    'required' => [
                        'kitchen' => $required,
                        'delivery' => $required,
                    ],
                ];

                foreach (['kitchen', 'delivery'] as $role) {
                    $candidates = ($availability->get($date) ?? collect())
                        ->filter(fn (StaffAvailability $row) => $row->user->role === $role)
                        ->values();

                    $ranked = $this->rankCandidates($candidates, $role, $shiftsThisWeek);
                    $selected = $ranked->take($required);

                    foreach ($selected as $candidate) {
                        WorkShift::create([
                            'user_id' => $candidate->user_id,
                            'date' => $date,
                            'role' => $role,
                            'starts_at' => $candidate->starts_at,
                            'ends_at' => $candidate->ends_at,
                            'required_staff' => $required,
                        ]);

                        $key = $role.':'.$candidate->user_id;
                        $shiftsThisWeek[$key] = ($shiftsThisWeek[$key] ?? 0) + 1;
                    }

                    $daySummary['available'][$role] = $candidates;
                    $daySummary['shifts'][$role] = $selected->count();
                }

                $summary[] = $daySummary;
            }
        });

        return $summary;
    }

    public function weekOverview(): array
    {
        $weekStart = $this->nextWeekStart();
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
        $availability = StaffAvailability::with('user')
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get()
            ->groupBy(fn (StaffAvailability $row) => $row->date->toDateString());
        $shifts = WorkShift::with('user')
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get()
            ->groupBy(fn (WorkShift $row) => $row->date->toDateString());
        $days = [];

        for ($day = $weekStart->copy(); $day->lte($weekEnd); $day->addDay()) {
            $date = $day->toDateString();
            $averageOrders = $this->averageOrdersForWeekday($day);
            $required = (int) ceil($averageOrders / 10);
            $dayShifts = $shifts->get($date) ?? collect();

            $days[] = [
                'date' => $day->copy(),
                'average_orders' => $averageOrders,
                'required' => ['kitchen' => $required, 'delivery' => $required],
                'availability' => $availability->get($date) ?? collect(),
                'shifts' => [
                    'kitchen' => $dayShifts->where('role', 'kitchen')->values(),
                    'delivery' => $dayShifts->where('role', 'delivery')->values(),
                ],
            ];
        }

        return [
            'week_start' => $weekStart,
            'week_end' => $weekEnd,
            'days' => $days,
        ];
    }

    public function averageOrdersForWeekday(Carbon $date): float
    {
        $orderCount = 0;

        for ($week = 1; $week <= 4; $week++) {
            $historyDay = $date->copy()->subWeeks($week);
            $orderCount += Order::whereBetween('created_at', [
                $historyDay->copy()->startOfDay(),
                $historyDay->copy()->endOfDay(),
            ])->count();
        }

        return $orderCount / 4;
    }

    public function rankCandidates(Collection $availability, string $role, array $shiftsThisWeek = []): Collection
    {
        $people = $availability->map(fn (StaffAvailability $row) => $row->user)->unique('id')->values();
        $averages = $this->averageTaskMinutesForUsers($people, $role);
        $knownAverages = collect($averages)
            ->filter(fn (?float $minutes) => $minutes !== null)
            ->values();
        $neutralAverage = $knownAverages->isEmpty() ? 45.0 : $knownAverages->avg();

        return $availability->sortBy(function (StaffAvailability $row) use ($role, $shiftsThisWeek, $neutralAverage, $averages) {
            $user = $row->user;
            $average = $averages[$user->id] ?? $neutralAverage;
            $shiftCount = $shiftsThisWeek[$role.':'.$user->id] ?? 0;

            return [$average + ($shiftCount * 8), $shiftCount, $user->id];
        })->values();
    }

    private function averageTaskMinutesForUsers(Collection $users, string $role): array
    {
        if ($users->isEmpty()) {
            return [];
        }

        $userIds = $users->pluck('id');
        $orders = $role === 'delivery'
            ? Order::whereIn('courier_user_id', $userIds)->whereNotNull('on_way_at')->whereNotNull('delivered_at')->get(['courier_user_id', 'on_way_at', 'delivered_at'])
            : Order::whereIn('kitchen_user_id', $userIds)->whereNotNull('preparing_at')->whereNotNull('ready_at')->get(['kitchen_user_id', 'preparing_at', 'ready_at']);

        return $users->mapWithKeys(function (User $user) use ($orders, $role) {
            $employeeOrders = $orders->where($role === 'delivery' ? 'courier_user_id' : 'kitchen_user_id', $user->id);

            if ($employeeOrders->isEmpty()) {
                return [$user->id => null];
            }

            $average = $employeeOrders->average(function (Order $order) use ($role) {
                $startsAt = $role === 'delivery' ? $order->on_way_at : $order->preparing_at;
                $endsAt = $role === 'delivery' ? $order->delivered_at : $order->ready_at;

                return max(0, $startsAt->diffInMinutes($endsAt, false));
            });

            return [$user->id => (float) $average];
        })->all();
    }
}
