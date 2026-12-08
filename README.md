# Laravel Polish Calendar

[![tests](https://github.com/beziworld/laravel-polish-calendar/actions/workflows/tests.yml/badge.svg)](https://github.com/beziworld/laravel-polish-calendar/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/beziworld/laravel-polish-calendar.svg)](https://packagist.org/packages/beziworld/laravel-polish-calendar)
[![License](https://img.shields.io/packagist/l/beziworld/laravel-polish-calendar.svg)](LICENSE.md)

Polish public holidays and business day arithmetic for Laravel: a facade, Carbon macros and a validation rule.
Up to date with the 2025 amendment that made **Christmas Eve (24 December)** a public holiday.

[Polska wersja dokumentacji](README.pl.md)

## Installation

```bash
composer require beziworld/laravel-polish-calendar
php artisan vendor:publish --tag=polish-calendar-config   # optional
```

## Usage

```php
use Beziworld\PolishCalendar\Facades\PolishCalendar;

PolishCalendar::isHoliday('2026-12-24');                  // true (Wigilia, since 2025)
PolishCalendar::holiday('2026-06-04')?->name;             // "Boże Ciało"
PolishCalendar::isBusinessDay(now());
PolishCalendar::nextBusinessDay('2026-12-23');            // 2026-12-28
PolishCalendar::addBusinessDays('2026-04-30', 5);         // 2026-05-08
PolishCalendar::businessDaysBetween('2026-12-01', '2026-12-31'); // 21
PolishCalendar::holidays(2026);                           // list<Holiday> with key, name, englishName, date
PolishCalendar::saturdayHolidays(2026);                   // holidays on Saturday: an extra day off is due (art. 130 § 2 KP)
PolishCalendar::easter(2027);
```

### Carbon macros

```php
now()->isPolishHoliday();
now()->isPolishBusinessDay();
now()->addPolishBusinessDays(3);   // keeps the time of day and time zone
now()->subPolishBusinessDays(1);
now()->nextPolishTaxDeadline();    // TaxDeadline on or after the date, see below
```

### Validation

```php
$request->validate([
    'delivery_date' => ['required', 'date', 'after:today', 'pl_business_day'],
]);

// or as an object
use Beziworld\PolishCalendar\Rules\BusinessDay;
'delivery_date' => ['required', new BusinessDay()],
```

### Tax and social security deadlines

`taxDeadlines($year, $month)` lists the deadlines whose last day falls in the month, and `nextTaxDeadline()` returns
the first one on or after a date (today in Poland by default). A deadline falling on a Saturday, a Sunday or a public
holiday moves to the next business day (art. 12 § 5 of the Tax Ordinance). Company days off and working Saturdays from
the configuration do not move deadlines.

```php
use Beziworld\PolishCalendar\Enums\TaxDeadlineType;
use Beziworld\PolishCalendar\Enums\VatPeriod;
use Beziworld\PolishCalendar\Enums\ZusPayer;
use Beziworld\PolishCalendar\Facades\PolishCalendar;

foreach (PolishCalendar::taxDeadlines(2026, 2) as $deadline) {
    echo $deadline->date->toDateString(), ' ', $deadline->name, ' (', $deadline->period, ')', PHP_EOL;
}
// 2026-02-02 PIT-11 do urzędu skarbowego (2025)   <- 31 January 2026 is a Saturday
// 2026-02-20 Składki ZUS i deklaracja rozliczeniowa (2026-01)
// ...

$next = PolishCalendar::nextTaxDeadline('2026-01-27');
$next->code;            // "pit11_office"
$next->date;            // 2026-02-02
$next->statutoryDate;   // 2026-01-31
$next->isShifted();     // true
$next->legalBasis;      // "art. 39 ust. 1 i art. 42 ust. 2 pkt 1 ustawy o PIT"

PolishCalendar::taxDeadlines(2026, 4,
    zusPayer: ZusPayer::LegalPerson,      // ZUS: BudgetUnit 5th, LegalPerson 15th, Other 20th (default)
    vatPeriod: VatPeriod::Quarterly,      // JPK_V7K instead of JPK_V7M
    taxYearEndMonth: 3,                   // CIT tax year ending in March
    only: [TaxDeadlineType::ZusContributions, TaxDeadlineType::VatQuarterly],
);
```

| Code | Obligation | Statutory date | Legal basis |
|---|---|---|---|
| `zus_contributions` | ZUS contributions and DRA | 5th, 15th or 20th of the next month | art. 47 ust. 1 ustawy o s.u.s. |
| `jpk_v7m` | JPK_V7M and VAT payment | 25th of the next month | art. 99 ust. 1, art. 103 ust. 1, art. 109 ust. 3b ustawy o VAT |
| `jpk_v7k_records` | JPK_V7K records part (1st and 2nd month of a quarter) | 25th of the next month | art. 109 ust. 3b ustawy o VAT |
| `jpk_v7k` | JPK_V7K quarterly declaration and VAT payment | 25th after the quarter | art. 99 ust. 2, art. 103 ust. 2 ustawy o VAT |
| `pit_withheld` | PIT advances withheld by the payer | 20th of the next month | art. 38 ust. 1 updof |
| `pit_advance` | PIT advance of the taxpayer | 20th of the next month | art. 44 ust. 6 updof |
| `cit_advance` | CIT advance | 20th of the next month | art. 25 ust. 1 updop |
| `pit11_office`, `pit4r`, `pit8ar` | PIT-11 to the tax office, PIT-4R, PIT-8AR | end of January | art. 39 ust. 1, art. 42 ust. 1a and ust. 2 pkt 1 updof |
| `pit11_taxpayer`, `ift1r` | PIT-11 to the taxpayer, IFT-1R | end of February | art. 39 ust. 1, art. 42 ust. 2 pkt 2 updof |
| `pit_annual`, `pit28` | PIT-36, PIT-36L, PIT-37, PIT-38 and PIT-28 returns | 15 February to 30 April | art. 45 ust. 1 updof, art. 21 ust. 1a ustawy o ryczałcie |
| `cit8`, `ift2r` | CIT-8 with payment, IFT-2R | end of the 3rd month after the tax year | art. 27 ust. 1, art. 26 ust. 3 pkt 2 updop |

Monthly obligations concern the previous month, so the advances and contributions for December are due in January.
The list is a planning aid; special regimes (for example the simplified or quarterly advances) are not covered.

## Configuration

```dotenv
POLISH_CALENDAR_DAYS_OFF=2026-12-31,2026-11-10   # company days off (bridge days, days granted for Saturday holidays)
POLISH_CALENDAR_SATURDAY_BUSINESS_DAY=false      # true for businesses working on Saturdays
```

## Usage examples

### Payment due date: 14 business days

```php
$invoice->due_date = now()->addPolishBusinessDays(14)->toDateString();
```

### Delivery estimate in the shop

```php
$shipsOn = PolishCalendar::addBusinessDays(now()->hour < 14 ? today() : today()->addDay(), 0);
$deliveredOn = PolishCalendar::addBusinessDays($shipsOn, 1);

return "Delivery on {$deliveredOn->locale('pl')->isoFormat('dddd, D MMMM')}";
```

### Do not send reminders on days off

```php
Schedule::command('reminders:send')->dailyAt('09:00')->when(fn () => now()->isPolishBusinessDay());
```

### Working time for a month (HR, payroll)

```php
$hours = PolishCalendar::businessDaysBetween('2026-12-01', '2026-12-31') * 8
    - count(array_filter(PolishCalendar::saturdayHolidays(2026), fn ($h) => $h->date->month === 12)) * 8;
```

## Holidays

New Year, Epiphany (since 2011), Easter Sunday and Monday, 1 May, 3 May, Pentecost, Corpus Christi, Assumption,
All Saints' Day, Independence Day, Christmas Eve (since 2025), Christmas and the Second Day of Christmas. Easter is
computed with the Meeus/Jones/Butcher algorithm; years 1990-2999 are supported.

## Development

```bash
composer install
composer ci   # pint --test, phpstan (level 8), pest
```

## Author

Created and maintained by **Kamil Ćwiertnia**, [beziworld.eu](https://beziworld.eu).

- E-mail: [biuro@beziworld.eu](mailto:biuro@beziworld.eu)
- Issues: [GitHub issues](https://github.com/beziworld/laravel-polish-calendar/issues)

Need a custom Laravel project? Get in touch through [beziworld.eu](https://beziworld.eu).

### Other packages by the author

[laravel-polish-validation](https://github.com/beziworld/laravel-polish-validation) ·
[laravel-company-data](https://github.com/beziworld/laravel-company-data) ·
[laravel-nbp](https://github.com/beziworld/laravel-nbp) ·
[laravel-przelewy24](https://github.com/beziworld/laravel-przelewy24) ·
[laravel-tpay](https://github.com/beziworld/laravel-tpay) ·
[laravel-smsapi](https://github.com/beziworld/laravel-smsapi) ·
[laravel-directadmin](https://github.com/beziworld/laravel-directadmin)

## License

MIT. See [LICENSE.md](LICENSE.md).
