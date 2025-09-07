<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ShippingRate;
use Illuminate\Http\Request;

class ShippingRateController extends Controller
{
    public function setProvince(Request $req)
    {
        $req->validate(['province' => 'required|string']);

        $province = $req->province;
        $rate = ShippingRate::where('province', $province)->first();

        if (!$rate) {
            // Nếu tỉnh không có trong bảng thì đặt phí 0 hoặc tuỳ chính sách
            session([
                'checkout.shipping_province' => $province,
                'checkout.shipping_fee'      => 0,
            ]);
            return back()->with('success', 'Selected province (no fee table available), shipping cost: 0₫.');
        }

        session([
            'checkout.shipping_province' => $province,
            'checkout.shipping_fee'      => (float) $rate->fee,
        ]);

        return back()->with('success', 'Selected province: ' . $province . ' (fee ship ' . number_format($rate->fee) . 'đ)');
    }
}
