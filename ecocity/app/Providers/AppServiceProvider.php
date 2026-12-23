<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Date::use(CarbonImmutable::class);

        Paginator::defaultView('vendor.pagination.default');

        // В тестах N+1 и попытки записать незаполняемые поля сразу дают ошибку.
        Model::preventLazyLoading($this->app->runningUnitTests());
        Model::preventSilentlyDiscardingAttributes($this->app->runningUnitTests());
    }
}
