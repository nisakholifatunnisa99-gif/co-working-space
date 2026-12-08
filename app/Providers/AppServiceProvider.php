<?php

namespace App\Providers;

use App\Services\CustomerContext;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.customer', function ($view) {
            if (! $view->offsetExists('customer')) {
                try {
                    $view->with('customer', app(CustomerContext::class)->sidebarCustomer());
                } catch (\Throwable) {
                    // Fallback ke nilai bawaan layout jika database belum siap
                }
            }
        });
    }
}
