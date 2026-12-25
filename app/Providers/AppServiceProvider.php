<?php

namespace App\Providers;

use App\Agents\HakKuAgent;
use App\Agents\Tools\CheckRequiredProofsTool;
use App\Agents\Tools\ClassifyDisputeTool;
use App\Agents\Tools\DraftComplaintTool;
use App\Agents\Tools\LoadRulePackTool;
use App\Agents\Tools\MaskSensitiveTool;
use App\Agents\Tools\ParseEvidenceTool;
use App\Agents\Tools\ScheduleDeadlineTool;
use App\Agents\Tools\SendViaUserTool;
use App\Agents\Tools\ToolRegistry;
use App\Agents\Tools\VerifyCitationsTool;
use App\Models\DisputeCase;
use App\Policies\DisputeCasePolicy;
use App\Services\AI\LlmManager;
use App\Services\AI\LlmProvider;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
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

        $this->app->singleton(ToolRegistry::class, function ($app): ToolRegistry {
            return new ToolRegistry([
                $app->make(ParseEvidenceTool::class),
                $app->make(MaskSensitiveTool::class),
                $app->make(ClassifyDisputeTool::class),
                $app->make(LoadRulePackTool::class),
                $app->make(CheckRequiredProofsTool::class),
                $app->make(DraftComplaintTool::class),
                $app->make(VerifyCitationsTool::class),
                $app->make(ScheduleDeadlineTool::class),
                $app->make(SendViaUserTool::class),
            ]);
        });

        $this->app->singleton(HakKuAgent::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale((string) config('app.locale', 'id'));
        Gate::policy(DisputeCase::class, DisputeCasePolicy::class);
    }
}
