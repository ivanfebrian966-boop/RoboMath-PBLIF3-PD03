<?php

namespace App\Providers;

use App\Services\AiReviewQueue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        if (request()->server('HTTP_X_FORWARDED_PROTO') === 'https' || str_contains(request()->getHttpHost(), 'ngrok-free') || str_contains(request()->getHttpHost(), 'ngrok')) {
            URL::forceScheme('https');
        }

        View::composer('components.sidebar', function (ViewInstance $view): void {
            $pendingAiReviewCount = auth()->user()?->isAdmin()
                ? app(AiReviewQueue::class)->pendingCount()
                : 0;

            $view->with('pendingAiReviewCount', $pendingAiReviewCount);
        });
    }
}
