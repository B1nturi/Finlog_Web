<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\Menu;
use App\Models\Transaction;
use App\Observers\TransactionObserver;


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
        // Share menus with the navigation view
        // Adjust 'layouts.navigation' if your blade file has a different name
        View::composer('layouts.navigation', function ($view) {
            // Get only parent menus, along with their children
            $menus = Menu::whereNull('parent_id')
                ->with('children')
                ->orderBy('order')
                ->get();

            $view->with('menus', $menus);
        });

        Transaction::observe(TransactionObserver::class);
    }
}
