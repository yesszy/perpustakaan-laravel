# Dokumen Rancangan Praktik Aplikasi Terintegrasi (Modul 13)

- **Mata Kuliah**: Praktikum Pemrograman Web (INF11197) — Pertemuan 13
- **Mahasiswa**: Farez Ibra Rinaldi Kaban (`2401020127`)
- **Repository**: https://github.com/yesszy/perpustakaan-laravel
- **Basis Awal**: Aplikasi katalog buku Modul 12 (tag `tugas-12`, branch `main`)
- **Status Modul 13**: Tahap perancangan (*belum menambah kode fitur baru pada aplikasi*)

---

## 1. Lembar Kebutuhan Pengguna dan Masalah

Petugas laboratorium (`admin`) bertugas mengelola katalog buku, sedangkan mahasiswa (`pembaca`) membutuhkan cara cepat untuk mencari dan memfilter buku berdasarkan judul atau kategori tanpa hak untuk mengubah data. Aplikasi Modul 12 sudah menyediakan autentikasi login/logout, dua peran (`admin` dan `pembaca`), serta CRUD buku dan kategori; penambahan yang direncanakan untuk Modul 14 adalah fitur cari judul dan filter kategori melalui query `GET` pada halaman daftar buku (`/buku`).

| Pengguna | Peran Sistem | Masalah | Kebutuhan Terukur |
| :--- | :--- | :--- | :--- |
| Petugas Laboratorium | `admin` | Daftar buku sulit ditelusuri saat katalog bertambah. | Dapat mencari judul dan memfilter kategori via `GET /buku`, sekaligus tetap dapat menambah, mengubah, dan menghapus buku. |
| Mahasiswa | `pembaca` | Tidak cepat menemukan buku tertentu pada daftar katalog. | Dapat mencari judul dan memfilter kategori via `GET /buku` tanpa memiliki akses ke fungsi tulis maupun melihat tombol aksi kelola. |

### Batasan Rancangan
1. Antarmuka menggunakan HTML dan kontrol browser standar tanpa CSS eksternal maupun framework UI.
2. Dilanjutkan pada satu aplikasi dan satu repository individu dari Modul 12 (bukan proyek kelompok).
3. Tidak menambah fitur peminjaman atau tabel baru di luar tiga tabel (`users`, `kategoris`, `bukus`).
4. Modul 13 berfokus pada rancangan; kode implementasi fitur pencarian/filter baru dikerjakan pada branch `praktik/filter-buku` di Modul 14 setelah rancangan diperiksa.

---

## 2. Use Case dan Matriks Kebutuhan serta Hak Akses

### 2.1 Ringkasan Use Case

```mermaid
flowchart LR
    Admin([Admin / Petugas Lab])
    Pembaca([Pembaca / Mahasiswa])

    UC1((Login / Logout))
    UC2((Lihat Daftar & Cari Judul))
    UC3((Filter Berdasarkan Kategori))
    UC4((Tambah / Ubah / Hapus Buku))

    Admin --> UC1
    Admin --> UC2
    Admin --> UC3
    Admin --> UC4

    Pembaca --> UC1
    Pembaca --> UC2
    Pembaca --> UC3
```

| Kode | Nama Use Case | Aktor | Ringkasan Alur |
| :--- | :--- | :--- | :--- |
| UC-01 | Login / Logout | Admin, Pembaca | Autentikasi menggunakan email dan kata sandi ber-hash; keluar mengakhiri dan menginvalidasi sesi. |
| UC-02 | Daftar dan Cari Judul | Admin, Pembaca | Mengirim parameter `cari` pada `GET /buku?cari=...`; sistem memfilter judul buku secara parsial. |
| UC-03 | Filter Kategori | Admin, Pembaca | Mengirim parameter `kategori_id` pada `GET /buku?kategori_id=...`; sistem menyaring buku sesuai kategori terpilih. |
| UC-04 | Kelola Buku (CRUD) | Admin | Tambah, ubah, dan hapus buku dilindungi middleware `auth`, `can:kelola-buku`, CSRF, serta `Gate::authorize('kelola-buku')`. |

### 2.2 Matriks Kebutuhan dan Hak Akses

| Fitur | Admin | Pembaca | Tamu (Belum Login) | Kriteria Penerimaan |
| :--- | :---: | :---: | :---: | :--- |
| Login / logout | Ya | Ya | Ya (hanya `/login`) | Akun ber-hash; keluar mengakhiri sesi dan mengarahkan ke `/login`. |
| Daftar dan cari | Ya | Ya | Tidak (302 → `/login`) | `GET /buku?cari=Laravel` menghasilkan hanya `BK002`. |
| Filter kategori | Ya | Ya | Tidak (302 → `/login`) | Kategori `Pemrograman` menampilkan `BK001` dan `BK002`. |
| Tambah / ubah / hapus | Ya | Tidak | Tidak (302 → `/login`) | Pembaca mendapat `403 Forbidden` walau mengetik URL tulis langsung. |

---

## 3. Skema Tiga Tabel dan Integritas Data

Rancangan mempertahankan tepat tiga tabel inti dari Modul 12 tanpa menambah tabel baru:

| Entitas | Atribut Pokok | Relasi / Aturan Integritas |
| :--- | :--- | :--- |
| `users` | `id`, `name`, `email`, `password`, `role` | `email` unik; `password` ber-hash; `role` default `'pembaca'` (`'admin'` / `'pembaca'`); `role` tidak masuk `$fillable`. |
| `kategoris` | `id`, `nama` | `nama` unik (maks. 100 karakter); satu kategori memiliki banyak buku (`hasMany`). |
| `bukus` | `id`, `kode`, `judul`, `kategori_id` | `kode` unik (maks. 20 karakter, dinormalisasi huruf kapital); `kategori_id` FK ke `kategoris.id` (`cascadeOnDelete`); relasi `belongsTo(Kategori::class)`. |

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role
    }
    KATEGORIS {
        bigint id PK
        string nama UK
    }
    BUKUS {
        bigint id PK
        string kode UK
        string judul
        bigint kategori_id FK
    }
    KATEGORIS ||--o{ BUKUS : "memiliki"
```

---

## 4. Alur MVC dan Peta Perubahan Modul 14

### 4.1 Rencana Route dan Komponen

| Route / Komponen | Fungsi yang Direncanakan |
| :--- | :--- |
| `GET /buku` | Daftar buku yang sudah berjalan; direncanakan menerima filter judul (`cari`) dan kategori (`kategori_id`). |
| `GET /buku?cari=Laravel` | Rancangan keluaran: hanya menampilkan buku `BK002` (*Belajar Laravel*). |
| `GET /buku/create` | Tetap khusus `admin` (`auth` + `can:kelola-buku` + `Gate::authorize`). |
| `POST / PUT / DELETE /buku` | Tetap khusus `admin` dengan validasi, normalisasi kode, dan verifikasi CSRF ketat. |

### 4.2 Alur MVC Empat Langkah

| Langkah | Komponen | Hasil yang Diharapkan |
| :--- | :--- | :--- |
| 1. Pembaca masukkan `cari=Laravel` | `GET /buku` → `BukuController@index` | Parameter query divalidasi (`cari` ≤ 100 karakter, `kategori_id` opsional valid). |
| 2. Filter data | Model `Buku` dengan relasi `Kategori` | Query Eloquent memfilter judul/kategori; hanya `BK002` ditemukan. |
| 3. Sajikan daftar | `resources/views/buku/index.blade.php` | Tabel menampilkan satu baris (`BK002`) tanpa kolom `Aksi`. |
| 4. Pembaca coba `/buku/create` | Middleware `auth` → `can:kelola-buku` | Ditolak `403 Forbidden` sebelum controller CRUD dijalankan. |

### 4.3 Batasan Perubahan Kode pada Modul 14

Perubahan pada branch `praktik/filter-buku` (Modul 14) dibatasi hanya pada:
1. `app/Http/Controllers/BukuController.php` — khusus method `index(Request $request)` untuk validasi query dan penyaringan Eloquent.
2. `resources/views/buku/index.blade.php` — penambahan form filter `GET` (`cari` dan `kategori_id`) dengan tetap mempertahankan `@can('kelola-buku')` dan escaping `{{ }}`.
3. `tests/Feature/` dan `docs/` — penambahan pengujian otomatis PHPUnit serta dokumentasi/laporan Modul 14.

---

## 5. Wireframe HTML Sederhana (Tanpa CSS)

> **Catatan**: Wireframe pada `docs/wireframes/` merupakan rancangan tampilan statis (bukan hasil eksekusi fitur pencarian pada Modul 13).

- Wireframe Pembaca (`cari=Laravel`): [daftar-buku-pembaca.html](../wireframes/daftar-buku-pembaca.html) — menampilkan judul `Rancangan Daftar Buku`, identitas `Pembaca Uji (pembaca)`, tombol `Keluar`, input `Cari judul` berisi `Laravel`, dropdown `Kategori` bernilai `Semua`, tombol `Terapkan`, serta tabel `Kode | Judul | Kategori` berisi satu baris `BK002 | Belajar Laravel | Pemrograman` tanpa kolom `Aksi`.
- Wireframe Admin: [daftar-buku-admin.html](../wireframes/daftar-buku-admin.html) — menampilkan tautan `Tambah Buku`, kontrol filter yang sama, dan kolom `Aksi` (`Ubah` / `Hapus`).

---

## 6. Backlog Praktik Individu (Acuan Modul 14)

| Urutan | Langkah Praktik Modul 14 | Bukti Selesai |
| :---: | :--- | :--- |
| 1 | Validasi `cari` (≤100 karakter) dan `kategori_id` yang ada (`exists:kategoris,id`). | Input salah ditolak; input benar diterima. |
| 2 | `BukuController@index` memfilter data dengan Eloquent (`with('kategori')`). | `BK002` saja tampil pada `GET /buku?cari=Laravel`. |
| 3 | Blade daftar menampilkan form filter dan tetap membedakan peran (`@can('kelola-buku')`). | Admin melihat tautan `Tambah Buku` dan kolom `Aksi`; pembaca tidak. |
| 4 | Uji CRUD admin, larangan pembaca (`403`), dan relasi kategori. | Matriks uji terisi lengkap dan issue terkait ditutup. |
| 5 | Commit perubahan di branch `praktik/filter-buku` dan susun laporan. | Riwayat Git dan bukti browser asli terdokumentasi. |

---

## 7. Kriteria Penerimaan (Draf Awal)

1. **Pencarian oleh pembaca**: Diberikan akun `pembaca` serta data `BK001` dan `BK002`; ketika mengakses `GET /buku?cari=Laravel`; maka hanya `BK002` tampil dan tidak ada kolom `Aksi`.
2. **Pencarian oleh admin**: Diberikan akun `admin` serta data `BK001` dan `BK002`; ketika mengakses `GET /buku?cari=Laravel`; maka hanya `BK002` tampil dan kolom `Aksi` (`Ubah`/`Hapus`) serta tautan `Tambah Buku` tetap tampil.
3. **Filter kategori**: Diberikan akun `pembaca` atau `admin` serta data `BK001` dan `BK002` berkategori `Pemrograman`; ketika mengirim `GET /buku?kategori_id=<id_pemrograman>`; maka `BK001` dan `BK002` tampil.
4. **Input kosong**: Diberikan akun `pembaca` atau `admin`; ketika mengakses `GET /buku` tanpa parameter atau dengan `cari=` kosong; maka seluruh buku ditampilkan berurutan berdasarkan kode.
5. **URL tulis terlarang bagi pembaca**: Diberikan akun `pembaca`; ketika mengakses langsung `GET /buku/create`, `POST /buku`, `GET /buku/{id}/edit`, `PUT /buku/{id}`, atau `DELETE /buku/{id}`; maka semua permintaan mendapat `403 Forbidden`.
