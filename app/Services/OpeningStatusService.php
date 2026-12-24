<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\OpeningHour;
use App\Models\SpecialOpeningHour;
use Carbon\Carbon;

class OpeningStatusService
{
    public function statusAt(?Carbon $moment = null): array
    {
        $moment = $moment ? $moment->copy() : now();

        $schedule = $this->scheduleForDate($moment->copy()->startOfDay());

        if ($schedule['is_open']) {
            $opensMinutes = $this->timeToMinutes($schedule['opens_at']);
            $closesMinutes = $this->timeToMinutes($schedule['closes_at']);
            $nowMinutes = ($moment->hour * 60) + $moment->minute;

            if ($closesMinutes <= $opensMinutes) {
                if ($nowMinutes >= $opensMinutes || $nowMinutes < $closesMinutes) {
                    return $this->openStatus($schedule, $closesMinutes, $moment);
                }
            } elseif ($nowMinutes >= $opensMinutes && $nowMinutes < $closesMinutes) {
                return $this->openStatus($schedule, $closesMinutes, $moment);
            }

            $previous = $moment->copy()->subDay()->startOfDay();
            $previousSchedule = $this->scheduleForDate($previous);

            if ($previousSchedule['is_open']) {
                $previousOpens = $this->timeToMinutes($previousSchedule['opens_at']);
                $previousCloses = $this->timeToMinutes($previousSchedule['closes_at']);

                if ($previousCloses <= $previousOpens && $nowMinutes < $previousCloses) {
                    return $this->openStatus($previousSchedule, $previousCloses, $moment);
                }
            }
        }

        $next = $this->nextOpening($moment);

        if (! $next) {
            return [
                'is_open' => false,
                'label' => 'Gesloten',
                'closes_at' => null,
                'next_opening' => null,
            ];
        }

        $tomorrow = $moment->copy()->startOfDay()->addDay();
        $prefix = $next['date']->isSameDay($tomorrow) ? 'morgen' : $next['date']->translatedFormat('l');

        return [
            'is_open' => false,
            'label' => 'Gesloten, '.$prefix.' open om '.$next['opens_at'],
            'closes_at' => null,
            'next_opening' => $next,
        ];
    }

    private function openStatus(array $schedule, int $closesMinutes, Carbon $moment): array
    {
        $hours = intdiv($closesMinutes, 60);
        $minutes = $closesMinutes % 60;

        return [
            'is_open' => true,
            'label' => 'Nu open tot '.sprintf('%02d:%02d', $hours, $minutes),
            'closes_at' => $schedule['closes_at'],
            'next_opening' => null,
        ];
    }

    private function nextOpening(Carbon $moment): ?array
    {
        for ($days = 0; $days <= 7; $days++) {
            $date = $moment->copy()->startOfDay()->addDays($days);
            $schedule = $this->scheduleForDate($date);

            if (! $schedule['is_open']) {
                continue;
            }

            $opensMinutes = $this->timeToMinutes($schedule['opens_at']);
            $nowMinutes = ($moment->hour * 60) + $moment->minute;

            if ($days === 0 && $nowMinutes >= $opensMinutes) {
                continue;
            }

            return [
                'date' => $date,
                'opens_at' => $schedule['opens_at'],
            ];
        }

        return null;
    }

    private function scheduleForDate(Carbon $date): array
    {
        $special = SpecialOpeningHour::whereDate('date', $date->toDateString())->first();

        if ($special) {
            return [
                'is_open' => $special->is_open,
                'opens_at' => $special->is_open ? substr((string) $special->opens_at, 0, 5) : null,
                'closes_at' => $special->is_open ? substr((string) $special->closes_at, 0, 5) : null,
            ];
        }

        $holiday = Holiday::whereDate('date', $date->toDateString())->first();

        if ($holiday && $holiday->is_open === false) {
            return [
                'is_open' => false,
                'opens_at' => null,
                'closes_at' => null,
            ];
        }

        $opening = OpeningHour::where('day_of_week', $date->dayOfWeek)->first();

        if (! $opening || ! $opening->is_open) {
            return [
                'is_open' => false,
                'opens_at' => null,
                'closes_at' => null,
            ];
        }

        return [
            'is_open' => true,
            'opens_at' => substr((string) $opening->opens_at, 0, 5),
            'closes_at' => substr((string) $opening->closes_at, 0, 5),
        ];
    }

    private function timeToMinutes(?string $time): int
    {
        if (! $time) {
            return 0;
        }

        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return ($hours * 60) + $minutes;
    }
}
