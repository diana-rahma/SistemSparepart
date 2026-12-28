# Sistem Katalog Sparepart

Aplikasi web berbasis Laravel untuk mengelola data master sarana kereta api, komponen/part, diagram sparepart beserta mapping panah interaktif, rincian part bertingkat (`komponen` → `sub_komponen` → `part`), serta katalog sparepart publik lengkap dengan pengecekan stok.

---

## Fitur Utama

- **Master Data (Admin):** Kelola Kategori, Model, Tipe Kendaraan/Sarana, Parts, Stok, dan Pengguna.
- **Hierarki Rincian Part:** Dukungan tingkat **Komponen** → **Sub komponen** → **Part** (tingkat terbawah `part` tidak memiliki rincian), dilengkapi proteksi perubahan jenis saat data sudah dipakai atau memiliki rincian/mapping.
- **Diagram & Mapping Interaktif:** Unggah gambar/PDF diagram sparepart atau rincian part, lalu petakan nomor referensi, panah penanda, jumlah, dan unit.
- **Import Excel Data Part:** Mendukung format `.xlsx`/`.xls` dengan validasi error per baris dan deteksi duplikat otomatis.
- **Katalog Publik:** Pencarian dan filter sarana, tampilan diagram interaktif dengan sorotan panah/baris, navigasi rincian bertingkat dengan breadcrumb `trail` tersanitasi, serta cek stok komponen terpilih.
- **Penyimpanan Cloud:** Terintegrasi dengan Supabase Storage (S3-compatible) serta tetap kompatibel dengan file lokal lama berawalan `storage/`.

---

## Tech Stack

- **Backend:** PHP `>= 8.2`, Laravel 12
- **Frontend:** Blade + Bootstrap / AdminLTE (panel admin & katalog), Inertia/React + Vite + Tailwind (halaman starter/auth tertentu)
- **Database:** MySQL / MariaDB (SQLite in-memory untuk pengujian PHPUnit)
- **Library Utama:** `phpoffice/phpspreadsheet`, `league/flysystem-aws-s3-v3`, `tightenco/ziggy`
- **Container (opsional):** Docker + FrankenPHP (`Dockerfile` & `Caddyfile`)

---

## Prasyarat

Pastikan perangkat sudah memiliki:

- **Git**
- **PHP `>= 8.2`** (disarankan PHP 8.3) dengan ekstensi aktif:
  `bcmath`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `pdo_mysql`, `pdo_sqlite` (untuk test), `zip`
- **Composer 2**
- **Node.js `>= 20`** (disarankan 22 LTS) & **npm**
- **MySQL / MariaDB** (misalnya lewat Laragon, XAMPP, atau Docker)
- **Kredensial Supabase Storage (S3)** dari pemilik proyek untuk fitur unggah/tampil gambar & PDF

> **Catatan:** Pastikan `extension=gd` dan `extension=zip` aktif di `php.ini` karena diperlukan oleh `phpoffice/phpspreadsheet`.

---

## Panduan Instalasi (Dari Awal)

### 1. Clone Repository

```bash
git clone https://github.com/diana-rahma/SistemSparepart.git
cd SistemSparepart
```

*(Jika fitur terbaru berada di branch tertentu, pindah terlebih dahulu dengan `git checkout nama-branch`.)*

### 2. Install Dependency

```bash
composer install
npm install
```

### 3. Siapkan File `.env` dan Application Key

**Windows (PowerShell):**

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

**Linux / macOS / Git Bash:**

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Konfigurasi Database & Supabase Storage

Buka file `.env`, lalu sesuaikan konfigurasi database lokal:

```env
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_sparepart_inka
DB_USERNAME=root
DB_PASSWORD=
```

Tambahkan juga variabel **Supabase Storage (S3)** di bagian bawah `.env`:

```env
SUPABASE_S3_KEY=isi_access_key_id
SUPABASE_S3_SECRET=isi_secret_access_key
SUPABASE_S3_REGION=isi_region_misal_ap_southeast_1
SUPABASE_S3_BUCKET=sparepart-files
SUPABASE_S3_ENDPOINT=https://xxxx.supabase.co/storage/v1/s3
SUPABASE_PUBLIC_URL=https://xxxx.supabase.co/storage/v1/object/public/sparepart-files
```

### 5. Buat Database, Migrasi, Seeder & Storage Link

Buat database kosong bernama `db_sparepart_inka` di MySQL (melalui phpMyAdmin, DBeaver, atau CLI MySQL), lalu jalankan:

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
```

#### Akun Default (dari `DatabaseSeeder`)

| Role | Email | Password |
| :--- | :--- | :--- |
| Admin | `admin@inka.co.id` | `password` |
| Pembeli (Demo) | `pembeli@example.com` | `password` |
| Pembeli (Test) | `test@example.com` | `password` |

> **Peringatan keamanan:** Segera ganti password akun default di atas apabila aplikasi dipasang di environment staging atau production.
>
> Seeder master data (kategori, model, tahun, dll.) saat ini tidak dijalankan otomatis, sehingga data dapat diisi melalui panel admin atau fitur **Import Excel**.

### 6. Build Frontend & Jalankan Aplikasi

**Mode biasa:**

```bash
npm run build
php artisan serve
```

**Mode development (menjalankan `serve`, `queue`, `pail`, dan `vite` bersamaan):**

```bash
composer dev
```

Akses aplikasi di **`http://127.0.0.1:8000`**.

---

## Menjalankan dengan Docker (Opsional)

Repository ini menyertakan `Dockerfile` (multi-stage build dengan Node 22, Composer, dan FrankenPHP PHP 8.3) serta `Caddyfile`:

```bash
docker build -t sistem-sparepart .
docker run -p 8000:80 --env-file .env sistem-sparepart
```

Pastikan `.env` yang dipakai sudah mengarah ke database dan kredensial Supabase yang dapat diakses dari dalam container.

---

## Troubleshooting

- **Error `ext-gd` atau `ext-zip` saat `composer install`:** Aktifkan `extension=gd` dan `extension=zip` pada `php.ini`, lalu jalankan ulang `composer install`.
- **Error `Connection refused` saat `php artisan migrate`:** Pastikan service MySQL sudah aktif dan nilai `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, serta `DB_PASSWORD` di `.env` sudah benar.
- **Upload gagal / gambar tidak tampil:** Pastikan keenam variabel `SUPABASE_*` di `.env` sudah terisi benar, lalu jalankan `php artisan config:clear`.
- **Tampilan halaman auth/guest tanpa style:** Jalankan `npm run build` atau pastikan `npm run dev` sedang berjalan.

---

