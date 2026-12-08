<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar;

use Beziworld\PolishCalendar\Data\Holiday;
use Beziworld\PolishCalendar\Data\TaxDeadline;
use Beziworld\PolishCalendar\Enums\TaxDeadlineType;
use Beziworld\PolishCalendar\Enums\VatPeriod;
use Beziworld\PolishCalendar\Enums\ZusPayer;
use Beziworld\PolishCalendar\Exceptions\PolishCalendarException;
use Beziworld\PolishCalendar\Exceptions\UnsupportedYear;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Polish public holidays, business day arithmetic and tax deadlines.
 *
 * Holidays follow the Act of 18 January 1951 on public holidays as amended:
 * Epiphany is a holiday since 2011 and Christmas Eve since 2025. Only the
 * calendar date of the given value is used; times and time zones are
 * ignored.
 *
 * Tax and social security deadlines falling on a Saturday, a Sunday or a
 * public holiday move to the next day that is none of these (art. 12 § 5 of
 * the Tax Ordinance). The configured additional days off and working
 * Saturdays do not affect deadlines, because the statute does not.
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
     * Tax and social security deadlines whose last day (after moving off days off) falls in the month.
     *
     * Monthly obligations concern the previous month: ZUS contributions, VAT, PIT withheld by payers and PIT and CIT
     * advances. December advances are therefore due in January. Annual obligations concern the previous tax year.
     *
     * @param ZusPayer $zusPayer Kind of contribution payer, which sets the ZUS payment day.
     * @param VatPeriod $vatPeriod Monthly (JPK_V7M) or quarterly (JPK_V7K) VAT settlement.
     * @param int $taxYearEndMonth Last month of the CIT tax year, 12 for a calendar year.
     * @param list<TaxDeadlineType>|null $only Types to return; null returns every type.
     * @return list<TaxDeadline> Ordered by date.
     *
     * @throws PolishCalendarException When the month or the last month of the tax year is not 1-12.
     */
    public function taxDeadlines(
        int $year,
        int $month,
        ZusPayer $zusPayer = ZusPayer::Other,
        VatPeriod $vatPeriod = VatPeriod::Monthly,
        int $taxYearEndMonth = 12,
        ?array $only = null,
    ): array {
        if ($month < 1 || $month > 12) {
            throw new PolishCalendarException(sprintf('The month must be between 1 and 12, %d given.', $month));
        }

        if ($taxYearEndMonth < 1 || $taxYearEndMonth > 12) {
            throw new PolishCalendarException(sprintf('The last month of the tax year must be between 1 and 12, %d given.', $taxYearEndMonth));
        }

        $previous = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'UTC')?->subMonth() ?? throw UnsupportedYear::of($year);
        $deadlines = [];

        foreach ([[$previous->year, $previous->month], [$year, $month]] as [$statutoryYear, $statutoryMonth]) {
            foreach ($this->statutoryDeadlines($statutoryYear, $statutoryMonth, $zusPayer, $vatPeriod, $taxYearEndMonth) as $deadline) {
                if ($deadline->date->year === $year && $deadline->date->month === $month
                    && ($only === null || in_array($deadline->type, $only, true))) {
                    $deadlines[] = $deadline;
                }
            }
        }

        $order = array_flip(array_map(static fn(TaxDeadlineType $type): string => $type->value, TaxDeadlineType::cases()));
        usort($deadlines, static fn(TaxDeadline $a, TaxDeadline $b): int => [$a->date->toDateString(), $order[$a->code]] <=> [$b->date->toDateString(), $order[$b->code]]);

        return $deadlines;
    }

    /**
     * First tax or social security deadline on or after the date (today in Poland by default).
     *
     * @param list<TaxDeadlineType>|null $only Types to consider; null considers every type.
     *
     * @throws PolishCalendarException When no matching deadline falls within a year from the date.
     */
    public function nextTaxDeadline(
        DateTimeInterface|string|null $date = null,
        ZusPayer $zusPayer = ZusPayer::Other,
        VatPeriod $vatPeriod = VatPeriod::Monthly,
        int $taxYearEndMonth = 12,
        ?array $only = null,
    ): TaxDeadline {
        $from = self::day($date ?? CarbonImmutable::now('Europe/Warsaw'));
        $month = $from->startOfMonth();

        for ($i = 0; $i <= 12; $i++, $month = $month->addMonth()) {
            foreach ($this->taxDeadlines($month->year, $month->month, $zusPayer, $vatPeriod, $taxYearEndMonth, $only) as $deadline) {
                if ($deadline->date->greaterThanOrEqualTo($from)) {
                    return $deadline;
                }
            }
        }

        throw new PolishCalendarException(sprintf('No tax deadline of the requested types falls within a year from %s.', $from->toDateString()));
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

    /**
     * Deadlines whose statutory date falls in the month, before moving them off days off.
     *
     * @return list<TaxDeadline>
     */
    private function statutoryDeadlines(int $year, int $month, ZusPayer $zusPayer, VatPeriod $vatPeriod, int $taxYearEndMonth): array
    {
        $date = static fn(int $day): CarbonImmutable => CarbonImmutable::create($year, $month, $day, 0, 0, 0, 'UTC') ?? throw UnsupportedYear::of($year);
        $endOfMonth = $date(1)->endOfMonth()->startOfDay();
        $settled = $date(1)->subMonth();
        $settledMonth = $settled->format('Y-m');
        $previousYear = (string) ($year - 1);
        $deadlines = [];
        $add = function (TaxDeadlineType $type, CarbonImmutable $statutory, string $period, ?CarbonImmutable $opensOn = null) use (&$deadlines): void {
            $deadlines[] = new TaxDeadline($type, $this->moveOffDaysOff($statutory), $statutory, $period, $opensOn);
        };

        $add(TaxDeadlineType::ZusContributions, $date($zusPayer->paymentDay()), $settledMonth);

        if ($vatPeriod === VatPeriod::Monthly) {
            $add(TaxDeadlineType::VatMonthly, $date(25), $settledMonth);
        } elseif ($settled->month % 3 === 0) {
            $add(TaxDeadlineType::VatQuarterly, $date(25), sprintf('%d-Q%d', $settled->year, intdiv($settled->month, 3)));
        } else {
            $add(TaxDeadlineType::VatQuarterlyRecords, $date(25), $settledMonth);
        }

        $add(TaxDeadlineType::PitWithheld, $date(20), $settledMonth);
        $add(TaxDeadlineType::PitAdvance, $date(20), $settledMonth);
        $add(TaxDeadlineType::CitAdvance, $date(20), $settledMonth);

        if ($month === 1) {
            $add(TaxDeadlineType::Pit11Office, $endOfMonth, $previousYear);
            $add(TaxDeadlineType::Pit4r, $endOfMonth, $previousYear);
            $add(TaxDeadlineType::Pit8ar, $endOfMonth, $previousYear);
        }

        if ($month === 2) {
            $add(TaxDeadlineType::Pit11Taxpayer, $endOfMonth, $previousYear);
            $add(TaxDeadlineType::Ift1r, $endOfMonth, $previousYear);
        }

        if ($month === 4) {
            $add(TaxDeadlineType::PitAnnual, $endOfMonth, $previousYear, $date(1)->setDate($year, 2, 15));
            $add(TaxDeadlineType::Pit28, $endOfMonth, $previousYear, $date(1)->setDate($year, 2, 15));
        }

        if ($month === ($taxYearEndMonth + 2) % 12 + 1) {
            $endYear = $taxYearEndMonth + 3 > 12 ? $year - 1 : $year;
            $period = $taxYearEndMonth === 12
                ? (string) $endYear
                : sprintf('%04d-%02d/%04d-%02d', $endYear - 1, $taxYearEndMonth + 1, $endYear, $taxYearEndMonth);

            $add(TaxDeadlineType::Cit8, $endOfMonth, $period);
            $add(TaxDeadlineType::Ift2r, $endOfMonth, $period);
        }

        return $deadlines;
    }

    /**
     * The date itself, or the first later day that is not a Saturday, a Sunday or a public holiday.
     */
    private function moveOffDaysOff(CarbonImmutable $day): CarbonImmutable
    {
        while ($day->isWeekend() || $this->isHoliday($day)) {
            $day = $day->addDay();
        }

        return $day;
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
