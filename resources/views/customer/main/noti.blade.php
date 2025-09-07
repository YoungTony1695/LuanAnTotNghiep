@extends('customer.layout.master')

@section('title','Order Success - Online Shopping')

@section('body')
    <div class="empty-product section-padding bg-grey text-center">
        @if($notification || isset($order))
            <div class="d-flex justify-content-center mb-10">
                <img style="height: 80px" src="/customer/assets/img/icons-check.png" alt="">
            </div>
            <div class="empty-product-content mb-10">
                <h3 class="mb-10">Order Success</h3>

                {{-- Nếu là VietQR (có $order) thì hiển thị thông báo riêng --}}
                @if(isset($order))
                    <p style="font-size: 20px">
                        You have successfully made the payment and placed your order. We will check and ship your items as soon as possible.
                    </p>
                @else
                    {{-- COD giữ nguyên --}}
                    <p style="font-size: 20px">{{ $notification }}</p>
                @endif
            </div>
        @else
            <div class="d-flex justify-content-center mb-10">
                <img style="height: 80px" src="/customer/assets/img/cart-empty.png" alt="">
            </div>
            <div class="empty-product-content mb-10">
                <h3 class="mb-10">No Product!</h3>
                <p style="font-size: 20px">Shopping now to enjoy great deals just for you.</p>
            </div>
        @endif

        @php 
            $orderId = session('order_id') ?? ($order->id ?? null);
        @endphp
        @if($orderId)
            <a class="primary-btn" href="{{ url('my-account/order/'.$orderId) }}">
                View Order Details
            </a>
        @else
            <a class="primary-btn" href="{{ url('/shop') }}">
                Continue Shopping
            </a>
        @endif
    </div>
@endsection
