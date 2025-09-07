<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * Với API: KHÔNG redirect, để trả JSON 401.
     * Với web: giữ hành vi cũ (admin → admin.login, còn lại → login).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        // API thì không redirect
        if ($request->is('api/*') || $request->expectsJson()) {
            return null;
        }

        // Web (browser)
        return $request->is('admin/*') ? route('admin.login') : route('login');
    }
}
