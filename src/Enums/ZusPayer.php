<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar\Enums;

/**
 * Kind of social security contribution payer, which sets the monthly payment day
 * (art. 47 ust. 1 of the Social Insurance System Act).
 */
enum ZusPayer: string
{
    /**
     * State budget units and local government budget establishments: the 5th day of the next month.
     */
    case BudgetUnit = 'budget_unit';

    /**
     * Other payers with legal personality, for example companies and cooperatives: the 15th day of the next month.
     */
    case LegalPerson = 'legal_person';

    /**
     * Every other payer, for example sole traders and partnerships: the 20th day of the next month.
     */
    case Other = 'other';

    /**
     * Day of the month following the settlement month by which contributions are due.
     */
    public function paymentDay(): int
    {
        return match ($this) {
            self::BudgetUnit => 5,
            self::LegalPerson => 15,
            self::Other => 20,
        };
    }
}
