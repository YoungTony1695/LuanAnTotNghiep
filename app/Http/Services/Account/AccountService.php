<?php

namespace App\Http\Services\Account;

use App\Models\User;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountService
{
    public function update($request)
    {
        $user = User::find(Auth::id());

        if ($request->hasFile('image')) {
            $slug = Str::of($request->input('fullname'))->slug('-');
            $original_name = $request->file('image')->getClientOriginalName();
            $new_name = 'avatar-' . $slug . '-' . $original_name;
            $path = 'uploads/user/' . date('Y/m/d');
            $request->file('image')->storeAs('public/' . $path, $new_name);
            $user->avatar = 'storage/' . $path . '/' . $new_name;
        }

        $user->fullname    = $request->input('fullname');
        $user->phonenumber = $request->input('phonenumber');
        $user->gender      = $request->input('gender');
        $user->address     = $request->input('address');
        $user->country     = $request->input('country');
        $user->postcode    = $request->input('postcode');
        $user->save();

        return true;
    }

    /**
     * Cập nhật trạng thái đơn hàng từ phía khách:
     * - action=cancel   (chỉ khi Pending -> 5 Canceled)
     * - action=received (chỉ khi Shipping -> 4 Delivered) + cộng sold (idempotent)
     * Hỗ trợ legacy: nếu không có action, đọc 'status' (0..5) và nội suy action tương đương.
     */
// ... use Illuminate\Support\Facades\DB;  (bạn đã có)

public function updateOrderStatus($request)
{
    $orderId = (int) $request->input('order_id');
    $action  = (string) $request->input('action');

    // Backward-compat: view cũ gửi 'status'
    if (!$action && $request->filled('status')) {
        $status = (int) $request->input('status');
        if ($status === 5)       $action = 'cancel';
        elseif ($status === 4)   $action = 'received';
        elseif ($status === 6)   $action = 'return_request';
    }

    $order = Order::with(['orderDetails.productDetail.product'])
        ->where('id', $orderId)
        ->where('user_id', Auth::id())
        ->firstOrFail();

    $updated = false;

    try {
        DB::beginTransaction();

        if ($action === 'cancel') {
            if ((int)$order->status === 0) {
                $order->status = 5; // Canceled
                $order->save();
                $updated = true;
            }

        } elseif ($action === 'received') {
            if ((int)$order->status === 3) { // Shipping -> Delivered
                if ((int)$order->status !== 4) {
                    $order->status = 4;
                    $order->save();

                    foreach ($order->orderDetails as $od) {
                        $product = $od->productDetail->product ?? null;
                        if ($product) {
                            $product->sold = (int)$product->sold + (int)$od->quantity;
                            $product->save();
                        }
                    }
                }
                $updated = true;
            }

        } elseif ($action === 'return_request') {
            // Chỉ cho yêu cầu hoàn trả khi đã Delivered (4) và trong 7 ngày
            if ((int)$order->status === 4) {
                $within7days = now()->diffInDays($order->created_at) <= 7;
                if ($within7days) {
                    $order->status = 6; // Return Requested
                    $order->save();
                    $updated = true;
                }
            }
        }

        DB::commit();
    } catch (\Throwable $e) {
        DB::rollBack();
        session()->flash('error', 'Có lỗi khi cập nhật trạng thái đơn hàng.');
        return false;
    }

    session()->flash($updated ? 'success' : 'error', $updated ? 'Order status updated successfully.' : 'Invalid action or order status.');

    return $updated;
}


}
