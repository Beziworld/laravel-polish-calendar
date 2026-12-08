<?php

declare(strict_types=1);

use Beziworld\PolishCalendar\Data\TaxDeadline;
use Beziworld\PolishCalendar\Enums\TaxDeadlineType;
use Beziworld\PolishCalendar\Enums\VatPeriod;
use Beziworld\PolishCalendar\Enums\ZusPayer;
use Beziworld\PolishCalendar\Exceptions\PolishCalendarException;
use Beziworld\PolishCalendar\PolishCalendar;
use Carbon\CarbonImmutable;

/**
 * Deadlines of the month as "code date period" strings, for compact assertions.
 *
 * @param list<TaxDeadline> $deadlines
 * @return list<string>
 */
function deadlineSummary(array $deadlines): array
{
    return array_map(static fn(TaxDeadline $deadline): string => sprintf('%s %s %s', $deadline->code, $deadline->date->toDateString(), $deadline->period), $deadlines);
}

it('lists the deadlines of January 2026 with the annual payer returns moved to February', function (): void {
    expect(deadlineSummary((new PolishCalendar())->taxDeadlines(2026, 1)))->toBe([
        'zus_contributions 2026-01-20 2025-12',
        'pit_withheld 2026-01-20 2025-12',
        'pit_advance 2026-01-20 2025-12',
        'cit_advance 2026-01-20 2025-12',
        'jpk_v7m 2026-01-26 2025-12',
    ]);
});

it('moves the end of January and February 2026 deadlines past the weekend', function (): void {
    $calendar = new PolishCalendar();

    expect(deadlineSummary($calendar->taxDeadlines(2026, 2)))->toBe([
        'pit11_office 2026-02-02 2025',
        'pit4r 2026-02-02 2025',
        'pit8ar 2026-02-02 2025',
        'zus_contributions 2026-02-20 2026-01',
        'pit_withheld 2026-02-20 2026-01',
        'pit_advance 2026-02-20 2026-01',
        'cit_advance 2026-02-20 2026-01',
        'jpk_v7m 2026-02-25 2026-01',
    ])->and(deadlineSummary($calendar->taxDeadlines(2026, 3)))->toBe([
        'pit11_taxpayer 2026-03-02 2025',
        'ift1r 2026-03-02 2025',
        'zus_contributions 2026-03-20 2026-02',
        'pit_withheld 2026-03-20 2026-02',
        'pit_advance 2026-03-20 2026-02',
        'cit_advance 2026-03-20 2026-02',
        'jpk_v7m 2026-03-25 2026-02',
        'cit8 2026-03-31 2025',
        'ift2r 2026-03-31 2025',
    ]);
});

it('describes a deadline with its statutory date, legal basis and shift', function (): void {
    $pit11 = (new PolishCalendar())->taxDeadlines(2026, 2, only: [TaxDeadlineType::Pit11Office])[0];

    expect($pit11->type)->toBe(TaxDeadlineType::Pit11Office)
        ->and($pit11->name)->toBe('PIT-11 do urzędu skarbowego')
        ->and($pit11->englishName)->toBe('PIT-11 information to the tax office')
        ->and($pit11->legalBasis)->toBe('art. 39 ust. 1 i art. 42 ust. 2 pkt 1 ustawy o PIT')
        ->and($pit11->statutoryDate->toDateString())->toBe('2026-01-31')
        ->and($pit11->date->toDateString())->toBe('2026-02-02')
        ->and($pit11->isShifted())->toBeTrue()
        ->and($pit11->opensOn)->toBeNull();
});

it('gives the annual PIT returns a filing window from 15 February to 30 April', function (int $year, string $deadline): void {
    $returns = (new PolishCalendar())->taxDeadlines($year, 4, only: [TaxDeadlineType::PitAnnual, TaxDeadlineType::Pit28]);

    expect($returns)->toHaveCount(2)
        ->and($returns[0]->date->toDateString())->toBe($deadline)
        ->and($returns[0]->opensOn?->toDateString())->toBe($year . '-02-15')
        ->and($returns[0]->period)->toBe((string) ($year - 1))
        ->and($returns[1]->code)->toBe('pit28')
        ->and($returns[1]->legalBasis)->toContain('art. 21 ust. 1a');
})->with([[2026, '2026-04-30'], [2027, '2027-04-30']]);

it('sets the ZUS payment day by the kind of payer and moves it past holidays', function (ZusPayer $payer, int $year, int $month, string $date): void {
    $zus = (new PolishCalendar())->taxDeadlines($year, $month, $payer, only: [TaxDeadlineType::ZusContributions]);

    expect($zus)->toHaveCount(1)
        ->and($zus[0]->date->toDateString())->toBe($date);
})->with([
    'budget unit after Easter 2026' => [ZusPayer::BudgetUnit, 2026, 4, '2026-04-07'],
    'budget unit on a Saturday 2026' => [ZusPayer::BudgetUnit, 2026, 12, '2026-12-07'],
    'legal person on a Sunday 2026' => [ZusPayer::LegalPerson, 2026, 2, '2026-02-16'],
    'legal person on 15 August 2026' => [ZusPayer::LegalPerson, 2026, 8, '2026-08-17'],
    'other payer on a Sunday 2026' => [ZusPayer::Other, 2026, 9, '2026-09-21'],
    'other payer on a Saturday 2027' => [ZusPayer::Other, 2027, 2, '2027-02-22'],
    'legal person 2027' => [ZusPayer::LegalPerson, 2027, 5, '2027-05-17'],
]);

it('lists the quarterly VAT records monthly and the declaration after the quarter', function (): void {
    $calendar = new PolishCalendar();
    $vat = static fn(int $year, int $month): array => deadlineSummary($calendar->taxDeadlines($year, $month, vatPeriod: VatPeriod::Quarterly, only: [TaxDeadlineType::VatQuarterly, TaxDeadlineType::VatQuarterlyRecords, TaxDeadlineType::VatMonthly]));

    expect($vat(2026, 2))->toBe(['jpk_v7k_records 2026-02-25 2026-01'])
        ->and($vat(2026, 3))->toBe(['jpk_v7k_records 2026-03-25 2026-02'])
        ->and($vat(2026, 4))->toBe(['jpk_v7k 2026-04-27 2026-Q1'])
        ->and($vat(2026, 10))->toBe(['jpk_v7k 2026-10-26 2026-Q3'])
        ->and($vat(2027, 1))->toBe(['jpk_v7k 2027-01-25 2026-Q4']);
});

it('moves the VAT deadline of December 2026 past Christmas and a weekend', function (): void {
    $vat = (new PolishCalendar())->taxDeadlines(2026, 12, only: [TaxDeadlineType::VatMonthly])[0];

    expect($vat->statutoryDate->toDateString())->toBe('2026-12-25')
        ->and($vat->date->toDateString())->toBe('2026-12-28')
        ->and($vat->period)->toBe('2026-11');
});

it('lists a deadline in the month it moves into', function (): void {
    $calendar = new PolishCalendar();

    expect(deadlineSummary($calendar->taxDeadlines(2026, 5, only: [TaxDeadlineType::Cit8])))->toBe([])
        ->and(deadlineSummary($calendar->taxDeadlines(2027, 11, taxYearEndMonth: 7, only: [TaxDeadlineType::Cit8, TaxDeadlineType::Ift2r])))->toBe([
            'cit8 2027-11-02 2026-08/2027-07',
            'ift2r 2027-11-02 2026-08/2027-07',
        ])
        ->and(deadlineSummary($calendar->taxDeadlines(2027, 10, taxYearEndMonth: 7, only: [TaxDeadlineType::Cit8])))->toBe([]);
});

it('supports a CIT tax year other than the calendar year', function (int $endMonth, int $year, int $month, string $line): void {
    expect(deadlineSummary((new PolishCalendar())->taxDeadlines($year, $month, taxYearEndMonth: $endMonth, only: [TaxDeadlineType::Cit8])))->toBe([$line]);
})->with([
    'ending in March' => [3, 2026, 6, 'cit8 2026-06-30 2025-04/2026-03'],
    'ending in November' => [11, 2027, 3, 'cit8 2027-03-01 2025-12/2026-11'],
    'ending in September' => [9, 2026, 12, 'cit8 2026-12-31 2025-10/2026-09'],
]);

it('ignores company days off and working Saturdays when moving deadlines', function (): void {
    $calendar = new PolishCalendar(['2026-01-20'], saturdayIsBusinessDay: true);

    expect(deadlineSummary($calendar->taxDeadlines(2026, 1, only: [TaxDeadlineType::PitAdvance, TaxDeadlineType::VatMonthly])))->toBe([
        'pit_advance 2026-01-20 2025-12',
        'jpk_v7m 2026-01-26 2025-12',
    ]);
});

it('finds the next deadline on or after a date', function (): void {
    $calendar = new PolishCalendar();

    expect($calendar->nextTaxDeadline('2026-01-21')->code)->toBe('jpk_v7m')
        ->and($calendar->nextTaxDeadline('2026-01-26')->date->toDateString())->toBe('2026-01-26')
        ->and($calendar->nextTaxDeadline('2026-01-27')->code)->toBe('pit11_office')
        ->and($calendar->nextTaxDeadline('2026-01-27')->date->toDateString())->toBe('2026-02-02')
        ->and($calendar->nextTaxDeadline('2026-03-26', only: [TaxDeadlineType::PitAnnual])->date->toDateString())->toBe('2026-04-30')
        ->and($calendar->nextTaxDeadline('2026-05-01', only: [TaxDeadlineType::PitAnnual])->period)->toBe('2026')
        ->and($calendar->nextTaxDeadline(new DateTimeImmutable('2026-12-08 23:30'), ZusPayer::LegalPerson, only: [TaxDeadlineType::ZusContributions])->date->toDateString())->toBe('2026-12-15');
});

it('uses the current day in Poland by default', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-01-20 23:30', 'UTC'));

    expect((new PolishCalendar())->nextTaxDeadline()->date->toDateString())->toBe('2026-01-26');

    CarbonImmutable::setTestNow();
});

it('rejects an invalid month or tax year end', function (): void {
    $calendar = new PolishCalendar();

    expect(fn() => $calendar->taxDeadlines(2026, 13))->toThrow(PolishCalendarException::class, 'month')
        ->and(fn() => $calendar->taxDeadlines(2026, 1, taxYearEndMonth: 0))->toThrow(PolishCalendarException::class, 'tax year')
        ->and(fn() => $calendar->nextTaxDeadline('2026-01-01', only: []))->toThrow(PolishCalendarException::class, 'No tax deadline');
});

it('returns the payment day of every kind of ZUS payer', function (): void {
    expect(array_map(static fn(ZusPayer $payer): int => $payer->paymentDay(), ZusPayer::cases()))->toBe([5, 15, 20])
        ->and(array_map(static fn(TaxDeadlineType $type): string => $type->legalBasis(), TaxDeadlineType::cases()))->each->not->toBeEmpty()
        ->and(array_map(static fn(TaxDeadlineType $type): string => $type->englishLabel(), TaxDeadlineType::cases()))->each->not->toBeEmpty();
});
