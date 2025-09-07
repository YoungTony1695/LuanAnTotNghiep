<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductDetail;
use App\Models\Product;

class CartController extends Controller
{
    /**
     * Lấy (hoặc tạo) cart_id theo user hiện tại.
     */
    protected function getOrCreateCartId($userId)
    {
        // carts: id, user_id, timestamps
        $cart = Cart::firstOrCreate(['user_id' => $userId]);
        return (int) $cart->id;
    }

    /**
     * Danh sách cart items của user hiện tại
     * (join product_details + products để trả thêm thông tin).
     */
public function show(Request $r): JsonResponse
{
    $cartId = $this->getOrCreateCartId($r->user()->id);

    $items = DB::table('cart_items AS ci')
        ->join('product_details AS pd', 'pd.id', '=', 'ci.product_detail_id')
        ->join('products AS p', 'p.id', '=', 'pd.product_id')
        ->select([
            'ci.id AS cart_item_id',
            'ci.quantity AS cart_qty',
            'ci.product_detail_id',
            'pd.product_id',
            'pd.size',
            'pd.color',
            'pd.quantity AS stock',          // tồn kho
            'pd.colorImg_1',
            'pd.colorImg_2',
            'p.productname',
            'p.slug',
            'p.image_1 AS default_image',
        ])
        ->where('ci.cart_id', $cartId)
        ->orderBy('ci.id', 'asc')
        ->get();

    return response()->json([
        'cart_id' => $cartId,
        'items'   => $items,
    ]);
}

    /**
     * Thêm item vào giỏ (product_detail_id + qty)
     * Nếu đã tồn tại -> tăng số lượng.
     */
    public function add(Request $r): JsonResponse
    {
        $data = $r->validate([
            'product_detail_id' => 'required|integer|exists:product_details,id',
            'qty'               => 'required|integer|min:1',
        ]);

        $userId = $r->user()->id;
        $cartId = $this->getOrCreateCartId($userId);

        DB::transaction(function () use ($cartId, $data) {
            $row = CartItem::where('cart_id', $cartId)
                ->where('product_detail_id', $data['product_detail_id'])
                ->lockForUpdate()
                ->first();

            if ($row) {
                $row->update([
                    'quantity' => $row->quantity + (int) $data['qty'],
                ]);
            } else {
                CartItem::create([
                    'cart_id'           => $cartId,
                    'product_detail_id' => (int) $data['product_detail_id'],
                    'quantity'          => (int) $data['qty'],
                ]);
            }
        });

        // Trả lại giỏ sau khi cập nhật
        return $this->show($r);
    }

    /**
     * Cập nhật số lượng 1 item (theo id của cart_items).
     */
    public function update(Request $r, $id): JsonResponse
    {
        $r->validate(['qty' => 'required|integer|min:1']);
        $cartId = $this->getOrCreateCartId($r->user()->id);

        $item = CartItem::where('cart_id', $cartId)->findOrFail($id);
        $item->update(['quantity' => (int) $r->qty]);

        return response()->json(['message' => 'Updated', 'item' => $item]);
    }

    /**
     * Xóa 1 item khỏi giỏ (theo id của cart_items).
     */
    public function remove(Request $r, $id): JsonResponse
    {
        $cartId = $this->getOrCreateCartId($r->user()->id);

        $item = CartItem::where('cart_id', $cartId)->findOrFail($id);
        $item->delete();

        return response()->json(['message' => 'Removed']);
    }
}
