<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlayerResource;
use App\Models\User;
use App\Services\GoogleTokenVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * @group Autentikasi
 *
 * Login pemain memakai akun Google. Aplikasi mengirim Google ID token (dari Google Sign-In),
 * server memverifikasinya lalu mengembalikan token API (Bearer) untuk semua request berikutnya.
 */
class AuthController extends Controller
{
    /**
     * Login dengan Google
     *
     * Akun pemain dibuat otomatis saat login pertama.
     *
     * @unauthenticated
     * @bodyParam id_token string required Google ID token dari Google Sign-In. Example: eyJhbGciOiJSUzI1NiIs...
     * @bodyParam device_name string Nama perangkat (untuk daftar sesi). Example: Samsung A54
     * @response 200 {"token":"1|AbCdEf...","token_type":"Bearer","is_new_player":true,"player":{"id":1,"name":"Rani Putri","email":"rani@student.telkomuniversity.ac.id","avatar_url":"https://lh3.googleusercontent.com/...","created_at":"2026-12-07T10:00:00+07:00","stats":{"monsters_captured":0,"encounters":0,"photos":0,"achievements":0,"points":0}}}
     * @response 403 {"message":"Akun kamu dinonaktifkan sementara.","reason":"Spam foto","code":"account_suspended"}
     * @response 422 {"message":"Token Google tidak valid.","errors":{"id_token":["Token Google tidak valid."]}}
     */
    public function google(Request $request, GoogleTokenVerifier $verifier): JsonResponse
    {
        $data = $request->validate([
            'id_token' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $claims = $verifier->verify($data['id_token']);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['id_token' => $e->getMessage()]);
        }

        $user = User::where('google_id', $claims['sub'])->first()
            ?? User::where('email', $claims['email'])->first();
        $isNew = ! $user;

        $user ??= new User();
        $user->fill([
            'name' => $claims['name'] ?? ($user->name ?: strstr($claims['email'], '@', true)),
            'email' => $claims['email'],
            'google_id' => $claims['sub'],
            'avatar_url' => $claims['picture'] ?? $user->avatar_url,
            'last_active_at' => now(),
        ]);
        $user->email_verified_at ??= now();
        $user->save();

        if ($user->isSuspended()) {
            return response()->json([
                'message' => 'Akun kamu dinonaktifkan sementara.',
                'reason' => $user->suspended_reason,
                'code' => 'account_suspended',
            ], 403);
        }

        $token = $user->createToken($data['device_name'] ?? 'unity-app')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'is_new_player' => $isNew,
            'player' => new PlayerResource($user),
        ]);
    }

    /**
     * Logout
     *
     * Mencabut token yang sedang dipakai.
     *
     * @response 200 {"message":"Berhasil keluar."}
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }
}
