<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'user_fullname',
        'user_email',
        'user_phonenumber',
        'user_country',
        'user_address',
        'user_postcode',

        'status',
        'payment',
        'total_price',
        'discount',

        'shipping_province',
        'shipping_fee',
        'shipping_carrier',
        'shipping_tracking',
        'shipping_pickup_at',
        'shipping_eta_at',

        // ghi chú đơn hàng (đã thêm từ checkout)
        'message',
    ];

    protected $casts = [
        'shipping_pickup_at' => 'datetime',
        'shipping_eta_at'    => 'datetime',
    ];

    /** Quan hệ: Order has many order details. */
    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class, 'order_id', 'id');
    }

    /** Quan hệ: Order belongs to a user. */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    // ======================
    // Constants & Accessors
    // ======================

    // (giữ mapping hiện tại của bạn)
    public const STATUS_CANCELLED = 0;
    public const STATUS_PENDING   = 1; // mới tạo
    public const STATUS_CONFIRMED = 2; // admin confirm / packed
    public const STATUS_SHIPPING  = 3;
    public const STATUS_DONE      = 4; // khách đã nhận hàng

    /** Chuẩn hoá tên cổng thanh toán: bỏ hậu tố _paid, trả về lowercase */
    private function paymentBase(): string
    {
        $raw = strtolower((string) ($this->payment ?? ''));
        return str_replace('_paid', '', $raw);
    }

    /** Có đang dùng hậu tố *_paid không (để tương thích dữ liệu cũ) */
    private function paymentHasPaidSuffix(): bool
    {
        $raw = strtolower((string) ($this->payment ?? ''));
        return substr($raw, -5) === '_paid';
    }

    /** Đơn đã thanh toán chưa (KHÔNG cần cột DB) */
    public function getIsPaidAttribute(): bool
    {
        // Refunded thì không coi là Paid
        if ($this->paymentBase() === 'refunded') {
            return false;
        }

        // Nếu dữ liệu cũ có *_paid thì coi là Paid luôn
        if ($this->paymentHasPaidSuffix()) {
            return true;
        }

        $method = $this->paymentBase();

        if ($method === 'cod') {
            // COD: chỉ Paid khi khách bấm "Đã nhận hàng"
            return (int) $this->status === self::STATUS_DONE;
        }

        if ($method === 'vietqr' || $method === 'vnpay') {
            // VietQR & VNPay: Paid khi admin confirm (>= 2)
            return (int) $this->status >= self::STATUS_CONFIRMED;
        }

        // Các cổng khác nếu có: mặc định chưa paid
        return false;
    }

    /** Nhãn trạng thái thanh toán (Paid/Unpaid/Refunded) */
    public function getPaymentStatusLabelAttribute(): string
    {
        if ($this->paymentBase() === 'refunded') {
            return 'Refunded';
        }
        return $this->is_paid ? 'Paid' : 'Unpaid';
    }

    /** Nhãn phương thức thanh toán (đẹp mắt, KHÔNG lộ hậu tố _paid) */
    public function getPaymentMethodLabelAttribute(): string
    {
        switch ($this->paymentBase()) {
            case 'cod':
                return 'COD';
            case 'vietqr':
                return 'VIETQR';
            case 'vnpay':
                return 'VNPAY';
            case 'paypal':
                return 'PAYPAL';
            case 'refunded':
                return 'REFUNDED';
            default:
                return strtoupper((string) ($this->paymentBase() ?: 'N/A'));
        }
    }

    /** Gộp method + status: "VNPAY — Paid" */
    public function getPaymentSummaryAttribute(): string
    {
        return $this->payment_method_label . ' — ' . $this->payment_status_label;
    }
}
