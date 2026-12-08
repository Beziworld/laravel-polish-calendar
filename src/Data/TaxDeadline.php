<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar\Data;

use Beziworld\PolishCalendar\Enums\TaxDeadlineType;
use Carbon\CarbonImmutable;

/**
 * A tax or social security deadline.
 *
 * "date" is the last day to act: the statutory date moved to the next
 * business day when it falls on a Saturday, a Sunday or a public holiday
 * (art. 12 § 5 of the Tax Ordinance). "period" is the settlement period the
 * obligation concerns: a month ("2026-01"), a quarter ("2026-Q1"), a calendar
 * tax year ("2025") or a tax year of another length ("2025-04/2026-03").
 */
final readonly class TaxDeadline
{
    public string $code;

    public string $name;

    public string $englishName;

    public string $legalBasis;

    /**
     * @param CarbonImmutable|null $opensOn First day on which the return may be filed, when the law sets one.
     */
    public function __construct(
        public TaxDeadlineType $type,
        public CarbonImmutable $date,
        public CarbonImmutable $statutoryDate,
        public string $period,
        public ?CarbonImmutable $opensOn = null,
    ) {
        $this->code = $type->value;
        $this->name = $type->label();
        $this->englishName = $type->englishLabel();
        $this->legalBasis = $type->legalBasis();
    }

    /**
     * Whether the deadline was moved because the statutory date is a day off.
     */
    public function isShifted(): bool
    {
        return ! $this->date->equalTo($this->statutoryDate);
    }
}
