@extends('admin.layout.master')

@section('title', 'Order Detail')

@section('body')
@php
    // Map trạng thái
    $statusMap = [
        0 => 'Pending',
        1 => 'Confirmed',
        2 => 'Packed',
        3 => 'Shipping',
        4 => 'Delivered',
        5 => 'Canceled',
        6 => 'Return Requested',
        7 => 'Returned',
    ];
    $statusLabel = $statusMap[$order->status] ?? 'Unknown';

    // Tính toán tiền
    $subTotal = 0.0;
    foreach ($order->orderDetails as $od) {
        $subTotal += ($od->quantity * (float)$od->unit_price);
    }

    $discountPercent = (int)($order->discount ?? 0);
    $discountAmount  = round($subTotal * $discountPercent / 100, 2);

    $taxBase = max($subTotal - $discountAmount, 0);
    $vat     = round($taxBase * 0.10, 2);

    $shipProvince = $order->shipping_province ?? null;
    $shippingFee  = (float)($order->shipping_fee ?? 0);

    $computedTotal = $taxBase + $vat + $shippingFee;
    $displayTotal  = ($order->total_price ?? 0) > 0 ? (float)$order->total_price : $computedTotal;

    $money = function($n) { return '$' . number_format((float)$n, 2); };
@endphp

                    <div class="details details2">
                        <div class="recentOrders">
                    <div class="cardHeader">
                        <h2>Order Detail #{{ $order->id }}</h2>

                        {{-- thêm gap giữa 2 nút --}}
                        <div style="display:inline-flex; gap:10px;">
                            <a class="btn btn-sm btn-outline-secondary"
                            href="{{ route('admin.order.export.pdf', $order) }}">
                                Export PDF
                            </a>

                            <a class="btn btn-sm btn-outline-secondary"
                            href="{{ route('admin.order.export.xlsx', $order) }}">
                                Export Excel
                            </a>
                        </div>
                    </div>


      {{-- Thông tin khách hàng --}}
                <table class="tableCustomerDetails">
                    <tbody>
                        <tr><td>ID</td><td style="width:70%">#{{ $order->id }}</td></tr>
                        <tr><td>Full name</td><td>{{ $order->user_fullname }}</td></tr>
                        <tr><td>Phone Number</td><td>{{ $order->user_phonenumber }}</td></tr>

                        {{-- NEW: Email dưới Phone Number --}}
                        <tr><td>Email</td><td>{{ $order->user_email ?? '—' }}</td></tr>
                        <tr><td>Address</td><td>{{ $order->user_address }}, {{ $order->user_country }}</td></tr>
                        <tr><td>Order Date</td><td>{{ $order->created_at }}</td></tr>
                        <tr><td>Order Status</td><td>{{ $statusLabel }}</td></tr>
                                                        <tr>
                                    <td>Payment Method</td>
                                    <td>
                                        <span class="pmethod">{{ $order->payment_method_label }}</span>
                                        @php
                                            $badgeType = $order->payment === 'refunded'
                                                        ? 'refunded'
                                                        : ($order->is_paid ? 'paid' : 'unpaid');
                                        @endphp
                                        <span class="pay-badge {{ $badgeType }}">{{ $order->payment_status_label }}</span>
                                    </td>
                                </tr>
                        {{-- Message / Customer note --}}
                        <tr>
                            <td>Note From Customer</td>
                            <td>
                                @if(!empty($order->message))
                                    <div class="order-message-box">{{ $order->message }}</div>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>


        {{-- Nếu đơn đã có thông tin shipping --}}
        @if($order->shipping_carrier)
            <div class="card mt-3 p-3" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;">
                <h4>Shipping Info</h4>
                <p><b>Carrier:</b> {{ $order->shipping_carrier }}</p>
                <p><b>Tracking code:</b> {{ $order->shipping_tracking ?? '—' }}</p>
                <p><b>Pickup time:</b> {{ optional($order->shipping_pickup_at)->format('d/m/Y H:i') }}</p>
                <p><b>Estimated delivery:</b> {{ optional($order->shipping_eta_at)->format('d/m/Y') }}</p>
            </div>
        @elseif($order->status == 2)
            {{-- Nếu đơn Confirmed mà chưa có shipping → hiển thị form --}}
            <div class="card mt-3 p-3" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;">
                <h4>Tạo giao hàng</h4>
                <form action="{{ route('admin.order.shipment',$order) }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label">Shipping Company</label>
                        <select name="carrier" class="form-select" required>
                            <option value="GHN">GHN</option>
                            <option value="GHTK">GHTK</option>
                            <option value="ViettelPost">Viettel Post</option>
                            <option value="VNPost">VNPost</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Shipping Date</label>
                        <input type="datetime-local" name="pickup_at" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tracking Number</label>
                        <input type="text" name="tracking" class="form-control" placeholder="Auto-Generate">
                    </div>
                    <div class="col-12 text-end">
                        <button class="btn btn-primary">Save & Proceed To Shipping</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Nếu đơn đang ở trạng thái Return Requested --}}
        @if((int)$order->status === 6)
            <div class="card mt-3 p-3" style="background:#fff7ed;border:1px solid #fdba74;border-radius:8px;">
                <h4 class="mb-2">Process Return Request</h4>
                <p class="mb-3" style="color:#7c2d12">
                    "<b>Return Request</b> has been submitted by the customer. Please review and approve or reject."
                </p>

                <div class="d-flex" style="gap:8px;">
                    <form action="{{ route('admin.order.approveReturn', $order) }}" method="POST">
                        @csrf
                        <button class="btn btn-success" type="submit">Approved  (Returned)</button>
                    </form>

                    <form action="{{ route('admin.order.rejectReturn', $order) }}" method="POST">
                        @csrf
                        <button class="btn btn-danger" type="submit">Rejected  (Back to Delivered)</button>
                    </form>
                </div>
            </div>
        @endif

        {{-- Chi tiết sản phẩm --}}
        <table>
            <thead>
                <tr>
                    <td class="text-start">Product Name</td>
                    <td>Color</td>
                    <td>Tier</td>
                    <td>Unit Price</td>
                    <td>Quantity</td>
                    <td>Subtotal</td>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->orderDetails as $orderDetail)
                    @php
                        $unit = (float)$orderDetail->unit_price;
                        $qty  = (int)$orderDetail->quantity;
                        $line = $qty * $unit;
                    @endphp
                    <tr>
                        <td class="d-flex align-items-center">
                            <img class="imgProduct" src="/{{ $orderDetail->productDetail->colorImg_1 }}" alt="" />
                            <strong style="margin-left:10px;">{{ $orderDetail->productDetail->product->productname }}</strong>
                        </td>
                        <td>{{ $orderDetail->productDetail->color }}</td>
                        <td>{{ $orderDetail->productDetail->size }}</td>
                        <td>{{ $money($unit) }}</td>
                        <td>{{ $qty }}</td>
                        <td><strong>{{ $money($line) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Tổng kết --}}
        <div class="order-summary-card">
            <div class="row">
                <div class="label">Subtotal</div>
                <div class="value">{{ $money($subTotal) }}</div>
            </div>
            
            <div class="row">
                <div class="label {{ $discountPercent > 0 ? 'negative' : '' }}">
                    Discount{{ $discountPercent > 0 ? " ({$discountPercent}%)" : '' }}
                </div>
                <div class="value {{ $discountPercent > 0 ? 'negative' : '' }}">
                    {{ $discountPercent > 0 ? '- '.$money($discountAmount) : $money(0) }}
                </div>
            </div>
            <div class="row">
                <div class="label">VAT (10%)</div>
                <div class="value">{{ $money($vat) }}</div>
            </div>

            <div class="row">
                <div class="label">Shipping{{ $shipProvince ? " ({$shipProvince})" : '' }}</div>
                <div class="value">{{ $money($shippingFee) }}</div>
            </div>
           
            <div class="row total">
                <div class="label">Total</div>
                <div class="value">{{ $money($displayTotal) }}</div>
            </div>
        </div>
    </div>
</div>
@endsection

<style>
/* giữ nguyên style order-summary-card */
.order-summary-card {
    max-width: 440px;
    margin-left: auto;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0,0,0,.06);
    padding: 16px 18px;
}
.order-summary-card .row {
    display: grid;
    grid-template-columns: 1fr max-content;
    align-items: center;
    column-gap: 16px;
    padding: 8px 0;
    border-bottom: 1px dashed #e5e7eb;
}
.order-summary-card .row:last-child {
    border-bottom: none;
    padding-top: 12px;
}
.order-summary-card .label,
.order-summary-card .value {
    font-size: 14px;
    font-weight: 600;
    color: #111827;
    font-variant-numeric: tabular-nums;
}
.order-summary-card .value {
    text-align: right;
    min-width: 160px;
}
.order-summary-card .label.negative,
.order-summary-card .value.negative {
    color: #ef4444;
}
.order-summary-card .total {
    background: #f3f4f6;
    border-radius: 8px;
    padding: 12px 10px;
    margin-top: 8px;
}
.order-summary-card .total .label,
.order-summary-card .total .value {
    font-size: 18px;
    font-weight: 700;
    color: #111827;
    letter-spacing: .04em;
}

/* Box hiển thị ghi chú (Message) – đồng bộ palette card */
.order-message-box{
    background:#f9fafb;
    border:1px solid #e5e7eb;
    border-radius:8px;
    padding:8px 10px;
    line-height:1.5;
    white-space:pre-wrap;
    word-break:break-word;
}

/* Payment method + status (nhẹ nhàng, đồng bộ palette) */
.pmethod{
    font-weight: 100;
    letter-spacing: .02em;
}
.pay-badge{
    display: inline-block;
    margin-left: 8px;
    padding: 2px 10px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 999px;
    border: 1px solid #e5e7eb;
    background: #f3f4f6;
    color: #374151;
}
.pay-badge.paid{
    background: #ecfdf5;   /* xanh nhạt */
    border-color: #bbf7d0;
    color: #166534;
}
.pay-badge.unpaid{
    background: #f3f4f6;   /* xám nhạt */
    border-color: #d1d5db;
    color: #ee250a;
}
.pay-badge.refunded{
    background: #fff7ed;   /* cam nhạt */
    border-color: #fdba74;
    color: #7c2d12;
}

</style>
