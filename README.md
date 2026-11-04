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
