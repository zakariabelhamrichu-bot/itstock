<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        if (!Auth::check()) {
            return redirect()->route('filament.sales.auth.login');
        }

        if (!Auth::user()->hasRole($role)) {
            abort(403, 'Access denied.');
        }

        return $next($request);
    }
}
