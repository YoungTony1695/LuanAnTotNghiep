<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class EnsureUserIsAdmin
{
    public function handle($request, Closure $next)
    {
        $user = Auth::guard('admin')->user();

        // Cho phép vào admin nếu:
        // - Có đăng nhập
        // - level = 0 (Admin) hoặc level = 1 (Employee)
        // - active = 0 (đang hoạt động)
        if (
            !$user ||
            !in_array((int)($user->level ?? -1), [0, 1]) ||
            (int)($user->active ?? 1) !== 0
        ) {
            return redirect()->route('admin.login')
                ->with('error', 'The account does not have Admin privileges or has been locked.');
        }

        return $next($request);
    }
}
