<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use App\View\Composers\SidebarComposer;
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
        // Attach SidebarComposer data to sidebar and bottom-nav components
        // every time they are rendered
        View::composer(
            ['components.sidebar', 'components.bottom-nav'],
            SidebarComposer::class
        );
    }
}
