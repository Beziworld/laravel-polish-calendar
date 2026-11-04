<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static list<\Beziworld\PolishCalendar\Data\Holiday> holidays(int $year)
 * @method static \Beziworld\PolishCalendar\Data\Holiday|null holiday(\DateTimeInterface|string $date)
 * @method static bool isHoliday(\DateTimeInterface|string $date)
 * @method static bool isDayOff(\DateTimeInterface|string $date)
 * @method static bool isBusinessDay(\DateTimeInterface|string $date)
 * @method static \Carbon\CarbonImmutable nextBusinessDay(\DateTimeInterface|string $date)
 * @method static \Carbon\CarbonImmutable previousBusinessDay(\DateTimeInterface|string $date)
 * @method static \Carbon\CarbonImmutable addBusinessDays(\DateTimeInterface|string $date, int $days)
 * @method static int businessDaysBetween(\DateTimeInterface|string $from, \DateTimeInterface|string $to)
 * @method static list<\Beziworld\PolishCalendar\Data\Holiday> saturdayHolidays(int $year)
 * @method static \Carbon\CarbonImmutable easter(int $year)
 *
 * @see \Beziworld\PolishCalendar\PolishCalendar
 */
final class PolishCalendar extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Beziworld\PolishCalendar\PolishCalendar::class;
    }
}
