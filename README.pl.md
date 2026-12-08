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

## Terminy podatkowe i ZUS

`taxDeadlines($rok, $miesiac)` zwraca terminy, których ostatni dzień przypada w danym miesiącu, a `nextTaxDeadline()`
pierwszy termin w danym dniu lub później (domyślnie od dziś, według czasu polskiego). Termin przypadający w sobotę,
niedzielę lub święto przesuwa się na następny dzień roboczy (art. 12 § 5 Ordynacji podatkowej). Firmowe dni wolne
i pracujące soboty z konfiguracji nie przesuwają terminów.

```php
use Beziworld\PolishCalendar\Enums\TaxDeadlineType;
use Beziworld\PolishCalendar\Enums\VatPeriod;
use Beziworld\PolishCalendar\Enums\ZusPayer;
use Beziworld\PolishCalendar\Facades\PolishCalendar;

foreach (PolishCalendar::taxDeadlines(2026, 2) as $termin) {
    echo $termin->date->toDateString(), ' ', $termin->name, ' (', $termin->period, ')', PHP_EOL;
}
// 2026-02-02 PIT-11 do urzędu skarbowego (2025)   <- 31 stycznia 2026 to sobota

$najblizszy = now()->nextPolishTaxDeadline();   // makro Carbon, to samo co PolishCalendar::nextTaxDeadline(now())
$najblizszy->statutoryDate;   // data z ustawy przed przesunięciem
$najblizszy->legalBasis;      // np. "art. 47 ust. 1 ustawy o systemie ubezpieczeń społecznych"

PolishCalendar::taxDeadlines(2026, 4,
    zusPayer: ZusPayer::LegalPerson,      // ZUS: BudgetUnit 5., LegalPerson 15., Other 20. (domyślnie)
    vatPeriod: VatPeriod::Quarterly,      // JPK_V7K zamiast JPK_V7M
    taxYearEndMonth: 3,                   // rok podatkowy CIT kończący się w marcu
    only: [TaxDeadlineType::ZusContributions, TaxDeadlineType::VatQuarterly],
);
```

Obsługiwane terminy: składki ZUS i DRA (5., 15. lub 20. dzień następnego miesiąca, art. 47 ust. 1 ustawy o s.u.s.),
JPK_V7M i zapłata VAT (25., art. 99 ust. 1, art. 103 ust. 1, art. 109 ust. 3b ustawy o VAT), JPK_V7K: część
ewidencyjna co miesiąc i deklaracja z zapłatą po kwartale (25., art. 99 ust. 2, art. 103 ust. 2), wpłata zaliczek
pobranych przez płatnika (20., art. 38 ust. 1 updof), zaliczka na PIT (20., art. 44 ust. 6 updof), zaliczka na CIT
(20., art. 25 ust. 1 updop), PIT-11 do urzędu, PIT-4R i PIT-8AR (koniec stycznia, art. 39 ust. 1, art. 42 ust. 1a
i ust. 2 pkt 1 updof), PIT-11 dla podatnika i IFT-1R (koniec lutego, art. 42 ust. 2 pkt 2 updof), zeznania PIT-36,
PIT-36L, PIT-37, PIT-38 i PIT-28 (od 15 lutego do 30 kwietnia, art. 45 ust. 1 updof, art. 21 ust. 1a ustawy
o ryczałcie) oraz CIT-8 z zapłatą i IFT-2R (koniec 3. miesiąca po roku podatkowym, art. 27 ust. 1, art. 26 ust. 3
pkt 2 updop). Obowiązki miesięczne dotyczą poprzedniego miesiąca, więc zaliczki i składki za grudzień przypadają
w styczniu. Lista służy do planowania; szczególne formy rozliczeń (np. zaliczki uproszczone lub kwartalne) nie są
uwzględnione.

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
