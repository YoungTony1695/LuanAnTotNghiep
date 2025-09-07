<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Order;
use App\Http\Services\Order\OrderService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

// ⬇️ Thêm các use cho Export
use Barryvdh\DomPDF\Facade as PDF; 
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\OrderInvoiceExport;

class OrderController extends Controller
{
    protected $orderService;

    public function __construct(OrderService $orderService){
        $this->orderService = $orderService;
    }

    /**
     * Danh sách đơn hàng
     */
    public function index(){
        $orders = $this->orderService->getAll();
        return view('admin.order.view', compact('orders'));
    }

    /**
     * Chi tiết đơn hàng
     */
    public function show($id){
        $order = $this->orderService->find($id);
        return view('admin.order.detail', compact('order'));
    }

    /**
     * Admin xác nhận đơn (Confirmed)
     */
    public function confirmOrder(Request $request){
        $result = $this->orderService->confirmOrder($request);
        return $result;
    }

    /**
     * Admin tạo thông tin giao hàng sau khi confirm đơn
     * => chuyển đơn sang trạng thái Shipping (3)
     */
    public function createShipment(Request $request, Order $order)
    {
        $request->validate([
            'carrier'   => 'required|string|max:50',
            'pickup_at' => 'required|date',
            'tracking'  => 'nullable|string|max:100',
        ]);

        $pickupAt = Carbon::parse($request->pickup_at);
        $eta      = $pickupAt->copy()->addDays(3); // tạm mặc định giao sau 3 ngày

        $order->update([
            'shipping_carrier'   => $request->carrier,
            'shipping_tracking'  => $request->tracking
                                        ?: strtoupper(substr($request->carrier,0,3))
                                           .'-'.$order->id.'-'.now()->format('YmdHis'),
            'shipping_pickup_at' => $pickupAt,
            'shipping_eta_at'    => $eta,
            'status'             => 3, // Shipping
        ]);

        return back()->with('success', 'Đã tạo giao hàng & chuyển trạng thái sang Shipping.');
    }

    /**
     * Duyệt yêu cầu hoàn trả: 6 (Return Requested) -> 7 (Returned)
     * - Cập nhật payment:
     *    + COD: chuyển về 'unpaid' để phía khách hiển thị Unpaid
     *    + Online (vnpay/paypal/...): đặt 'refunded' (tuỳ ý dùng)
     * - Hoàn kho và trừ sold (idempotent, không để âm)
     */
    public function approveReturn(Order $order)
    {
        // Chỉ duyệt khi đang ở trạng thái "Return Requested"
        if ((int)$order->status !== 6) {
            return back()->with('error', 'Trạng thái đơn không hợp lệ để duyệt hoàn trả.');
        }

        DB::transaction(function () use ($order) {
            // Cập nhật trạng thái & payment
            $order->status  = 7;              // Returned
            $order->payment = 'refunded';     // 👈 hiển thị "Refunded" bên Customer
            $order->save();

            // Hoàn kho & trừ sold (idempotent)
            $order->load('orderDetails.productDetail.product');
            foreach ($order->orderDetails as $od) {
                // hoàn kho chi tiết SP
                if ($od->productDetail) {
                    $od->productDetail->quantity += (int)$od->quantity;
                    $od->productDetail->save();
                }

                // trừ sold (không để âm)
                $product = $od->productDetail->product ?? null;
                if ($product) {
                    $product->sold = max(0, (int)$product->sold - (int)$od->quantity);
                    $product->save();
                }
            }
        });

        return back()->with('success', 'Đã duyệt hoàn trả. Payment = Refunded và hàng đã hoàn kho.');
    }

    /**
     * Từ chối yêu cầu hoàn trả: 6 -> 4 (Delivered)
     * Payment giữ nguyên (ví dụ vẫn là COD/Paid tuỳ đơn)
     */
    public function rejectReturn(Order $order)
    {
        if ((int)$order->status !== 6) {
            return back()->with('error', 'Trạng thái đơn không hợp lệ để từ chối hoàn trả.');
        }

        $order->status = 4; // Delivered
        // KHÔNG đổi payment, để nguyên như cũ (cod/paid/...)
        $order->save();

        return back()->with('success', 'Đã từ chối yêu cầu hoàn trả. Trạng thái quay về Delivered.');
    }

    /* ======================= EXPORT INVOICE ======================= */

    /**
     * Xuất hoá đơn PDF
     * Route: admin/order/{order}/export/pdf
     */
public function exportPdf(Order $order)
{
    $pdf = PDF::loadView('admin.order.invoice', compact('order'))->setPaper('a4');

    return $pdf->download('invoice-' . $order->id . '.pdf');
}

// Xuất hóa đơn Excel (XLSX)
public function exportXlsx(Order $order)
{
    return Excel::download(new OrderInvoiceExport($order), 'invoice-#'.$order->id.'.xlsx');
}
}
