@extends('customer.layout.account')

@section('account_body')
    <h3 class="account-content-title mb-20">Orders History</h3>
    <div class="account-table-area">
        <table class="account-table">
            <thead>
            <tr>
                <th>Order ID</th>
                <th>Date / Time</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Total Price</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @foreach($orders as $order)
                @php
                    // Map nhãn + class hiển thị (giữ nguyên theo hệ của bạn)
                    $statusMap = [
                        0 => ['label' => 'Pending',          'class' => 'pending'],
                        1 => ['label' => 'Confirmed',        'class' => 'inprogress'],
                        2 => ['label' => 'Packed',           'class' => 'inprogress'],
                        3 => ['label' => 'Shipping',         'class' => 'inprogress'],
                        4 => ['label' => 'Delivered',        'class' => 'delivered'],
                        5 => ['label' => 'Canceled',         'class' => 'cancel'],
                        6 => ['label' => 'Return Requested', 'class' => 'return'],
                        7 => ['label' => 'Returned',         'class' => 'return'],
                    ];
                    $st = $statusMap[$order->status] ?? ['label'=>'Unknown','class'=>'cancel'];

                    // Cho phép Return nếu đơn Delivered trong vòng 7 ngày
                    $canReturn = (int)$order->status === 4 && \Carbon\Carbon::parse($order->created_at)->diffInDays(now()) <= 7;
                @endphp

                <tr id="ord-{{ $order->id }}">
                    <td>#{{ $order->id }}</td>
                    <td>{{ \Carbon\Carbon::parse($order->created_at)->format('M d, Y') }}</td>

                    {{-- ==== Payment hiển thị theo accessor (COD/VietQR) ==== --}}
                    <td>{{ $order->payment_status_label }}</td>

                    <td>
                        <span class="status {{ $st['class'] }}">{{ $st['label'] }}</span>
                    </td>

                    <td>${{ number_format((float)$order->total_price, 2) }}</td>
                    <td>
                        {{-- Pending: cho hủy --}}
                        @if((int)$order->status === 0)
                            <form action="/my-account/order/updateOrderStatus" method="POST" style="display:inline;">
                                @csrf
                                <input type="hidden" name="order_id" value="{{ $order->id }}">
                                <input type="hidden" name="action" value="cancel">
                                <button class="btn btn-secondary cancel" type="submit">Cancel</button>
                            </form>
                        @endif

                        {{-- Shipping: khách xác nhận đã nhận --}}
                        @if((int)$order->status === 3)
                            <form action="/my-account/order/updateOrderStatus" method="POST" style="display:inline;">
                                @csrf
                                <input type="hidden" name="order_id" value="{{ $order->id }}">
                                <input type="hidden" name="action" value="received">
                                <button class="btn btn-danger received" type="submit">Received</button>
                            </form>
                        @endif

                        {{-- Delivered trong 7 ngày: cho yêu cầu hoàn trả --}}
                        @if($canReturn)
                            <form action="/my-account/order/updateOrderStatus" method="POST" style="display:inline;">
                                @csrf
                                <input type="hidden" name="order_id" value="{{ $order->id }}">
                                <input type="hidden" name="action" value="return_request">
                                <button class="btn btn-warning" type="submit">Return</button>
                            </form>
                        @endif

                        <a href="/my-account/order/{{ $order->id }}" class="btn btn-primary detail">Detail</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    {{ $orders->links() }}
@endsection
