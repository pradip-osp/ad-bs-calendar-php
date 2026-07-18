<?php

declare(strict_types=1);

namespace Pradip\AdBsCalendar;

use Illuminate\Support\ServiceProvider;

final class AdBsCalendarServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DateConverter::class, fn () => new DateConverter());
    }
}
