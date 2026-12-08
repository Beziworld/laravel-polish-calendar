<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar\Enums;

/**
 * Tax and social security obligation with a statutory deadline.
 */
enum TaxDeadlineType: string
{
    case ZusContributions = 'zus_contributions';
    case VatMonthly = 'jpk_v7m';
    case VatQuarterlyRecords = 'jpk_v7k_records';
    case VatQuarterly = 'jpk_v7k';
    case PitWithheld = 'pit_withheld';
    case PitAdvance = 'pit_advance';
    case CitAdvance = 'cit_advance';
    case Pit11Office = 'pit11_office';
    case Pit4r = 'pit4r';
    case Pit8ar = 'pit8ar';
    case Pit11Taxpayer = 'pit11_taxpayer';
    case Ift1r = 'ift1r';
    case PitAnnual = 'pit_annual';
    case Pit28 = 'pit28';
    case Cit8 = 'cit8';
    case Ift2r = 'ift2r';

    /**
     * Polish name of the obligation.
     */
    public function label(): string
    {
        return match ($this) {
            self::ZusContributions => 'Składki ZUS i deklaracja rozliczeniowa',
            self::VatMonthly => 'JPK_V7M i zapłata VAT',
            self::VatQuarterlyRecords => 'JPK_V7K – część ewidencyjna',
            self::VatQuarterly => 'JPK_V7K – deklaracja za kwartał i zapłata VAT',
            self::PitWithheld => 'Wpłata zaliczek na PIT pobranych przez płatnika',
            self::PitAdvance => 'Zaliczka na PIT',
            self::CitAdvance => 'Zaliczka na CIT',
            self::Pit11Office => 'PIT-11 do urzędu skarbowego',
            self::Pit4r => 'Deklaracja PIT-4R',
            self::Pit8ar => 'Deklaracja PIT-8AR',
            self::Pit11Taxpayer => 'PIT-11 dla podatnika',
            self::Ift1r => 'Informacja IFT-1R',
            self::PitAnnual => 'Zeznanie roczne PIT-36, PIT-36L, PIT-37, PIT-38 i zapłata podatku',
            self::Pit28 => 'Zeznanie roczne PIT-28 i zapłata ryczałtu',
            self::Cit8 => 'Zeznanie CIT-8 i zapłata podatku',
            self::Ift2r => 'Informacja IFT-2R',
        };
    }

    /**
     * English name of the obligation.
     */
    public function englishLabel(): string
    {
        return match ($this) {
            self::ZusContributions => 'Social security contributions and settlement declaration',
            self::VatMonthly => 'JPK_V7M file and VAT payment',
            self::VatQuarterlyRecords => 'JPK_V7K file, records part',
            self::VatQuarterly => 'JPK_V7K file with the quarterly declaration and VAT payment',
            self::PitWithheld => 'Payment of PIT advances withheld by the payer',
            self::PitAdvance => 'PIT advance payment',
            self::CitAdvance => 'CIT advance payment',
            self::Pit11Office => 'PIT-11 information to the tax office',
            self::Pit4r => 'PIT-4R annual declaration',
            self::Pit8ar => 'PIT-8AR annual declaration',
            self::Pit11Taxpayer => 'PIT-11 information to the taxpayer',
            self::Ift1r => 'IFT-1R information',
            self::PitAnnual => 'Annual PIT-36, PIT-36L, PIT-37 or PIT-38 return and tax payment',
            self::Pit28 => 'Annual PIT-28 return and lump-sum tax payment',
            self::Cit8 => 'CIT-8 return and tax payment',
            self::Ift2r => 'IFT-2R information',
        };
    }

    /**
     * Provision setting the deadline; the move to the next business day follows art. 12 § 5 of the Tax Ordinance.
     */
    public function legalBasis(): string
    {
        return match ($this) {
            self::ZusContributions => 'art. 47 ust. 1 ustawy o systemie ubezpieczeń społecznych',
            self::VatMonthly => 'art. 99 ust. 1, art. 103 ust. 1 i art. 109 ust. 3b ustawy o VAT',
            self::VatQuarterlyRecords => 'art. 109 ust. 3b ustawy o VAT',
            self::VatQuarterly => 'art. 99 ust. 2, art. 103 ust. 2 i art. 109 ust. 3b ustawy o VAT',
            self::PitWithheld => 'art. 38 ust. 1 ustawy o PIT',
            self::PitAdvance => 'art. 44 ust. 6 ustawy o PIT',
            self::CitAdvance => 'art. 25 ust. 1 ustawy o CIT',
            self::Pit11Office => 'art. 39 ust. 1 i art. 42 ust. 2 pkt 1 ustawy o PIT',
            self::Pit4r, self::Pit8ar => 'art. 42 ust. 1a ustawy o PIT',
            self::Pit11Taxpayer => 'art. 39 ust. 1 i art. 42 ust. 2 pkt 2 ustawy o PIT',
            self::Ift1r => 'art. 42 ust. 2 pkt 2 ustawy o PIT',
            self::PitAnnual => 'art. 45 ust. 1 ustawy o PIT',
            self::Pit28 => 'art. 21 ust. 1a ustawy o zryczałtowanym podatku dochodowym',
            self::Cit8 => 'art. 27 ust. 1 ustawy o CIT',
            self::Ift2r => 'art. 26 ust. 3 pkt 2 ustawy o CIT',
        };
    }
}
