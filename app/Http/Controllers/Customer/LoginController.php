<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Services\Category\CategoryService;
use App\Http\Services\Login\LoginService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    protected $categoryService;
    protected $loginService;

    public function __construct(CategoryService $categoryService, LoginService $loginService)
    {
        $this->categoryService = $categoryService;
        $this->loginService    = $loginService;
    }

    /** ===== Hiển thị form đăng nhập ===== */
    public function login()
    {
        $categories = $this->categoryService->getParent();

        // Chỉ kiểm tra guard 'web' cho customer
        if (Auth::guard('web')->check()) {
            // Có thể đổi thành route('customer.home') nếu bạn đã đặt tên
            return redirect('/');
        }

        return view('customer.main.login', compact('categories'));
    }

    /** ===== Xử lý đăng nhập ===== */
    public function checkLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email:filter',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Chỉ cho phép tài khoản đang hoạt động (active = 0)
        $credentials = [
            'email'    => $request->input('email'),
            'password' => $request->input('password'),
            'active'   => 0, // 0 = hoạt động, 1 = bị block
        ];

        if (Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            // Chống session fixation
            $request->session()->regenerate();

            // Chặn tài khoản admin (level = 0) đăng nhập vào khu customer
            $u = Auth::guard('web')->user();
            if ((int)($u->level ?? -1) === 0) {
                Auth::guard('web')->logout();
                // KHÔNG invalidate toàn bộ session để tránh làm admin bị out
                $request->session()->regenerateToken();

                return back()
                    ->withInput($request->only('email'))
                    ->with('error', 'Tài khoản Admin (level=0) vui lòng đăng nhập ở trang /admin.');
            }

            return redirect('/'); // hoặc route('customer.home')
        }

        return back()
            ->withInput($request->only('email'))
            ->with('error', 'ERORR: Incorrect email or password, or your account has been locked');
    }

    /** ===== Hiển thị form đăng ký ===== */
    public function register()
    {
        $categories = $this->categoryService->getParent();

        if (Auth::guard('web')->check()) {
            return redirect('/');
        }

        return view('customer.main.register', compact('categories'));
    }

    /** ===== Xử lý đăng ký ===== */
    public function checkRegister(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fullname'               => 'required',
            // Độ dài số điện thoại từ 9–11 chữ số
            'phonenumber'            => 'required|digits_between:9,11',
            'email'                  => 'required|email:filter|unique:users,email',
            'password'               => 'required|confirmed|min:6',
            'password_confirmation'  => 'required',
        ], [
            'email.unique'                 => 'This email is already in use.',
            'phonenumber.digits_between'   => 'Phone number length must be from 9 to 11 digits.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Gọi service tạo user level=2, active=0 và đăng nhập ngay guard web
        $ok = $this->loginService->checkRegisterCustomer($request);
        if ($ok === true) {
            // Sau khi service login xong, regenerate session để an toàn
            $request->session()->regenerate();

            return redirect('login')->with('success', 'Your account created successfully!');
        }

        return back()->with('error', 'Register failed, please try again.');
    }

    /** ===== Đăng xuất CUSTOMER ===== */
public function logout(Request $request)
{
    Auth::guard('web')->logout();

    // Xoá nguyên nhánh 'ship' thay vì chỉ 'ship.province'/'ship.fee'
    $request->session()->forget([
        'ship',                 // <— xoá cả cụm ship.*
        'coupon', 'cart.coupon','coupon_code',
        '_old_input',           // xoá old('message')
        'checkout.message',
    ]);

    // Không invalidate nếu bạn muốn giữ phiên admin; chỉ regen token
    $request->session()->regenerateToken();

    return redirect('/');
}
}
