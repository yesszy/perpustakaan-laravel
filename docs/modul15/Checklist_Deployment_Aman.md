# Checklist Deployment Aman dan Status Lingkungan (Modul 15)

- **Status Deployment Saat Ini**: **Belum dideploy** ke server staging/hosting publik karena belum tersedia lingkungan hosting eksternal yang ditugaskan. Aplikasi didemonstrasikan secara penuh pada lingkungan lokal menggunakan `php artisan serve` (`http://127.0.0.1:8000`) dengan basis data SQLite lokal (`database/database.sqlite` dikecualikan di `.gitignore`).
- **Catatan Keamanan**: Tidak ada `APP_KEY`, berkas `.env`, token sesi, maupun kata sandi aktif yang disalin ke repository maupun laporan.

## Checklist 5 Tahap Deployment Aman

| Tahap | Tindakan dan Pemeriksaan | Status Verifikasi Lokal / Kesiapan |
| :--- | :--- | :--- |
| **Sebelum Unggah** | Commit seluruh kode teruji, backup basis data sebelum rilis, catat versi PHP (`8.3.37`), Laravel (`13.39.0`), dan dependensi (`composer.lock`). | **Siap** (`php artisan test`: 25 passed, 100+ assertions; `.gitignore` mengecualikan `.env` & `*.sqlite`). |
| **Konfigurasi** | Siapkan `.env` privat dari `.env.staging.example` dengan `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain, dan `SESSION_ENCRYPT=true`. Jangan membuat `APP_KEY` baru jika aplikasi produksi sudah memiliki data terenkripsi. | **Siap** (templat `.env.staging.example` tersedia tanpa rahasia). |
| **Server** | Arahkan document root web server ke direktori `public/` (bukan root proyek); pastikan `storage/` dan `bootstrap/cache/` dapat ditulis oleh user web server; pastikan header keamanan (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`) aktif. | **Terverifikasi** (`SecurityHeaders` middleware aktif + `public/index.php` sebagai entry point). |
| **Rilis (khusus staging/hosting berizin)** | Jalankan `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force` (hanya setelah backup & izin pengelola), dan `php artisan optimize`. | **Belum dijalankan di produksi** (lingkungan lokal saja; server development tidak digunakan untuk layanan produksi). |
| **Verifikasi** | Buka `/login` dan `/buku`; uji login `admin` & `pembaca`, filter `cari=Laravel`, CRUD `BK003`, penolakan `403`, uji CSRF manual, dan logout. | **Lulus pada uji lokal** (tercatat pada Matriks UAT `U01`–`U06` dan bukti browser). |
