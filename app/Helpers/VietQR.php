<?php
namespace App\Helpers;

class VietQR {
    protected static function slug($str) {
        $str = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $str);
        $str = preg_replace('/[^A-Za-z0-9\s\-#]/', '', $str);
        $str = preg_replace('/\s+/', ' ', trim($str));
        return strtoupper($str);
    }

public static function generate($orderId, $fullname, $amountUsd)
{
    $bank = config('shop.bank');

    // Nội dung CK: ORDER-xxx - FULLNAME (bỏ dấu, viết hoa)
    $info = "ORDER{$orderId} - " . self::slug($fullname);
    $info = mb_substr($info, 0, 60);

    // Đổi tiền USD -> VND (nếu hệ thống đang lưu USD)
    $rate   = 23450; // tuỳ bạn đặt
    $amount = (int) round($amountUsd * $rate);

    $url = "https://img.vietqr.io/image/"
        . $bank['bankCode'] . "-" . $bank['accountNo']
        . "-compact2.png?amount=" . $amount
        . "&addInfo=" . urlencode($info)
        . "&accountName=" . urlencode($bank['accountName']);

    return $url;
}

}
