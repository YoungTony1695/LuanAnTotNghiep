<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /** @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View */
    public function index()
    {
        return view('admin.profile.index');
    }

    /** @return \Illuminate\Http\RedirectResponse */
    public function update(Request $request)
    {
        if (!Auth::check()) {
            return back()->withErrors(['auth' => 'Unauthenticated']);
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Chỉ nhận các field cho phép (khớp $fillable trong User model)
        $data = $request->only([
            'fullname', 'name', 'email', 'gender', 'phonenumber', 'address', 'avatar'
        ]);

        // Nếu có đổi mật khẩu
        if ($request->filled('password')) {
            $data['password'] = $request->input('password'); // sẽ được hash bởi setPasswordAttribute() trong User
        }

        $user->fill($data);
        $user->save();

        return back()->with('success', 'SUCCESS: Your profile has been updated!');
    }

    /** @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View */
    public function changePassword()
    {
        return view('admin.profile.changePassword');
    }

    /** @return \Illuminate\Http\RedirectResponse */
    public function changePasswordPost(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password'       => 'required',
            'password'               => 'required|confirmed|min:6',
            'password_confirmation'  => 'required|min:6',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        if (!Auth::check()) {
            return back()->withErrors(['auth' => 'Unauthenticated'])->withInput();
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Kiểm tra mật khẩu hiện tại
        if (!Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Password is not correct'])->withInput();
        }

        // Cập nhật mật khẩu mới (được hash bởi User::setPasswordAttribute)
        $user->password = $request->input('password');
        $user->save();

        // Đăng xuất & buộc đăng nhập lại
        Auth::logout();

        return redirect()->route('login')->with('success', 'SUCCESS: Your password changed successfully');
    }
}
