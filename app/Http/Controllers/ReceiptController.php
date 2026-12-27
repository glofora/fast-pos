<?php

namespace App\Http\Controllers;

class ReceiptController extends Controller
{
    public function showPublicReceipt($receipt_number)
    {
        $sale = \App\Models\Sale::with(['items.product', 'items.unit', 'customer', 'store'])
            ->where('receipt_number', $receipt_number)
            ->firstOrFail();

        // Retrieve settings for the store of this sale, bypassing scope since guest user is accessing
        $settings = \App\Models\BusinessSetting::withoutGlobalScope('store')
            ->where('store_id', $sale->store_id)
            ->first();

        return response()->view('receipts.show', compact('sale', 'settings'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
