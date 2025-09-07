<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'productname','category_id','brand_id','price','quantity','price_sale','sku',
        'slug','featured','trending','newarrival','description','view_count','sold',
        'image_1','image_2','created_by',
        // thêm 2 trường mới để có thể mass-assign khi cần
        'rating_avg','rating_count',
    ];

    protected $casts = [
        'rating_avg'   => 'float',
        'rating_count' => 'int',
    ];

    // ===== Quan hệ =====
    public function brand()      { return $this->belongsTo(Brand::class, 'brand_id'); }
    public function category()   { return $this->belongsTo(Category::class, 'category_id'); }
    public function user()       { return $this->belongsTo(User::class, 'created_by'); }
    public function productDetail() { return $this->hasMany(ProductDetail::class, 'product_id'); }
    public function wishListItems() { return $this->hasMany(WishList::class, 'product_id'); }
    public function reviews()    { return $this->hasMany(ProductReview::class, 'product_id'); }

    // ===== Helper: cập nhật tổng tồn kho từ ProductDetail =====
    public static function updateQty($product_id)
    {
        $product = static::find($product_id);
        if (!$product) return;

        $totalQuantity = (int) array_sum(array_column($product->productDetail->toArray(), 'quantity'));
        $product->quantity = $totalQuantity;
        $product->save();
    }

    // ===== Helper: làm mới điểm rating từ các review đã duyệt =====
    public function refreshRating(): void
    {
        $approved = $this->reviews()->approved();

        $avg   = round((float) $approved->avg('rating'), 1);
        $count = (int) $approved->count();

        $this->rating_avg   = $count ? $avg : 0.0;
        $this->rating_count = $count;
        $this->save();
    }

    // ===== Accessor tiện dùng trong blade =====
    public function getStarAverageAttribute(): float
    {
        return round((float) $this->rating_avg, 1);
    }

    public function getReviewCountAttribute(): int
    {
        return (int) $this->rating_count;
    }
}
