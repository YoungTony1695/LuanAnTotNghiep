<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Filesystem\FilesystemAdapter;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'title', 'slug', 'excerpt', 'content', 'thumbnail', 'is_published',
    ];

    // (tuỳ dùng) quan hệ tác giả
    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Scope: bài đã publish
    public function scopePublished($query)
    {
        return $query->where('is_published', 1);
    }

    // Tự tạo slug nếu chưa có
    public function setTitleAttribute($value): void
    {
        $this->attributes['title'] = $value;
        if (empty($this->attributes['slug'])) {
            $this->attributes['slug'] = Str::slug($value);
        }
    }

    // URL ảnh thumbnail (ưu tiên ảnh đã là URL tuyệt đối)
    public function getThumbUrlAttribute(): string
    {
        $t = $this->thumbnail;

        // fallback nếu chưa có ảnh
        if (!$t) {
            return asset('customer/assets/img/product.png');
        }

        // nếu đã là URL tuyệt đối hoặc bắt đầu bằng '/'
        if (Str::startsWith($t, ['http://', 'https://', '/'])) {
            return $t;
        }

        // disk 'public' -> /storage/...
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        return $disk->url(ltrim($t, '/'));

        // (thay thế nếu bạn thích) return asset('storage/' . ltrim($t, '/'));
    }

    // // Bật binding theo slug (nếu muốn)
    // public function getRouteKeyName(): string
    // {
    //     return 'slug';
    // }
}
