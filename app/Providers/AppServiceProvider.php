<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\AiCare\AiCareProvider;
use App\Services\AiCare\DisabledAiCareProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiCareProvider::class, DisabledAiCareProvider::class);
    }

    public function boot(): void {}
}
