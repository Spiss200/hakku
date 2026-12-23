<?php

namespace App\Providers;

use App\Services\AI\LlmManager;
use App\Services\AI\LlmProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LlmManager::class);
        $this->app->bind(LlmProvider::class, fn ($app): LlmProvider => $app->make(LlmManager::class));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
