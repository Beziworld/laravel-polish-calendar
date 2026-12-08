<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar\Enums;

/**
 * Settlement period of a VAT taxpayer.
 */
enum VatPeriod: string
{
    /**
     * Monthly settlement with the JPK_V7M file (art. 99 ust. 1 of the VAT Act).
     */
    case Monthly = 'monthly';

    /**
     * Quarterly settlement of small taxpayers with the JPK_V7K file (art. 99 ust. 2 of the VAT Act).
     */
    case Quarterly = 'quarterly';
}
