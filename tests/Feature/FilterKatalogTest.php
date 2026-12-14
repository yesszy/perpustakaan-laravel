<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FilterKatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pembaca;
    private Kategori $pemrograman;
    private Kategori $basisData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemrograman = Kategori::create(['nama' => 'Pemrograman']);
        $this->basisData = Kategori::create(['nama' => 'Basis Data']);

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

        Buku::create([
            'kode' => 'BK003',
            'judul' => 'Desain Basis Data',
            'kategori_id' => $this->basisData->id,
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

    public function test_admin_cari_laravel_menampilkan_bk002_dan_kolom_aksi(): void
    {
        $response = $this->actingAs($this->admin)->get('/buku?cari=Laravel');

        $response->assertStatus(200);
        $response->assertSee('BK002');
        $response->assertSee('Belajar Laravel');
        $response->assertDontSee('BK001');
        $response->assertDontSee('BK003');
        $response->assertSee('Tambah Buku');
        $response->assertSee('<th>Aksi</th>', false);
        $response->assertSee('Ubah');
        $response->assertSee('Hapus');
    }

    public function test_pembaca_cari_laravel_menampilkan_bk002_tanpa_kolom_aksi(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=Laravel');

        $response->assertStatus(200);
        $response->assertSee('BK002');
        $response->assertDontSee('BK001');
        $response->assertDontSee('BK003');
        $response->assertDontSee('Tambah Buku');
        $response->assertDontSee('<th>Aksi</th>', false);
        $response->assertDontSee('Ubah');
        $response->assertDontSee('Hapus');
    }

    public function test_filter_kategori_pemrograman_menampilkan_bk001_dan_bk002(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?kategori_id=' . $this->pemrograman->id);

        $response->assertStatus(200);
        $response->assertSee('BK001');
        $response->assertSee('BK002');
        $response->assertDontSee('BK003');
    }

    public function test_input_kosong_menampilkan_semua_buku(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=&kategori_id=');

        $response->assertStatus(200);
        $response->assertSee('BK001');
        $response->assertSee('BK002');
        $response->assertSee('BK003');
    }

    public function test_pencarian_tidak_ada_menampilkan_pesan_kosong(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=TidakAda');

        $response->assertStatus(200);
        $response->assertSee('Buku tidak ditemukan.');
        $response->assertDontSee('BK001');
    }

    public function test_pencarian_karakter_html_diescape_aman(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=' . urlencode('<b>'));

        $response->assertStatus(200);
        $response->assertSee('value="&lt;b&gt;"', false);
        $response->assertSee('Buku tidak ditemukan.');
    }

    public function test_input_filter_tidak_valid_ditolak_dan_pesan_error_tampil(): void
    {
        $response = $this->actingAs($this->pembaca)
            ->from('/buku')
            ->followingRedirects()
            ->get('/buku?kategori_id=9999');

        $response->assertStatus(200);
        $response->assertSee('tidak valid');

        $tooLong = str_repeat('A', 101);
        $longResp = $this->actingAs($this->pembaca)->from('/buku')->get('/buku?cari=' . $tooLong);
        $longResp->assertSessionHasErrors(['cari']);
    }

    public function test_pencarian_wildcard_persen_tidak_membocorkan_semua_buku(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=' . urlencode('%'));

        $response->assertStatus(200);
        $response->assertSee('Buku tidak ditemukan.');
        $response->assertDontSee('BK001');
    }

    public function test_logout_mengakhiri_sesi_dan_kembali_ke_login(): void
    {
        $this->actingAs($this->pembaca)->post('/logout')->assertRedirect('/login');
        $this->get('/buku')->assertRedirect('/login');
    }
}
