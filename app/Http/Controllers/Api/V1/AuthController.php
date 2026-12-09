<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PHPOpenSourceSaver\JWTAuth\JWTGuard;

class AuthController extends Controller
{
    // Daftar akun pelanggan baru dari aplikasi mobile lalu langsung buatkan token login
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            ...$request->safe()->except('device_name'),
            'role' => UserRole::Customer,
        ]);

        return $this->tokenResponse($user, $request->validated('device_name'), 'Registrasi berhasil.', 201);
    }

    // Proses login pelanggan: cek kecocokan email dan password di database
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        // Kalau email tidak ditemukan atau password salah, kirim pesan error validasi
        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak valid.',
            ]);
        }

        return $this->tokenResponse($user, $request->validated('device_name'), 'Login berhasil.');
    }

    // Mengembalikan profil user yang sedang login berdasarkan JWT Token
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()),
        ]);
    }

    // Memperbarui JWT Token sebelum kedaluwarsa
    public function refresh(): JsonResponse
    {
        /** @var JWTGuard $guard */
        $guard = auth('api');
        $newToken = $guard->refresh();

        return response()->json([
            'message' => 'Token JWT berhasil diperbarui.',
            'token' => $newToken,
            'access_token' => $newToken,
            'token_type' => 'Bearer',
            'expires_in' => $guard->factory()->getTTL() * 60,
        ]);
    }

    // Invalidate JWT Token (atau hapus token Sanctum) saat user klik tombol logout
    public function logout(Request $request): JsonResponse
    {
        if (auth('api')->check()) {
            auth('api')->logout();
        } elseif ($request->user()?->currentAccessToken() !== null) {
            $request->user()->currentAccessToken()->delete();
        }

        return response()->json(['message' => 'Logout berhasil.']);
    }

    // Helper untuk membungkus response JSON berisi JWT Bearer Token dan data profil user
    private function tokenResponse(User $user, string $deviceName, string $message, int $status = 200): JsonResponse
    {
        /** @var JWTGuard $guard */
        $guard = auth('api');
        $jwtToken = $guard->claims(['device' => $deviceName])->login($user);

        return response()->json([
            'message' => $message,
            'token' => $jwtToken,
            'access_token' => $jwtToken,
            'token_type' => 'Bearer',
            'expires_in' => $guard->factory()->getTTL() * 60,
            'user' => new UserResource($user),
        ], $status);
    }
}
