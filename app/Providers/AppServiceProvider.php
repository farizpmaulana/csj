<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        if (! $this->app->runningInConsole() && blank(config('app.asset_url'))) {
            $request = $this->app->make('request');
            $baseUrl = rtrim($request->getSchemeAndHttpHost().$request->getBaseUrl(), '/');

            if ($baseUrl !== '') {
                config()->set('filesystems.disks.public.url', $baseUrl.'/storage');
            }
        }

        if (app()->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Password::defaults(function (): Password {
            $rule = Password::min(10)
                ->letters()
                ->numbers();

            if (app()->isProduction()) {
                $rule->mixedCase()->uncompromised();
            }

            return $rule;
        });
    }
}
