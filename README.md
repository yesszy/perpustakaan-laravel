# Project Perpustakaan Laravel

Aplikasi katalog buku berbasis Laravel untuk **Praktikum Pemrograman Web (INF11197)** milik **Farez Ibra Rinaldi Kaban (2401020127)**.

## Status Pertemuan

- **Pertemuan 12 (Tag `tugas-12`)**: Implementasi autentikasi login/logout, multi-role (`admin` & `pembaca`), Gate `kelola-buku`, middleware `can:kelola-buku`, escaping Blade, normalisasi kode, dan CSRF ketat (`Lap12_2401020127_Farez Ibra Rinaldi Kaban.pdf`).
- **Pertemuan 13 (Tag `tugas-13`)**: Perencanaan praktik aplikasi terintegrasi (lembar kebutuhan, use case, matriks hak akses, skema 3 tabel, alur MVC, wireframe HTML polos tanpa CSS, 5 butir backlog, 6 kriteria penerimaan, serta catatan konsultasi dan revisi rancangan yang terlacak pada commit `6fd967b` → `72141fc`).
- **Pertemuan 14 (Branch `praktik/filter-buku` & Tag `tugas-14`)**: Implementasi fitur pencarian judul (`cari`) dan filter kategori (`kategori_id`) melalui `BukuController@index` dan `resources/views/buku/index.blade.php` dengan validasi query, tampilan error validasi, escape wildcard LIKE (`Fix #2`), pengujian otomatis `FilterKatalogTest` (`19 tests passed, 91 assertions`), tangkapan layar browser, dan laporan PDF (`Lap14_2401020127_Farez Ibra Rinaldi Kaban.pdf`).
- **Pertemuan 15 (Tag `tugas-15`)**: UAT (`U01`–`U06`), pengujian otomatis (`AksesBukuTest`, `UatKeamananTest` — total `25 tests passed, 103 assertions`), uji CSRF manual (`419`), perbaikan redirect validasi langsung & `SecurityHeaders` (`Fix #3`), checklist deployment aman (`.env.staging.example`, `docs/modul15/Checklist_Deployment_Aman.md`), serta laporan demo & refleksi (`Lap15_2401020127_Farez Ibra Rinaldi Kaban.pdf`).

## Dokumen & Artefak Perencanaan (Modul 13)

- Dokumen Rancangan Lengkap: [`docs/modul13/Rancangan_Modul13.md`](docs/modul13/Rancangan_Modul13.md)
- Wireframe HTML Polos (Tanpa CSS):
  - Pembaca (`cari=Laravel`): [`docs/wireframes/daftar-buku-pembaca.html`](docs/wireframes/daftar-buku-pembaca.html)
  - Admin: [`docs/wireframes/daftar-buku-admin.html`](docs/wireframes/daftar-buku-admin.html)
- Laporan Praktik Modul 13: [`docs/Lap13_2401020127_Farez Ibra Rinaldi Kaban.pdf`](docs/Lap13_2401020127_Farez%20Ibra%20Rinaldi%20Kaban.pdf)
- Tangkapan Layar Modul 13: `docs/screenshots/modul13/`
- Laporan Praktik Modul 14: [`docs/Lap14_2401020127_Farez Ibra Rinaldi Kaban.pdf`](docs/Lap14_2401020127_Farez%20Ibra%20Rinaldi%20Kaban.pdf)
- Tangkapan Layar & Pengujian Modul 14: `docs/screenshots/modul14/`, `tests/Feature/FilterKatalogTest.php` (`php artisan test`)
- Laporan Praktik Modul 15: [`docs/Lap15_2401020127_Farez Ibra Rinaldi Kaban.pdf`](docs/Lap15_2401020127_Farez%20Ibra%20Rinaldi%20Kaban.pdf)
- Checklist Deployment Aman & Pengujian Modul 15: [`docs/modul15/Checklist_Deployment_Aman.md`](docs/modul15/Checklist_Deployment_Aman.md), `.env.staging.example`, `tests/Feature/AksesBukuTest.php`, `tests/Feature/UatKeamananTest.php`

## Fitur Utama (Baseline Modul 12)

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
