<?php

namespace Modules\CertificateOfAnalysis\Providers;

use Illuminate\Support\ServiceProvider;

class CertificateOfAnalysisServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'certificate_of_analysis');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'certificate_of_analysis');
        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'certificate_of_analysis');
    }

    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
