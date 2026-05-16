<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponse::class, CustomLoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useTailwind();

        \Illuminate\Support\Facades\View::composer('admin.layouts.admin', function ($view) {
            $view->with([
                'pendingCount' => \App\Models\Order::where('status', 'pending')->count(),
                'unreadCount'  => \App\Models\ContactForm::where('is_read', false)->count(),
            ]);
        });
    }
}
