<?php

namespace Shibin\Quiqup;

use Illuminate\Support\ServiceProvider;

class QuiqupServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Merge config
        $this->mergeConfigFrom(__DIR__ . '/Config/quiqup.php', 'quiqup');

        // Bind the main class to the app container
        $this->app->singleton('quiqup', function ($app) {
            return new QuiqupClient($app['config']['quiqup']);
        });
    }

    public function boot()
    {
        // Publish config file
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/Config/quiqup.php' => config_path('quiqup.php'),
            ], 'quiqup-config');
        }
    }
}