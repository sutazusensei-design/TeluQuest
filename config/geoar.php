<?php

return [
    // Blender untuk konversi FBX -> GLB + potret otomatis
    'blender_path' => env('BLENDER_PATH', 'blender'),
    'blender_timeout' => (int) env('BLENDER_TIMEOUT', 300),
    'portrait_size' => 512,
    'max_fbx_mb' => (int) env('MAX_FBX_MB', 50),

    // Login Google dari aplikasi Unity: daftar OAuth Client ID yang diterima (pisahkan dengan koma)
    'google_client_ids' => array_values(array_filter(array_map('trim', explode(',', (string) env('GOOGLE_CLIENT_IDS', ''))))),

    // Validasi tangkapan: jarak maksimum = radius monster + akurasi GPS (dibatasi) + toleransi
    'capture_tolerance_m' => (float) env('CAPTURE_TOLERANCE_M', 15),
    'capture_max_accuracy_bonus_m' => (float) env('CAPTURE_MAX_ACCURACY_BONUS_M', 25),
    // Tangkapan simulasi (via_mock) dari akun BIASA diterima? Akun demo (is_demo_tester) selalu diterima.
    'accept_mock_captures' => (bool) env('ACCEPT_MOCK_CAPTURES', false),
];
