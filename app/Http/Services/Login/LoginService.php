<?php

namespace App\Http\Services\Login;

use App\Models\User;
use App\Models\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class LoginService
{
    /**
     * Đăng ký CUSTOMER
     * - level = 2 (customer)
     * - active = 0 (đang hoạt động)
     * - tạo sẵn cart
     * - KHÔNG tự động đăng nhập sau khi đăng ký
     */
    public function checkRegisterCustomer($request)
    {
        try {
            return DB::transaction(function () use ($request) {

                // Tạo user customer
                $user = User::create([
                    'fullname'    => $request->input('fullname'),
                    'phonenumber' => $request->input('phonenumber'),
                    'email'       => $request->input('email'),
                    'password'    => Hash::make($request->input('password')),
                    'level'       => 2, // CUSTOMER
                    'active'      => 0, // đang hoạt động
                ]);

                // Tạo giỏ hàng trống cho user
                Cart::create(['user_id' => $user->id]);

                // KHÔNG login auto nữa
                // Auth::guard('web')->login($user, true);

                return true;
            });
        } catch (\Throwable $e) {
            // \Log::error($e); // nếu muốn log
            return false;
        }
    }

    /**
     * Đăng nhập CUSTOMER
     * - level = 2
     * - chỉ cho phép nếu active = 0 hoặc NULL
     * - dùng guard 'web'
     */
    public function checkLoginCustomer($request)
    {
        $email    = $request->input('email');
        $password = $request->input('password');
        $remember = (bool) $request->input('remember');

        // Tìm đúng user CUSTOMER theo email
        $user = User::where('email', $email)
            ->where('level', 2) // CUSTOMER
            ->first();

        if (!$user) {
            return false;
        }

        // Bị khoá nếu active = 1
        if ((int) $user->active === 1) {
            return false;
        }

        // Kiểm tra mật khẩu
        if (!Hash::check($password, $user->password)) {
            return false;
        }

        // Đúng hết -> đăng nhập bằng guard web
        Auth::guard('web')->login($user, $remember);

        // (regenerate session nên thực hiện ở Controller sau khi gọi service)
        return true;
    }
}
