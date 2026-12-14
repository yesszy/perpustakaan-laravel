# Project Perpustakaan Laravel

Aplikasi katalog buku berbasis Laravel untuk **Praktikum Pemrograman Web (INF11197) — Pertemuan 12: Otorisasi Multi-Role dan Keamanan Input**.

## Fitur Utama

- **Autentikasi Login & Logout**: `LoginController` dengan regenerasi session (`session()->regenerate()`) dan invalidasi session saat keluar (`logout`).
- **Multi-Role (`admin` & `pembaca`)**: Kolom `role` pada tabel `users` (default `pembaca`).
- **Otorisasi Gate & Middleware**: Gate `kelola-buku` pada `AppServiceProvider` (`$user->role === 'admin'`) yang melindungi route tulis melalui middleware `auth` dan `can:kelola-buku`, serta diperkuat `Gate::authorize('kelola-buku')` pada `BukuController`.
- **Tampilan Blade Sesuai Hak Akses**: Direktif `@can('kelola-buku')` menyembunyikan tautan *Tambah Buku* dan kolom *Aksi* (*Ubah*/*Hapus*) untuk peran `pembaca`, serta escaping otomatis `{{ }}` untuk mencegah injeksi HTML/XSS.
- **Validasi Input & CSRF Ketat**: Normalisasi kode buku (`strtoupper(trim(...))`) sebelum validasi `unique`, validasi `kategori_id` dengan `exists:kategoris,id`, dan verifikasi token CSRF ketat (`StrictVerifyCsrfToken`).

## Cara Menjalankan Secara Lokal

1. Salin berkas environment dan buat kunci aplikasi:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
2. Jalankan migrasi dan seeder katalog awal (kategori dan buku contoh tanpa kredensial akun):
   ```bash
   php artisan migrate --seed
   ```
3. Buat dua akun uji lokal (`admin` dan `pembaca`) melalui `php artisan tinker` tanpa menyimpan kata sandi ke repository:
   ```php
   use App\Models\User;
   use Illuminate\Support\Facades\Hash;

   $admin = User::firstOrCreate(
       ['email' => 'mahasiswa@example.test'],
       ['name' => 'Mahasiswa Praktikum', 'password' => Hash::make('<kata-sandi-lokal-admin>')]
   );
   $admin->role = 'admin';
   $admin->save();

   $pembaca = User::firstOrCreate(
       ['email' => 'pembaca@example.test'],
       ['name' => 'Pembaca Uji', 'password' => Hash::make('<kata-sandi-lokal-pembaca>')]
   );
   $pembaca->role = 'pembaca';
   $pembaca->save();
   ```
4. Jalankan server pengembangan dan pengujian otomatis:
   ```bash
   php artisan serve
   php artisan test --filter=OtorisasiKeamananTest
   ```

> **Catatan Keamanan**: Jangan mengunggah `.env`, basis data `.sqlite`, token sesi, atau kata sandi aktif ke repository GitHub.
