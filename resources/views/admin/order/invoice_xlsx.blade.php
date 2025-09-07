@php
    $subTotal = 0.0;
    foreach ($order->orderDetails as $od) {
        $subTotal += ((int)$od->quantity) * (float)$od->unit_price;
    }
    $discountPercent = (int)($order->discount ?? 0);
    $discountAmount  = round($subTotal * $discountPercent / 100, 2);
    $taxBase         = max($subTotal - $discountAmount, 0);
    $vat             = round($taxBase * 0.10, 2);
    $shippingFee     = (float)($order->shipping_fee ?? 0);
    $total           = $taxBase + $vat + $shippingFee;
@endphp

<table>
    {{-- Row 1: Title left | meta right --}}
    <tr>
        <td>Invoice #{{ $order->id }}</td><td></td><td></td>
        <td>Created: {{ \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') }} | Payment: {{ strtoupper($order->payment) }}</td>
        <td></td><td></td>
    </tr>

    {{-- Rows 2–5: Company | Customer (box) --}}
    <tr>
        <td><strong>Perfetto VN Co., Ltd</strong></td><td></td><td></td>
        <td><strong>Customer Detail</strong></td><td></td><td></td>
    </tr>
    <tr>
        <td>195 - 197 Phan Dang Luu, Phu Nhuan Ward, VN</td><td></td><td></td>
        <td>{{ $order->user_fullname }}</td><td></td><td></td>
    </tr>
    {{-- PHONE riêng 1 hàng --}}
    <tr>
        <td>Phone: 0788 940 940</td><td></td><td></td>
        <td>Phone: {{ $order->user_phonenumber }}</td><td></td><td></td>
    </tr>
    {{-- EMAIL riêng 1 hàng (xuống 1 ô) --}}
    <tr>
        <td>Email: Baothanhnguyen@gmail.com</td><td></td><td></td>
        <td>Email: {{ $order->user_email }}</td><td></td><td></td>
    </tr>

    {{-- Row 6: spacer --}}
    <tr><td></td></tr>

    {{-- Row 7: table header --}}
    <tr>
        <td>PRODUCT</td>
        <td>COLOR</td>
        <td>SIZE</td>
        <td>UNIT PRICE</td>
        <td>QTY</td>
        <td>SUBTOTAL</td>
    </tr>

    {{-- Items --}}
    @foreach ($order->orderDetails as $od)
        @php
            $unit = (float)$od->unit_price;
            $qty  = (int)$od->quantity;
            $line = $unit * $qty;
        @endphp
        <tr>
            <td>{{ $od->productDetail->product->productname ?? '' }}</td>
            <td>{{ $od->productDetail->color ?? '' }}</td>
            <td>{{ $od->productDetail->size ?? '' }}</td>
            <td>{{ $unit }}</td>  {{-- để Excel format tiền tệ bằng AfterSheet --}}
            <td>{{ $qty }}</td>
            <td>{{ $line }}</td>
        </tr>
    @endforeach

    {{-- Summary --}}
    <tr>
        <td colspan="5" align="right">Subtotal</td>
        <td>{{ $subTotal }}</td>
    </tr>
    <tr>
        <td colspan="5" align="right">Discount ({{ $discountPercent }}%)</td>
        <td>{{ -$discountAmount }}</td>
    </tr>
    <tr>
        <td colspan="5" align="right">VAT (10%)</td>
        <td>{{ $vat }}</td>
    </tr>
    <tr>
        <td colspan="5" align="right">
            Shipping {{ $order->shipping_province ? '(' . $order->shipping_province . ')' : '' }}
        </td>
        <td>{{ $shippingFee }}</td>
    </tr>
    <tr>
        <td colspan="5" align="right"><strong>Total</strong></td>
        <td><strong>{{ $total }}</strong></td>
    </tr>
</table>
