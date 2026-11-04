<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar\Rules;

use Beziworld\PolishCalendar\Exceptions\PolishCalendarException;
use Beziworld\PolishCalendar\PolishCalendar;
use Closure;
use DateTimeInterface;
use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Requires the date to be a Polish business day (e.g. a delivery or appointment date).
 */
final class BusinessDay implements ValidationRule
{
    public function __construct(
        private readonly ?PolishCalendar $calendar = null,
    ) {}

    /**
     * @param Closure(string, ?string=): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::passes($this->calendar ?? Container::getInstance()->make(PolishCalendar::class), $value)) {
            $fail('polish-calendar::validation.business_day')->translate();
        }
    }

    public static function passes(PolishCalendar $calendar, mixed $value): bool
    {
        if (! is_string($value) && ! $value instanceof DateTimeInterface) {
            return false;
        }

        try {
            return $calendar->isBusinessDay($value);
        } catch (PolishCalendarException) {
            return false;
        }
    }
}
