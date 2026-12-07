# Introduction

REST API untuk aplikasi AR TeluQuest (Unity): login Google, konten monster, koleksi Monster Dex, foto, dan achievement.

<aside>
    <strong>Base URL</strong>: <code>http://127.0.0.1:8000</code>
</aside>

    Semua endpoint berada di bawah `/api/v1` dan selalu menjawab JSON.

    **Alur di aplikasi Unity**
    1. Google Sign-In di HP menghasilkan *ID token* -> kirim ke `POST /auth/google` -> simpan `token`.
    2. Kirim header `Authorization: Bearer {token}` untuk endpoint bertanda *requires authentication*.
    3. Saat aplikasi dibuka: `GET /content/version`. Bila berbeda dari cache, unduh `GET /monsters` & `GET /decorations`.
    4. Saat monster muncul di Mode AR: `POST /captures` (sertakan `client_id` unik agar aman dikirim ulang setelah offline).
    5. Saat foto disimpan: `POST /photos` (multipart).

    <aside>Model monster dikirim sebagai GLB (`monsters[].model.url`). Muat di Unity dengan paket glTFast.</aside>

