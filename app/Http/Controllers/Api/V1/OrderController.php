<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\{Order, OrderDetail, Cart, CartItem, ProductDetail};

class OrderController extends Controller
{
    public function store(Request $r)
    {
        // Require login via Sanctum
        $user = $r->user();

        // Validate input
        $data = $r->validate([
            'address'         => 'required|string|max:255',
            'payment_method'  => 'required|in:cod,vnpay,paypal',
            'note'            => 'nullable|string|max:500',

            // Các field override tuỳ chọn (nếu cần)
            'user_phonenumber'=> 'nullable|string|max:50',
            'user_country'    => 'nullable|string|max:100',
            'user_province'   => 'nullable|string|max:100',
            'user_postcode'   => 'nullable|string|max:20',
            'shipping_fee'    => 'nullable|numeric|min:0',
        ]);

        // Lấy/khởi tạo giỏ của user
        $cart  = Cart::firstOrCreate(['user_id' => $user->id]);
        $items = CartItem::where('cart_id', $cart->id)->get();

        if ($items->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 422);
        }

        try {
            $order = DB::transaction(function () use ($user, $data, $cart, $items) {
                // Tính tổng
                $total = 0;

                // Tạo order trước (set tạm total_price = 0)
                $order = Order::create([
                    'user_id'           => $user->id,
                    'user_fullname'     => $user->fullname, // CHỈNH: fullname
                    'user_email'        => $user->email,
                    'user_phonenumber'  => $data['user_phonenumber'] ?? $user->phonenumber ?? null,
                    'user_country'      => $data['user_country']     ?? $user->country     ?? null,
                    'user_province'     => $data['user_province']    ?? ($user->province ?? null),
                    'user_address'      => $data['address'],
                    'user_postcode'     => $data['user_postcode']    ?? ($user->postcode ?? null),

                    'payment'           => $data['payment_method'],
                    'status'            => 0, // pending
                    'message'           => $data['note'] ?? null,

                    'shipping_fee'      => (float)($data['shipping_fee'] ?? 0),
                    'total_price'       => 0,
                ]);

                foreach ($items as $it) {
                    $pd = ProductDetail::with('product')->findOrFail($it->product_detail_id);

                    // Kiểm tra kho
                    if ((int)$pd->quantity < (int)$it->quantity) {
                        throw new \RuntimeException("Out of stock for variant #{$pd->id}");
                    }

                    // Lấy giá từ products: ưu tiên price_sale nếu >0
                    $p    = $pd->product;
                    $unit = ($p->price_sale ?? 0) > 0 ? (float)$p->price_sale : (float)$p->price;

                    $amount = $unit * (int)$it->quantity;
                    $total += $amount;

                    OrderDetail::create([
                        'order_id'          => $order->id,
                        'product_detail_id' => $pd->id,
                        'quantity'          => (int)$it->quantity,
                        'unit_price'        => $unit,
                        'amount'            => $amount,
                    ]);

                    // Trừ kho biến thể
                    $pd->decrement('quantity', (int)$it->quantity);
                }

                // Cộng phí ship (nếu có)
                $grandTotal = $total + (float)($order->shipping_fee ?? 0);
                $order->update(['total_price' => $grandTotal]);

                // Xoá giỏ theo cart_id (đơn giản & chắc chắn)
                CartItem::where('cart_id', $cart->id)->delete();

                return $order->fresh(['orderDetails']);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Order created',
            'order'   => [
                'id'           => $order->id,
                'total_price'  => (float)$order->total_price,
                'shipping_fee' => (float)($order->shipping_fee ?? 0),
                'status'       => (int)$order->status,
                'created_at'   => $order->created_at,
            ],
        ], 201);
    }

    public function show(Request $r, $id)
    {
        // Chỉ cho xem đơn thuộc user hiện tại
        $order = Order::with('orderDetails')
            ->where('user_id', $r->user()->id)
            ->findOrFail($id);

        return response()->json($order);
    }
    public function index(Request $r)
{
    $orders = Order::where('user_id', $r->user()->id)
        ->with('orderDetails')
        ->orderByDesc('id')
        ->paginate(10);

    return response()->json($orders);
}

}
