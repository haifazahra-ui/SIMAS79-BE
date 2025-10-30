<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function __construct()
    {
        // Semua route kecuali login/register wajib pakai token valid
        $this->middleware('auth:api', ['except' => ['login', 'register', 'refresh']]);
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
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/',
            ],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.unique'   => 'Username sudah digunakan.',
            'username.regex'    => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung tanpa spasi.',
            'email.unique'      => 'Email sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min'      => 'Password minimal 8 karakter.',
            'password.confirmed'=> 'Konfirmasi password tidak cocok.',
            'password.regex'    => 'Password harus mengandung minimal 1 huruf kecil, 1 huruf besar, 1 angka, dan 1 karakter khusus (@$!%*?&).',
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
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors()
            ], 422);
        }

        $credentials = $request->only('email', 'password');

        // Cek apakah email terdaftar
        $user = User::where('email', $request->email)->first();

        // Jika email tidak terdaftar
        if (!$user) {
            return response()->json([
                'message' => 'Email Anda belum terdaftar. Silahkan registrasi terlebih dahulu.'
            ], 401);
        }

        // Cek password
        $isPasswordCorrect = Hash::check($request->password, $user->password);

        // Jika email benar tapi password salah
        if ($user && !$isPasswordCorrect) {
            return response()->json([
                'message' => 'Password Anda salah. Silahkan cek ulang.'
            ], 401);
        }

        // Jika kedua-duanya salah (tidak mungkin terjadi karena sudah dicek di atas, 
        // tapi untuk antisipasi jika ada kasus edge case)
        if (!$user && !$isPasswordCorrect) {
            return response()->json([
                'message' => 'Email atau Password Anda salah. Silahkan cek ulang lagi.'
            ], 401);
        }

        // Jika email dan password benar, generate token
        if (!$token = Auth::attempt($credentials)) {
            return response()->json([
                'message' => 'Login gagal. Silahkan coba lagi.'
            ], 401);
        }

        $user = Auth::user();

        // Access token: berlaku 1 jam (default JWT TTL = 60 menit)
        // Refresh token: berlaku 2 jam dari sekarang
        $refreshToken = JWTAuth::claims([
            'type' => 'refresh',
            'exp'  => Carbon::now()->addHours(2)->timestamp,
        ])->fromUser($user);

        return response()->json([
            'message'        => 'Login berhasil.',
            'access_token'   => $token,
            'refresh_token'  => $refreshToken,
            'token_type'     => 'bearer',
            'expires_in'     => Auth::factory()->getTTL() * 60,
            'user'           => $user,
        ], 200);
    }

    public function me()
    {
        return response()->json([
            'message' => 'Data user aktif.',
            'user'    => Auth::user(),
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

    public function refresh(Request $request)
    {
        try {
            $refreshToken = $request->bearerToken();

            if (!$refreshToken) {
                return response()->json(['error' => 'Token tidak ditemukan.'], 401);
            }

            // Ambil payload & user dari refresh token
            $payload = JWTAuth::setToken($refreshToken)->getPayload();
            $user = JWTAuth::setToken($refreshToken)->toUser();

            // Pastikan token bertipe refresh
            if ($payload->get('type') !== 'refresh') {
                return response()->json(['error' => 'Token bukan refresh token.'], 401);
            }

            // Pastikan refresh token belum expired (cek manual exp)
            if (Carbon::now()->timestamp >= $payload->get('exp')) {
                return response()->json(['error' => 'Refresh token sudah kadaluarsa.'], 401);
            }

            // Generate access token baru
            $newAccessToken = JWTAuth::fromUser($user);

            return response()->json([
                'message'       => 'Token berhasil diperbarui.',
                'access_token'  => $newAccessToken,
                'refresh_token' => $refreshToken, // refresh token tetap sama
                'token_type'    => 'bearer',
                'expires_in'    => Auth::factory()->getTTL() * 60,
            ]);

        } catch (JWTException $e) {
            return response()->json([
                'error' => 'Refresh token invalid atau kadaluarsa.',
            ], 401);
        }
    }
}