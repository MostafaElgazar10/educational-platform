<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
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
        View::composer('components.navbar', function ($view): void {
            $user = auth()->user();
            $adminNotifications = collect();
            $adminUnreadNotificationsCount = 0;

            if ($user?->role === 'admin' && $user->is_active) {
                $adminNotifications = $user->notifications()
                    ->latest()
                    ->limit(5)
                    ->get();
                $adminUnreadNotificationsCount = $user->unreadNotifications()->count();
            }

            $view->with(compact(
                'adminNotifications',
                'adminUnreadNotificationsCount',
            ));
        });
    }
}
