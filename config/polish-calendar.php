<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Additional days off
    |--------------------------------------------------------------------------
    |
    | Company specific non-working days (Y-m-d), e.g. a day off granted in
    | exchange for a public holiday falling on a Saturday, or a bridge day.
    | They are treated like holidays in business day calculations.
    |
    */

    'additional_days_off' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('POLISH_CALENDAR_DAYS_OFF', '')),
    ), static fn(string $day): bool => $day !== '')),

    /*
    |--------------------------------------------------------------------------
    | Saturday
    |--------------------------------------------------------------------------
    |
    | Set to true for businesses that work on Saturdays (e.g. retail or
    | logistics); Sundays and public holidays always remain days off.
    |
    */

    'saturday_is_business_day' => (bool) env('POLISH_CALENDAR_SATURDAY_BUSINESS_DAY', false),

];
