<?php

namespace App\Http\Controllers;

use App\Services\DemoDatabase;
use Illuminate\Http\Request;

final class DemoController extends Controller
{
    private const ROLES = ['admin@pos.test' => 'Admin', 'cashier@pos.test' => 'Cashier'];
    private const PASSWORD = 'FastPOS-Demo-Only-27';

    public function show()
    {
        return view('demo', ['roles' => self::ROLES, 'password' => self::PASSWORD]);
    }

    public function update(Request $request, DemoDatabase $db)
    {
        $role = self::ROLES[strtolower($request->string('email'))] ?? null;
        if (!$role || $request->input('password') !== self::PASSWORD) {
            return redirect('/demo')->withErrors(['email' => 'Use the demo email and password shown below.']);
        }

        $id = $db->create();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put(['demo_id' => $id, 'demo_until' => time() + DemoDatabase::TTL]);

        return $this->enter($request, strtolower($role));
    }

    public function switchRole(Request $request)
    {
        abort_unless($request->session()->has('demo_id'), 403);

        return $this->enter($request, session('demo_role') === 'admin' ? 'cashier' : 'admin');
    }

    private function enter(Request $request, string $role)
    {
        $request->session()->put('demo_role', $role);

        return redirect($role === 'admin' ? '/admin' : '/shift');
    }
}
