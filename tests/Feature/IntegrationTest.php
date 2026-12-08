<?php

declare(strict_types=1);

use Beziworld\PolishCalendar\Facades\PolishCalendar;
use Beziworld\PolishCalendar\Rules\BusinessDay;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;

it('exposes the calendar through the facade', function (): void {
    expect(PolishCalendar::isHoliday('2026-11-11'))->toBeTrue()
        ->and(PolishCalendar::holidays(2026))->toHaveCount(14);
});

it('adds Carbon macros that keep the time of day', function (): void {
    $date = Carbon::parse('2026-12-23 14:30:00', 'Europe/Warsaw');

    expect(Carbon::parse('2026-12-24')->isPolishHoliday())->toBeTrue()
        ->and(CarbonImmutable::parse('2026-12-23')->isPolishBusinessDay())->toBeTrue()
        ->and($date->addPolishBusinessDays(1)->format('Y-m-d H:i e'))->toBe('2026-12-28 14:30 Europe/Warsaw')
        ->and($date->format('Y-m-d'))->toBe('2026-12-23')
        ->and(CarbonImmutable::parse('2026-12-28 09:00')->subPolishBusinessDays(1)->format('Y-m-d H:i'))->toBe('2026-12-23 09:00');
});

it('reads company days off from the configuration', function (): void {
    config()->set('polish-calendar.additional_days_off', ['2026-12-31']);
    app()->forgetInstance(\Beziworld\PolishCalendar\PolishCalendar::class);
    PolishCalendar::clearResolvedInstances();

    expect(PolishCalendar::isBusinessDay('2026-12-31'))->toBeFalse();
});

it('validates business days', function (): void {
    expect(Validator::make(['d' => '2026-12-23'], ['d' => 'pl_business_day'])->passes())->toBeTrue()
        ->and(Validator::make(['d' => '2026-12-24'], ['d' => 'pl_business_day'])->errors()->first('d'))
        ->toBe('The d must be a business day.')
        ->and(Validator::make(['d' => 'not a date'], ['d' => [new BusinessDay()]])->fails())->toBeTrue()
        ->and(Validator::make(['d' => 123], ['d' => [new BusinessDay()]])->fails())->toBeTrue()
        ->and(Validator::make(['d' => '2026-12-28'], ['d' => [new BusinessDay()]])->passes())->toBeTrue();

    app()->setLocale('pl');

    expect(Validator::make(['termin' => '2026-12-25'], ['termin' => [new BusinessDay()]])->errors()->first('termin'))
        ->toBe('Pole termin musi być dniem roboczym.');
});

it('exposes tax deadlines through the facade and a Carbon macro', function (): void {
    expect(PolishCalendar::taxDeadlines(2026, 2)[0]->code)->toBe('pit11_office')
        ->and(PolishCalendar::nextTaxDeadline('2026-02-03')->date->toDateString())->toBe('2026-02-20')
        ->and(Carbon::parse('2026-01-27 10:00', 'Europe/Warsaw')->nextPolishTaxDeadline()->date->toDateString())->toBe('2026-02-02')
        ->and(CarbonImmutable::parse('2026-12-08')->nextPolishTaxDeadline(Beziworld\PolishCalendar\Enums\ZusPayer::LegalPerson)->code)->toBe('zus_contributions');
});
