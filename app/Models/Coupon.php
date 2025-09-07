<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Coupon extends Model
{
    protected $table = 'coupons';

    // Bảng coupons của bạn có created_at/updated_at (nhìn trong phpMyAdmin) => để true
    public $timestamps = true;

    protected $fillable = [
        'code', 'type', 'value', 'min_order', 'starts_at', 'expires_at', 'active',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'active'     => 'boolean',
        'value'      => 'float',
        'min_order'  => 'float',
    ];

    public function scopeActive($q)
    {
        return $q->where('active', 1);
    }

    /**
     * Kiểm tra xem coupon còn hiệu lực cho tổng tiền $subtotal không
     */
    public function isValidFor(float $subtotal): bool
    {
        $now = Carbon::now();

        if (!$this->active) {
            return false;
        }
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->expires_at && $now->gt($this->expires_at)) {
            return false;
        }
        if ($this->min_order && $subtotal < (float) $this->min_order) {
            return false;
        }
        return true;
    }

    /**
     * Tính số tiền giảm cho tổng tiền $subtotal
     * - type = 'percent'  -> giảm theo %
     * - type = 'fixed'    -> giảm số tiền cố định (không vượt quá subtotal)
     */
    public function discountAmount(float $subtotal): float
    {
        if ($subtotal <= 0) return 0.0;

        if ($this->type === 'percent') {
            return round($subtotal * ((float) $this->value) / 100, 2);
        }

        // fixed
        return round(min((float) $this->value, $subtotal), 2);
    }
}
