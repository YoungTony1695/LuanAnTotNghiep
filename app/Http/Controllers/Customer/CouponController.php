<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Coupon;

class CouponController extends Controller
{
    public function apply(Request $request)
    {
        // ví dụ xử lý đơn giản – có thể chỉnh theo giỏ hàng của bạn
        $code = trim($request->input('code'));

        $coupon = Coupon::where('code', $code)
            ->where('active', 1)
            ->where(function ($q) { $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()); })
            ->where(function ($q) { $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()); })
            ->first();

        if (!$coupon) {
            return back()->withErrors(['code' => 'Mã không hợp lệ hoặc đã hết hạn']);
        }

        // Lưu coupon vào session (bạn thay bằng logic tính giảm giá của dự án)
        session(['coupon' => [
            'code' => $coupon->code,
            'type' => $coupon->type,      // 'percent' hoặc 'fixed'
            'value'=> $coupon->value,
        ]]);

        return back()->with('success', 'Đã áp dụng mã giảm giá');
    }

    public function remove()
    {
        session()->forget('coupon');
        return back()->with('success', 'Đã gỡ mã giảm giá');
    }
}
