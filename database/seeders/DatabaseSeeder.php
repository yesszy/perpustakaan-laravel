<?php

namespace Database\Seeders;

use App\Models\Buku;
use App\Models\Kategori;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed data katalog awal (kategori dan buku) tanpa menyimpan kredensial aktif.
     */
    public function run(): void
    {
        $pemrograman = Kategori::firstOrCreate(['nama' => 'Pemrograman']);
        Kategori::firstOrCreate(['nama' => 'Basis Data']);
        Kategori::firstOrCreate(['nama' => 'Jaringan']);
        Kategori::firstOrCreate(['nama' => 'Sistem Informasi']);

        Buku::firstOrCreate(
            ['kode' => 'BK001'],
            ['judul' => 'Dasar PHP', 'kategori_id' => $pemrograman->id]
        );

        Buku::firstOrCreate(
            ['kode' => 'BK002'],
            ['judul' => 'Belajar Laravel', 'kategori_id' => $pemrograman->id]
        );
    }
}
