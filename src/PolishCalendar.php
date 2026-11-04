<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar;

use Beziworld\PolishCalendar\Data\Holiday;
use Beziworld\PolishCalendar\Exceptions\PolishCalendarException;
use Beziworld\PolishCalendar\Exceptions\UnsupportedYear;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Polish public holidays and business day arithmetic.
 *
 * Holidays follow the Act of 18 January 1951 on public holidays as amended:
 * Epiphany is a holiday since 2011 and Christmas Eve since 2025. Only the
 * calendar date of the given value is used; times and time zones are
 * ignored.
 */
class PolishCalendar
{
    /** @var array<int, array<string, Holiday>> */
    private array $cache = [];

    /** @var array<string, true> */
    private array $additionalDaysOff = [];

    /**
     * @param iterable<string|DateTimeInterface> $additionalDaysOff Company specific days off.
     */
    public function __construct(
        iterable $additionalDaysOff = [],
        private readonly bool $saturdayIsBusinessDay = false,
    ) {
        foreach ($additionalDaysOff as $day) {
            $this->additionalDaysOff[self::day($day)->toDateString()] = true;
        }
    }

    /**
     * Public holidays of the year in chronological order.
     *
     * @return list<Holiday>
     */
    public function holidays(int $year): array
    {
        return array_values($this->holidayMap($year));
    }

    public function holiday(DateTimeInterface|string $date): ?Holiday
    {
        $day = self::day($date);

        return $this->holidayMap($day->year)[$day->toDateString()] ?? null;
    }

    public function isHoliday(DateTimeInterface|string $date): bool
    {
        return $this->holiday($date) !== null;
    }

    /**
     * Sunday, Saturday (unless configured as a business day), public holiday or an additional day off.
     */
    public function isDayOff(DateTimeInterface|string $date): bool
    {
        return ! $this->isBusinessDay($date);
    }

    public function isBusinessDay(DateTimeInterface|string $date): bool
    {
        $day = self::day($date);

        if ($day->isSunday() || ($day->isSaturday() && ! $this->saturdayIsBusinessDay)) {
            return false;
        }

        return ! $this->isHoliday($day) && ! isset($this->additionalDaysOff[$day->toDateString()]);
    }

    /**
     * First business day strictly after the given date.
     */
    public function nextBusinessDay(DateTimeInterface|string $date): CarbonImmutable
    {
        return $this->addBusinessDays($date, 1);
    }

    /**
     * Last business day strictly before the given date.
     */
    public function previousBusinessDay(DateTimeInterface|string $date): CarbonImmutable
    {
        return $this->addBusinessDays($date, -1);
    }

    /**
     * Moves the date by the given number of business days (negative values go back).
     *
     * With zero the date itself is returned when it is a business day,
     * otherwise the next business day.
     */
    public function addBusinessDays(DateTimeInterface|string $date, int $days): CarbonImmutable
    {
        $day = self::day($date);

        if ($days === 0) {
            return $this->isBusinessDay($day) ? $day : $this->addBusinessDays($day, 1);
        }

        $step = $days > 0 ? 1 : -1;

        for ($remaining = abs($days); $remaining > 0;) {
            $day = $day->addDays($step);

            if ($this->isBusinessDay($day)) {
                $remaining--;
            }
        }

        return $day;
    }

    /**
     * Number of business days in the inclusive range between the two dates (order does not matter).
     */
    public function businessDaysBetween(DateTimeInterface|string $from, DateTimeInterface|string $to): int
    {
        $start = self::day($from);
        $end = self::day($to);

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
        }

        $count = 0;

        for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
            if ($this->isBusinessDay($day)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Holidays falling on a Saturday; for each of them employers must grant another day off
     * (art. 130 § 2 of the Labour Code).
     *
     * @return list<Holiday>
     */
    public function saturdayHolidays(int $year): array
    {
        return array_values(array_filter($this->holidays($year), static fn(Holiday $holiday): bool => $holiday->isSaturday()));
    }

    /**
     * Easter Sunday computed with the anonymous Gregorian algorithm (Meeus/Jones/Butcher).
     */
    public static function easter(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, 'UTC') ?? throw UnsupportedYear::of($year);
    }

    /**
     * @return array<string, Holiday>
     */
    private function holidayMap(int $year): array
    {
        if ($year < 1990 || $year > 2999) {
            throw UnsupportedYear::of($year);
        }

        return $this->cache[$year] ??= self::build($year);
    }

    /**
     * @return array<string, Holiday>
     */
    private static function build(int $year): array
    {
        $easter = self::easter($year);
        $fixed = static fn(int $month, int $day): CarbonImmutable => CarbonImmutable::create($year, $month, $day, 0, 0, 0, 'UTC')
            ?? throw UnsupportedYear::of($year);

        $definitions = [
            ['new_year', 'Nowy Rok', "New Year's Day", $fixed(1, 1)],
            ['epiphany', 'Święto Trzech Króli', 'Epiphany', $year >= 2011 ? $fixed(1, 6) : null],
            ['easter', 'Wielkanoc', 'Easter Sunday', $easter],
            ['easter_monday', 'Poniedziałek Wielkanocny', 'Easter Monday', $easter->addDay()],
            ['labour_day', 'Święto Pracy', 'Labour Day', $fixed(5, 1)],
            ['constitution_day', 'Święto Konstytucji 3 Maja', 'Constitution Day', $fixed(5, 3)],
            ['pentecost', 'Zielone Świątki', 'Pentecost Sunday', $easter->addDays(49)],
            ['corpus_christi', 'Boże Ciało', 'Corpus Christi', $easter->addDays(60)],
            ['assumption', 'Wniebowzięcie Najświętszej Maryi Panny', 'Assumption of Mary', $fixed(8, 15)],
            ['all_saints', 'Wszystkich Świętych', "All Saints' Day", $fixed(11, 1)],
            ['independence_day', 'Narodowe Święto Niepodległości', 'Independence Day', $fixed(11, 11)],
            ['christmas_eve', 'Wigilia Bożego Narodzenia', 'Christmas Eve', $year >= 2025 ? $fixed(12, 24) : null],
            ['christmas', 'Boże Narodzenie (pierwszy dzień)', 'Christmas Day', $fixed(12, 25)],
            ['second_christmas_day', 'Boże Narodzenie (drugi dzień)', 'Second Day of Christmas', $fixed(12, 26)],
        ];

        $holidays = [];

        foreach ($definitions as [$key, $name, $englishName, $date]) {
            if ($date !== null) {
                $holidays[$date->toDateString()] = new Holiday($key, $name, $englishName, $date);
            }
        }

        ksort($holidays);

        return $holidays;
    }

    private static function day(DateTimeInterface|string $date): CarbonImmutable
    {
        $string = $date instanceof DateTimeInterface ? $date->format('Y-m-d') : substr(trim($date), 0, 10);

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $string, $parts) !== 1
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new PolishCalendarException(sprintf('"%s" is not a valid date.', $string));
        }

        return CarbonImmutable::create((int) $parts[1], (int) $parts[2], (int) $parts[3], 0, 0, 0, 'UTC')
            ?? throw new PolishCalendarException(sprintf('"%s" is not a valid date.', $string));
    }
}
