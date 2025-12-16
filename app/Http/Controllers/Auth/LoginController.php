<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->hasRole('super_admin')) {
                return redirect('/admin');
            } elseif ($user->hasRole('sales_manager')) {
                return redirect('/sales');
            } elseif ($user->hasRole('it_manager')) {
                return redirect('/manager');
            } elseif ($user->hasRole('it_support')) {
                return redirect('/support');
            }
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'remember' => 'boolean',
        ]);

        if (!Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();

        // Redirect based on role
        if ($user->hasRole('super_admin')) {
            return redirect('/admin');
        } elseif ($user->hasRole('sales_manager')) {
            return redirect('/sales');
        } elseif ($user->hasRole('it_manager')) {
            return redirect('/manager');
        } elseif ($user->hasRole('it_support')) {
            return redirect('/support');
        }

        // Default fallback
        return redirect('/admin');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
