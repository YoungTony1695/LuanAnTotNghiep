<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function register(Request $r)
    {
        // Chấp nhận cả name hoặc fullname
        $data = $r->validate([
            'fullname'      => 'sometimes|required|string|max:255',
            'name'          => 'sometimes|required_without:fullname|string|max:255',
            'email'         => 'required|email|unique:users,email',
            'password'      => 'required|min:6',

            // có thể gửi hoặc để controller set default
            'gender'        => 'nullable|integer',
            'phonenumber'   => 'nullable|string|max:50',
            'address'       => 'nullable|string|max:255',
            'country'       => 'nullable|string|max:100',
            'postcode'      => 'nullable|string|max:20',
        ]);

        $fullname = $data['fullname'] ?? $data['name']; // map name -> fullname

        $user = User::create([
            'fullname'     => $fullname,
            'email'        => $data['email'],
            'password'     => Hash::make($data['password']),
            'gender'       => $data['gender'] ?? 0,
            'phonenumber'  => $data['phonenumber'] ?? '',
            'address'      => $data['address'] ?? '',
            'country'      => $data['country'] ?? null,
            'postcode'     => $data['postcode'] ?? null,
            'level'        => 0,
            'active'       => 1,
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'message' => 'Registered',
            'token'   => $token,
            'user'    => $user,
        ], 201);
    }
}
