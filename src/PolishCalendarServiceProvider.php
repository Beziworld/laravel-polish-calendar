<?php

declare(strict_types=1);

namespace Beziworld\PolishCalendar;

use Beziworld\PolishCalendar\Data\TaxDeadline;
use Beziworld\PolishCalendar\Rules\BusinessDay;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Factory;
use Illuminate\Validation\Validator;

/**
 * Registers the calendar service, Carbon macros and the "pl_business_day" validation rule.
 */
final class PolishCalendarServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/polish-calendar.php', 'polish-calendar');

        $this->app->singleton(PolishCalendar::class, static function (Application $app): PolishCalendar {
            $config = $app->make(Config::class);
            $daysOff = $config->get('polish-calendar.additional_days_off', []);

            return new PolishCalendar(
                is_array($daysOff) ? array_values(array_filter($daysOff, is_string(...))) : [],
                (bool) $config->get('polish-calendar.saturday_is_business_day', false),
            );
        });
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'polish-calendar');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/polish-calendar.php' => $this->app->configPath('polish-calendar.php'),
            ], 'polish-calendar-config');
            $this->publishes([
                __DIR__ . '/../resources/lang' => $this->app->langPath('vendor/polish-calendar'),
            ], 'polish-calendar-translations');
        }

        $this->registerCarbonMacros();
        $this->registerValidationRule();
    }

    private function registerCarbonMacros(): void
    {
        $app = $this->app;
        $calendar = static fn(): PolishCalendar => $app->make(PolishCalendar::class);

        foreach ([Carbon::class, CarbonImmutable::class] as $class) {
            $class::macro('isPolishHoliday', function () use ($calendar): bool {
                return $calendar()->isHoliday($this);
            });

            $class::macro('isPolishBusinessDay', function () use ($calendar): bool {
                return $calendar()->isBusinessDay($this);
            });

            $class::macro('addPolishBusinessDays', function (int $days) use ($calendar): CarbonInterface {
                $target = $calendar()->addBusinessDays($this, $days);

                return $this->copy()->setDate($target->year, $target->month, $target->day);
            });

            $class::macro('subPolishBusinessDays', function (int $days) use ($calendar): CarbonInterface {
                $target = $calendar()->addBusinessDays($this, -$days);

                return $this->copy()->setDate($target->year, $target->month, $target->day);
            });

            $class::macro('nextPolishTaxDeadline', function (mixed ...$options) use ($calendar): TaxDeadline {
                return $calendar()->nextTaxDeadline($this, ...$options);
            });
        }
    }

    private function registerValidationRule(): void
    {
        $this->callAfterResolving('validator', function (Factory $validator): void {
            $sentinel = 'polish-calendar::validation.business_day';

            $validator->extend(
                'pl_business_day',
                fn(string $attribute, mixed $value): bool => BusinessDay::passes($this->app->make(PolishCalendar::class), $value),
                $sentinel,
            );

            $validator->replacer('pl_business_day', function (string $message, string $attribute, string $rule, array $parameters, Validator $instance) use ($sentinel): string {
                return $message !== $sentinel
                    ? $message
                    : $this->app->make(Translator::class)->get($sentinel, ['attribute' => $instance->getDisplayableAttribute($attribute)]);
            });
        });
    }
}
