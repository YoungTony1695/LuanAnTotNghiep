<?php

return [

    // Câu trả lời chuẩn
    'faqs' => [
        'ship'        => 'Shop giao hàng toàn quốc: nội thành 1–2 ngày, ngoại tỉnh 3–5 ngày. Tất cả các đơn đều tính thuế và áp dụng coupoon , phí ship theo khu vực.',
        'thanh toán'  => 'Shop hỗ trợ COD, chuyển khoản, VNPAY và VietQR.',
        'đổi trả'     => 'Shop hỗ trợ đổi/trả trong 7 ngày nếu sản phẩm lỗi do nhà sản xuất.',
        'bảo hành'    => 'Các sản phẩm điện tử được bảo hành 12 tháng theo chính sách hãng.',
        'khuyến mãi'  => 'Khuyến mãi được cập nhật hàng tuần, bạn có thể xem mục “Khuyến mãi” trên trang chủ.',
        'liên hệ'     => 'Bạn có thể gọi hotline 0788 940 940 (8:30–21:00) hoặc chat Zalo/FB góc phải màn hình.',
        'giờ mở cửa'  => 'Cửa hàng mở cửa 8:30–21:00 mỗi ngày (kể cả cuối tuần).',
    ],

    // Từ đồng nghĩa / cụm từ hay dùng để nhận diện ý định
    'synonyms' => [
        'ship' => [
            'phí ship','phí vận chuyển','giao hàng','ship bao nhiêu','freeship',
            'ship nội thành','ship ngoại tỉnh','mất mấy ngày nhận','đơn bao lâu tới'
        ],
        'thanh toán' => [
            'trả tiền','payment','cod','chuyển khoản','vnpay','paypal','thanh toan'
        ],
        'đổi trả' => [
            'đổi hàng','trả hàng','đổi trả như thế nào','bị lỗi đổi không','return policy'
        ],
        'bảo hành' => [
            'warranty','bảo hanh','bao hanh','sửa chữa','hỏng thì sao','bảo trì'
        ],
        'khuyến mãi' => [
            'khuyen mai','sale','giảm giá','ưu đãi','mã giảm','voucher','coupon'
        ],
        'liên hệ' => [
            'hotline','số điện thoại','zalo','facebook','inbox','chat với shop'
        ],
        'giờ mở cửa' => [
            'giờ làm việc','mấy giờ mở cửa','opening hours','mấy giờ đóng cửa'
        ],

        'trạng thái đơn' => [
      'theo doi don', 'kiem tra don', 'don toi dau', 'ma don', 'order', 'tracking', 'trang thai don', 'don hang'
],
    ],

    // Ngưỡng & cài đặt matching
    'thresholds' => [
        // % similar_text tối thiểu để coi là match mờ (0–100)
        'similarity' => 62.0,
        // Cho phép sai ký tự khi so chuỗi rất ngắn (không bắt buộc)
        'levenshtein_max' => 3,
        // Loại bỏ stopwords phổ biến (tăng tín hiệu từ khoá)
        'use_stopwords' => true,
    ],

    'stopwords' => [
        'là','và','với','cho','có','không','bao','nhiêu','như','thế','nào','ở',
        'khi','đâu','gì','mấy','giờ','thì','được','bao nhiêu','bao lâu','mất',
        'xin','chào','shop','cho mình','mình','bên','bạn'
    ],
];
