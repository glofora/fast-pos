<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A disposable simulation. Never authenticate a demo identity with the web guard. */
final class DemoController extends Controller
{
    public const ROLES = ['admin@pos.test' => 'Admin', 'cashier@pos.test' => 'Cashier'];
    public const PASSWORD = 'FastPOS-Demo-Only-27';

    // Name, retail price, category, opening delivery, cost per unit (INR).
    private const PRODUCTS = [
        ['Apples', 80, 'Produce', 20, 54],
        ['Bananas', 40, 'Produce', 15, 26],
        ['Whole milk', 55, 'Dairy', 12, 45],
        ['Brown bread', 45, 'Bakery', 7, 30],
        ['Basmati rice', 110, 'Pantry', 16, 84],
        ['Tea', 95, 'Drinks', 10, 65],
        ['Tomatoes', 35, 'Produce', 21, 23],
        ['Carrots', 60, 'Produce', 14, 41],
        ['Curd', 35, 'Dairy', 19, 24],
        ['Paneer', 125, 'Dairy', 10, 98],
        ['Butter', 65, 'Dairy', 8, 51],
        ['Croissant', 70, 'Bakery', 12, 42],
        ['Milk buns', 30, 'Bakery', 18, 20],
        ['Banana cake', 90, 'Bakery', 9, 59],
        ['Red lentils', 120, 'Pantry', 21, 89],
        ['Sunflower oil', 155, 'Pantry', 17, 121],
        ['Wheat flour', 65, 'Pantry', 20, 47],
        ['Orange juice', 85, 'Drinks', 18, 58],
        ['Filter coffee', 145, 'Drinks', 12, 108],
        ['Sparkling water', 40, 'Drinks', 30, 25],
        ['Salted peanuts', 50, 'Snacks', 20, 32],
        ['Potato chips', 25, 'Snacks', 32, 16],
        ['Oat cookies', 75, 'Snacks', 14, 52],
        ['Trail mix', 130, 'Snacks', 10, 92],
    ];

    private const CUSTOMERS = [
        'Walk-in', 'Maya', 'Arun', 'Leela', 'Dev', 'Nisha', 'Ravi',
        'Anjali', 'Ishan', 'Sara', 'Neha', 'Kabir', 'Asha',
    ];

    private function sampleStore(): array
    {
        $demo = [
            'expires' => now()->addMinutes(30)->timestamp,
            'stock' => array_column(self::PRODUCTS, 3),
            'open' => false,
            'cash' => 0,
            'sales' => [],
            'purchases' => [],
            'shifts' => [],
        ];
        foreach (self::PRODUCTS as $id => $product) {
            $demo['purchases'][] = [$id, $product[3]];
        }

        // Each row is one closed shift. Each sale uses a customer, product and quantity.
        $history = [
            [[1, 0, 2], [2, 5, 1], [3, 12, 3], [4, 15, 1]],
            [[5, 2, 4], [6, 7, 2], [7, 18, 1], [8, 21, 4]],
            [[9, 4, 2], [10, 3, 2], [11, 9, 1], [12, 20, 3]],
            [[0, 1, 3], [2, 13, 1], [5, 16, 2], [6, 10, 2]],
            [[7, 8, 2], [8, 11, 3], [9, 22, 2], [10, 17, 1]],
            [[11, 14, 1], [12, 23, 2], [0, 19, 3], [3, 6, 4]],
        ];
        foreach ($history as $orders) {
            $demo['shifts'][] = ['sales' => 0, 'revenue' => 0, 'cash' => 0];
            foreach ($orders as $index => [$customer, $product, $qty]) {
                $demo['stock'][$product] -= $qty;
                $this->recordSale($demo, self::CUSTOMERS[$customer], $qty * self::PRODUCTS[$product][1],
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
            $data = $request->validate(['product' => ['required', 'integer', Rule::in(array_keys(self::PRODUCTS))]]);
            if (count($demo['purchases']) >= 54) {
                return $back->with('demoMessage', 'Purchase limit reached. End the demo to reset.');
            }
            $id = (int) $data['product'];
            $demo['stock'][$id] += 10;
            array_unshift($demo['purchases'], [$id, 10]);
            $back->with('demoMessage', 'Purchased 10 units of '.self::PRODUCTS[$id][0].'.');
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
                'customer' => ['required', 'string', Rule::in(self::CUSTOMERS)],
                'payment' => ['required', 'string', Rule::in(['Cash', 'Card', 'UPI'])],
                'qty' => 'required|array|max:'.count(self::PRODUCTS),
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
