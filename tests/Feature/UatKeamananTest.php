<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UatKeamananTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pembaca;
    private Kategori $pemrograman;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemrograman = Kategori::create(['nama' => 'Pemrograman']);
        Buku::create([
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
            'kategori_id' => $this->pemrograman->id,
        ]);
        Buku::create([
            'kode' => 'BK002',
            'judul' => 'Belajar Laravel',
            'kategori_id' => $this->pemrograman->id,
        ]);

        $this->admin = User::create([
            'name' => 'Mahasiswa Praktikum',
            'email' => 'mahasiswa@example.test',
            'password' => Hash::make('AdminTestLocal!'),
        ]);
        $this->admin->role = 'admin';
        $this->admin->save();

        $this->pembaca = User::create([
            'name' => 'Pembaca Uji',
            'email' => 'pembaca@example.test',
            'password' => Hash::make('PembacaTestLocal!'),
        ]);
        $this->pembaca->role = 'pembaca';
        $this->pembaca->save();
    }

    public function test_akses_langsung_filter_tidak_valid_tanpa_referer_tetap_menampilkan_error(): void
    {
        $response = $this->actingAs($this->pembaca)
            ->followingRedirects()
            ->get('/buku?kategori_id=9999');

        $response->assertStatus(200);
        $response->assertSee('Kategori filter tidak valid.');
    }

    public function test_halaman_buku_mengirim_header_keamanan_dasar(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku');

        $response->assertStatus(200);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
