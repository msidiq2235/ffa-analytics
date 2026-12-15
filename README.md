# FFA Analytics

## Installation & Setup

Ikuti langkah berikut untuk menjalankan project **FFA Analytics** di local environment.

### 1. Clone Repository

```bash
git clone <URL-REPOSITORY>
cd ffa-analytics
```

### 2. Install Dependencies

Install dependency PHP:

```bash
composer install
```

Install dependency JavaScript:

```bash
npm install
```

### 3. Setup Database

Pastikan **XAMPP** sudah aktif, terutama **Apache** dan **MySQL**.

Buka **phpMyAdmin**, kemudian buat database baru dengan nama:

```text
ffa_analytics
```

### 4. Konfigurasi Environment

Buat file `.env` dari `.env.example`:

```bash
cp .env.example .env
```

Kemudian sesuaikan konfigurasi database pada file `.env`:

```env
DB_DATABASE=ffa_analytics
DB_USERNAME=root
DB_PASSWORD=
```

Generate application key:

```bash
php artisan key:generate
```

### 5. Migrasi Database

Jalankan migration untuk membuat tabel database:

```bash
php artisan migrate --seed
```

### 6. Jalankan Project

Buka **2 terminal** di VS Code.

**Terminal 1 — Vite**

```bash
npm run dev
```

**Terminal 2 — Laravel**

```bash
php artisan serve
```

**Terminal 3 — Scheduler pertandingan**

```bash
php artisan schedule:work
```

Scheduler memperbarui status pertandingan setiap menit, termasuk saat tidak ada halaman yang sedang dibuka. Status juga disinkronkan saat pengguna membuka halaman. Di production, jalankan Laravel Scheduler dengan cron setiap menit.

Jika berhasil, buka aplikasi melalui:

```text
http://127.0.0.1:8000
```

## Menjalankan dengan Docker Desktop

Pastikan Docker Desktop sudah berjalan dan mode Linux containers aktif. Dari PowerShell di folder proyek, salin `.env.example` menjadi `.env` hanya jika `.env` belum ada:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Atur nilai berikut di `.env`. Gunakan password yang kuat dan jangan commit file `.env`:

```env
APP_NAME="FFA Analytics"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost:8080
APP_KEY=

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=ffa_analytics
DB_USERNAME=ffa
DB_PASSWORD=ffacapstone
SESSION_DRIVER=file
DB_ROOT_PASSWORD=ffacapstoneumy
```

Build image aplikasi:

```powershell
docker compose build
```

Buat application key satu kali, lalu salin nilai `base64:...` yang dicetak ke `APP_KEY` di `.env`:

```powershell
docker compose run --rm --no-deps app php artisan key:generate --show
```

Jalankan container:

```powershell
docker compose up -d
```

Layanan aplikasi akan menunggu MySQL, membuat tabel melalui migration, lalu menjalankan Apache. Scheduler Laravel berjalan di container terpisah. Buka `http://localhost:8080`; status dan log container dapat dilihat di bagian **Containers** pada Docker Desktop.

Seeder tidak dijalankan otomatis. Untuk development, jalankan `docker compose exec app php artisan db:seed --force` bila membutuhkan data awal. Jangan jalankan seeder pada deployment publik sebelum mengganti kredensial akun bawaan di [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php).

Perintah yang berguna:

```powershell
docker compose logs -f
docker compose ps
docker compose down
```

`docker compose down` mempertahankan data pada Docker volumes. Jangan gunakan `docker compose down -v` kecuali memang ingin menghapus data database dan file storage.

## Publish Docker image ke GitHub Packages

Workflow GitHub Actions di `.github/workflows/publish-container.yml` membangun dan memublikasikan Docker image ke GitHub Container Registry (GHCR):

* Push ke branch `main` memublikasikan tag `main` dan `latest`.
* Push Git tag versi seperti `v1.2.3` memublikasikan tag `1.2.3` dan `1.2`.
* Setiap build juga mendapat tag berdasarkan commit.

Workflow membutuhkan izin `packages: write`, yang sudah diatur di file workflow. Setelah push pertama, image tersedia di halaman [GitHub Packages](https://github.com/msidiq2235/ffa-analytics/pkgs/container/ffa-analytics).

Untuk mengambil image:

```powershell
docker pull ghcr.io/msidiq2235/ffa-analytics:main
```

Jika package masih private, login ke GHCR menggunakan akun GitHub yang memiliki akses sebelum menjalankan `docker pull`. Untuk membagikan image kepada publik, ubah visibilitas package melalui pengaturan package di GitHub; workflow tidak mengubah visibilitas secara otomatis.

---

## Tech Stack

* **Laravel**
* **PHP**
* **MySQL**
* **Tailwind CSS**
* **Vite**
* **JavaScript**
* **XAMPP**

## Development

Pastikan kedua terminal tetap aktif selama proses development:

```bash
npm run dev
```

```bash
php artisan serve
```

Setelah keduanya berjalan, project siap digunakan.
