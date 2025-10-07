# Laravel BE Starter

Back-end sederhana berbasis **Laravel** untuk latihan REST API.

## Prasyarat

-   PHP 8.2+, Composer 2.x
-   MySQL 8 (atau PostgreSQL 15)
-   (Opsional) Redis 7

## Setup Cepat

```bash
# 1) Clone
git clone <repo-url> laravel-be-starter
cd laravel-be-starter

# 2) Install dependencies
composer install

# 3) Siapkan .env
cp .env.example .env
php artisan key:generate

# 4) Migrasi & seeder (opsional)
php artisan migrate --seed

# 5) Jalankan server
php artisan serve
# Akses: http://127.0.0.1:8000
```

## Konfigurasi .env (contoh ringkas)

```dotenv
APP_NAME="Laravel Starter"
APP_ENV=local
APP_KEY=base64:xxxx
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql   # ganti ke pgsql jika pakai Postgres
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_starter
DB_USERNAME=root
DB_PASSWORD=

# (Opsional) Queue/Cache
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
```

## Struktur Folder (ringkas)

```
app/
 ├─ Http/
 │   ├─ Controllers/
 │   └─ Requests/
routes/
 └─ api.php        # definisi route API
database/
 ├─ migrations/
 └─ seeders/
```

## Endpoint Latihan (contoh)

Tambahkan di `routes/api.php`:

```php
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => ['status' => 'ok', 'time' => now()]);
```

Coba dengan cURL:

```bash
curl http://127.0.0.1:8000/api/health
```

## Perintah Umum

```bash
php artisan migrate           # jalankan migrasi
php artisan migrate:fresh     # reset DB (hati-hati, hapus data)
php artisan db:seed           # jalankan seeder
php artisan tinker            # REPL untuk coba-coba
php artisan route:list        # lihat daftar route
```

## Tugas Latihan (untuk junior)

1. Buat model + migrasi `Task` (kolom: `title`, `is_done` boolean).
2. Buat controller CRUD sederhana untuk `Task` di `/api/tasks`.
3. Validasi input pakai FormRequest.
4. Buat seeder 5 data dummy dan tampilkan dengan `GET /api/tasks`.

## Tips Singkat

-   Gunakan **API Resource** untuk response rapi.
-   Commit kecil: `feat: add Task CRUD` / `fix: request validation`.

---

_Selesai. Fokus: setup, satu endpoint uji, dan tugas kecil._
