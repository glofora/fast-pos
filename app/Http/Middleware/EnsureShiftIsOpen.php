<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureShiftIsOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();
        // Admins bypass shift requirement
        if ($user && $user->role === 'admin') {
            return $next($request);
        }

        // Cashiers must have an open shift to access POS
        if (!$user || !$user->activeShift()) {
            return redirect()->route('shift.index')
                ->with('warning', 'You must open a shift before accessing the POS.');
        }

        return $next($request);
    }
}
