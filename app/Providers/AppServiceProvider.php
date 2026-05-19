<?php

namespace App\Providers;

use App\Http\Responses\CustomLoginResponse;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->booted(function () {
            $this->app->singleton(LoginResponse::class, CustomLoginResponse::class);
        });

        \Illuminate\Pagination\Paginator::useTailwind();

        \Illuminate\Support\Facades\View::composer('admin.layouts.admin', function ($view) {
            $view->with([
                'pendingCount' => \App\Models\Order::where('status', 'pending')->count(),
                'unreadCount'  => \App\Models\ContactForm::where('is_read', false)->count(),
            ]);
        });
    }
}
