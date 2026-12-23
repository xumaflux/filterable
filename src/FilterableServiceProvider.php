<?php

declare(strict_types=1);

namespace Xumaflux\Filterable;

use Illuminate\Support\ServiceProvider;
use Xumaflux\Filterable\Commands\MakeFilter;

class FilterableServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeFilter::class,
            ]);
        }
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        //
    }
}
