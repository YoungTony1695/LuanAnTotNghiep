<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class FaqController extends Controller
{
    public function chat(Request $r): JsonResponse
    {
        $data = $r->validate([
            'question' => 'required|string|max:500',
        ]);

        $qRaw = trim($data['question']);
        $q    = $this->normalize($qRaw);

        // ===== INTENTS động (ưu tiên) =====
        if ($resp = $this->handleBestSellers($q))          return $resp;
        if ($resp = $this->handleProductSearch($q))        return $resp;
        if ($resp = $this->handleCoupons($q))              return $resp;
        if ($resp = $this->handleOrderStatus($q, $qRaw))   return $resp;
        if ($resp = $this->handleOrderTracking($q, $qRaw)) return $resp;
        if ($resp = $this->handleShippingInfo($q, $qRaw))  return $resp;
        

        // ===== Matching FAQ chuẩn =====
        $answers   = config('chatbot.faqs', []);
        $synonyms  = config('chatbot.synonyms', []);
        $threshold = (float) (config('chatbot.thresholds.similarity', 62.0));
        $levMax    = (int) (config('chatbot.thresholds.levenshtein_max', 3));

        // 1) contains theo key và synonyms
        foreach ($answers as $key => $ans) {
            $keyNorm = $this->normalize($key);
            if ($keyNorm !== '' && Str::contains($q, $keyNorm)) {
                return $this->ok($key, $ans, 'faq', 100, $qRaw);
            }
            $alts = isset($synonyms[$key]) ? $synonyms[$key] : [];
            foreach ($alts as $alt) {
                $altNorm = $this->normalize($alt);
                if ($altNorm !== '' && Str::contains($q, $altNorm)) {
                    return $this->ok($key, $ans, 'faq', 95, $qRaw, $alt);
                }
            }
        }

        // 2) fuzzy (similar_text + Levenshtein)
        $best = ['score' => 0, 'key' => null, 'alt' => null];
        foreach ($answers as $key => $ans) {
            $cands = array_merge([$key], isset($synonyms[$key]) ? $synonyms[$key] : []);
            foreach ($cands as $cand) {
                $candNorm = $this->normalize($cand);
                $score = $this->similarity($q, $candNorm);

                if ($score < 100 && mb_strlen($candNorm) <= 14) {
                    $lev = levenshtein($q, $candNorm);
                    if ($lev <= $levMax) {
                        $score = max($score, 90 - ($lev * 5));
                    }
                }
                if ($score > $best['score']) {
                    $best = ['score' => $score, 'key' => $key, 'alt' => $cand];
                }
            }
        }

        if ($best['key'] && $best['score'] >= $threshold) {
            return $this->ok($best['key'], $answers[$best['key']], 'faq-fuzzy', round($best['score'], 1), $qRaw, $best['alt']);
        }

        // ===== Fallback =====
        return response()->json([
            'matched'    => null,
            'answer'     => 'Xin lỗi, câu hỏi này chưa có trong FAQ. Bạn vui lòng liên hệ hotline để được hỗ trợ chi tiết nhé.',
            'type'       => 'fallback',
            'confidence' => 0,
            'question'   => $qRaw,
            'suggests'   => $this->suggestShortcuts($answers),
        ]);
    }

    /* ===================== INTENTS ===================== */

    /** Best sellers */
    private function handleBestSellers(string $q): ?JsonResponse
    {
        if (!Str::contains($q, ['ban chay', 'best', 'top', 'nhieu nguoi mua', 'hot'])) {
            return null;
        }
        if (!Schema::hasTable('products')) {
            return $this->dyn('best_seller', 'Chưa có dữ liệu sản phẩm để gợi ý.', []);
        }

        $selects = [
            Schema::hasColumn('products', 'id')           ? 'id'           : DB::raw('NULL as id'),
            Schema::hasColumn('products', 'slug')         ? 'slug'         : DB::raw('NULL as slug'),
            Schema::hasColumn('products', 'productname')  ? 'productname'  : DB::raw('NULL as productname'),
            Schema::hasColumn('products', 'price')        ? 'price'        : DB::raw('NULL as price'),
            Schema::hasColumn('products', 'price_sale')   ? 'price_sale'   : DB::raw('NULL as price_sale'),
            Schema::hasColumn('products', 'image_1')      ? 'image_1'      : DB::raw('NULL as image_1'),
            Schema::hasColumn('products', 'image_2')      ? 'image_2'      : DB::raw('NULL as image_2'),
            Schema::hasColumn('products', 'image')        ? 'image'        : DB::raw('NULL as image'),
            Schema::hasColumn('products', 'rating_avg')   ? 'rating_avg'   : DB::raw('NULL as rating_avg'),
            Schema::hasColumn('products', 'rating_count') ? 'rating_count' : DB::raw('NULL as rating_count'),
            Schema::hasColumn('products', 'sold')         ? 'sold'         : DB::raw('NULL as sold'),
            Schema::hasColumn('products', 'created_at')   ? 'created_at'   : DB::raw('NULL as created_at'),
        ];

        $qProducts = DB::table('products');
        if (Schema::hasColumn('products', 'sold')) {
            $qProducts->orderByDesc('sold');
        } elseif (Schema::hasColumn('products', 'created_at')) {
            $qProducts->orderByDesc('created_at');
        } else {
            $qProducts->orderByDesc('id');
        }

        $rows = $qProducts->limit(6)->get($selects);

        $items = [];
        foreach ($rows as $p) {
            $items[] = $this->itemProduct($p);
        }

        return $this->dyn('best_seller', 'Top sản phẩm bán chạy:', $items);
    }

    /** Tìm kiếm sản phẩm */
    private function handleProductSearch(string $q): ?JsonResponse
    {
        if (!Str::contains($q, ['tim', 'co', 'san pham', 'product', 'kiem', 'mua'])) {
            return null;
        }
        if (!Schema::hasTable('products')) {
            return $this->dyn('product_search', 'Không tìm thấy sản phẩm phù hợp.', []);
        }

        // bỏ stopwords sau normalize để lấy keyword
        $stop  = ['tim', 'co', 'khong', 'khoi', 'san', 'pham', 'product', 'nao', 'gi', 'loai', 'kiem', 'mua', 'ban'];
        $tokens = array_filter(explode(' ', $q), function ($t) use ($stop) {
            return $t !== '' && !in_array($t, $stop, true);
        });
        $keyword = trim(implode(' ', $tokens));
        if ($keyword === '') {
            return null; // nhường cho FAQ nếu không có keyword
        }

        $query = DB::table('products');

        $query->where(function ($qq) use ($keyword) {
            if (Schema::hasColumn('products', 'productname')) {
                $qq->orWhere('productname', 'like', '%' . $keyword . '%');
            }
            if (Schema::hasColumn('products', 'slug')) {
                $qq->orWhere('slug', 'like', '%' . $keyword . '%');
            }
            if (Schema::hasColumn('products', 'id') && ctype_digit(preg_replace('/\D/', '', $keyword))) {
                $qq->orWhere('id', (int)$keyword);
            }
            if (Schema::hasColumn('products', 'description')) {
                $qq->orWhere('description', 'like', '%' . $keyword . '%');
            }
            if (Schema::hasColumn('products', 'brand')) {
                $qq->orWhere('brand', 'like', '%' . $keyword . '%');
            }
        });

        $query->orderByDesc(Schema::hasColumn('products', 'created_at') ? 'created_at' : 'id');

        $selects = [
            Schema::hasColumn('products', 'id')           ? 'id'           : DB::raw('NULL as id'),
            Schema::hasColumn('products', 'slug')         ? 'slug'         : DB::raw('NULL as slug'),
            Schema::hasColumn('products', 'productname')  ? 'productname'  : DB::raw('NULL as productname'),
            Schema::hasColumn('products', 'price')        ? 'price'        : DB::raw('NULL as price'),
            Schema::hasColumn('products', 'price_sale')   ? 'price_sale'   : DB::raw('NULL as price_sale'),
            Schema::hasColumn('products', 'image_1')      ? 'image_1'      : DB::raw('NULL as image_1'),
            Schema::hasColumn('products', 'image_2')      ? 'image_2'      : DB::raw('NULL as image_2'),
            Schema::hasColumn('products', 'image')        ? 'image'        : DB::raw('NULL as image'),
            Schema::hasColumn('products', 'rating_avg')   ? 'rating_avg'   : DB::raw('NULL as rating_avg'),
            Schema::hasColumn('products', 'rating_count') ? 'rating_count' : DB::raw('NULL as rating_count'),
        ];

        $rows = $query->limit(6)->get($selects);

        if (!$rows || $rows->isEmpty()) {
            return $this->dyn('product_search', 'Không tìm thấy sản phẩm phù hợp.', []);
        }

        $items = [];
        foreach ($rows as $p) {
            $items[] = $this->itemProduct($p);
        }

        return $this->dyn('product_search', 'Mình tìm thấy vài sản phẩm phù hợp nè:', $items);
    }

    /** Coupons / voucher */
    private function handleCoupons(string $q): ?JsonResponse
    {
        if (!Str::contains($q, ['ma giam gia', 'coupon', 'voucher', 'khuyen mai'])) {
            return null;
        }
        if (!Schema::hasTable('coupons')) {
            return $this->dyn('coupon', 'Hiện chưa có mã giảm giá nào, bạn theo dõi mục Khuyến mãi nhé!', []);
        }

        $now = now();

        $cols = [];
        $cols[] = Schema::hasColumn('coupons', 'code') ? 'code' : DB::raw("'CODE' as code");
        if (Schema::hasColumn('coupons', 'type'))  $cols[] = 'type';
        if (Schema::hasColumn('coupons', 'value')) $cols[] = 'value';

        $coupons = DB::table('coupons')
            ->when(Schema::hasColumn('coupons', 'active'), function ($q) {
                return $q->where('active', 1);
            })
            ->when(Schema::hasColumn('coupons', 'starts_at') && Schema::hasColumn('coupons', 'expires_at'), function ($q) use ($now) {
                return $q->where('starts_at', '<=', $now)->where('expires_at', '>=', $now);
            })
            ->orderByDesc(Schema::hasColumn('coupons', 'id') ? 'id' : DB::raw('1'))
            ->take(3)
            ->get($cols);

        if (!$coupons || $coupons->isEmpty()) {
            return $this->dyn('coupon', 'Hiện chưa có mã giảm giá nào, bạn theo dõi mục Khuyến mãi nhé!', []);
        }

        $items = [];
        foreach ($coupons as $c) {
            $label = $c->code;
            if (isset($c->value) && $c->value !== null) {
                $label .= ' - Giảm ' . $c->value . (isset($c->type) && $c->type === 'percent' ? '%' : '$');
            }
            $items[] = [
                'thumb'    => $this->icon('coupon'),
                'label'    => $label,
                'subtitle' => 'Dùng tại bước thanh toán',
                'badge'    => ['label' => 'Coupon', 'color' => '#0ea5e9'],
                'url'      => '',
                'cta'      => ['label' => 'Sao chép', 'url' => ''],
            ];
        }

        return $this->dyn('coupon', 'Các mã giảm giá đang có:', $items);
    }

    /** Tra cứu đơn hàng (thông tin chung) */
    private function handleOrderStatus(string $q, string $qRaw): ?JsonResponse
    {
        // Hỏi chung chung → gợi ý nhập mã
        if (Str::contains($q, ['don hang', 'tra cuu', 'kiem tra don', 'order', 'ma don'])) {
            return $this->dyn('order_status', 'Bạn nhập giúp mình **mã đơn** (ví dụ: ORD125 hoặc 125) để tra cứu nhé.', []);
        }

        // Người dùng nhập thẳng mã đơn (ORDxxx hoặc số)
        $rawCompact = str_replace(' ', '', $qRaw);
        if (!preg_match('/^(ord)?\d+$/i', $rawCompact)) {
            return null;
        }

        $orderId = (int) preg_replace('/\D/', '', $rawCompact);
        if (!$orderId || !Schema::hasTable('orders')) {
            return $this->dyn('order_status', 'Không tìm thấy đơn hàng này.', []);
        }

        $order = DB::table('orders')->where('id', $orderId)->first();
        if (!$order) {
            return $this->dyn('order_status', "Không có đơn hàng #{$orderId}.", []);
        }

        $statusText = $this->mapOrderStatus(isset($order->status) ? (int)$order->status : -1);
        $color      = $this->statusColor(isset($order->status) ? (int)$order->status : -1);

        $total = isset($order->total_price) ? $this->moneyUSD($order->total_price) : '$0';
        $date  = isset($order->created_at)  ? (string)$order->created_at : '';

        // Trỏ về route hiện có (cần đăng nhập guard:web)
        $detailUrl = url('/my-account/order/' . $order->id);

        $items = [[
            'thumb'        => $this->icon('order'),
            'label'        => "Đơn #{$order->id}",
            'subtitle'     => $date !== '' ? "Ngày tạo: {$date}" : '',
            'price'        => $total,
            'price_old'    => null,
            'discount_pct' => null,
            'rating'       => null,
            'rating_count' => null,
            'badge'        => ['label' => $statusText, 'color' => $color],
            'url'          => $detailUrl,
            'cta'          => ['label' => 'Xem chi tiết', 'url' => $detailUrl],
        ]];

        return $this->dyn('order_status', "Kết quả tra cứu cho đơn #{$orderId}:", $items);
    }

    /** Thông tin vận chuyển (shipping fee / khu vực) */
    private function handleShippingInfo(string $q, string $qRaw): ?JsonResponse
    {
        if (!Str::contains($q, ['ship', 'van chuyen', 'phi ship', 'giao hang', 'shipping', 'phi van chuyen'])) {
            return null;
        }

        // Nếu có bảng shipping_rates thì lấy ra; nếu không dùng câu trả lời chuẩn trong config
        if (!Schema::hasTable('shipping_rates')) {
            return $this->ok('ship', config('chatbot.faqs.ship', 'Shop giao hàng toàn quốc: nội thành 1–2 ngày, ngoại tỉnh 3–5 ngày. Đơn trên 300k freeship.'), 'faq', 100, $qRaw);
        }

        $rows = DB::table('shipping_rates')
            ->orderBy('province')
            ->get([
                Schema::hasColumn('shipping_rates', 'province')   ? 'province'   : DB::raw("'' as province"),
                Schema::hasColumn('shipping_rates', 'fee')        ? 'fee'        : DB::raw('0 as fee'),
                Schema::hasColumn('shipping_rates', 'updated_at') ? 'updated_at' : DB::raw("NULL as updated_at"),
            ]);

        if (!$rows || $rows->isEmpty()) {
            return $this->ok('ship', config('chatbot.faqs.ship', 'Shop giao hàng toàn quốc: nội thành 1–2 ngày, ngoại tỉnh 3–5 ngày. Đơn trên 300k freeship.'), 'faq', 100, $qRaw);
        }

        $items = [];
        foreach ($rows as $r) {
            $fee = isset($r->fee) ? $this->moneyUSD($r->fee) : '$0';
            $items[] = [
                'thumb'        => $this->icon('shipping'),
                'label'        => $r->province ?: 'Khu vực',
                'subtitle'     => isset($r->updated_at) ? ('Cập nhật: ' . (string)$r->updated_at) : '',
                'price'        => $fee,
                'price_old'    => null,
                'discount_pct' => null,
                'rating'       => null,
                'rating_count' => null,
                'badge'        => ['label' => 'Phí ship', 'color' => '#0ea5e9'],
                'url'          => '',
                'cta'          => ['label' => 'Xem chi tiết', 'url' => ''],
            ];
        }

        return $this->dyn('shipping_info', 'Phí vận chuyển theo khu vực:', $items);
    }

    /** Tra cứu tiến độ giao hàng (giả lập) */
   /** Tra cứu tiến độ giao hàng (theo status thật trong bảng orders) */
private function handleOrderTracking(string $q, string $qRaw): ?JsonResponse
{
    if (!Str::contains($q, [
        'tien do don','tien do giao','dang giao','giao den dau','giao toi dau',
        'trang thai giao','trang thai don','trang thai van chuyen',
        'don toi dau','don hang toi dau','van chuyen den dau','tracking','đơn hàng','ship toi dau'
    ])) {
        return null;
    }

    // Bắt mã đơn (ORDxxx hoặc số)
    if (!preg_match('/(?:^|\D)(?:ord)?\s*(\d{1,8})/i', $qRaw, $m)) {
        return $this->dyn('order_tracking', 'Bạn vui lòng cung cấp **mã đơn** (ví dụ: ORD123 hoặc 123).', []);
    }
    $orderId = (int)$m[1];

    if (!$orderId || !Schema::hasTable('orders')) {
        return $this->dyn('order_tracking', 'Không tìm thấy đơn hàng này.', []);
    }

    $order = DB::table('orders')->where('id', $orderId)->first();
    if (!$order) {
        return $this->dyn('order_tracking', "Không có đơn hàng #{$orderId}.", []);
    }

    // Lấy status thật
    $status = isset($order->status) ? (int)$order->status : -1;

    // Nếu đơn đã hủy
    if ($status === 0) {
        $items = [[
            'thumb'    => $this->icon('order'),
            'label'    => 'Đơn hàng đã hủy',
            'subtitle' => $this->orderTime($order, ['canceled_at','updated_at','created_at']),
            'badge'    => ['label' => 'Đã hủy', 'color' => '#ef4444'],
            'url'      => '',
            'cta'      => ['label' => '', 'url' => ''],
        ]];
        return $this->dyn('order_tracking', "Tiến độ đơn hàng #{$orderId}:", $items);
    }

    // Map các bước tiến độ theo business của bạn
    // 1: Confirmed, 2: Preparing, 3: Shipping, 4: Delivered, 5: Returned
    $stepsDef = [
        1 => ['label' => 'Đã xác nhận đơn',   'icon' => 'received',          'time_cols' => ['confirmed_at','created_at']],
        2 => ['label' => 'Đang chuẩn bị hàng','icon' => 'packing',           'time_cols' => ['packed_at','prepared_at','updated_at']],
        3 => ['label' => 'Đang vận chuyển',   'icon' => 'transit',           'time_cols' => ['shipped_at','handover_at','updated_at']],
        4 => ['label' => 'Đã giao thành công','icon' => 'out_for_delivery',  'time_cols' => ['delivered_at','delivered_on','updated_at']],
        5 => ['label' => 'Đã hoàn hàng',      'icon' => 'handover',          'time_cols' => ['returned_at','updated_at']],
    ];

    // Nếu có ETA/Estimated Delivery thì dùng cho bước kế tiếp
    $etaCols = ['estimated_delivery','estimated_arrival','eta','delivery_estimated'];

    $items = [];
    foreach ($stepsDef as $s => $def) {
        $isDone = $status >= $s && $status !== 5; // returned sẽ đánh dấu done ở bước 5 riêng
        if ($status === 5) { // Returned: mọi bước trước coi như done, bước 5 done
            $isDone = $s <= 5;
        }
        // Bước hiện tại (chưa hoàn tất) => cố gắng show ETA
        $subtitle = '';
        if ($isDone) {
            $subtitle = $this->orderTime($order, $def['time_cols']); // thời gian thực nếu có
            if ($s === 4 && $status >= 4) {
                // Delivered: hiển thị "Hoàn tất"
                $subtitle = $subtitle !== '' ? $subtitle : 'Hoàn tất';
            }
        } else {
            $eta = $this->orderTime($order, $etaCols, true); // isEstimate = true
            $subtitle = $eta; // có thể rỗng nếu DB không có cột ETA
        }

        $items[] = [
            'thumb'    => $this->icon($def['icon']),
            'label'    => $def['label'],
            'subtitle' => $subtitle,
            'badge'    => [
                'label' => $isDone ? 'Hoàn tất' : 'Đang xử lý',
                'color' => $isDone ? '#16a34a' : '#f59e0b'
            ],
            'url'      => '',
            'cta'      => ['label' => '', 'url' => ''],
        ];

        // Nếu dừng đúng ở bước status hiện tại (chưa delivered/returned) thì không vẽ các bước sau
        if ($status === $s && $status < 4) break;
        // Nếu đã delivered (4) hoặc returned (5) thì vẽ đủ đến bước tương ứng
        if (($status === 4 && $s === 4) || ($status === 5 && $s === 5)) break;
    }

    return $this->dyn('order_tracking', "Tiến độ đơn hàng #{$orderId}:", $items);
}

/**
 * Lấy thời gian theo cột có thật trong DB rồi format bằng humanTime().
 * - $cols: danh sách tên cột ưu tiên (sẽ lấy cột tồn tại + có giá trị đầu tiên)
 * - $isEstimate: true => thêm tiền tố "Dự kiến ..." (dành cho ETA)
 */
private function orderTime($order, array $cols, bool $isEstimate = false): string
{
    foreach ($cols as $c) {
        if (Schema::hasColumn('orders', $c) && isset($order->{$c}) && $order->{$c}) {
            try {
                $dt = $order->{$c} instanceof \DateTimeInterface
                    ? Carbon::parse($order->{$c})
                    : Carbon::parse((string)$order->{$c});
                return $this->humanTime($dt, $isEstimate);
            } catch (\Exception $e) {
                // ignore parse error, try next col
            }
        }
    }
    return '';
}


    /* ===================== HELPERS ===================== */

    private function dyn(string $matched, string $answer, array $items): JsonResponse
    {
        return response()->json([
            'type'     => 'dynamic',
            'matched'  => $matched,
            'answer'   => $answer,
            'items'    => $items,
            'suggests' => $this->suggestShortcuts(config('chatbot.faqs', [])),
        ]);
    }

    // Map 1 product -> item cho widget
    private function itemProduct($p): array
    {
        $name = (isset($p->productname) && $p->productname) ? $p->productname : 'Sản phẩm';

        // Giá: ưu tiên price_sale nếu có
        $priceOld = null;
        $price    = null;
        $discount = null;

        $hasSale  = isset($p->price_sale) && $p->price_sale !== null && $p->price_sale !== '' && (float)$p->price_sale > 0;
        $hasPrice = isset($p->price) && $p->price !== null && $p->price !== '';

        if ($hasSale && $hasPrice && (float)$p->price_sale < (float)$p->price) {
            $priceOld = $this->moneyUSD($p->price);
            $price    = $this->moneyUSD($p->price_sale);
            $discount = $this->calcDiscountPct($p->price, $p->price_sale);
        } elseif ($hasPrice) {
            $price    = $this->moneyUSD($p->price);
        }

        $url = '';
        if (isset($p->slug) && $p->slug) {
            $url = url('/' . ltrim($p->slug, '/') . '.html');
        } elseif (isset($p->id) && $p->id) {
            $url = url('/product/' . $p->id);
        }

        // thumb ưu tiên image_1 -> image_2 -> image -> icon tĩnh
        $thumb = $this->normalizeThumb(
            isset($p->image_1) && $p->image_1 ? $p->image_1 : (isset($p->image_2) && $p->image_2 ? $p->image_2 : (isset($p->image) ? $p->image : '')),
            'product'
        );

        $rating      = isset($p->rating_avg)   ? (float)$p->rating_avg   : null;
        $ratingCount = isset($p->rating_count) ? (int)$p->rating_count   : null;

        return [
            'thumb'        => $thumb,
            'label'        => $name,
            'subtitle'     => '',
            'price'        => $price,
            'price_old'    => $priceOld,
            'discount_pct' => $discount,
            'rating'       => $rating,
            'rating_count' => $ratingCount,
            'badge'        => $discount ? ['label' => "-{$discount}%", 'color' => '#ef4444'] : null,
            'url'          => $url,
            'cta'          => ['label' => 'Xem hàng', 'url' => $url],
        ];
    }

    // Trả lời (không log)
    private function ok(string $key, string $ans, string $type, $confidence = 100, string $qRaw = '', ?string $alt = null): JsonResponse
    {
        return response()->json([
            'matched'    => $key,
            'alias'      => $alt,
            'answer'     => $ans,
            'type'       => $type,
            'confidence' => $confidence,
            'question'   => $qRaw,
            'suggests'   => $this->suggestShortcuts(config('chatbot.faqs', [])),
        ]);
    }

    private function suggestShortcuts(array $answers): array
    {
        $keys = array_keys($answers);
        $short = [];
        foreach ($keys as $k) {
            $short[] = ucfirst($k);
            if (count($short) >= 5) break;
        }
        return $short;
    }

    // ====== Normalization & Similarity ======
    private function normalize(string $s): string
    {
        $s = Str::ascii(mb_strtolower($s, 'UTF-8'));
        $s = preg_replace('/[^a-z0-9\s]/', ' ', $s);
        $s = preg_replace('/\s+/', ' ', trim($s));

        if (config('chatbot.thresholds.use_stopwords', true)) {
            $stop = array_map(function ($w) {
                return Str::ascii(mb_strtolower($w, 'UTF-8'));
            }, config('chatbot.stopwords', []));
            $tokens = array_filter(explode(' ', $s), function ($t) use ($stop) {
                return $t !== '' && !in_array($t, $stop, true);
            });
            $s = implode(' ', $tokens);
        }
        return $s;
    }

    private function similarity(string $a, string $b): float
    {
        if ($b !== '' && preg_match('/\b' . preg_quote($b, '/') . '\b/u', $a)) {
            return 96.0;
        }
        similar_text($a, $b, $pct);
        return (float)$pct;
    }

    // Map status -> màu badge
    private function statusColor(int $status): string
    {
        switch ($status) {
            case 0: return '#ef4444'; // Đã hủy
            case 1: return '#f59e0b'; // Chờ xác nhận
            case 2: return '#06b6d4'; // Chuẩn bị
            case 3: return '#2563eb'; // Đang giao
            case 4: return '#16a34a'; // Thành công
            case 5: return '#a855f7'; // Hoàn hàng
            default: return '#6b7280';
        }
    }

    // Map status -> text
    private function mapOrderStatus(int $status): string
    {
        switch ($status) {
            case 0: return 'Đã hủy';
            case 1: return 'Chờ xác nhận';
            case 2: return 'Chuẩn bị';
            case 3: return 'Đang giao';
            case 4: return 'Thành công';
            case 5: return 'Hoàn hàng';
            default: return 'Không xác định';
        }
    }

    private function moneyUSD($n): string
    {
        if ($n === null || $n === '') return '';
        return '$' . number_format((float)$n, 0);
    }

    private function calcDiscountPct($old, $new): ?int
    {
        $old = (float)$old; $new = (float)$new;
        if ($old <= 0 || $new <= 0 || $new >= $old) return null;
        return (int) round((($old - $new) / $old) * 100);
    }

    /**
     * Format thời gian tiếng Việt ngắn gọn cho tracking.
     * Nếu $isEstimate = true → thêm tiền tố "Dự kiến ".
     */
    private function humanTime(Carbon $dt, bool $isEstimate = false): string
    {
        $prefix = $isEstimate ? 'Dự kiến ' : '';
        if ($dt->isToday()) {
            return $prefix . 'hôm nay ' . $dt->format('H:i');
        }
        if ($dt->isYesterday()) {
            return $prefix . 'hôm qua ' . $dt->format('H:i');
        }
        return $prefix . $dt->format('d/m H:i');
    }

    /**
     * ICON tĩnh dạng SVG (data URI) cho widget: không cần file, không bị GIF động.
     * Hỗ trợ: product | order | coupon | shipping | received | packing | handover | transit | out_for_delivery
     */
    private function icon(string $name): string
    {
        $stroke = '#0ea5e9'; // xanh nhạt
        $w = 64; $h = 64;

        switch ($name) {
            case 'shipping': // xe giao hàng mặc định
            case 'transit':  // đang vận chuyển
                $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="$w" height="$h" viewBox="0 0 24 24" fill="none" stroke="$stroke" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
  <path d="M3 7h11v8H3z"></path>
  <path d="M14 11h3l3 3v1h-6v-4z"></path>
  <circle cx="7" cy="17" r="2"></circle>
  <circle cx="17" cy="17" r="2"></circle>
</svg>
SVG;
                break;

            case 'coupon':   // vé coupon có dấu %
                $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="$w" height="$h" viewBox="0 0 24 24" fill="none" stroke="$stroke" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
  <path d="M5 6h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4V8a2 2 0 0 1 2-2z"></path>
  <path d="M9 9h.01"></path>
  <path d="M15 15h.01"></path>
  <path d="M15 9l-6 6"></path>
</svg>
SVG;
                break;

            case 'order':    // hoá đơn
                $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="$w" height="$h" viewBox="0 0 24 24" fill="none" stroke="$stroke" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
  <path d="M6 2h12v20l-3-2-3 2-3-2-3 2V2z"></path>
  <path d="M8 7h8M8 11h8M8 15h6"></path>
</svg>
SVG;
                break;

            case 'received': // đã tiếp nhận đơn (clipboard)
                $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="$w" height="$h" viewBox="0 0 24 24" fill="none" stroke="$stroke" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
  <rect x="9" y="2" width="6" height="4" rx="1"></rect>
  <path d="M9 4H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2"></path>
  <path d="M9 10h6M9 14h4"></path>
</svg>
SVG;
                break;

            case 'packing':  // đang đóng gói (hộp)
            case 'product':
                $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="$w" height="$h" viewBox="0 0 24 24" fill="none" stroke="$stroke" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
  <path d="m21 8-9-5-9 5 9 5 9-5"></path>
  <path d="M12 13v9"></path>
  <path d="M3 8v8l9 5 9-5V8"></path>
</svg>
SVG;
                break;

            case 'handover': // bàn giao cho ship (bàn tay + hộp)
                $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="$w" height="$h" viewBox="0 0 24 24" fill="none" stroke="$stroke" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
  <rect x="10" y="2" width="10" height="6"></rect>
  <path d="M3 12l3-3 4 3"></path>
  <path d="M2 12v4c0 1.1.9 2 2 2h7l5-2"></path>
</svg>
SVG;
                break;

            case 'out_for_delivery': // đang giao cho bạn (chuông báo)
                $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="$w" height="$h" viewBox="0 0 24 24" fill="none" stroke="$stroke" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
  <path d="M18 8a6 6 0 0 0-12 0c0 7-3 5-3 8h18c0-3-3-1-3-8"></path>
  <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
</svg>
SVG;
                break;

            default:
                // fallback truck
                $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="$w" height="$h" viewBox="0 0 24 24" fill="none" stroke="$stroke" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
  <path d="M3 7h11v8H3z"></path>
  <path d="M14 11h3l3 3v1h-6v-4z"></path>
  <circle cx="7" cy="17" r="2"></circle>
  <circle cx="17" cy="17" r="2"></circle>
</svg>
SVG;
                break;
        }

        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }

    /**
     * Chuẩn hoá đường dẫn ảnh thumb:
     * - Rỗng → icon tĩnh theo $fallback
     * - http(s) → giữ nguyên
     * - tương đối → đảm bảo có leading slash và tạo url()
     */
    private function normalizeThumb(?string $path, string $fallback = 'product'): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return $this->icon($fallback);
        }
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }
        return url('/' . ltrim($path, '/'));
    }
}
