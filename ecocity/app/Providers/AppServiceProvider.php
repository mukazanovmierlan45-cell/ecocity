<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Date::use(CarbonImmutable::class);

        Paginator::defaultView('vendor.pagination.default');

        // Отчёт не связан с моделью, поэтому вместо политики — отдельное право.
        Gate::define('view-reports', fn (User $user) => $user->isAdmin());

        // В тестах N+1 и попытки записать незаполняемые поля сразу дают ошибку.
        Model::preventLazyLoading($this->app->runningUnitTests());
        Model::preventSilentlyDiscardingAttributes($this->app->runningUnitTests());
    }
}
