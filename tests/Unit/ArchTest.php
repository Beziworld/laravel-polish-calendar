<?php

declare(strict_types=1);

arch('every source file declares strict types')
    ->expect('Beziworld\PolishCalendar')
    ->toUseStrictTypes();

arch('no debugging statements are left behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r', 'die'])
    ->not->toBeUsed();

arch('data objects are immutable')
    ->expect('Beziworld\PolishCalendar\Data')
    ->toBeReadonly();

arch('exceptions share the package base exception')
    ->expect('Beziworld\PolishCalendar\Exceptions')
    ->toExtend('Beziworld\PolishCalendar\Exceptions\PolishCalendarException')
    ->ignoring('Beziworld\PolishCalendar\Exceptions\PolishCalendarException');
