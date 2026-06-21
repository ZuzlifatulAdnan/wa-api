<?php

namespace App\Providers;

use App\Models\Setting;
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
        // Inject the configured site branding into the SPA shell so the very
        // first paint (browser tab title + favicon) already reflects it.
        View::composer('app', function ($view) {
            $branding = ['site_name' => config('app.name', 'WA-API'), 'site_tagline' => '', 'favicon_url' => null];

            try {
                $branding = Setting::publicBranding();
            } catch (\Throwable $e) {
                // DB not migrated yet (e.g. fresh install) — fall back to defaults.
            }

            $view->with('branding', $branding);
        });
    }
}
