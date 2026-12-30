<?php

namespace App\Services;

use App\Models\BusinessSchedule;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/** Adds SLA minutes to a moment, counting only an organization's working time. */
class BusinessCalendar
{
    private const MAX_DAYS = 3660;

    public function addMinutes(?int $organizationId, DateTimeInterface $from, int $minutes): CarbonImmutable
    {
        $start = CarbonImmutable::instance($from);
        $schedule = BusinessSchedule::where('organization_id', $organizationId)->first();

        if (! $schedule) {
            return $start->addMinutes($minutes); // 24/7
        }

        $local = $start->setTimezone($schedule->timezone);
        $hours = array_column($schedule->days, null, 'day');
        $holidays = array_flip($schedule->holidays);
        $remaining = $minutes * 60;

        for ($offset = 0; $offset < self::MAX_DAYS; $offset++) {
            $date = $local->startOfDay()->addDays($offset);
            $day = $hours[$date->dayOfWeek] ?? null;
            if (! $day || isset($holidays[$date->toDateString()])) {
                continue;
            }

            // "24:00" rolls over to the next midnight.
            $open = max($date->setTimeFromTimeString($day['open'])->getTimestamp(), $start->getTimestamp());
            $close = $date->setTimeFromTimeString($day['close'])->getTimestamp();
            $available = $close - $open;

            if ($available <= 0) {
                continue;
            }
            if ($remaining <= $available) {
                return CarbonImmutable::createFromTimestamp($open + $remaining, $start->getTimezone());
            }
            $remaining -= $available;
        }

        return $start->addMinutes($minutes); // no working day left to count
    }
}
