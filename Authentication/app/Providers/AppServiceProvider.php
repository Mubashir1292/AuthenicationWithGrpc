<?php

namespace App\Providers;

use App\Services\ProductGrpcClient;
use Carbon\Laravel\ServiceProvider;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ProductGrpcClient::class, function () {
            return new ProductGrpcClient();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
