<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Enforces active status and Victoria masterlist eligibility on protected pages. */
class EnsureAccountActive
{
    /** Let the request through only if the account is still active. */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        $notOnMasterlist = $user
            && $user->role === 'citizen'
            && ! $user->is_victoria_masterlist;
        $canViewSuspensionNotice = $user
            && $user->role === 'citizen'
            && $user->status === \App\Models\User::STATUS_SUSPENDED
            && $user->is_victoria_masterlist
            && $request->routeIs('concerns.create', 'concerns.preview', 'concerns.store');

        if ($user && ($user->status !== 'active' || ! $user->is_active || $notOnMasterlist) && ! $canViewSuspensionNotice) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($notOnMasterlist) {
                return redirect()->route('login')->withErrors([
                    'email' => 'This account is not on the Victoria citizen masterlist. Please contact the Municipal Hall.',
                ]);
            }

            return redirect()->route('login')->withErrors(['email' => 'This account is not active. Please contact the Municipal Hall.']);
        }

        return $next($request);
    }
}
