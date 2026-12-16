<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            URL::forceScheme('https');
        }

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $view->with(
                'unreadNotifications',
                $user ? $user->unreadNotifications()->latest()->limit(5)->get() : collect()
            )->with('unreadNotificationCount', $user ? $user->unreadNotifications()->count() : 0)
                ->with('pendingSignedLetterCount', $user?->isCoordinator()
                    ? \App\Models\LetterDocument::where('document_kind', 'issued_letter')->where('review_status', 'pending')->count()
                    : 0);
        });
    }
}
