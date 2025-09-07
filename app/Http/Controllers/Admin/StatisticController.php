<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StatisticController extends Controller
{
    public function index(Request $request)
    {
        // ====== khoảng thời gian mặc định: 3 tháng gần nhất ======
        $from = Carbon::now()->copy()->subMonths(2)->startOfMonth(); // đầu tháng T-2
        $to   = Carbon::now()->endOfDay();                           // hết hôm nay

        // ----- Sales bar (đếm đơn theo ngày trong khoảng 3 tháng) -----
        $result = DB::table('orders')
            ->whereBetween('created_at', [$from, $to])
            ->select(
                DB::raw('CAST(created_at AS DATE) AS date'),
                DB::raw('COUNT(*) AS orders'),
                DB::raw('SUM(total_price) AS total_price')
            )
            ->groupBy(DB::raw('CAST(created_at AS DATE)'))
            ->orderBy(DB::raw('CAST(created_at AS DATE)'))
            ->get();

        $barCharData['date'] = [];
        $barCharData['orders'] = [];
        foreach ($result as $val) {
            $barCharData['date'][]   = $val->date;
            $barCharData['orders'][] = (int) $val->orders;
        }

        // ----- Pie (đếm đơn theo status trong cùng khoảng 3 tháng) -----
        // ----- Pie (đếm đơn theo status trong cùng khoảng 3 tháng) -----
                    // Hệ mã trạng thái hiện tại của bạn:
                    // 0 Pending, 1 Confirmed, 2 Packed, 3 Shipping, 4 Delivered, 5 Canceled, 6 Return Requested, 7 Returned
                    $pieRow = DB::table('orders')
                        ->whereBetween('created_at', [$from, $to])
                        ->selectRaw("
                            SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END)                         AS pending,
                            SUM(CASE WHEN status IN (1,2,3) THEN 1 ELSE 0 END)                  AS in_progress,
                            SUM(CASE WHEN status = 4 THEN 1 ELSE 0 END)                         AS delivered,
                            SUM(CASE WHEN status IN (6,7) THEN 1 ELSE 0 END)                    AS returned,
                            SUM(CASE WHEN status = 5 THEN 1 ELSE 0 END)                         AS cancelled
                        ")
                        ->first();

                    $pieChartData = [
                        (int) ($pieRow->pending      ?? 0), // Pending
                        (int) ($pieRow->in_progress  ?? 0), // In Progress (1,2,3)
                        (int) ($pieRow->delivered    ?? 0), // Delivered (4)
                        (int) ($pieRow->returned     ?? 0), // Return (6,7)
                        (int) ($pieRow->cancelled    ?? 0), // Cancel (5)
                    ];


        // ----- Revenue theo năm (giữ nguyên logic hiện có) -----
        $year = $request->year ?? date("Y");
        $dataRevenue = DB::table('orders')
            ->whereYear('created_at', $year)
            ->select(
                DB::raw('MONTH(created_at) AS month'),
                DB::raw('SUM(total_price) AS total_price')
            )
            ->where('status', 4) // Delivered
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->get();

        $barCharData['revenue'] = array_fill(0, 12, 0);
        foreach ($dataRevenue as $val) {
            $idx = (int)$val->month - 1;
            if ($idx >= 0 && $idx < 12) {
                $barCharData['revenue'][$idx] = (float) $val->total_price;
            }
        }

        // ----- Top sản phẩm bán chạy (vẫn như bạn đang dùng, nhưng dùng cùng range 3 tháng) -----
        $DELIVERED = 4;
        $limit = (int) ($request->input('limit', 5));

        $bestSellers = DB::table('order_details as od')
            ->join('orders as o', 'o.id', '=', 'od.order_id')
            ->join('product_details as pd', 'pd.id', '=', 'od.product_detail_id')
            ->join('products as p', 'p.id', '=', 'pd.product_id')
            ->where('o.status', $DELIVERED)
            ->whereBetween('o.created_at', [$from, $to])
            ->selectRaw("
                p.id,
                p.productname AS product_label,
                p.image_1,
                p.sku,
                SUM(od.quantity) AS total_qty,
                SUM(od.amount)   AS total_revenue
            ")
            ->groupBy('p.id', 'p.productname', 'p.image_1', 'p.sku')
            ->orderByDesc('total_qty')
            ->limit($limit)
            ->get();

        return view('admin.statistic.index', compact(
            'barCharData',
            'pieChartData',
            'bestSellers',
            'from',
            'to',
            'limit'
        ));
    }

    // ====== API cho widget Revenue (giữ nguyên bản bạn đã có) ======
    public function revenueWidget(Request $req)
    {
        $to   = \Carbon\Carbon::parse($req->input('to', now()))->endOfDay();
        $from = \Carbon\Carbon::parse($req->input('from', now()->copy()->subMonths(11)->startOfMonth()))->startOfDay();

        // build nhãn tháng
        $labels = [];
        $cursor = $from->copy()->startOfMonth();
        while ($cursor->lte($to)) {
            $labels[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        // Items subtotal (từ order_details.amount)
        $gross = DB::table('order_details as od')
            ->join('orders as o', 'o.id', '=', 'od.order_id')
            ->whereBetween('o.created_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(o.created_at, '%Y-%m') ym, SUM(od.amount) gross")
            ->groupBy('ym')
            ->pluck('gross', 'ym');

        // Order total (orders.total_price)
        $net = DB::table('orders as o')
            ->whereBetween('o.created_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(o.created_at, '%Y-%m') ym, SUM(o.total_price) net")
            ->groupBy('ym')
            ->pluck('net', 'ym');

        // Số đơn
        $orders = DB::table('orders as o')
            ->whereBetween('o.created_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(o.created_at, '%Y-%m') ym, COUNT(*) cnt")
            ->groupBy('ym')
            ->pluck('cnt', 'ym');

        $seriesGross  = [];
        $seriesNet    = [];
        $seriesOrders = [];
        foreach ($labels as $ym) {
            $seriesGross[]  = (float)($gross[$ym]  ?? 0);
            $seriesNet[]    = (float)($net[$ym]    ?? 0);
            $seriesOrders[] = (int)  ($orders[$ym] ?? 0);
        }

                // Payment mix (theo tổng tiền tất cả đơn)
                $payment = DB::table('orders as o')
                    ->whereBetween('o.created_at', [$from, $to])
                    ->whereIn(DB::raw("UPPER(o.payment)"), ['COD', 'VNPAY', 'VIETQR'])
                    ->selectRaw("UPPER(o.payment) as method, SUM(o.total_price) as rev, COUNT(*) as cnt")
                    ->groupBy(DB::raw("UPPER(o.payment)"))
                    ->get()
                    ->map(function ($r) {
                        return [
                            'method'  => $r->method,              // 'COD' | 'VNPAY' | 'VIETQR'
                            'revenue' => (float) $r->rev,
                            'orders'  => (int) $r->cnt,
                        ];
                    })
                    ->values();
        // Coupon impact
        $withCoupon = DB::table('orders as o')
            ->whereBetween('o.created_at', [$from, $to])
            ->where('o.discount', '>', 0);

        $withoutCoupon = DB::table('orders as o')
            ->whereBetween('o.created_at', [$from, $to])
            ->where(function($q){
                $q->whereNull('discount')->orWhere('discount', '<=', 0);
            });

        return response()->json([
            'range'  => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'labels' => $labels,
            'trend'  => [
                'gross'  => $seriesGross,   // Items subtotal
                'net'    => $seriesNet,     // Order total
                'orders' => $seriesOrders,
            ],
            'payment' => $payment,
            'coupon'  => [
                'with'    => [
                    'revenue' => (float)$withCoupon->sum('o.total_price'),
                    'orders'  => (int)$withCoupon->count(),
                ],
                'without' => [
                    'revenue' => (float)$withoutCoupon->sum('o.total_price'),
                    'orders'  => (int)$withoutCoupon->count(),
                ],
            ],
        ]);
    }
}
