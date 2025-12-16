<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectByRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Continue with the request first
        $response = $next($request);

        // Only redirect after successful authentication and if user is logged in
        if (Auth::check() && Auth::user()) {
            $user = Auth::user();

            // Check if user is already authenticated and this is a dashboard/main page
            $path = $request->path();
            $isDashboard = in_array($path, ['admin', 'sales', 'manager', 'support']);

            // Only redirect if user has a different role than the current panel they're viewing
            if ($isDashboard) {
                $currentPanel = $path;

                $targetPanel = null;
                if ($user->hasRole('super_admin') && $currentPanel !== 'admin') {
                    $targetPanel = '/admin';
                } elseif ($user->hasRole('sales_manager') && $currentPanel !== 'sales') {
                    $targetPanel = '/sales';
                } elseif ($user->hasRole('it_manager') && $currentPanel !== 'manager') {
                    $targetPanel = '/manager';
                } elseif ($user->hasRole('it_support') && $currentPanel !== 'support') {
                    $targetPanel = '/support';
                }

                if ($targetPanel) {
                    return redirect($targetPanel);
                }
            }
        }

        return $response;
    }

    /**
     * Check if current route is a login page or main dashboard
     */
    private function isLoginOrDashboardRoute(Request $request): bool
    {
        $path = $request->path();
        $method = $request->method();

        // For GET requests, check if it's a login or dashboard page
        if ($method === 'GET') {
            // Check for login paths
            if (str_contains($path, 'login') || str_contains($path, 'auth/login')) {
                return true;
            }

            // Check for main dashboard paths (empty or /)
            if ($path === '/' || $path === '') {
                return true;
            }

            // Check for Filament panel root paths
            $filamentRoots = ['admin', 'sales', 'manager', 'support'];
            foreach ($filamentRoots as $root) {
                if ($path === $root) {
                    return true;
                }
            }
        }

        return false;
    }
}
