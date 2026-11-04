<?php

declare(strict_types=1);

use Beziworld\PolishCalendar\Data\Holiday;
use Beziworld\PolishCalendar\Exceptions\PolishCalendarException;
use Beziworld\PolishCalendar\Exceptions\UnsupportedYear;
use Beziworld\PolishCalendar\PolishCalendar;

it('computes Easter Sunday', function (int $year, string $date): void {
    expect(PolishCalendar::easter($year)->toDateString())->toBe($date);
})->with([
    [2000, '2000-04-23'],
    [2019, '2019-04-21'],
    [2024, '2024-03-31'],
    [2025, '2025-04-20'],
    [2026, '2026-04-05'],
    [2038, '2038-04-25'],
]);

it('lists the holidays of 2026 including Christmas Eve', function (): void {
    $holidays = array_map(static fn(Holiday $h): string => $h->date->toDateString() . ' ' . $h->key, (new PolishCalendar())->holidays(2026));

    expect($holidays)->toBe([
        '2026-01-01 new_year',
        '2026-01-06 epiphany',
        '2026-04-05 easter',
        '2026-04-06 easter_monday',
        '2026-05-01 labour_day',
        '2026-05-03 constitution_day',
        '2026-05-24 pentecost',
        '2026-06-04 corpus_christi',
        '2026-08-15 assumption',
        '2026-11-01 all_saints',
        '2026-11-11 independence_day',
        '2026-12-24 christmas_eve',
        '2026-12-25 christmas',
        '2026-12-26 second_christmas_day',
    ]);
});

it('applies the historical changes of the holiday law', function (): void {
    $calendar = new PolishCalendar();

    expect($calendar->holidays(2024))->toHaveCount(13)
        ->and($calendar->isHoliday('2024-12-24'))->toBeFalse()
        ->and($calendar->isHoliday('2025-12-24'))->toBeTrue()
        ->and($calendar->holidays(2010))->toHaveCount(12)
        ->and($calendar->isHoliday('2010-01-06'))->toBeFalse()
        ->and($calendar->isHoliday('2011-01-06'))->toBeTrue();
});

it('describes a holiday', function (): void {
    $holiday = (new PolishCalendar())->holiday(new DateTimeImmutable('2026-06-04 15:30:00', new DateTimeZone('Europe/Warsaw')));

    expect($holiday?->name)->toBe('Boże Ciało')
        ->and($holiday?->englishName)->toBe('Corpus Christi')
        ->and((new PolishCalendar())->holiday('2026-06-05'))->toBeNull();
});

it('detects business days', function (string $date, bool $expected): void {
    expect((new PolishCalendar())->isBusinessDay($date))->toBe($expected)
        ->and((new PolishCalendar())->isDayOff($date))->toBe(! $expected);
})->with([
    ['2026-12-23', true],
    ['2026-12-24', false],
    ['2026-12-27', false],
    ['2026-11-14', false],
    ['2026-11-16', true],
]);

it('moves by business days over holidays and weekends', function (): void {
    $calendar = new PolishCalendar();

    expect($calendar->addBusinessDays('2026-12-23', 1)->toDateString())->toBe('2026-12-28')
        ->and($calendar->nextBusinessDay('2026-12-23')->toDateString())->toBe('2026-12-28')
        ->and($calendar->addBusinessDays('2026-12-28', -1)->toDateString())->toBe('2026-12-23')
        ->and($calendar->previousBusinessDay('2026-01-07')->toDateString())->toBe('2026-01-05')
        ->and($calendar->addBusinessDays('2026-12-24', 0)->toDateString())->toBe('2026-12-28')
        ->and($calendar->addBusinessDays('2026-12-23', 0)->toDateString())->toBe('2026-12-23')
        ->and($calendar->addBusinessDays('2026-04-30', 5)->toDateString())->toBe('2026-05-08');
});

it('counts business days in a range', function (): void {
    $calendar = new PolishCalendar();

    expect($calendar->businessDaysBetween('2026-12-01', '2026-12-31'))->toBe(21)
        ->and($calendar->businessDaysBetween('2026-12-31', '2026-12-01'))->toBe(21)
        ->and($calendar->businessDaysBetween('2026-12-24', '2026-12-24'))->toBe(0);
});

it('lists holidays falling on a Saturday', function (): void {
    $keys = array_map(static fn(Holiday $h): string => $h->key, (new PolishCalendar())->saturdayHolidays(2026));

    expect($keys)->toBe(['assumption', 'second_christmas_day']);
});

it('supports company days off and working Saturdays', function (): void {
    $calendar = new PolishCalendar(['2026-12-31', new DateTimeImmutable('2026-12-30')], saturdayIsBusinessDay: true);

    expect($calendar->isBusinessDay('2026-12-31'))->toBeFalse()
        ->and($calendar->isBusinessDay('2026-12-30'))->toBeFalse()
        ->and($calendar->isBusinessDay('2026-11-14'))->toBeTrue()
        ->and($calendar->isBusinessDay('2026-12-26'))->toBeFalse()
        ->and($calendar->isBusinessDay('2026-11-15'))->toBeFalse();
});

it('rejects invalid input', function (): void {
    $calendar = new PolishCalendar();

    expect(fn() => $calendar->isHoliday('2026-02-30'))->toThrow(PolishCalendarException::class)
        ->and(fn() => $calendar->isHoliday('tomorrow'))->toThrow(PolishCalendarException::class)
        ->and(fn() => $calendar->holidays(1989))->toThrow(UnsupportedYear::class);
});
