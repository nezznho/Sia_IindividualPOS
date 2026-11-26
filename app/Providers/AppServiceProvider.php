<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Model::preventLazyLoading(!app()->isProduction());

        // Partner-system integrations (see INTEGRATION.md)
        \Modules\Sale\Entities\Sale::observe(\App\Observers\SaleObserver::class);
        \Modules\People\Entities\Customer::observe(\App\Observers\CustomerObserver::class);
    }
}
