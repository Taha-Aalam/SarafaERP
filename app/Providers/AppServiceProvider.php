<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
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
        View::composer('*', function ($view) {
            $businessName = (string) config('brand.name');
            $tagline = (string) config('brand.tagline');

            if (Schema::hasTable('settings')) {
                try {
                    $businessName = Setting::get('business_name', $businessName) ?: $businessName;
                    $tagline = Setting::get('tagline', $tagline) ?: $tagline;
                } catch (\Throwable) {
                    // fallback
                }
            }

            $view->with('businessName', $businessName);
            $view->with('businessTagline', $tagline);
        });
    }
}
