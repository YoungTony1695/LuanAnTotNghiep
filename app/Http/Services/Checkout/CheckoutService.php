<?php

namespace App\Http\Services\Checkout;

use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

use App\Models\CartItem;
use App\Models\OrderDetail;
use App\Models\ProductDetail;
use App\Models\Order;
use App\Models\Product;
use App\Helpers\VNPay;

class CheckoutService
{
    /**
     * Tạo đơn + snapshot giỏ hàng + điều hướng theo phương thức thanh toán.
     */
    public function addOrder($request)
{
    $data = $request->all();
    $data['user_id'] = Auth::id();

    // ---- DISCOUNT (% lưu trong orders.discount)
    $coupon = Session::get('coupon'); // ['type'=>'percent','value'=>15]
    if ($coupon && ($coupon['type'] ?? 'percent') === 'percent') {
        $data['discount'] = (int) ($coupon['value'] ?? 0);
    } else {
        $data['discount'] = (int) ($data['discount'] ?? 0);
    }

    // ---- SHIPPING (đã chọn ở checkout, lưu vào đơn)
    $data['shipping_province'] = Session::get('ship.province', null);
    $data['shipping_fee']      = (float) Session::get('ship.fee', 0);

    // ---- MESSAGE (ghi chú đơn hàng)
    $data['message'] = $request->filled('message')
        ? trim(strip_tags($request->input('message')))
        : null;

    // ---- CHỤP SNAPSHOT GIỎ HÀNG & TÍNH TỔNG
    [$itemsSnapshot, $subTotal] = $this->buildCartSnapshot();

    $discountAmount = round($subTotal * ($data['discount'] ?? 0) / 100, 2);
    $taxBase        = max($subTotal - $discountAmount, 0);
    $vat            = round($taxBase * 0.10, 2);
    $total          = $taxBase + $vat + (float) $data['shipping_fee'];
    $data['total_price'] = $total; // luôn lấy tổng server-side

    // ---- TẠO ĐƠN
    $order = Order::create($data);

    // ---- LƯU SNAPSHOT THEO order_id (để tạo chi tiết sau)
    $this->storeSnapshot($order->id, $itemsSnapshot);

    // ---- PHÂN NHÁNH THANH TOÁN
    $payment = $data['payment'] ?? '';

    // 1) COD: tạo chi tiết ngay
    if ($payment === 'cod') {
        $this->addOrderDetailFromSnapshot($order->id, $itemsSnapshot);
        $this->sendMail($order);
        return (int) $order->id;
    }

    // 2) VIETQR: trả về order_id để Controller render trang QR
    if ($payment === 'vietqr') {
        // KHÔNG redirect ở đây, để Controller hiển thị QR
        // Có thể tạo chi tiết ngay hoặc chờ confirm rồi tạo – hiện đang chờ.
        return (int) $order->id;
    }

    // 3) VNPAY: redirect sang cổng VNPAY, callback sẽ tạo chi tiết
    if ($payment === 'vnpay') {
        $payload = [
            'vnp_TxnRef'    => $order->id,
            'vnp_OrderInfo' => 'Order Payment No.' . $order->id,
            'vnp_Amount'    => $order->total_price * 23450, // USD->VND nếu bạn đang dùng USD
        ];
        $data_url = VNPay::vnpay_create_payment($payload);
        Redirect::to($data_url)->send();
        return null; // callback xử lý ở vnPayCheck()
    }

    // (Tùy chọn) PayPal cũ – giờ view không dùng nữa
    if ($payment === 'paypal') {
        Redirect::to('/process-transaction')->with(['order' => $order])->send();
        return null;
    }

    // Payment không hợp lệ
    return null;
}


    /**
     * Tạo OrderDetail từ giỏ hiện tại (giữ tương thích),
     * nếu giỏ rỗng thì fallback sang snapshot.
     */
    public function addOrderDetail($order_id)
    {
        // Idempotent: nếu đã có chi tiết -> bỏ qua
        if (OrderDetail::where('order_id', $order_id)->exists()) {
            return true;
        }

        // Thử lấy từ giỏ hàng hiện tại
        $cartItems = optional(Auth::user()->cart)->cartItems;
        if ($cartItems && $cartItems->count() > 0) {
            $items = [];
            foreach ($cartItems as $cartItem) {
                $product   = $cartItem->productDetail->product;
                $unitPrice = $product->price_sale ?? $product->price;
                $items[] = [
                    'product_detail_id' => $cartItem->product_detail_id,
                    'quantity'          => (int) $cartItem->quantity,
                    'unit_price'        => (float) $unitPrice,
                ];
            }
            return $this->addOrderDetailFromSnapshot($order_id, $items, /*removeCart=*/true);
        }

        // Fallback: dùng snapshot nếu giỏ rỗng
        $snapshot = $this->pullSnapshot($order_id);
        if ($snapshot) {
            return $this->addOrderDetailFromSnapshot($order_id, $snapshot, /*removeCart=*/true);
        }

        // Không có nguồn dữ liệu để tạo chi tiết
        return false;
    }

    /**
     * VNPay callback: tạo OrderDetail từ snapshot nếu cần.
     */
   public function vnPayCheck($request)
{
    $vnp_ResponseCode = $request->get('vnp_ResponseCode');
    $vnp_TxnRef       = (int) $request->get('vnp_TxnRef');

    if ($vnp_ResponseCode === null) {
        return false;
    }

    if ($vnp_ResponseCode === '00') {
        // Tạo order details (idempotent + snapshot fallback)
        $this->addOrderDetail($vnp_TxnRef);

        // Gắn phương thức thanh toán, KHÔNG đánh dấu paid, KHÔNG đổi status
        if ($order = Order::find($vnp_TxnRef)) {
            $order->payment = 'vnpay';
            $order->message = trim(($order->message ?? '') .
                "\n[VNPAY] The customer has completed the payment and is waiting for admin confirmation (" . now()->format('Y-m-d H:i:s') . ')');
            $order->save();

            // Gửi mail xác nhận đặt hàng
            $this->sendMail($order);
        }

        // Trả về id để controller redirect về trang noti/success
        return $vnp_TxnRef;
    }

    // KH huỷ/thất bại -> xoá đơn pending + dọn snapshot
    Order::where('id', $vnp_TxnRef)->delete();
    $this->forgetSnapshot($vnp_TxnRef);

    return false;
}


    /**
     * Gửi mail đơn hàng.
     */
    public function sendMail($order)
    {
        $email_to = $order->user_email;

        Mail::send('customer.main.sendmail', compact('order'), function ($message) use ($email_to) {
            $message->from(env('MAIL_USERNAME'), 'Perfetto Vn');
            $message->to($email_to);
            $message->subject('Order Notification');
        });
    }

    /* ===================== Helpers (private) ===================== */

    /**
     * Chụp snapshot giỏ hàng tại thời điểm checkout.
     * @return array{0: array<int, array>, 1: float} [items, subTotal]
     */
    private function buildCartSnapshot(): array
    {
        $items    = [];
        $subTotal = 0.0;

        $cartItems = optional(Auth::user()->cart)->cartItems;
        if ($cartItems && $cartItems->count() > 0) {
            foreach ($cartItems as $cartItem) {
                $product   = $cartItem->productDetail->product;
                $unitPrice = $product->price_sale ?? $product->price;
                $qty       = (int) $cartItem->quantity;

                $items[] = [
                    'product_detail_id' => $cartItem->product_detail_id,
                    'quantity'          => $qty,
                    'unit_price'        => (float) $unitPrice,
                ];

                $subTotal += $qty * (float) $unitPrice;
            }
        }

        return [$items, (float) $subTotal];
    }

    /**
     * Lưu snapshot vào Cache + Session (dự phòng).
     */
    private function storeSnapshot(int $orderId, array $items): void
    {
        Cache::put($this->snapshotKey($orderId), $items, now()->addHours(2));
        Session::put($this->snapshotKey($orderId), $items);
    }

    /**
     * Lấy snapshot (xóa luôn Cache/Session sau khi dùng).
     */
    private function pullSnapshot(int $orderId): ?array
    {
        $key   = $this->snapshotKey($orderId);
        $items = Cache::pull($key);

        if (!$items) {
            $items = Session::pull($key);
        }

        return $items ?: null;
    }

    /**
     * Xóa snapshot khi không cần nữa.
     */
    private function forgetSnapshot(int $orderId): void
    {
        $key = $this->snapshotKey($orderId);
        Cache::forget($key);
        Session::forget($key);
    }

    private function snapshotKey(int $orderId): string
    {
        return 'order_snapshot_' . $orderId;
    }

    /**
     * Tạo OrderDetail từ mảng snapshot chuẩn hóa.
     * @param array<int, array{product_detail_id:int,quantity:int,unit_price:float}> $items
     * @param bool $removeCart  Có cố gắng xóa các item tương ứng khỏi giỏ không
     */
    private function addOrderDetailFromSnapshot(int $orderId, array $items, bool $removeCart = true): bool
    {
        // Idempotent: nếu đã có chi tiết -> bỏ qua
        if (OrderDetail::where('order_id', $orderId)->exists()) {
            $this->forgetSnapshot($orderId);
            return true;
        }

        DB::transaction(function () use ($orderId, $items, $removeCart) {
            foreach ($items as $it) {
                $qty       = (int) ($it['quantity'] ?? 0);
                $unitPrice = (float) ($it['unit_price'] ?? 0);
                $pDetailId = (int) ($it['product_detail_id'] ?? 0);

                if ($qty <= 0 || $pDetailId <= 0) {
                    continue;
                }

                OrderDetail::create([
                    'order_id'          => $orderId,
                    'product_detail_id' => $pDetailId,
                    'quantity'          => $qty,
                    'unit_price'        => $unitPrice,
                    'amount'            => $qty * $unitPrice,
                ]);

                // Trừ tồn
                if ($productDetail = ProductDetail::find($pDetailId)) {
                    $productDetail->quantity = max(0, (int) $productDetail->quantity - $qty);
                    $productDetail->save();
                    Product::updateQty($productDetail->product_id);
                }

                // Gỡ khỏi giỏ (nếu còn)
                if ($removeCart && Auth::check() && optional(Auth::user()->cart)->cartItems) {
                    CartItem::whereHas('cart', function ($q) {
                        $q->where('user_id', Auth::id());
                    })->where('product_detail_id', $pDetailId)->delete();
                }
            }
        });

        // Dọn snapshot sau khi đã dùng
        $this->forgetSnapshot($orderId);

        return true;
    }
}
