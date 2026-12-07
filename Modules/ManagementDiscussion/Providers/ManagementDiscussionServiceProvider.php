<?php

namespace Modules\ManagementDiscussion\Providers;

use Illuminate\Support\ServiceProvider;

class ManagementDiscussionServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'management_discussion');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'management_discussion');
        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'management_discussion');
    }

    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
