<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlayerResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * @group Autentikasi
 */
class PasswordAuthController extends Controller
{
    /**
     * Daftar akun (email + kata sandi)
     *
     * Alternatif login Google. Mengembalikan token API yang langsung bisa dipakai.
     *
     * @unauthenticated
     * @bodyParam name string required Nama tampilan. Example: Rani Putri
     * @bodyParam email string required Email (unik). Example: rani@student.telkomuniversity.ac.id
     * @bodyParam password string required Minimal 8 karakter. Example: rahasia123
     * @bodyParam device_name string Nama perangkat. Example: Samsung A54
     * @response 201 {"token":"2|XyZ...","token_type":"Bearer","is_new_player":true,"player":{"id":35,"name":"Rani Putri","email":"rani@student.telkomuniversity.ac.id","avatar_url":null,"created_at":"2026-12-07T20:00:00+07:00","stats":{"monsters_captured":0,"encounters":0,"photos":0,"achievements":0,"points":0}}}
     * @response 422 {"message":"Email sudah dipakai.","errors":{"email":["Email sudah dipakai."]}}
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [], ['name' => 'nama', 'password' => 'kata sandi']);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => strtolower($data['email']),
            'last_active_at' => now(),
        ]);
        $user->forceFill(['password' => $data['password']])->save(); // di-hash oleh cast 'hashed'

        return $this->tokenResponse($user, $data['device_name'] ?? null, true, 201);
    }

    /**
     * Login (email + kata sandi)
     *
     * @unauthenticated
     * @bodyParam email string required Example: rani@teluquest.test
     * @bodyParam password string required Example: teluquest123
     * @bodyParam device_name string Example: Samsung A54
     * @response 200 {"token":"3|AbC...","token_type":"Bearer","is_new_player":false,"player":{"id":1,"name":"Rani Pratama","email":"rani@teluquest.test","avatar_url":null,"created_at":"2026-11-20T10:00:00+07:00","stats":{"monsters_captured":10,"encounters":17,"photos":3,"achievements":5,"points":205}}}
     * @response 422 {"message":"Email atau kata sandi salah.","errors":{"email":["Email atau kata sandi salah."]}}
     * @response 403 {"message":"Akun kamu dinonaktifkan sementara.","reason":"GPS palsu","code":"account_suspended"}
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', strtolower($data['email']))->first();

        if ($user && ! $user->password && $user->google_id) {
            throw ValidationException::withMessages(['email' => 'Akun ini terdaftar lewat Google. Gunakan tombol masuk dengan Google.']);
        }
        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }
        if ($user->isSuspended()) {
            return response()->json([
                'message' => 'Akun kamu dinonaktifkan sementara.',
                'reason' => $user->suspended_reason,
                'code' => 'account_suspended',
            ], 403);
        }

        $user->forceFill(['last_active_at' => now()])->save();

        return $this->tokenResponse($user, $data['device_name'] ?? null, false, 200);
    }

    private function tokenResponse(User $user, ?string $device, bool $isNew, int $status): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken($device ?: 'unity-app')->plainTextToken,
            'token_type' => 'Bearer',
            'is_new_player' => $isNew,
            'player' => new PlayerResource($user),
        ], $status);
    }
}
