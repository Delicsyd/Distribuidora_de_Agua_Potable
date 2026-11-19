<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Laravel 12 merges its framework connection definitions into the application config.
        $this->app['config']->set('database.connections', []);
    }
}
