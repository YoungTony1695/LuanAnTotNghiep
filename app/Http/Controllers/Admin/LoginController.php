<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    // Hiển thị form đăng nhập admin
    public function index()
    {
        return view('admin.user.login');
    }

    // Xử lý đăng nhập admin
    public function store(Request $request)
    {
        $cred = $request->validate([
            'email'    => ['required','email:filter'],
            'password' => ['required'],
        ]);

        // Tìm user có email trùng, level = 0 hoặc 1, active = 0
        $user = User::where('email', $cred['email'])
            ->whereIn('level', [0, 1])   // Admin và Employee
            ->where('active', 0)         // chỉ cho phép đang hoạt động
            ->first();

        // Kiểm tra mật khẩu
        if ($user && Hash::check($cred['password'], $user->password)) {
            Auth::guard('admin')->login($user, $request->boolean('remember'));
            $request->session()->regenerate(); // chống session fixation

            return redirect()->intended(route('admin.home'));
        }

        return back()
            ->withInput($request->only('email'))
            ->with('error', 'The email or password you entered is incorrect, or your account may not have admin access or may be locked.');
    }

    // Đăng xuất admin
    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();          // chỉ logout guard admin
        $request->session()->regenerateToken();  // làm mới CSRF

        return redirect()->route('admin.login');
    }
}
