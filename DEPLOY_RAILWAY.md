# Deploy TeluQuest ke Railway

Satu service saja: web + API + worker konversi + Blender, dengan **SQLite di Volume**.
Tidak perlu service MySQL terpisah, jadi kredit trial lebih awet.

| Berkas | Fungsi |
|---|---|
| `Dockerfile` | PHP 8.3 (FrankenPHP), build aset Vite, Blender 5.2 (render potret pakai Cycles CPU) |
| `docker/start.sh` | Menyiapkan Volume, `migrate`, seed **sekali** (saat DB kosong), worker antrean, web server |
| `docker/php.ini` | Batas unggah 64 MB |
| `railway.json` | Builder Dockerfile + health check `/up` |

Data awal (10 monster + model GLB siap pakai, bingkai/stiker, achievement, pengumuman, **pemain demo**) diisi
otomatis pada deploy pertama. Redeploy berikutnya **tidak** menimpa data.

## 1. Kirim kode ke Railway

Pilih salah satu:

- **GitHub (disarankan):** buat repo baru berisi isi folder `laravel/` (folder ini sendiri jadi root repo), push,
  lalu Railway → **New Project → Deploy from GitHub repo**.
- **Railway CLI** dari folder `laravel/`:
  ```
  npm i -g @railway/cli
  railway login
  railway init        # buat project
  railway up          # unggah & build
  ```

Build pertama sekitar 5–10 menit (mengunduh Blender).

## 2. Volume (wajib, agar data tidak hilang)

Service → **Settings → Volumes → Add Volume**, mount path: **`/app/storage`**.
Di sinilah database SQLite (`/app/storage/database.sqlite`), model, foto, dan stiker disimpan.

## 3. Variables

Service → **Variables** → *Raw Editor*, tempel lalu sesuaikan:

```
APP_NAME=TeluQuest
APP_KEY=base64:ISI_DARI_PERINTAH_DI_BAWAH
APP_URL=https://NAMA-SERVICE.up.railway.app
APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta
ADMIN_EMAIL=admin@teluquest.test
ADMIN_PASSWORD=ganti-sandi-admin
SEED_DEMO=true
PLAYER_DEMO_PASSWORD=teluquest123
ACCEPT_MOCK_CAPTURES=false
DEMO_TESTER_PASSWORD=ganti-sandi-presenter
GOOGLE_CLIENT_IDS=
```

`APP_KEY` dibuat di laptop: `php artisan key:generate --show`.
Variabel lain (DB, Blender, queue, mode production) sudah diatur di `Dockerfile`.

## 4. Domain

Service → **Settings → Networking → Generate Domain**. Isi `APP_URL` dengan domain tersebut lalu redeploy.

- Dashboard: `https://<domain>/admin`
- Dokumentasi API: `https://<domain>/docs`

## 5. Sambungkan aplikasi Unity

Pilih salah satu:

- Ubah `Assets/_GeoAR/Resources/ApiSettings.asset` → **Default Base Url** = `https://<domain>`, lalu build APK.
- Atau tanpa build ulang: di layar Masuk aplikasi → ubah **alamat server**.

## Hari presentasi: segarkan data demo

Tanggal data demo dibuat saat seeding, jadi beberapa minggu kemudian kartu "7 hari" bisa kosong.
Pagi hari presentasi jalankan **salah satu**:

- Railway → service → **⋮ → Restart**, setelah sebelumnya menambah variable `DEMO_REFRESH_ON_BOOT=true`, atau
- `railway ssh` lalu `php artisan demo:refresh --force`

Perintah ini hanya menggeser tanggal milik akun demo (`*.test`). Pemain sungguhan, monster, dan konten tidak berubah.
Coba dulu tanpa mengubah apa pun: `php artisan demo:refresh --dry-run`.

## Hemat kredit trial

- **Settings → Serverless** (app sleeping): server tidur saat tidak ada akses. Bangun lagi beberapa detik saat dibuka.
  Catatan: saat tidur, worker antrean ikut berhenti; konversi FBX lanjut saat server bangun.
- Satu service + SQLite: tanpa biaya service database tambahan.

## Catatan

- Unggah model FBX dari **laptop/PC**. Konversi berjalan di server (Blender, ±15–60 detik per model, tergantung CPU).
- Potret otomatis di server dirender dengan Cycles (CPU), hasilnya sedikit berbeda dari EEVEE di laptop.
- Login Google untuk pemain butuh `GOOGLE_CLIENT_IDS`; login email + sandi tetap jalan tanpa itu.
