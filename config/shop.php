<?php

return [
    // 5 lựa chọn duy nhất toàn hệ thống
    'sizes' => ['Signature', 'High-Class', 'Limited', '500g','1000g'],

    // Nhãn hiển thị
    'size_label' => 'Tier',

    // Cấu hình VietQR (VietinBank)
    'bank' => [
        'accountNo'   => '103871210195',   // 👉 điền số tài khoản VietinBank của bạn
        'accountName' => 'NGUYEN NAM BAO THANH',   // 👉 tên chủ TK, VIẾT HOA, KHÔNG DẤU
        'bankCode'    => 'vietinbank',            // VietinBank = ICB
    ],
];
