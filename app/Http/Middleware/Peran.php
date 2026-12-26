<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Peran
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if ($user->role !== $role) {
            return redirect('/');
        }
        if ($role === 'member' && ! $user->profile?->onboarded_at && ! $request->routeIs('kenalan*')) {
            return redirect()->route('kenalan');
        }

        return $next($request);
    }
}
