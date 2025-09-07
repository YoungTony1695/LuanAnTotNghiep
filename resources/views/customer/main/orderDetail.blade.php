@extends('customer.layout.master')

@section('title', 'Order Detail')

@section('body')
@php
    // Map trạng thái -> badge (đồng bộ list)
    $statusMap = [
        0 => ['label' => 'Pending',          'class' => 'badge bg-danger'],
        1 => ['label' => 'Confirmed',        'class' => 'badge bg-info'],
        2 => ['label' => 'Packed',           'class' => 'badge bg-warning text-dark'],
        3 => ['label' => 'Shipping',         'class' => 'badge bg-primary'],
        4 => ['label' => 'Delivered',        'class' => 'badge bg-success'],
        5 => ['label' => 'Canceled',         'class' => 'badge bg-dark'],
        6 => ['label' => 'Return Requested', 'class' => 'badge bg-danger'],
        7 => ['label' => 'Returned',         'class' => 'badge bg-danger'],
    ];
    $st = $statusMap[$order->status] ?? ['label'=>'Unknown','class'=>'badge bg-dark'];

    // ===== TÍNH TIỀN =====
    $subTotal = 0.0;
    foreach ($order->orderDetails as $od) {
        $subTotal += ((int)$od->quantity * (float)$od->unit_price);
    }

    $discountPercent = (int)($order->discount ?? 0);
    $discountAmount  = round($subTotal * $discountPercent / 100, 2);

    $taxBase = max($subTotal - $discountAmount, 0);
    $vat     = round($taxBase * 0.10, 2);

    $shipProvince = $order->shipping_province ?? session('ship.province');
    $shippingFee  = isset($order->shipping_fee) ? (float)$order->shipping_fee : (float) session('ship.fee', 0);

    $computedTotal = $taxBase + $vat + $shippingFee;
    $displayTotal  = ($order->total_price ?? 0) > 0 ? (float)$order->total_price : $computedTotal;

    // Helper định dạng tiền
    $money = function($n) {
        return '$' . number_format((float)$n, 2);
    };

    // Cho phép yêu cầu hoàn trả trong 7 ngày sau khi Delivered
    $canReturn = false;
    if ((int)$order->status === 4 && $order->updated_at) {
        $canReturn = \Carbon\Carbon::parse($order->updated_at)->addDays(7)->isFuture();
    }
@endphp

<section class="checkout-section section-padding">
    <div class="my-container2">
        <div class="row">
            {{-- LEFT: Meta + các nút hành động --}}
            <div class="col-lg-6">
                <h3 class="mb-2">Order #{{ $order->id }}</h3>

                <div class="d-flex align-items-center mb-20" style="gap:8px;">
                    <span class="{{ $st['class'] }}">{{ $st['label'] }}</span>
                    <span class="text-muted">•</span>
                    <span class="text-muted">
                        Created {{ \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') }}
                    </span>
                    @if(!empty($order->payment))
                        <span class="text-muted">•</span>
                        <span class="text-uppercase">{{ $order->payment }}</span>
                    @endif
                </div>

                {{-- Nút hành động theo trạng thái --}}
                <div class="mb-20">
                    {{-- Cancel khi còn Pending (0) --}}
                    @if((int)$order->status === 0)
                        <form action="/my-account/order/updateOrderStatus" method="POST" style="display:inline;">
                            @csrf
                            <input type="hidden" name="order_id" value="{{ $order->id }}">
                            <input type="hidden" name="action" value="cancel">
                            <button class="btn btn-danger">Cancel</button>
                        </form>
                    @endif

                    {{-- Received khi đang Shipping (3) --}}
                    @if((int)$order->status === 3)
                        <form action="/my-account/order/updateOrderStatus" method="POST" style="display:inline; margin-left:6px;">
                            @csrf
                            <input type="hidden" name="order_id" value="{{ $order->id }}">
                            <input type="hidden" name="action" value="received">
                            <button class="btn btn-danger">Received</button>
                        </form>
                    @endif

                    {{-- Return request khi đã Delivered và còn trong 7 ngày --}}
                    @if($canReturn)
                        <form action="/my-account/order/updateOrderStatus" method="POST" style="display:inline; margin-left:6px;">
                            @csrf
                            <input type="hidden" name="order_id" value="{{ $order->id }}">
                            <input type="hidden" name="action" value="return_request">
                            <button class="btn btn-outline-danger">Return</button>
                        </form>
                    @endif
                </div>

                <h3 class="mb-4 " style="font-size: 22px; font-weight: 700;">
                            Shipping Information
                        </h3>
                <div class="shipping-wrapper">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input class="form-control" type="text" value="{{ $order->user_fullname }}" disabled>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input class="form-control" type="text" value="{{ $order->user_phonenumber }}" disabled>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input class="form-control" type="text" value="{{ $order->user_email }}" disabled>
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <input class="form-control" type="text" value="{{ $order->user_address }}" disabled>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label>Country</label>
                                <input class="form-control" type="text" value="{{ $order->user_country }}" disabled>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label>Postcode</label>
                                <input class="form-control" type="text" value="{{ $order->user_postcode }}" disabled>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Thông tin lô hàng (nếu có) --}}
                @if($order->shipping_carrier)
                    <div class="mt-3 p-3" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;">
                        <h5 class="mb-2">Shipment Info</h5>
                        <p class="mb-1"><b>Carrier:</b> {{ $order->shipping_carrier }}</p>
                        <p class="mb-1"><b>Tracking:</b> {{ $order->shipping_tracking ?? '—' }}</p>
                        <p class="mb-1"><b>Pickup:</b> {{ optional($order->shipping_pickup_at)->format('d/m/Y H:i') }}</p>
                        <p class="mb-0"><b>Estimated Time of Arrival:</b> {{ optional($order->shipping_eta_at)->format('d/m/Y') }}</p>
                    </div>
                @endif

                {{-- Link quay lại danh sách đơn --}}
                <a class="return-cart" href="/my-account/order" style="margin-top: 14px;">
                    <ion-icon name="arrow-back-outline"></ion-icon>
                    <div class="title">Back to Orders</div>
                </a>
            </div>

            {{-- RIGHT: Chi tiết đơn & tổng tiền --}}
            <div class="col-lg-6">
                <h3 class="mb-4 " style="font-size: 22px; font-weight: 700;">  Your Order </h3>
                <div class="order-total">
                    <ul class="order-table">
                        <li class="text-uppercase">Product <span>Total</span></li>

                        @foreach ($order->orderDetails as $orderDetail)
                            @php $lineTotal = ((int)$orderDetail->quantity) * ((float)$orderDetail->unit_price); @endphp
                            <li class="fw-normal">
                                <div class="d-flex align-items-center">
                                    <div class="product-thumbnail_checkout">
                                        <a href="/{{ $orderDetail->productDetail->product->slug }}.html">
                                            <img src="/{{ $orderDetail->productDetail->colorImg_1 }}"
                                                 alt="{{ $orderDetail->productDetail->product->productname }}">
                                        </a>
                                        <span>{{ $orderDetail->quantity }}</span>
                                    </div>
                                    <div class="product-detail_checkout">
                                        <a href="/{{ $orderDetail->productDetail->product->slug }}.html">
                                            {{ $orderDetail->productDetail->product->productname }}
                                        </a>
                                        <div class="d-flex">
                                            <p>Color: {{ $orderDetail->productDetail->color }}</p>
                                            <p style="margin-left:10px">Tier: {{ $orderDetail->productDetail->size }}</p>
                                        </div>
                                    </div>
                                </div>
                                <span>{{ $money($lineTotal) }}</span>
                            </li>
                        @endforeach

                        <li class="fw-normal text-uppercase">
                            Subtotal <span>{{ $money($subTotal) }}</span>
                        </li>
                        <li class="fw-normal text-uppercase">
                            Discount @if($discountPercent>0) ({{ $discountPercent }}%) @endif
                            <span class="{{ $discountPercent>0 ? '' : 'text-muted' }}">
                                {{ $discountPercent>0 ? '- '.$money($discountAmount) : $money(0) }}
                            </span>
                        </li>
                        <li class="fw-normal text-uppercase">
                            VAT (10%) <span>{{ $money($vat) }}</span>
                        </li>
                        <li class="fw-normal text-uppercase">
                            <span class="left">
                                Shipping
                                @if($shipProvince)
                                    <span style="display:inline; margin-left:4px; color:#000;">({{ $shipProvince }})</span>
                                @endif
                            </span>
                            <span class="right" style="float:right;">{{ $money($shippingFee) }}</span>
                        </li>
                        <li class="total-price text-uppercase">
                            Total <span>{{ $money($displayTotal) }}</span>
                        </li>
                    </ul>
                    {{-- NOTE (left) + PAYMENT (right) --}}
                    <div class="payment-method-wrapper mt-3">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:end;">
                        {{-- Left: Note / Message --}}
                        <div>
                        <h4 class="mb-15" style="margin:0 0 6px;font-weight:700;">Order Note</h4>
                        <div style="font-size:18px;font-weight:400;">
                            {{ $order->message ?: '—' }}
                        </div>
                        </div>

                        {{-- Right: Payment Methods --}}
                        <div style="text-align:right;">
                        <h4 class="mb-15" style="margin:0 0 6px;font-weight:700;">Payment Methods</h4>
                        <div class="text-uppercase" style="font-size:18px;font-weight:400;">
                            {{ $order->payment }}
                            </div>
                        </div>
                    </div>
                 </div>


            </section>

@include('customer.component.shipping_banner')
@endsection
