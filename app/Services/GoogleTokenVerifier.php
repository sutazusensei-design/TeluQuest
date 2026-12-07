<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Memverifikasi Google ID token yang dikirim aplikasi (Google Sign-In di Android) lewat endpoint tokeninfo Google.
 * Mengembalikan data profil: sub (Google ID), email, name, picture.
 */
class GoogleTokenVerifier
{
    public function verify(string $idToken): array
    {
        $response = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);
        if (! $response->ok()) {
            throw new RuntimeException('Token Google tidak valid.');
        }

        $claims = $response->json();
        $allowed = config('geoar.google_client_ids');

        if (! in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) {
            throw new RuntimeException('Penerbit token tidak dikenal.');
        }
        if (empty($allowed) || ! in_array($claims['aud'] ?? '', $allowed, true)) {
            throw new RuntimeException('Token bukan untuk aplikasi ini (aud tidak cocok dengan GOOGLE_CLIENT_IDS).');
        }
        if ((int) ($claims['exp'] ?? 0) < time()) {
            throw new RuntimeException('Token Google sudah kedaluwarsa.');
        }
        if (! filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException('Email akun Google belum terverifikasi.');
        }

        return $claims;
    }
}
