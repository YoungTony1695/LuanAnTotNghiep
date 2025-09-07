<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Services\Cart\CartService;
use App\Http\Services\Product\ProductService;
use App\Http\Services\Category\CategoryService;
use App\Support\CartSummary;
use Illuminate\Support\Facades\Session;
use App\Models\Coupon;
use Illuminate\Support\Carbon;

class CartController extends Controller
{
    protected $cartService;
    protected $productService;
    protected $categoryService;

    public function __construct(
        CartService $cartService,
        ProductService $productService,
        CategoryService $categoryService
    ) {
        $this->cartService     = $cartService;
        $this->productService  = $productService;
        $this->categoryService = $categoryService;
    }

    public function view()
    {
        // Trang GIỎ HÀNG: luôn set mode 'cart' để KHÔNG cộng VAT/Ship
        Session::put('summary.mode', 'cart');

        $categories       = $this->categoryService->getParent();
        $productBestSolds = $this->cartService->getProductBestSold();
        $cartItems        = $this->cartService->view();

        // Nếu giỏ trống: xoá ship/coupon còn tồn tại
        if (count($cartItems) === 0) {
            Session::forget('ship');
            Session::forget('coupon');
        }

        // Tính subtotal an toàn
        $subtotal = 0.0;
        foreach ($cartItems as $it) {
            $p = optional(optional($it->productDetail)->product);
            $price = (float) ($p->price_sale ?? $p->price ?? 0);
            $qty   = (int) ($it->quantity ?? 0);
            $subtotal += $price * $qty;
        }

        // ❗️CHỈNH Ở ĐÂY: KHÔNG VAT ở trang Cart
        $summary = CartSummary::make($subtotal, false);

        return view('customer.main.cart', compact(
            'cartItems',
            'categories',
            'productBestSolds',
            'summary'
        ));
    }

    // API sẵn có
    public function addCart(Request $request)    { return $this->cartService->addCart($request); }
    public function removeCart(Request $request) { return $this->cartService->removeCart($request); }
    public function updateCart(Request $request) { return $this->cartService->updateCart($request); }
    public function clearCart(Request $request)
    {
        $res = $this->cartService->clearCart($request);
        // Xoá luôn ship/coupon để không “dính” lại sau khi clear
        Session::forget('ship');
        Session::forget('coupon');
        return $res;
    }

    public function setShipping(Request $request)
    {
        $request->validate([
            'province' => 'required|string|max:191',
        ]);

        $province = trim($request->input('province'));
        Session::put('ship.province', $province);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'province' => $province], 200);
        }
        return back()->with('ship_ok', 'Shipping province applied: ' . $province);
    }

public function applyCoupon(Request $request)
{
    // Lấy code từ input 'code' hoặc 'coupon_code'
    $code = strtoupper(trim($request->input('code', $request->input('coupon_code', ''))));
    $request->merge(['code' => $code]);

    $request->validate([
        'code' => 'required|string|max:100',
    ]);

    // Tính lại subtotal giống view()
    $cartItems = $this->cartService->view();
    $subtotal  = 0.0;
    foreach ($cartItems as $it) {
        $p     = optional(optional($it->productDetail)->product);
        $price = (float) ($p->price_sale ?? $p->price ?? 0);
        $qty   = (int) ($it->quantity ?? 0);
        $subtotal += $price * $qty;
    }

    if ($subtotal <= 0) {
        Session::forget('coupon');
        return back()->with('coupon_err', 'Giỏ hàng trống, không thể áp dụng mã.');
    }

    // Tìm coupon trong DB
    $coupon = Coupon::whereRaw('UPPER(code)=?', [$code])->first();
    if (!$coupon || !$coupon->active) {
        Session::forget('coupon');
        return back()->with('coupon_err', 'Mã không tồn tại hoặc đã bị khóa.');
    }

    // Kiểm tra thời gian hiệu lực
    $now = Carbon::now();
    if (($coupon->starts_at && $now->lt($coupon->starts_at)) ||
        ($coupon->expires_at && $now->gt($coupon->expires_at))) {
        Session::forget('coupon');
        return back()->with('coupon_err', 'Mã chưa hiệu lực hoặc đã hết hạn.');
    }

    // Kiểm tra đơn tối thiểu
    if ($coupon->min_order && $subtotal < (float) $coupon->min_order) {
        Session::forget('coupon');
        return back()->with('coupon_err', 'Đơn tối thiểu để dùng mã là '.number_format($coupon->min_order).'đ.');
    }

    // Lưu session đúng cấu trúc CartSummary đang đọc
    Session::put('coupon', [
        'code'    => $coupon->code,
        'type'    => $coupon->type,                              // 'percent' | 'fixed'
        'value'   => (float) $coupon->value,                     // % hoặc số tiền
        'percent' => $coupon->type === 'percent' ? (int) $coupon->value : 0, // để tương thích view cũ
    ]);

    return back()->with('coupon_ok', 'Đã áp dụng mã '.$coupon->code);
}

public function removeCoupon(Request $request)
{
    Session::forget('coupon');

    if ($request->expectsJson()) {
        return response()->json(['ok' => true, 'message' => 'Đã gỡ mã giảm giá.']);
    }
    return back()->with('coupon_ok', 'Đã gỡ mã giảm giá.');
}

}
