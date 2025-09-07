<?php

namespace App\Support;

use App\Models\Coupon;

class CartSummary
{
    /**
     * $withVat = false cho trang Cart (không cộng VAT ở Cart)
     */
    public static function make(float $subtotal, bool $withVat = true): array
    {
        $discount     = 0.0;
        $viewPercent  = 0; // giữ tương thích view cũ (chỉ hiện khi coupon là percent)
        $codeInSession= (string) session('coupon.code', '');

        // 1) ƯU TIÊN: áp dụng từ DB nếu có code trong session và còn hiệu lực
        if ($codeInSession !== '') {
            $coupon = Coupon::query()
                ->whereRaw('UPPER(code) = ?', [mb_strtoupper($codeInSession)])
                ->first();

            if ($coupon && $coupon->isValidFor($subtotal)) {
                $discount    = (float) $coupon->discountAmount($subtotal);
                $viewPercent = ($coupon->type === 'percent')
                    ? (int) round((float) $coupon->value)
                    : 0;

                // Đồng bộ vài field để nơi khác (nếu có) vẫn đọc được
                session([
                    'coupon.percent' => $viewPercent,
                    'coupon.type'    => $coupon->type,               // 'percent' | 'fixed'
                    'coupon.value'   => (float) $coupon->value,      // % hoặc số tiền
                ]);
            }
        }

        // 2) FALLBACK: nếu chưa tính được từ DB → tính theo dữ liệu đã lưu trong session
        if ($discount <= 0.0) {
            $sess = (array) session('coupon', []);
            $type = $sess['type']   ?? null;
            $val  = (float) ($sess['value'] ?? 0);
            $pct  = (int)   ($sess['percent'] ?? 0);

            if ($type === 'percent' && $val > 0) {
                // ưu tiên value gốc nếu có; nếu không có thì dùng percent (giữ tương thích)
                $percent     = (int) round($val ?: $pct);
                $viewPercent = $percent > 0 ? $percent : 0;
                if ($percent > 0) {
                    $discount = round($subtotal * $percent / 100, 2);
                }
            } elseif ($type === 'fixed' && $val > 0) {
                // giảm cố định nhưng không vượt quá subtotal
                $discount    = round(min($val, $subtotal), 2);
                $viewPercent = 0; // fixed thì không hiển thị percent
            } else {
                // Cơ chế cũ: chỉ có coupon.percent trong session
                $percent     = (int) session('coupon.percent', 0);
                $viewPercent = $percent > 0 ? $percent : $viewPercent;
                if ($percent > 0) {
                    $discount = round($subtotal * $percent / 100, 2);
                }
            }
        }

        // 3) Tính VAT/Ship
        $vat         = $withVat ? round($subtotal * 0.10, 2) : 0.0;
        $shipProvince= session('ship.province', null);
        $shipFee     = (float) session('ship.fee', 0);

        // 4) Tổng cuối (không âm)
        $grand = max(0, $subtotal - $discount + $vat + $shipFee);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'vat'      => $vat,
            'ship_fee' => $shipFee,
            'grand'    => $grand,

            // để view hiện tại dùng: $s['province']
            'province' => $shipProvince,

            // GIỮ NGUYÊN cấu trúc 'coupon' cho view cũ (fixed => percent = 0)
            'coupon'   => [
                'code'    => session('coupon.code', ''),
                'percent' => (int) $viewPercent,
            ],

            // vẫn giữ block ship nếu nơi khác có dùng
            'ship'     => [
                'province' => $shipProvince,
                'fee'      => $shipFee,
            ],
        ];
    }
}
