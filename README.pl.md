# Laravel Polish Calendar

Polskie święta ustawowe i obliczenia dni roboczych dla Laravela: fasada, makra Carbon i reguła walidacji.
Uwzględnia zmianę z 2025 roku, która uczyniła **Wigilię (24 grudnia)** dniem wolnym od pracy.

[English documentation](README.md)

## Instalacja

```bash
composer require beziworld/laravel-polish-calendar
```

## Użycie

```php
use Beziworld\PolishCalendar\Facades\PolishCalendar;

PolishCalendar::isHoliday('2026-12-24');                          // true
PolishCalendar::holiday('2026-06-04')?->name;                     // "Boże Ciało"
PolishCalendar::nextBusinessDay('2026-12-23');                    // 2026-12-28
PolishCalendar::addBusinessDays('2026-04-30', 5);                 // 2026-05-08
PolishCalendar::businessDaysBetween('2026-12-01', '2026-12-31');  // 21
PolishCalendar::saturdayHolidays(2026);   // święta w sobotę: należy się inny dzień wolny (art. 130 § 2 KP)

now()->isPolishBusinessDay();
now()->addPolishBusinessDays(14);         // zachowuje godzinę i strefę czasową

$request->validate(['termin_dostawy' => ['required', 'date', 'pl_business_day']]);
```

## Konfiguracja

```dotenv
POLISH_CALENDAR_DAYS_OFF=2026-12-31,2026-11-10   # dodatkowe dni wolne w firmie
POLISH_CALENDAR_SATURDAY_BUSINESS_DAY=false      # true, gdy firma pracuje w soboty
```

## Przykłady

```php
// Termin płatności: 14 dni roboczych
$faktura->termin = now()->addPolishBusinessDays(14)->toDateString();

// Przypomnienia tylko w dni robocze
Schedule::command('reminders:send')->dailyAt('09:00')->when(fn () => now()->isPolishBusinessDay());
```

## Autor

Pakiet tworzy i rozwija **Kamil Ćwiertnia**, [beziworld.eu](https://beziworld.eu), [biuro@beziworld.eu](mailto:biuro@beziworld.eu).
Potrzebujesz projektu w Laravelu? Zapraszam do kontaktu przez [beziworld.eu](https://beziworld.eu).

## Licencja

MIT.
