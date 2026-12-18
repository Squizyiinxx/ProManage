<?php

namespace App\Providers;

use App\Models\CustomActivity;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production') || config('app.force_https')) {
            URL::forceScheme('https');
        }

        CustomActivity::saving(function (CustomActivity $activity) {
            if (empty($activity->causer_id) && auth()->check()) {
                $activity->causer_id = auth()->id();
                $activity->causer_type = get_class(auth()->user());
            }
        });
    }
}
