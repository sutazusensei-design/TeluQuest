# TeluQuest — Dashboard Admin & REST API

Backend Laravel 12 untuk aplikasi AR **TeluQuest** (Unity). Berisi dashboard admin (Blade + Tailwind) dan REST API untuk aplikasi.

## Fitur

| Dashboard | Keterangan |
|---|---|
| Ringkasan | KPI pemain, pertemuan, grafik 30 hari, sebaran kelengkapan Dex, peringkat monster, aktivitas & foto terbaru |
| Monster | Tambah / ubah / nonaktifkan / hapus (tempat sampah + pulihkan + hapus permanen), urutan Dex dengan seret, pilih titik di peta, unggah model **FBX/ZIP → GLB otomatis (Blender)** + potret kartu, penampil 3D, statistik per monster |
| Pemain | Daftar + filter + urut + ekspor CSV, detail akun (Dex, riwayat, peta tangkapan, achievement, foto), suspend / aktifkan, reset koleksi, hapus akun |
| Peta sebaran | Heatmap lokasi tangkapan, filter monster & rentang waktu, jam paling ramai |
| Moderasi foto | Sembunyikan (dengan catatan) / tampilkan / hapus foto pemain |
| Bingkai & stiker | Kelola hiasan foto aplikasi, urutkan dengan seret |
| Achievement | Syarat: jumlah monster, set monster tertentu, kategori lengkap, jumlah foto, total pertemuan. Pemain yang sudah memenuhi syarat langsung mendapatkannya |
| Pengumuman | Terjadwal (mulai/selesai), disematkan, tombol tautan, pratinjau tampilan di aplikasi |
| Dokumentasi API | `/docs` (Scribe) + Postman & OpenAPI di `/docs.postman`, `/docs.openapi` |

## Menjalankan (Windows)

Prasyarat: PHP 8.2+ (ekstensi `pdo_sqlite`, `zip`, `fileinfo`), Composer, Node 20+, Blender 4.x/5.x.

```bash
composer install
npm install
copy .env.example .env      # lalu sesuaikan BLENDER_PATH, GOOGLE_CLIENT_IDS
php artisan key:generate
php artisan storage:link
php artisan migrate --seed  # admin + 10 monster asli dari Unity + data demo
composer dev                # server + antrean konversi + vite
```

Buka http://127.0.0.1:8000/admin — login awal: `admin@teluquest.test` / `teluquest-admin` (ubah lewat `ADMIN_EMAIL`/`ADMIN_PASSWORD` sebelum seeding).

> Konversi model berjalan di **antrean**. Tanpa `composer dev`, jalankan `php artisan queue:work` agar status model berubah dari *Antre* menjadi *GLB siap*.

## Konfigurasi `.env` penting

| Kunci | Fungsi |
|---|---|
| `BLENDER_PATH` | Path lengkap `blender.exe` untuk konversi FBX → GLB + potret |
| `GOOGLE_CLIENT_IDS` | OAuth **Web client ID** yang dipakai Google Sign-In di aplikasi Android (pisahkan dengan koma). Token untuk aplikasi lain ditolak |
| `ACCEPT_MOCK_CAPTURES` | `true` = tangkapan dari mode demo aplikasi diterima (berguna untuk demo di kelas) |
| `CAPTURE_TOLERANCE_M` | Toleransi jarak tambahan saat validasi tangkapan |
| `SEED_DEMO` | `false` = jangan buat pemain/tangkapan tiruan saat seeding |
| `DB_CONNECTION` | Default SQLite. Ganti ke `mysql` + isi `DB_*` untuk MySQL/MariaDB |

## Model 3D

Unggah **.zip berisi FBX + folder teksturnya** (atau .fbx dengan tekstur tertanam). Server mengekstrak ZIP dengan aman, Blender mengonversi ke **GLB** (dimuat aplikasi lewat glTFast) dan merender potret transparan untuk kartu Dex. Bila ada tekstur yang tidak ditemukan, halaman detail monster menampilkan peringatan.

## Tes

```bash
php artisan test
```

## Struktur singkat

- `app/Http/Controllers/Admin/*` — dashboard
- `app/Http/Controllers/Api/V1/*` — REST API (`routes/api.php`, prefix `/api/v1`)
- `app/Services/` — `CaptureService` (validasi jarak + idempoten), `AchievementEvaluator`, `GoogleTokenVerifier`, `ModelSourceStore`, `ModelConverter`
- `resources/blender/convert_fbx.py` — script Blender FBX → GLB + potret
- `database/seeders/data/` — konten asli yang diekspor dari proyek Unity

## Deploy

Panduan deploy ke Railway: lihat [DEPLOY_RAILWAY.md](DEPLOY_RAILWAY.md). Segarkan tanggal data demo sebelum presentasi: `php artisan demo:refresh`.
