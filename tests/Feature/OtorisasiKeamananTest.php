<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OtorisasiKeamananTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pembaca;
    private Kategori $kategori;
    private Buku $bukuAwal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kategori = Kategori::create(['nama' => 'Pemrograman']);
        $this->bukuAwal = Buku::create([
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
            'kategori_id' => $this->kategori->id,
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

    public function test_tamu_belum_login_diarahkan_ke_login(): void
    {
        $this->get('/buku')->assertRedirect('/login');
        $this->get('/buku/create')->assertRedirect('/login');
        $this->post('/buku', [])->assertRedirect('/login');
    }

    public function test_admin_melihat_daftar_dan_tombol_kelola(): void
    {
        $response = $this->actingAs($this->admin)->get('/buku');

        $response->assertStatus(200);
        $response->assertSee('Mahasiswa Praktikum (admin)');
        $response->assertSee('Tambah Buku');
        $response->assertSee('Aksi');
        $response->assertSee('Ubah');
        $response->assertSee('Hapus');
    }

    public function test_pembaca_melihat_daftar_tanpa_tombol_kelola(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku');

        $response->assertStatus(200);
        $response->assertSee('Pembaca Uji (pembaca)');
        $response->assertDontSee('Tambah Buku');
        $response->assertDontSee('<th>Aksi</th>', false);
        $response->assertDontSee('Ubah');
        $response->assertDontSee('Hapus');
    }

    public function test_pembaca_ditolak_403_pada_semua_route_tulis(): void
    {
        $this->actingAs($this->pembaca)->get('/buku/create')->assertStatus(403);

        $this->actingAs($this->pembaca)->post('/buku', [
            'kode' => 'BK099',
            'judul' => 'Coba Bypass',
            'kategori_id' => $this->kategori->id,
        ])->assertStatus(403);

        $this->actingAs($this->pembaca)->get("/buku/{$this->bukuAwal->id}/edit")->assertStatus(403);

        $this->actingAs($this->pembaca)->put("/buku/{$this->bukuAwal->id}", [
            'kode' => 'BK001',
            'judul' => 'Diubah Pembaca',
            'kategori_id' => $this->kategori->id,
        ])->assertStatus(403);

        $this->actingAs($this->pembaca)->delete("/buku/{$this->bukuAwal->id}")->assertStatus(403);

        $this->assertDatabaseCount('bukus', 1);
        $this->assertDatabaseHas('bukus', ['kode' => 'BK001', 'judul' => 'Dasar PHP']);
    }

    public function test_admin_dapat_membuka_form_dan_menambah_ubah_hapus_buku(): void
    {
        $this->actingAs($this->admin)->get('/buku/create')->assertStatus(200);

        $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK003',
            'judul' => 'Keamanan Web',
            'kategori_id' => $this->kategori->id,
        ])->assertRedirect('/buku');

        $bukuBaru = Buku::where('kode', 'BK003')->firstOrFail();

        $this->actingAs($this->admin)->put("/buku/{$bukuBaru->id}", [
            'kode' => 'BK003',
            'judul' => 'Keamanan Web Lanjut',
            'kategori_id' => $this->kategori->id,
        ])->assertRedirect('/buku');

        $this->assertDatabaseHas('bukus', ['id' => $bukuBaru->id, 'judul' => 'Keamanan Web Lanjut']);

        $this->actingAs($this->admin)->delete("/buku/{$bukuBaru->id}")->assertRedirect('/buku');
        $this->assertDatabaseMissing('bukus', ['id' => $bukuBaru->id]);
    }

    public function test_admin_ditolak_saat_input_kode_duplikat_dan_kategori_tidak_valid(): void
    {
        $response = $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK001',
            'judul' => 'Duplikat',
            'kategori_id' => 9999,
        ]);

        $response->assertSessionHasErrors(['kode', 'kategori_id']);
        $this->assertDatabaseCount('bukus', 1);
    }

    public function test_admin_ditolak_saat_input_kode_duplikat_huruf_kecil(): void
    {
        $response = $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'bk001',
            'judul' => 'Duplikat Huruf Kecil',
            'kategori_id' => $this->kategori->id,
        ]);

        $response->assertSessionHasErrors(['kode']);
        $this->assertDatabaseCount('bukus', 1);
    }

    public function test_judul_berisi_html_diescape_di_blade(): void
    {
        $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK009',
            'judul' => '<b>Uji</b>',
            'kategori_id' => $this->kategori->id,
        ])->assertRedirect('/buku');

        $response = $this->actingAs($this->admin)->get('/buku');
        $response->assertStatus(200);
        $response->assertSee('&lt;b&gt;Uji&lt;/b&gt;', false);
        $response->assertDontSee('<td><b>Uji</b></td>', false);
    }
}
