<?php

namespace Modules\ResearchPaperReview\Providers;

use Illuminate\Support\ServiceProvider;

class ResearchPaperReviewServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'research_paper_review');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'research_paper_review');
        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'research_paper_review');
    }

    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
