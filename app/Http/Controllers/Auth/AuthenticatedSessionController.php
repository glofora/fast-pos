<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Response;
use App\Support\FastPosInfo;

class AuthenticatedSessionController extends Controller
{
    public function home(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (!$user) {
            return $this->create($request);
        }

        return redirect()->route(match ($user->role) {
            'superadmin' => 'superadmin.dashboard',
            'admin' => 'admin.dashboard',
            default => 'shift.index',
        });
    }

    public function create(Request $request): Response
    {
        $headers = [
            'Link' => '</llms.txt>; rel="alternate"; type="text/markdown", </.well-known/mcp/server-card.json>; rel="service-desc"; type="application/json"',
            'Vary' => 'Accept, Cookie',
            'Cache-Control' => 'private, no-store',
        ];
        if ($request->prefers(['text/html', 'text/markdown']) === 'text/markdown') {
            return response(FastPosInfo::markdown(), 200, $headers)
                ->header('Content-Type', 'text/markdown; charset=utf-8');
        }

        $num1 = rand(2, 9);
        $num2 = rand(2, 9);
        session(['login_captcha' => $num1 + $num2]);
        session(['login_captcha_question' => "What is {$num1} + {$num2}?"]);

        return response()->view('auth.login', [], 200, $headers);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
