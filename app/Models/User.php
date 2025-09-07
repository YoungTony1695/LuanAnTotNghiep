<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
     use HasApiTokens, Notifiable; 

    // Các field cho phép gán hàng loạt
    protected $fillable = [
        'fullname',
        'name',          // nếu form dùng "name" thay vì "fullname"
        'email',
        'password',
        'gender',
        'phonenumber',
        'address',
        'avatar',
        'level',
    ];

    // Ẩn khi toArray()/toJson()
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Ép kiểu
    protected $casts = [
        'email_verified_at' => 'datetime',
        'level'             => 'integer',
    ];

    /**
     * Tự động hash khi set password qua fill()/update().
     * Tránh double-hash bằng cách kiểm tra prefix bcrypt "$2y$".
     */
    public function setPasswordAttribute($value): void
    {
        if (is_string($value) && $value !== '') {
            $this->attributes['password'] =
                (substr($value, 0, 4) === '$2y$') ? $value : Hash::make($value);
        }
    }

    // ===== Quan hệ =====
    public function products()
    {
        return $this->hasMany(Product::class, 'created_by', 'id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }

    public function cart()
    {
        return $this->hasOne(Cart::class, 'user_id', 'id');
    }

    public function wishListItems()
    {
        return $this->hasMany(WishList::class, 'user_id', 'id');
    }
}
