<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A disposable simulation. Never authenticate a demo identity with the web guard. */
final class DemoController extends Controller
{
    public const ROLES = ['admin@pos.test' => 'Admin', 'cashier@pos.test' => 'Cashier'];
    public const PASSWORD = 'FastPOS-Demo-Only-27';

    private const PRODUCTS = [
        ['Apples', 80], ['Bananas', 40], ['Whole milk', 55],
        ['Brown bread', 45], ['Basmati rice', 110], ['Tea', 95],
    ];
    private const CUSTOMERS = ['Walk-in', 'Maya', 'Arun'];

    private function state(Request $request): array
    {
        $demo = $request->session()->get('demo');
        if ($demo && $demo['expires'] <= now()->timestamp) {
            $request->session()->forget('demo');
            return [];
        }

        return $demo ?? [];
    }

    public function show(Request $request)
    {
        return response()->view('demo', [
            'demo' => $this->state($request),
            'products' => self::PRODUCTS,
            'customers' => self::CUSTOMERS,
            'roles' => self::ROLES,
            'password' => self::PASSWORD,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $demo = $this->state($request);
        $action = $request->input('action');
        $back = redirect('/demo');

        if ($action === 'login') {
            $email = strtolower($request->string('email')->trim()->toString());
            if (!isset(self::ROLES[$email]) || $request->input('password') !== self::PASSWORD) {
                return $back->with('demoMessage', 'Use one of the demo logins shown below.');
            }
            $request->session()->regenerate();
            $demo = $demo ?: [
                'expires' => now()->addMinutes(30)->timestamp,
                'stock' => [18, 12, 8, 5, 14, 9],
                'open' => false,
                'cash' => 0,
                'sales' => [['Maya', 160, 'Cash'], ['Arun', 95, 'Card']],
            ];
            $demo['role'] = self::ROLES[$email];
        } elseif (!$demo) {
            return $back->with('demoMessage', 'Your demo ended. Sign in to start again.');
        } elseif ($action === 'exit') {
            $request->session()->forget('demo');
            return $back;
        } elseif ($action === 'switch') {
            $demo['role'] = $demo['role'] === 'Admin' ? 'Cashier' : 'Admin';
        } elseif ($action === 'restock') {
            abort_unless($demo['role'] === 'Admin', 403);
            $data = $request->validate(['product' => 'required|integer|between:0,5']);
            $demo['stock'][(int) $data['product']] += 10;
        } elseif ($action === 'open' && !$demo['open']) {
            $demo['open'] = true;
            $demo['cash'] = 0;
        } elseif ($action === 'close' && $demo['open']) {
            $demo['open'] = false;
            $back->with('demoMessage', 'Shift closed. Cash sales ₹'.$demo['cash'].'.');
        } elseif ($action === 'checkout' && $demo['open']) {
            $data = $request->validate([
                'customer' => ['required', 'string', Rule::in(self::CUSTOMERS)],
                'payment' => ['required', 'string', Rule::in(['Cash', 'Card', 'UPI'])],
                'qty' => 'required|array|max:6',
                'qty.*' => 'required|integer|between:0,999',
            ]);
            $total = 0;
            foreach (self::PRODUCTS as $i => [$name, $price]) {
                $qty = (int) ($data['qty'][$i] ?? 0);
                if ($qty > $demo['stock'][$i]) {
                    return $back->with('demoMessage', 'Insufficient stock for '.$name.'.');
                }
                $demo['stock'][$i] -= $qty;
                $total += $qty * $price;
            }
            if (!$total || count($demo['sales']) >= 30) {
                return $back->with('demoMessage', $total ? 'Demo full. End the demo to reset.' : 'Select at least one product.');
            }
            if ($data['payment'] === 'Cash') {
                $demo['cash'] += $total;
            }
            array_unshift($demo['sales'], [$data['customer'], $total, $data['payment']]);
            $back->with('demoMessage', 'Sample sale recorded for ₹'.$total.'. No money was charged.');
        } else {
            abort(422);
        }

        $request->session()->put('demo', $demo);

        return $back;
    }
}
