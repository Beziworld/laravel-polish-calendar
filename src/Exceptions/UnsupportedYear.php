<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar\Exceptions;

/**
 * Raised for years outside the range covered by the current holiday law.
 */
final class UnsupportedYear extends PolishCalendarException
{
    public static function of(int $year): self
    {
        return new self(sprintf('Polish public holidays are calculated for the years 1990-2999, %d given.', $year));
    }
}
