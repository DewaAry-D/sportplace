# AGENTS.md — Panduan Pengerjaan & Deployment `sportplace`

Dokumen ini menjadi panduan utama (untuk developer maupun AI agent) dalam mengerjakan, mengonfigurasi, dan men-deploy aplikasi **Laravel 13 (`sportplace`)** menggunakan **Docker (FrankenPHP)** di **Vercel (Container Runtime)** dengan database **Neon DB (Serverless PostgreSQL)**.

---

## 1. Ringkasan Arsitektur & Stack

| Komponen | Teknologi / Layanan | Keterangan |
| :--- | :--- | :--- |
| **Backend & ORM** | Laravel 13 (Eloquent ORM) | Wajib PHP 8.3+ (target container: **PHP 8.4**). |
| **Frontend Build** | Vite 8 + Tailwind CSS 4 | Di-compile lewat `npm run build` pada multi-stage Docker build. |
| **Runtime & Web Server** | Docker + FrankenPHP (`dunglas/frankenphp:php8.4`) | Membungkus PHP runtime & web server Caddy dalam satu image. |
| **Hosting** | Vercel (Container Runtime) | Menjalankan `Dockerfile` sebagai container serverless dengan autoscaling. |
| **Database** | Neon DB (PostgreSQL) | Menggunakan koneksi **Pooled** untuk runtime dan **Direct** untuk migrasi/seeder. |
| **Object Storage** | S3 / Cloudflare R2 / Cloudinary | Wajib untuk upload file/gambar karena filesystem container bersifat *stateless*. |

---

## 2. Aturan Wajib (Guardrails)

Sebelum mengubah kode atau konfigurasi, patuhi aturan berikut:

1. **Dilarang mengakses `.env` (baca maupun ubah):** AI agent **tidak boleh** membaca, mengedit, atau menyentuh file `.env` secara langsung. Jika ada penambahan atau perubahan variabel environment, tulis/perbarui hanya di `.env.example` — developer akan menerapkannya secara manual ke `.env`.
2. **Jangan commit kredensial:** File `.env` yang berisi kredensial asli Neon DB / `APP_KEY` produksi tidak boleh masuk ke Git.
3. **Kompatibilitas PostgreSQL (Neon DB):**
   - Jangan import dump `.sql` dari MySQL ke Neon DB; selalu gunakan Laravel **Migrations** & **Seeders**.
   - Operator `LIKE` di PostgreSQL bersifat *case-sensitive*; gunakan `ILIKE` untuk pencarian *case-insensitive*.
   - Setiap kolom non-agregat pada `SELECT` wajib dicantumkan di `GROUP BY`.
   - Jangan hardcode `protected $connection = 'pgsql';` di Model atau Seeder agar flag `--database=pgsql_direct` tetap berfungsi saat migrasi/seeding.
4. **Stateless Container (Vercel):**
   - Jangan mengandalkan penyimpanan lokal (`storage/app/public` atau `local`) untuk file upload persisten.
   - Gunakan `LOG_CHANNEL=stderr`, `SESSION_DRIVER=cookie`, `CACHE_STORE=database`, dan `QUEUE_CONNECTION=database`.

---

## 3. Urutan Pengerjaan Step-by-Step (Mulai dari Mana)

Kerjakan fase-fase berikut secara berurutan. Tandai checklist `[x]` setiap langkah yang sudah selesai.

### Fase 0: Persiapan Environment Lokal
- [x] **0.1 Verifikasi tool lokal:** Pastikan `php -v` (8.3+), `composer -V`, `node -v`, `npm -v`, `git --version`, dan **Docker Desktop** sudah terpasang dan berjalan.
- [x] **0.2 Verifikasi aplikasi awal:** Jalankan `composer install`, `npm install`, dan pastikan aplikasi skeleton berjalan normal di lokal (`php artisan test` / `composer run dev`).
- [x] **0.3 (Opsional) Setup Laravel Boost:** Jika ingin menggunakan panduan otomatis Laravel untuk AI agent, jalankan `composer require laravel/boost --dev` dan `php artisan boost:install`.

### Fase 1: Penyesuaian Konfigurasi Laravel 13
> *Tujuan: Menyiapkan Laravel agar siap menerima koneksi Pooled & Direct Neon DB serta berjalan aman di balik reverse proxy HTTPS Vercel.*

- [x] **1.1 Tambah koneksi `pgsql_direct` di `config/database.php`:**
  - Pastikan koneksi `pgsql` menggunakan `'url' => env('DB_URL')` dan `'sslmode' => env('DB_SSLMODE', 'require')`.
  - Tambahkan koneksi baru `pgsql_direct` dengan `'url' => env('DB_DIRECT_URL')`, `'host' => env('DB_DIRECT_HOST', env('DB_HOST', '127.0.0.1'))`, dan `'sslmode' => env('DB_SSLMODE', 'require')`.
- [x] **1.2 Aktifkan Reverse Proxy HTTPS di `bootstrap/app.php`:**
  - Di dalam `->withMiddleware(...)`, tambahkan:
    ```php
    $middleware->trustProxies(at: '*');
    ```
  - Ini memastikan URL asset, pagination, dan signed route selalu menghasilkan `https://` di Vercel.
- [x] **1.3 Perbarui `.env.example`:**
  - Dokumentasikan struktur variabel environment untuk Neon DB & serverless (`DB_CONNECTION=pgsql`, `DB_URL`, `DB_DIRECT_URL`, `LOG_CHANNEL=stderr`, `SESSION_DRIVER=cookie`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`) tanpa nilai rahasia.

### Fase 2: Setup Database Neon DB & Migrasi
> *Tujuan: Menghubungkan project lokal ke Neon DB dan memastikan skema database terbentuk dengan benar di PostgreSQL.*

- [x] **2.1 Buat project di Neon DB:**
  - Pilih region terdekat (misalnya `ap-southeast-1` / Singapura).
  - Salin **Pooled connection string** (untuk `DB_URL`) dan **Direct connection string** (untuk `DB_DIRECT_URL`).
- [x] **2.2 Isi `.env` lokal secara manual dengan kredensial Neon DB:**
  - *(Dilakukan manual oleh developer; agent hanya memperbarui `.env.example` jika ada variabel baru.)*
  - Set `DB_CONNECTION=pgsql`, `DB_URL`, dan `DB_DIRECT_URL` di `.env` lokal.
  - Jalankan:
    ```bash
    php artisan config:clear
    ```
- [x] **2.3 Siapkan & jalankan Migration + Seeder:**
  - Pastikan seluruh migration (dan migrasi dari skema MySQL lama jika ada) sudah kompatibel dengan PostgreSQL.
  - Jalankan migrasi & seeder melalui koneksi **Direct**:
    ```bash
    php artisan migrate --seed --database=pgsql_direct
    ```
    *(Tambahkan `--force` jika `APP_ENV=production`.)*
- [x] **2.4 Verifikasi koneksi runtime (Pooled):**
  - Uji query sederhana dari aplikasi lokal (misal via `php artisan tinker` atau buka halaman lokal) untuk memastikan `DB_URL` (pooled) berjalan lancar.

### Fase 3: Pengembangan Fitur & Object Storage
> *Tujuan: Mengembangkan/memigrasikan fitur aplikasi `sportplace` agar siap produksi di environment stateless.*

- [x] **3.1 Audit & sesuaikan query database:**
  - Periksa seluruh query pencarian teks (`LIKE` -> `ILIKE`) dan klausa `GROUP BY` agar tidak error di PostgreSQL.
  - Pastikan tidak ada Model/Seeder yang meng-hardcode `$connection`.
- [x] **3.2 Konfigurasi Object Storage eksternal (jika ada upload file):**
  - Konfigurasikan disk eksternal (S3 / Cloudflare R2 / Cloudinary) di `config/filesystems.php` dan arahkan fitur upload ke disk tersebut.
- [ ] **3.3 Pengujian lokal:**
  - Jalankan `npm run build` untuk memastikan asset frontend ter-compile tanpa error.
  - Jalankan `php artisan test` untuk memastikan semua test lulus.

### Fase 4: Containerisasi Docker (FrankenPHP) & Uji Lokal
> *Tujuan: Membungkus aplikasi Laravel 13 menjadi image Docker yang optimal, aman, dan hemat storage untuk Vercel Container Runtime.*

- [x] **4.1 Buat `.dockerignore` (Batasi Build Context & Cegah Kebocoran Secret):**
  - Abaikan `.git`, `.env`, `.env.*`, `node_modules`, `vendor`, `public/build`, `storage/logs/*`, `storage/framework/cache/*`, `storage/framework/sessions/*`, `storage/framework/views/*`, `tests`, `*.log`, `Dockerfile*`, `docker-compose*`, `PRD_*.md`, dan `README.md` agar *build context* kecil, cepat, dan aman.
- [x] **4.2 Buat `Dockerfile` Multi-Stage yang Optimal & Hemat Storage:**
  - Terapkan prinsip optimasi berikut:
    1. **Base image kecil & *version pinning*:** Kunci versi spesifik (hindari `latest`), misalnya `node:22-alpine` untuk *frontend builder*, `composer:2` untuk *vendor builder*, dan `dunglas/frankenphp:1-php8.4-alpine` untuk image produksi final.
    2. **Multi-Stage Build (`FROM ... AS ...`):**
       - **Stage 1 (`frontend-builder` — `node:22-alpine`):** Salin `package.json` & `package-lock.json` lebih dulu -> instal dengan BuildKit cache mount (`RUN --mount=type=cache,target=/root/.npm npm ci`) -> salin aset (`vite.config.js`, `resources/`, `public/`) -> `npm run build` menghasilkan `public/build`. Node.js & `node_modules` tidak ikut ke image final.
       - **Stage 2 (`vendor-builder` — `composer:2`):** Salin `composer.json` & `composer.lock` lebih dulu -> instal hanya dependensi produksi dengan BuildKit cache mount (`RUN --mount=type=cache,target=/tmp/composer-cache composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts`). Binary Composer & *dev dependencies* tidak ikut ke image final.
       - **Stage 3 (`production` — `dunglas/frankenphp:1-php8.4-alpine`):**
         - Gabungkan instalasi ekstensi PHP (`install-php-extensions pdo_pgsql mbstring bcmath intl zip gd opcache`) dan pembersihan cache sistem dalam satu instruksi `RUN` (`&&`) untuk meminimalkan jumlah layer.
         - Definisikan `LABEL` (OCI annotations), `WORKDIR /app`, `ENV` produksi, serta `EXPOSE 80` (mendukung variabel `PORT` dari Vercel dengan document root `/app/public`).
         - Salin secara spesifik (`COPY --link --chown=...`) hanya direktori/file runtime yang diperlukan (`app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/views/`, `routes/`, `storage/`, `artisan`, `composer.json`, `composer.lock`), hasil `vendor/` dari `vendor-builder`, dan `public/build/` dari `frontend-builder` — hindari `COPY . .` mentah di stage final.
         - Atur permission `storage/` & `bootstrap/cache/`, jalankan `php artisan package:discover` bila diperlukan, dan jalankan container dengan **non-root `USER`**.
         - **Jangan pernah** menyalin `.env` atau secret apa pun ke dalam layer image.
- [x] **4.3 Siapkan konfigurasi Vercel (jika diperlukan):**
  - Tambahkan `vercel.json` bila perlu pengaturan routing atau runtime tambahan *(tidak diperlukan karena Vercel mendeteksi `Dockerfile` secara langsung)*.
- [x] **4.4 Uji Build, Run, & Audit Ukuran Image di Docker Desktop:**
  - Build target produksi (dengan BuildKit aktif):
    ```bash
    docker build --target production -t sportplace-app .
    ```
  - Audit ukuran image & layer (dan bersihkan cache/dangling image bila perlu):
    ```bash
    docker image ls sportplace-app
    docker history sportplace-app
    docker system df
    ```
    *(Bersihkan sisa build lama jika perlu dengan `docker image prune` / `docker builder prune`.)*
  - Jalankan container secara lokal dengan env test dan cek endpoint `/up` serta halaman utama:
    ```bash
    docker run --rm -p 8080:80 --env-file .env sportplace-app
    ```
  - Pastikan tidak ada error ekstensi PHP (`pdo_pgsql`, `gd`, `zip`, `intl`), SSL Neon DB, asset Vite, atau permission `storage/` pada non-root user.

### Fase 5: Deployment ke Vercel & Verifikasi Produksi
> *Tujuan: Men-deploy container ke Vercel dan memverifikasi seluruh fitur di environment produksi.*

- [ ] **5.1 Push ke Repository Git:**
  - Pastikan `.env` tidak ikut ter-track (`git status`), lalu push ke GitHub / GitLab / Bitbucket.
- [ ] **5.2 Import Project di Dashboard Vercel:**
  - Hubungkan repository dan pastikan Vercel mendeteksi `Dockerfile` (Container Runtime).
- [ ] **5.3 Konfigurasi Environment Variables di Vercel:**
  - Masuk ke **Settings -> Environment Variables** dan masukkan:
    - `APP_NAME="Sportplace"`
    - `APP_ENV=production`
    - `APP_KEY` (hasil `php artisan key:generate --show`)
    - `APP_DEBUG=false`
    - `APP_URL=https://domain-project-kamu.vercel.app`
    - `LOG_CHANNEL=stderr`
    - `DB_CONNECTION=pgsql`
    - `DB_URL` (Neon Pooled URL)
    - `DB_DIRECT_URL` (Neon Direct URL)
    - `SESSION_DRIVER=cookie`
    - `CACHE_STORE=database`
    - `QUEUE_CONNECTION=database`
    - Variabel Object Storage (jika menggunakan S3 / R2 / Cloudinary).
- [ ] **5.4 Deploy & Pantau Log:**
  - Jalankan **Deploy** dan periksa *Build Logs* serta *Runtime Logs* di Vercel.
- [ ] **5.5 Verifikasi Produksi (Smoke Test):**
  - Akses endpoint healthcheck `/up`.
  - Uji fitur utama: autentikasi/login (cookie session), CRUD database (Neon DB), asset CSS/JS (termuat via `https://`), dan upload file (jika ada).
