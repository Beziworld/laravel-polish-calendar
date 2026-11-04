<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar\Data;

use Carbon\CarbonImmutable;

/**
 * A statutory public holiday (dzień ustawowo wolny od pracy).
 */
final readonly class Holiday
{
    public function __construct(
        public string $key,
        public string $name,
        public string $englishName,
        public CarbonImmutable $date,
    ) {}

    public function isSaturday(): bool
    {
        return $this->date->isSaturday();
    }

    public function isSunday(): bool
    {
        return $this->date->isSunday();
    }
}
