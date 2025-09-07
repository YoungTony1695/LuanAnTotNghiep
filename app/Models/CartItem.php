<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    use HasFactory;

    // Nếu bảng không có created_at/updated_at thì bỏ tick timestamps
    public $timestamps = false;

    protected $table = 'cart_items';

    protected $fillable = [
        'cart_id',
        'product_detail_id',
        'quantity',
    ];

    /**
     * Mỗi CartItem thuộc về 1 Cart
     */
    public function cart()
    {
        return $this->belongsTo(Cart::class, 'cart_id', 'id');
    }

    /**
     * Mỗi CartItem tham chiếu 1 biến thể sản phẩm
     */
    public function productDetail()
    {
        return $this->belongsTo(ProductDetail::class, 'product_detail_id', 'id');
    }
}
