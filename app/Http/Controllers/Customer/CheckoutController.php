<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Http\Services\Checkout\CheckoutService;
use App\Http\Services\Cart\CartService;
use App\Http\Services\Category\CategoryService;
use App\Support\CartSummary;
use App\Models\ShippingRate;
use App\Models\Order;
use App\Helpers\VietQR;
use App\Helpers\VNPay;
use Illuminate\Support\Facades\Auth; 
use Illuminate\Support\Facades\DB;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductDetail;
use Illuminate\Support\Facades\Mail; // ✅ thêm

class CheckoutController extends Controller
{
    protected $cartService;
    protected $categoryService;
    protected $checkoutService;

    public function __construct(
        CartService $cartService,
        CategoryService $categoryService,
        CheckoutService $checkoutService
    ) {
        $this->cartService     = $cartService;
        $this->categoryService = $categoryService;
        $this->checkoutService = $checkoutService;
    }

    /** Trang checkout */
    public function index()
    {
        $categories = $this->categoryService->getParent();
        $cartItems  = $this->cartService->view();

        if (!$cartItems || count($cartItems) === 0) {
            return redirect('/cart');
        }

        // Tính subtotal
        $subtotal = 0.0;
        foreach ($cartItems as $it) {
            $price = $it->productDetail->product->price_sale ?? $it->productDetail->product->price;
            $subtotal += ((float) $price) * ((int) $it->quantity);
        }

        // Tỉnh/Phí ship + tóm tắt (VAT ON)
        $shippingRates = ShippingRate::orderBy('province')->get();
        $summary       = CartSummary::make($subtotal, true);

        return view('customer.main.checkout', compact('categories', 'cartItems', 'summary', 'shippingRates'));
    }

    /** Áp dụng tỉnh vận chuyển */
    public function setShipping(Request $request)
    {
        $request->validate([
            'province' => 'required|string',
        ]);

        $rate = ShippingRate::where('province', $request->province)->first();
        if (!$rate) {
            return back()->with('ship_err', 'Province not found.');
        }

        session([
            'ship.province' => $rate->province,
            'ship.fee'      => (float) $rate->fee,
        ]);

        return back()->with('ship_ok', 'Applied shipping: ' . $rate->province);
    }

    /** Tạo đơn + điều hướng thanh toán */
    public function addOrder(Request $request)
    {
        $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
            'payment' => ['required', 'string'],
        ]);

        $message = $request->filled('message')
            ? trim(strip_tags($request->input('message')))
            : null;
        $request->merge(['message' => $message]);

        // Tạo đơn
        $result = $this->checkoutService->addOrder($request);
        if (!is_numeric($result)) {
            return back()->with('error', 'Something went wrong. Please try again!');
        }
        $orderId = (int) $result;

        // Lấy đơn vừa tạo
        $order = Order::find($orderId);
        if (!$order) {
            return back()->with('error', 'Order not found!');
        }

        switch ($request->payment) {
            case 'cod':
                // ✅ đảm bảo đã có order_details trước khi gửi mail
                $this->checkoutService->addOrderDetail($order->id);

                // ✅ gửi email xác nhận (mọi phương thức đều gửi)
                $this->sendOrderPlacedEmail($order);

                // XÓA session phí ship + coupon để lần sau về mặc định
                session()->forget(['ship.province','ship.fee','coupon','cart.coupon','coupon_code']);

                return redirect('checkout/noti')
                    ->with('notification', 'We received your purchase request. Please check your email!')
                    ->with('order_id', $orderId);

            case 'vietqr':
                // đã có trong code cũ
                $this->checkoutService->addOrderDetail($order->id);

                // ✅ gửi email xác nhận đơn (Pending) cho VietQR
                $this->sendOrderPlacedEmail($order);

                // XÓA session phí ship + coupon
                session()->forget(['ship.province','ship.fee','coupon','cart.coupon','coupon_code']);

                $qrUrl      = \App\Helpers\VietQR::generate($order->id, $order->user_fullname ?? $order->fullname, $order->total_price);
                $categories = $this->categoryService->getParent();
                return view('customer.payment.vietqr', compact('order', 'qrUrl', 'categories'));

            // 3) VNPAY (xóa phí ship khi callback thành công ở vnPayCheck)
            case 'vnpay':
                // ✅ tạo chi tiết + gửi email xác nhận ngay (giống đa số shop)
                $this->checkoutService->addOrderDetail($order->id);
                $this->sendOrderPlacedEmail($order);

                $rate      = (int) config('shop.vnd_rate', 23450);
                $amountVnd = (int) round($order->total_price * $rate);

                $data = [
                    'vnp_TxnRef'    => $order->id,
                    'vnp_OrderInfo' => "Thanh toan don hang #{$order->id}",
                    'vnp_Amount'    => $amountVnd,
                ];

                try {
                    $payUrl = \App\Helpers\VNPay::vnpay_create_payment($data);
                    return redirect()->away($payUrl);
                } catch (\Throwable $e) {
                    return back()->with('error', 'VNPay error: ' . $e->getMessage());
                }

            default:
                return back()->with('error', 'Invalid payment method!');
        }
    }

    /** VNPay callback */
    public function vnPayCheck(Request $request)
    {
        $result = $this->checkoutService->vnPayCheck($request);

        if (is_numeric($result)) {
            session()->forget(['ship.province','ship.fee','coupon','cart.coupon','coupon_code']);
            return redirect('checkout/noti')
                ->with('notification', 'You have successfully paid via VNPAY and placed your order. We will check and ship it as soon as possible')
                ->with('order_id', (int) $result);
        }

        if ($result === true) {
            session()->forget(['ship.province','ship.fee','coupon','cart.coupon','coupon_code']);
            return redirect('checkout/noti')
                ->with('notification', 'You have successfully paid via VNPAY and placed your order. We will check and ship it as soon as possible');
        } elseif ($result === false) {
            return redirect('/cart')->with('error', 'You have canceled the transaction.');
        }

        return redirect('/cart')->with('error', 'Something went wrong. Please try again!');
    }

    /** Trang thông báo sau thanh toán */
    public function noti()
    {
        session()->forget(['ship.province','ship.fee','coupon','cart.coupon','coupon_code']);
        $categories   = $this->categoryService->getParent();
        $notification = session('notification');

        return view('customer.main.noti', compact('categories', 'notification'));
    }

    /** Trang "Order Success" dùng chung cho COD & VietQR */
    public function success(Order $order)
    {
        // Chỉ cho chủ đơn xem
        abort_unless($order->user_id === Auth::id(), 403);

        $categories   = $this->categoryService->getParent();
        $notification = 'We received your purchase request. Please check your email!';

        // Tái dùng giao diện noti hiện có + truyền thêm $order để nút "View Order Details" biết id
        return view('customer.main.noti', compact('categories', 'notification', 'order'));
    }

    /** KH bấm "Tôi đã chuyển khoản" trên trang VietQR */
   // app/Http/Controllers/Customer/CheckoutController.php

public function vietqrConfirm(Request $request)
{
    $request->validate([
        'order_id' => ['required','integer']
    ]);

    $order = Order::where('id', (int)$request->order_id)
        ->where('user_id', Auth::id())
        ->firstOrFail();

    // gắn phương thức thanh toán & ghi chú
    $order->payment = 'vietqr';
    $order->message = trim(($order->message ?? '') .
        "\n[VietQR] Customer confirmed at ".now()->format('Y-m-d H:i:s'));
    $order->save();

    // ✅ gửi email bằng Service (giống COD)
    $this->checkoutService->sendMail($order);

    return redirect()->route('checkout.success', ['order' => $order->id]);
}

    public function cancelTemp(Order $order)
    {
        // Chỉ chủ đơn mới thực hiện
        if (Auth::check() && (int)$order->user_id !== (int)Auth::id()) {
            abort(403);
        }

        // Nếu đơn đã được xử lý (status > 0 theo mapping của bạn) thì không cho hủy
        if ((int)$order->status > 0) {
            return redirect('/my-account/order/'.$order->id)
                ->with('error', 'Order đã được xử lý, không thể hủy.');
        }

        DB::transaction(function () use ($order) {
            // Lấy hoặc tạo giỏ cho user hiện tại
            $cart = Cart::firstOrCreate(['user_id' => $order->user_id]);

            // Lấy chi tiết đơn (dùng quan hệ nếu có, hoặc query DB)
            $details = DB::table('order_details')->where('order_id', $order->id)->get();

            foreach ($details as $d) {
                $pdId = (int)$d->product_detail_id;
                $qty  = (int)$d->quantity;

                // 1) Hoàn lại tồn kho
                try {
                    ProductDetail::where('id', $pdId)->increment('quantity', $qty);
                } catch (\Throwable $e) { /* bỏ qua nếu khác schema */ }

                // 2) Đưa item quay lại giỏ
                $item = CartItem::where('cart_id', $cart->id)
                    ->where('product_detail_id', $pdId)
                    ->first();

                if ($item) {
                    $item->quantity += $qty;
                    $item->save();
                } else {
                    CartItem::create([
                        'cart_id'           => $cart->id,
                        'product_detail_id' => $pdId,
                        'quantity'          => $qty,
                    ]);
                }
            }

            // Xóa chi tiết đơn & đơn
            DB::table('order_details')->where('order_id', $order->id)->delete();
            $order->delete();
        });

        // Dọn session để làm lại từ đầu
        session()->forget(['ship.province', 'ship.fee', 'coupon', 'order_id', 'notification']);

        // Về thẳng checkout (lúc này giỏ đã có lại item)
        return redirect('/checkout')->with('info', 'The temporary order has been canceled and your cart has been restored for you to make adjustments.');
    }

    // =========================
    // Helper gửi email (PRIVATE)
    // =========================
    /**
     * Gửi email xác nhận đơn hàng sau khi đã có order_details.
     * - Load đủ quan hệ orderDetails -> productDetail -> product để ảnh biến thể hiển thị đúng.
     * - Dùng view: resources/views/customer/main/sendmail.blade.php
     */
    private function sendOrderPlacedEmail(Order $order): void
    {
        // load đủ quan hệ cho template
        $order->loadMissing([
            'orderDetails.productDetail.product'
        ]);

        Mail::send('customer.main.sendmail', [
            'order' => $order,
        ], function ($m) use ($order) {
            $m->to($order->user_email, $order->user_fullname)
              ->subject('Order Confirmation #'.$order->id);
        });
    }
}
