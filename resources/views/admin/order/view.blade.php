@extends('admin.layout.master')

@section('title', 'Orders List')

@section('body')
@php
    // Map label + class badge cho status (đồng bộ với customer)
    $statusMap = [
        0 => ['label' => 'Pending',   'class' => 'status pending'],
        1 => ['label' => 'Confirmed', 'class' => 'status inprogress'],
        2 => ['label' => 'Packed',    'class' => 'status packed'],
        3 => ['label' => 'Shipping',  'class' => 'status primary'],
        4 => ['label' => 'Delivered', 'class' => 'status delivered'],
        5 => ['label' => 'Canceled',  'class' => 'status cancel'],
        6 => ['label' => 'Return Requested','class' => 'status return'],
        7 => ['label' => 'Returned',  'class' => 'status return'],
    ];
@endphp

<div class="details details2">
    <div class="recentOrders">
        <div class="cardHeader">
            <h2>Orders List</h2>
        </div>

        <table>
            <thead>
                <tr>
                    <td>ID</td>
                    <td>Full Name</td>
                    <td>Phone Number</td>
                    <td>Order Date</td>
                    <td>Total Price</td>
                    <td>Order Status</td>
                    <td class="text-center">Payment Method</td>
                    <td>Action</td>
                </tr>
            </thead>
            <tbody>
            @foreach($orders as $order)
                @php
                    $st = $statusMap[$order->status] ?? ['label'=>'Unknown','class'=>'status cancel'];
                    $methodLabel = $order->payment_method_label;      // VNPAY / VIETQR / COD ...
                    $statusLabel = $order->payment_status_label;      // Paid / Unpaid / Refunded
                    $badgeClass  = strtolower($statusLabel) === 'paid'
                                    ? 'paid'
                                    : (strtolower($statusLabel) === 'refunded' ? 'refunded' : 'unpaid');
                @endphp

                <tr>
                    <td>#{{ $order->id }}</td>

                    <td>
                        <a href="{{ url('admin/customer/'.$order->user_id) }}">
                            <img class="user-img mr-10" src="{{ $order->user->avatar ?? '/storage/uploads/user/no_avatar.png' }}" alt="">
                            <strong style="color:#0f0f0f">{{ $order->user_fullname }}</strong>
                        </a>
                    </td>

                    <td>{{ $order->user_phonenumber }}</td>
                    <td>{{ $order->created_at }}</td>
                    <td>${{ number_format((float)$order->total_price, 2) }}</td>

                    <td id="order-{{ $order->id }}">
                        <span class="{{ $st['class'] }}">{{ $st['label'] }}</span>
                    </td>

                    {{-- Payment Method + Payment Status (dùng accessor) --}}
                    <td class="text-center payment-cell"
                        data-method="{{ $methodLabel }}" data-status="{{ $statusLabel }}">
                        <span class="pmethod">{{ $methodLabel }}</span>
                        <span class="pay-badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                    </td>

                    <td>
                        {{-- Pending -> cho phép Confirm --}}
                        @if((int)$order->status === 0)
                            <button class="btn btn-confirm me-2" data-id="{{ $order->id }}">Confirm</button>
                        @endif

                        {{-- Packed -> Create Shipment --}}
                        @if((int)$order->status === 2)
                            <a href="{{ url('admin/order/'.$order->id) }}" class="btn btn-secondary me-2">Create Shipment</a>
                        @endif

                        {{-- Return Requested -> Review --}}
                        @if((int)$order->status === 6)
                            <a href="{{ url('admin/order/'.$order->id) }}" class="btn btn-warning me-2">Review Return</a>
                        @endif

                        <a href="{{ url('admin/order/'.$order->id) }}" class="btn">Detail</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        {{ $orders->links() }}
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll('.btn-confirm').forEach(function(btn){
    btn.addEventListener('click', function(){
      var orderId = this.dataset.id;
      var row = this.closest('tr');

      fetch("{{ url('admin/order/confirm') }}", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": "{{ csrf_token() }}"
        },
        body: JSON.stringify({ order_id: orderId })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          // 1) Cập nhật trạng thái -> Packed
          var statusCell = row.querySelector('#order-' + orderId);
          if (statusCell) {
            statusCell.innerHTML = '<span class="status packed">Packed</span>';
          }

          // 2) Cập nhật badge thanh toán tại chỗ:
          //    Sau Confirm, accessor server sẽ trả Paid cho VNPAY/VIETQR.
          //    Ở frontend, đổi badge nếu method là VNPAY hoặc VIETQR.
          var pCell = row.querySelector('.payment-cell');
          if (pCell) {
            var methodText = (pCell.dataset.method || '').toUpperCase();
            var badge = pCell.querySelector('.pay-badge');

            if (methodText === 'VNPAY' || methodText === 'VIETQR') {
              if (badge) {
                badge.classList.remove('unpaid','refunded');
                badge.classList.add('paid');
                badge.textContent = 'Paid';
              }
              pCell.dataset.status = 'Paid';
            }
          }

          // 3) Cập nhật Action
          var actionTd = row.querySelector('td:last-child');
          actionTd.innerHTML = `
            <a href="/admin/order/${orderId}" class="btn btn-secondary me-2">Create Shipment</a>
            <a href="/admin/order/${orderId}" class="btn">Detail</a>
          `;
        } else {
          alert(data.message || 'Confirm failed!');
        }
      })
      .catch(err => {
        console.error(err);
        alert('Error when confirming order.');
      });
    });
  });
});
</script>
@endsection

<style>
/* Base badge */
.status{
  display:inline-block;
  padding:2px 10px;
  border-radius:8px;
  font-size:12px;
  line-height:1.6;
  font-weight:600;
  border:1px solid transparent;
  letter-spacing:.2px;
  user-select:none;
}

/* Badge riêng cho Packed */
.status.packed{
  color:#b45309;
  background:#fff7ed;
  border-color:#fdba74;
}

/* Payment method + status */
.pmethod{
  font-weight: 400;
  letter-spacing: .02em;
}
.pay-badge{
  display: inline-block;
  margin-left: 6px;
  padding: 2px 8px;
  font-size: 12px;
  font-weight: 600;
  border-radius: 999px;
  border: 1px solid #e5e7eb;
  background: #f3f4f6;
  color: #374151;
}
.pay-badge.paid{
  background: #ffffff;
  border-color: #14c451;
  color: #166534;
}
.pay-badge.unpaid{
  background: #ffffff;
  border-color: #e98484;
  color: #f70f0f;
}
.pay-badge.refunded{
  background: #fff7ed;
  border-color: #fdba74;
  color: #7c2d12;
}
</style>
