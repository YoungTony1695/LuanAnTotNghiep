@php
    // ===== TÍNH TOÁN TỔNG TIỀN =====
    $money = function ($n) { return '$' . number_format((float)$n, 2); };

    $subTotal = 0.0;
    foreach ($order->orderDetails as $od) {
        $subTotal += ((int)$od->quantity) * (float)$od->unit_price;
    }

    $discountPercent = (int)($order->discount ?? 0);
    $discountAmount  = round($subTotal * $discountPercent / 100, 2);

    $taxBase = max($subTotal - $discountAmount, 0);
    $vat     = round($taxBase * 0.10, 2);

    $shipProvince = $order->shipping_province ?? null;
    $shippingFee  = (float)($order->shipping_fee ?? 0);

    $grandComputed = $taxBase + $vat + $shippingFee;
    $displayTotal  = ($order->total_price ?? 0) > 0 ? (float)$order->total_price : $grandComputed;

    // ===== LOGO (base64 cho DomPDF) =====
    $logoCandidates = [
        public_path('customer/assets/img/logopdf.png'),
        public_path('customer/assets/img/logo.png'),
        public_path('customer_assets/img/logopdf.png'),
        public_path('customer_assets/img/logo.png'),
    ];

    $logoSrc = null;
    foreach ($logoCandidates as $p) {
        if (is_file($p)) {
            $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
            if (!in_array($ext, ['png','jpg','jpeg','gif','webp'])) $ext = 'png';
            $logoSrc = 'data:image/'.$ext.';base64,'.base64_encode(@file_get_contents($p));
            break;
        }
    }
    $logoHeight = 85; // px

    // ===== NGÀY & ẢNH CHỮ KÝ/CON DẤU (tùy chọn) =====
    $dt = \Carbon\Carbon::parse($order->created_at ?? now());
    $day = $dt->format('d'); $month = $dt->format('m'); $year = $dt->format('Y');
    $place = 'Hue';

    $stampSrc = $signCompanySrc = $signCustomerSrc = null;
    foreach ([public_path('customer/assets/img/stamp.png'), public_path('customer_assets/img/stamp.png')] as $p) {
        if (is_file($p)) { $e = strtolower(pathinfo($p, PATHINFO_EXTENSION)); $e = in_array($e,['png','jpg','jpeg','webp'])?$e:'png'; $stampSrc = 'data:image/'.$e.';base64,'.base64_encode(@file_get_contents($p)); break; }
    }
    foreach ([public_path('customer/assets/img/sign-company.png'), public_path('customer_assets/img/sign-company.png')] as $p) {
        if (is_file($p)) { $e = strtolower(pathinfo($p, PATHINFO_EXTENSION)); $e = in_array($e,['png','jpg','jpeg','webp'])?$e:'png'; $signCompanySrc = 'data:image/'.$e.';base64,'.base64_encode(@file_get_contents($p)); break; }
    }
    foreach ([public_path('customer/assets/img/sign-customer.png'), public_path('customer_assets/img/sign-customer.png')] as $p) {
        if (is_file($p)) { $e = strtolower(pathinfo($p, PATHINFO_EXTENSION)); $e = in_array($e,['png','jpg','jpeg','webp'])?$e:'png'; $signCustomerSrc = 'data:image/'.$e.';base64,'.base64_encode(@file_get_contents($p)); break; }
    }
@endphp

<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Invoice #{{ $order->id }}</title>
    <style>
        *{ box-sizing:border-box }
        body{ font-family: DejaVu Sans, sans-serif; font-size:12px; color:#111; }
        h1,h2,h3{ margin:0 0 6px; }
        .muted{ color:#666; }
        .small{ font-size:11px; }
        .box{ border:1px solid #ddd; border-radius:4px; padding:8px; }

        table{ width:100%; border-collapse:collapse; }

        /* ===== Header: KHÔNG kẻ line trong header ===== */
        .header td, .header th{ border:0; padding:0; }

        /* Chỉ kẻ 1 đường dưới hàng tiêu đề (logo + Invoice) */
        .header-title-row td{
            border-bottom:1px solid #eee;
            padding-bottom:8px;
        }
        /* Bảng con bên trong hàng tiêu đề: bỏ border/padding để không bị kẻ lần 2 */
        .header-title-row table td, .header-title-row table th{ border:0; padding:0; }

        /* Hàng chứa 2 box Company/Customer (không kẻ) */
        .header-info-row td, .header-info-row th{ border:0; }

        .company-box, .customer-box { margin-top: 8px; }

        /* ===== BẢNG SẢN PHẨM ===== */
        table.items th, table.items td{
            padding:8px;
            border-bottom:1px solid #eeeeee; /* dùng 6 ký tự HEX để DomPDF hiểu được */
            vertical-align:top;
        }
        table.items th{
            background:#b1b1b19a;           /* <— XÁM ĐẬM HƠN */
            text-transform:uppercase;
            font-size:11px;
            letter-spacing:.04em;
        }
        table.items tfoot td{
            border-top:1px dashed #ddd;
            border-bottom:0;
        }

        .right{ text-align:right; }
        .total{ font-weight:700; font-size:14px; }

        /* ===== KHU VỰC KÝ XÁC NHẬN 2 CỘT ===== */
        table.signatures td{
            vertical-align:top;
            width:50%;
            padding:6px 8px;
        }
        .sign-block{
            border:1px dashed #e5e7eb;
            border-radius:4px;
            padding:10px;
        }
        .sign-date{ text-align:center; margin-bottom:4px; color:#444; }
        .sign-title{ text-align:center; font-weight:700; text-transform:uppercase; margin-bottom:6px; }
        .sign-space{ height:70px; text-align:center; }
        .sign-line{ width:75%; border-top:1px dashed #bbb; margin:6px auto 0; height:1px; }
    </style>
</head>
<body>

<table class="header" style="margin-bottom:10px;">
    <!-- Hàng 1: Logo + Invoice -->
    <tr class="header-title-row">
        <td style="width:60%; vertical-align:middle;">
            <table>
                <tr>
                    <td style="width: {{ $logoHeight + 16 }}px; vertical-align:middle;">
                        @if($logoSrc)
                            <img src="{{ $logoSrc }}" alt="Perfetto VN" style="height: {{ $logoHeight }}px;">
                        @endif
                    </td>
                    <td style="vertical-align:middle;">
                        <h2 style="margin:0; line-height:1.2;">Invoice #{{ $order->id }}</h2>
                        <div class="small muted" style="margin-top:2px;">
                            Created: {{ \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') }} &nbsp;|&nbsp;
                            Payment: {{ strtoupper($order->payment) }}
                        </div>
                    </td>
                </tr>
            </table>
        </td>
        <td style="width:40%">&nbsp;</td>
    </tr>

    <!-- Hàng 2: 2 box Company | Customer -->
    <tr class="header-info-row">
        <td style="vertical-align:top;padding-left:10px;">
            <strong>Perfetto VN Co., Ltd</strong><br>
            195 - 197 Phan Dang Luu, Phu Nhuan Ward, VN<br>
            Phone: 0788 940 940<br>
            Email: Baothanhnguyen@gmail.com
        </td>
        <td style="vertical-align:top; padding-left:55px;">
            <h3 style="margin:0 0 4px;">Customer Detail</h3>
            <div><strong>{{ $order->user_fullname }}</strong></div>
            <div>Phone: {{ $order->user_phonenumber }}</div>
            @if(!empty($order->user_email))
                <div>Email: {{ $order->user_email }}</div>
            @endif
            <div>Address: {{ $order->user_address }}</div>
            <div>PostCode: {{ $order->user_postcode }}, {{ $order->user_country }}</div>
        </td>
    </tr>
</table>

<!-- BẢNG SẢN PHẨM -->
<table class="items">
    <thead>
        <tr>
            <th align="left">PRODUCT</th>
            <th>COLOR</th>
            <th>SIZE</th>
            <th class="right">UNIT PRICE</th>
            <th class="right">QTY</th>
            <th class="right">SUBTOTAL</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($order->orderDetails as $od)
        @php
            $unit = (float)$od->unit_price;
            $qty  = (int)$od->quantity;
            $line = $unit * $qty;
        @endphp
        <tr>
            <td>{{ $od->productDetail->product->productname ?? '—' }}</td>
            <td class="right">{{ $od->productDetail->color ?? '—' }}</td>
            <td class="right">{{ $od->productDetail->size ?? '—' }}</td>
            <td class="right">{{ $money($unit) }}</td>
            <td class="right">{{ $qty }}</td>
            <td class="right">{{ $money($line) }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5" class="right">Subtotal</td>
            <td class="right">{{ $money($subTotal) }}</td>
        </tr>
        <tr>
            <td colspan="5" class="right">Discount {{ $discountPercent ? "({$discountPercent}%)" : '' }}</td>
            <td class="right">{{ $discountPercent ? '- '.$money($discountAmount) : $money(0) }}</td>
        </tr>
        <tr>
            <td colspan="5" class="right">VAT (10%)</td>
            <td class="right">{{ $money($vat) }}</td>
        </tr>
        <tr>
            <td colspan="5" class="right">Shipping {{ $shipProvince ? "({$shipProvince})" : '' }}</td>
            <td class="right">{{ $money($shippingFee) }}</td>
        </tr>
        <tr>
            <td colspan="5" class="right total">Total</td>
            <td class="right total">{{ $money($displayTotal) }}</td>
        </tr>
    </tfoot>
</table>

<!-- KÝ XÁC NHẬN 2 CỘT -->
<table class="signatures" style="margin-top:50px;">
    <tr>
        <td>
            <div class="sign-title">COMPANY REPRESENTATIVE</div>
            <div class="sign-space">
                @if($signCompanySrc)
                    <img src="{{ $signCompanySrc }}" alt="Company Sign" style="height:50px;">
                @endif
                @if($stampSrc)
                    <img src="{{ $stampSrc }}" alt="Company Stamp" style="height:250px; margin-left:5px;">
                @endif
            </div>
        </td>
        <td>
            <div class="sign-title">CUSTOMER</div>
            <div class="sign-space">
                @if($signCustomerSrc)
                    <img src="{{ $signCustomerSrc }}" alt="Customer Sign" style="height:50px;">
                @endif
            </div>
            <div class="sign-line"></div>
        </td>
    </tr>
</table>

</body>
</html>
