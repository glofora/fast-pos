<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Models\User;
use App\Services\DemoDatabase;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

final class UseDemoStore
{
    public function handle(Request $request, Closure $next)
    {
        $session = $request->session();
        $id = $session->get('demo_id');
        if (!$id) {
            return $next($request);
        }

        $db = app(DemoDatabase::class);
        $path = $db->path($id);
        if ($request->routeIs('logout') || time() >= $session->get('demo_until') || !is_file($path)) {
            File::delete($path);
            $session->invalidate();
            $session->regenerateToken();

            return redirect('/demo');
        }

        abort_if($request->is('profile', 'password*', 'confirm-password', 'verify-email*', 'email/*', 'superadmin*'), 403);

        return $db->run($id, function () use ($request, $next, $session) {
            $store = Store::where('email', Store::TRAINING_EMAIL)->sole();
            // Request-only identity. Never persist demo IDs in the real login guard.
            Auth::setUser(User::withoutGlobalScopes()->where('store_id', $store->id)
                ->where('role', $session->get('demo_role'))->sole());

            $response = $next($request);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        });
    }
}
