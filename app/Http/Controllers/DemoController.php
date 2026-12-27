<?php

namespace App\Http\Controllers;

use App\Support\DemoCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A disposable simulation. Never authenticate a demo identity with the web guard. */
final class DemoController extends Controller
{
    public const ROLES = ['admin@pos.test' => 'Admin', 'cashier@pos.test' => 'Cashier'];
    public const PASSWORD = 'FastPOS-Demo-Only-27';

    private function sampleStore(): array
    {
        $demo = [
            'expires' => now()->addMinutes(30)->timestamp,
            'stock' => array_column(DemoCatalog::PRODUCTS, 3),
            'open' => false,
            'cash' => 0,
            'sales' => [],
            'purchases' => [],
            'shifts' => [],
        ];
        foreach (DemoCatalog::PRODUCTS as $id => $product) {
            $demo['purchases'][] = [$id, $product[3]];
        }

        foreach (DemoCatalog::SHIFTS as $orders) {
            $demo['shifts'][] = ['sales' => 0, 'revenue' => 0, 'cash' => 0];
            foreach ($orders as $index => [$customer, $product, $qty]) {
                $demo['stock'][$product] -= $qty;
                $this->recordSale($demo, DemoCatalog::CUSTOMERS[$customer], $qty * DemoCatalog::PRODUCTS[$product][1],
                    ['Cash', 'Card', 'UPI', 'Cash'][$index]);
            }
        }

        return $demo;
    }

    private function recordSale(array &$demo, string $customer, int $total, string $payment): void
    {
        $index = array_key_last($demo['shifts']);
        $demo['shifts'][$index]['sales']++;
        $demo['shifts'][$index]['revenue'] += $total;
        if ($payment === 'Cash') {
            $demo['shifts'][$index]['cash'] += $total;
        }
        array_unshift($demo['sales'], [$customer, $total, $payment, $index + 1]);
    }

    private function state(Request $request): array
    {
        $demo = $request->session()->get('demo');
        if ($demo && (!isset($demo['shifts']) || $demo['expires'] <= now()->timestamp)) {
            $request->session()->forget('demo');
            return [];
        }

        return $demo ?? [];
    }

    public function show(Request $request)
    {
        return response()->view('demo', [
            'demo' => $this->state($request),
            'products' => DemoCatalog::PRODUCTS,
            'customers' => DemoCatalog::CUSTOMERS,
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
            $demo = $demo ?: $this->sampleStore();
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
            $data = $request->validate(['product' => ['required', 'integer', Rule::in(array_keys(DemoCatalog::PRODUCTS))]]);
            if (count($demo['purchases']) >= 54) {
                return $back->with('demoMessage', 'Purchase limit reached. End the demo to reset.');
            }
            $id = (int) $data['product'];
            $demo['stock'][$id] += 10;
            array_unshift($demo['purchases'], [$id, 10]);
            $back->with('demoMessage', 'Purchased 10 units of '.DemoCatalog::PRODUCTS[$id][0].'.');
        } elseif ($action === 'open' && !$demo['open']) {
            if (count($demo['shifts']) >= 36) {
                return $back->with('demoMessage', 'Shift limit reached. End the demo to reset.');
            }
            $demo['shifts'][] = ['sales' => 0, 'revenue' => 0, 'cash' => 0];
            $demo['open'] = true;
            $demo['cash'] = 0;
        } elseif ($action === 'close' && $demo['open']) {
            $demo['open'] = false;
            $back->with('demoMessage', 'Shift closed. Cash sales ₹'.$demo['cash'].'.');
        } elseif ($action === 'checkout' && $demo['open']) {
            $data = $request->validate([
                'customer' => ['required', 'string', Rule::in(DemoCatalog::CUSTOMERS)],
                'payment' => ['required', 'string', Rule::in(['Cash', 'Card', 'UPI'])],
                'qty' => 'required|array|max:'.count(DemoCatalog::PRODUCTS),
                'qty.*' => 'required|integer|between:0,999',
            ]);
            $total = 0;
            foreach (DemoCatalog::PRODUCTS as $i => [$name, $price]) {
                $qty = (int) ($data['qty'][$i] ?? 0);
                if ($qty > $demo['stock'][$i]) {
                    return $back->with('demoMessage', 'Insufficient stock for '.$name.'.');
                }
                $demo['stock'][$i] -= $qty;
                $total += $qty * $price;
            }
            if (!$total || count($demo['sales']) >= 54) {
                return $back->with('demoMessage', $total ? 'Demo full. End the demo to reset.' : 'Select at least one product.');
            }
            if ($data['payment'] === 'Cash') {
                $demo['cash'] += $total;
            }
            $this->recordSale($demo, $data['customer'], $total, $data['payment']);
            $back->with('demoMessage', 'Sample sale recorded for ₹'.$total.'. No money was charged.');
        } else {
            abort(422);
        }

        $request->session()->put('demo', $demo);

        return $back;
    }
}
