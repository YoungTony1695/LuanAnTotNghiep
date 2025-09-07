<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductReview extends Model
{
    protected $fillable = [
        'product_id','user_id','author_name','author_email',
        'rating','comment','status','admin_reply','replied_by','replied_at'
    ];

    protected $casts = [
        'rating' => 'integer',
        'replied_at' => 'datetime',
    ];

    public function product() { return $this->belongsTo(Product::class, 'product_id'); }
    public function user()    { return $this->belongsTo(User::class, 'user_id'); }

    // Chấp nhận cả cách lưu status dạng số (1) hoặc chuỗi ('approved')
    public function scopeApproved($q)
    {
        return $q->where(function ($qq) {
            $qq->where('status', 1)->orWhere('status', 'approved');
        });
    }
}
