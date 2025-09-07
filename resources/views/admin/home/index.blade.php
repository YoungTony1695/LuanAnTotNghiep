@extends('admin.layout.master')

@section('title', 'Home')

@section('body')
@php
    // Mapping trạng thái dùng chung với Orders List
    $statusMap = [
        0 => ['label' => 'Pending',           'class' => 'status pending'],
        1 => ['label' => 'Confirmed',         'class' => 'status inprogress'],
        2 => ['label' => 'Packed',            'class' => 'status warning'],
        3 => ['label' => 'Shipping',          'class' => 'status primary'],
        4 => ['label' => 'Delivered',         'class' => 'status delivered'],
        5 => ['label' => 'Canceled',          'class' => 'status cancel'],
        6 => ['label' => 'Return Requested',  'class' => 'status return'],
        7 => ['label' => 'Returned',          'class' => 'status return'],
    ];
@endphp

    <!-- cards -->
    <div class="cardBox">
        <div class="card">
            <div>
                <div class="numbers">{{ $count['product'] }}</div>
                <div class="cardName">Products</div>
            </div>
            <div class="iconBx">
                <ion-icon name="file-tray-stacked-outline"></ion-icon>
            </div>
        </div>
        <div class="card">
            <div>
                <div class="numbers">{{ $count['customer'] }}</div>
                <div class="cardName">Customers</div>
            </div>
            <div class="iconBx">
                <ion-icon name="person-circle-outline"></ion-icon>
            </div>
        </div>
        <div class="card">
            <div>
                <div class="numbers">{{ $count['order'] }}</div>
                <div class="cardName">Orders</div>
            </div>
            <div class="iconBx">
                <ion-icon name="document-text-outline"></ion-icon>
            </div>
        </div>
        <div class="card">
            <div>
                <div class="numbers">${{ number_format($earn, 2) }}</div>
                <div class="cardName">Earning</div>
            </div>
            <div class="iconBx">
                <ion-icon name="cash-outline"></ion-icon>
            </div>
        </div>
    </div>

    <div class="details">
        <!-- order details list -->
        <div class="recentOrders">
            <div class="cardHeader">
                <h2>Recent Orders</h2>
                <a href="{{ url('admin/order') }}" class="btn">View All</a>
            </div>

            <table>
                <thead>
                    <tr>
                        <td>ID</td>
                        <td>Name</td>
                        <td>Price</td>
                        <td>Payment</td>
                        <td>Status</td>
                    </tr>
                </thead>
                <tbody>
                @foreach($orders as $order)
                    @php
                        // Payment hiển thị:
                        // - Nếu 'refunded' => REFUNDED
                        // - Nếu COD và chưa Delivered => UNPAID
                        // - Ngược lại: in hoa payment
                        $paymentText = strtoupper($order->payment ?? '');
                        if (($order->payment ?? '') === 'refunded') {
                            $paymentText = 'REFUNDED';
                        } elseif (($order->payment ?? '') === 'cod' && (int)$order->status !== 4) {
                            $paymentText = 'UNPAID';
                        }

                        $st = $statusMap[$order->status] ?? ['label' => 'Unknown', 'class' => 'status cancel'];
                    @endphp
                    <tr>
                        <td>#{{ $order->id }}</td>
                        <td>{{ $order->user_fullname }}</td>
                        <td>${{ number_format((float)$order->total_price, 2) }}</td>
                        <td class="text-uppercase">{{ $paymentText }}</td>
                        <td>
                            <span class="{{ $st['class'] }}">{{ $st['label'] }}</span>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <!-- New Customers -->
        <div class="recentCustomers">
            <div class="cardHeader">
                <h2>Recent Customers</h2>
            </div>
            <table>
                @foreach($customers as $customer)
                    <tr>
                        <td width="60px">
                            <div class="imgBx">
                                <img src="{{ '/' . ($customer->avatar ?? 'storage/uploads/user/no_avatar.png') }}" alt="avatar">
                            </div>
                        </td>
                        <td>
                            <a href="{{ url('admin/customer/'.$customer->id) }}">
                                <h4>{{ $customer->fullname }}</h4>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    </div>
@endsection
