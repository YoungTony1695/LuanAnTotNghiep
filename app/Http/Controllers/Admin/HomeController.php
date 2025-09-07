<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        // Map trạng thái dùng chung với Orders List
        $statusMap = [
            0 => ['label' => 'Pending',          'class' => 'status pending'],
            1 => ['label' => 'Confirmed',        'class' => 'status inprogress'],
            2 => ['label' => 'Packed',           'class' => 'status warning'],
            3 => ['label' => 'Shipping',         'class' => 'status primary'],
            4 => ['label' => 'Delivered',        'class' => 'status delivered'],
            5 => ['label' => 'Canceled',         'class' => 'status cancel'],
            6 => ['label' => 'Return Requested', 'class' => 'status return'],
            7 => ['label' => 'Returned',         'class' => 'status return'],
        ];

        // Recent Orders: lấy 10 đơn gần nhất, kèm field hiển thị thống nhất
        $orders = Order::orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(function ($o) use ($statusMap) {
                // Gắn nhãn + class trạng thái để view dùng trực tiếp
                $map = $statusMap[$o->status] ?? ['label' => 'Unknown', 'class' => 'status cancel'];
                $o->display_status_label = $map['label'];
                $o->display_status_class = $map['class'];

                // Chuẩn hoá Payment hiển thị trên dashboard
                $pay = strtolower((string) $o->payment);
                if ($pay === 'refunded' || (int) $o->status === 7) {
                    $o->display_payment = 'REFUNDED';
                } elseif ($pay === 'cod' && (int) $o->status !== 4) {
                    $o->display_payment = 'UNPAID';
                } else {
                    $o->display_payment = strtoupper($o->payment);
                }

                return $o;
            });

        // Recent Customers
        $customers = User::where('level', 2)
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        // Counters
        $count = [
            'order'    => Order::count(),
            'customer' => User::where('level', 2)->count(),
            'product'  => Product::count(),
        ];

        // Doanh thu: chỉ tính các đơn đã giao thành công (Delivered)
        $earn = (float) Order::where('status', 4)->sum('total_price');

        return view('admin.home.index', compact('orders', 'customers', 'count', 'earn', 'statusMap'));
    }
}
