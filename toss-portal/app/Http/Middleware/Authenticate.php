<?php

namespace App\Http\Middleware;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Support\Facades\Auth;

class Authenticate extends Middleware
{
    protected function authenticate($request, array $guards)
    {
        parent::authenticate($request, $guards);

        if (! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->flash('errors', (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['email' => __('messages.account_disabled')])));

            throw new AuthenticationException('Unauthenticated.', $guards, $this->redirectTo($request));
        }
    }

    protected function redirectTo($request): ?string
    {
        return $request->expectsJson() ? null : route('login');
    }
}
