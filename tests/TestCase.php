<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar\Tests;

use Beziworld\PolishCalendar\PolishCalendarServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [PolishCalendarServiceProvider::class];
    }
}
