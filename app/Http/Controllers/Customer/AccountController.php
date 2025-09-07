<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Services\Category\CategoryService;
use App\Http\Services\Account\AccountService;
use App\Http\Services\Checkout\CheckoutService;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class AccountController extends Controller
{
    protected $categoryService;
    protected $accountService;
    protected $checkoutService;

    public function __construct(
        CategoryService $categoryService,
        AccountService $accountService,
        CheckoutService $checkoutService
    ) {
        $this->categoryService = $categoryService;
        $this->accountService  = $accountService;
        $this->checkoutService = $checkoutService;
    }

    public function index() {
        $categories = $this->categoryService->getParent();
        return view('customer.main.profile', compact('categories'));
    }

    public function update(Request $request) {
        $result = $this->accountService->update($request);
        if ($result) {
            return back()->with('success','Update profile successfully');
        }
        return back()->with('error','Update failed, please try again.');
    }

    public function orderHistory()
    {
        $categories = $this->categoryService->getParent();

        $orders = Order::where('user_id', Auth::id())
            ->orderByDesc('id')
            ->paginate(5);

        return view('customer.main.order', compact('categories', 'orders'));
    }

    public function orderDetail($order_id)
    {
        $categories = $this->categoryService->getParent();

        // ✅ Chỉ lấy đơn thuộc user hiện tại (tránh xem chéo)
        $order = Order::where('id', $order_id)
            ->where('user_id', Auth::id())
            ->with(['orderDetails.productDetail.product'])
            ->firstOrFail();

        return view('customer.main.orderDetail', compact('categories','order'));
    }

    public function updateOrderStatus(Request $request)
    {
        // ✅ Validate tối thiểu
        $request->validate([
            'order_id' => 'required|integer',
            'status'   => 'nullable|integer', // nếu bạn dùng kiểu cũ (status trực tiếp)
            'action'   => 'nullable|string',  // nếu bạn đã chuyển sang action=received/cancel
        ]);

        // Gọi service xử lý logic & flash message
        $this->accountService->updateOrderStatus($request);

        // ✅ Quay lại trang trước cùng flash message
        return back();
    }
}
