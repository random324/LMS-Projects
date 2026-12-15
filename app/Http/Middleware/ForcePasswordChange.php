<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->must_change_password) {
            if (!$request->routeIs('profil.*') && !$request->routeIs('logout')) {
                return redirect()->route('profil.index')
                    ->with('warning', 'Anda wajib mengganti password awal sebelum mengakses menu lainnya.');
            }
        }

        return $next($request);
    }
}