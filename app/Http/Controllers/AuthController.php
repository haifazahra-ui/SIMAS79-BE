<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api', ['except' => ['login', 'register']]);
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
    'username' => [
        'required',
        'string',
        'max:50',
        'unique:users,username',
        'regex:/^[A-Za-z0-9_.-]+$/',
    ],
    'name'     => 'required|string|max:100',
    'email'    => 'required|string|email|unique:users,email',
    'password' => 'required|string|min:6|confirmed',
], [
    'username.required' => 'Username wajib diisi.',
    'username.unique'   => 'Username sudah digunakan.',
    'username.regex'    => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung tanpa spasi.',
    'email.unique'      => 'Email sudah digunakan.',
    'password.confirmed'=> 'Konfirmasi password tidak cocok.',
]);


        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'username' => $request->username,
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'divisi'   => 'HC/GA',
        ]);

        return response()->json([
            'message' => 'Registrasi berhasil.',
            'user'    => $user,
        ], 201);
    }

    public function login(Request $request)
{
    $credentials = $request->only('email', 'password');

    if (!$token = Auth::attempt($credentials)) {
        return response()->json(['error' => 'Email atau password salah'], 401);
    }

    $user = Auth::user();

    return response()->json([
        'message'      => 'Login berhasil.',
        'access_token' => $token,
        'token_type'   => 'bearer',
        'expires_in'   => Auth::factory()->getTTL() * 60,
        'user'         => $user
    ], 200);
}


    public function me()
    {
        return response()->json([
            'message' => 'Data user aktif.',
            'user' => Auth::user()
        ]);
    }

    public function logout()
    {
        try {
            Auth::logout();
            return response()->json(['message' => 'Berhasil logout']);
        } catch (JWTException $e) {
            return response()->json(['error' => 'Gagal logout: ' . $e->getMessage()], 500);
        }
    }

    public function refresh()
    {
        $newToken = Auth::refresh();

        return response()->json([
            'message' => 'Token berhasil diperbarui.',
            'access_token' => $newToken,
            'token_type' => 'bearer',
            'expires_in' => Auth::factory()->getTTL() * 60,
        ]);
    }
}