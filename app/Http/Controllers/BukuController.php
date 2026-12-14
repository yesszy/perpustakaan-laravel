<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class BukuController extends Controller
{
    /**
     * Tampilkan daftar buku dengan filter judul dan kategori (admin dan pembaca).
     */
    public function index(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->query(), [
            'cari' => ['nullable', 'string', 'max:100'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
        ], [
            'cari.max' => 'Kata kunci pencarian maksimal 100 karakter.',
            'kategori_id.integer' => 'Kategori filter tidak valid.',
            'kategori_id.exists' => 'Kategori filter tidak valid.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('buku.index')->withErrors($validator);
        }

        $filter = $validator->validated();
        $cari = trim((string) ($filter['cari'] ?? ''));
        $kategoriId = $filter['kategori_id'] ?? null;

        $kategoris = Kategori::orderBy('nama')->get();
        $bukus = Buku::with('kategori')
            ->when($cari !== '', fn ($q) => $q->whereRaw('judul LIKE ? ESCAPE ?', ['%' . $this->escapeLike($cari) . '%', '\\']))
            ->when($kategoriId, fn ($q, $id) => $q->where('kategori_id', $id))
            ->orderBy('kode')
            ->get();

        return view('buku.index', compact('bukus', 'kategoris', 'cari', 'kategoriId'));
    }

    /**
     * Tampilkan form tambah buku (khusus admin).
     */
    public function create(): View
    {
        Gate::authorize('kelola-buku');

        $kategoris = Kategori::orderBy('nama')->get();

        return view('buku.create', compact('kategoris'));
    }

    /**
     * Simpan buku baru setelah normalisasi dan validasi input.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-buku');

        $this->normalisasiInput($request);
        $validated = $this->validasiBuku($request);

        Buku::create($validated);

        return redirect()
            ->route('buku.index')
            ->with('status', "Buku {$validated['kode']} berhasil ditambahkan.");
    }

    /**
     * Tampilkan form ubah buku (khusus admin).
     */
    public function edit(Buku $buku): View
    {
        Gate::authorize('kelola-buku');

        $kategoris = Kategori::orderBy('nama')->get();

        return view('buku.edit', compact('buku', 'kategoris'));
    }

    /**
     * Perbarui data buku setelah normalisasi dan validasi input.
     */
    public function update(Request $request, Buku $buku): RedirectResponse
    {
        Gate::authorize('kelola-buku');

        $this->normalisasiInput($request);
        $validated = $this->validasiBuku($request, $buku);

        $buku->update($validated);

        return redirect()
            ->route('buku.index')
            ->with('status', "Buku {$buku->kode} berhasil diubah.");
    }

    /**
     * Hapus buku dari basis data (khusus admin).
     */
    public function destroy(Buku $buku): RedirectResponse
    {
        Gate::authorize('kelola-buku');

        $kode = $buku->kode;
        $buku->delete();

        return redirect()
            ->route('buku.index')
            ->with('status', "Buku {$kode} berhasil dihapus.");
    }

    /**
     * Escape karakter wildcard SQL LIKE agar pencarian bersifat literal.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * Normalisasi kode (huruf kapital tanpa spasi berlebih) dan judul sebelum validasi.
     */
    private function normalisasiInput(Request $request): void
    {
        $request->merge([
            'kode' => strtoupper(trim((string) $request->input('kode', ''))),
            'judul' => trim((string) $request->input('judul', '')),
        ]);
    }

    /**
     * Validasi atribut buku secara seragam untuk tambah dan ubah.
     *
     * @return array<string, mixed>
     */
    private function validasiBuku(Request $request, ?Buku $buku = null): array
    {
        $uniqueRule = $buku ? 'unique:bukus,kode,' . $buku->id : 'unique:bukus,kode';

        return $request->validate([
            'kode' => ['required', 'string', 'max:20', $uniqueRule],
            'judul' => ['required', 'string', 'max:255'],
            'kategori_id' => ['required', 'exists:kategoris,id'],
        ], [
            'kode.required' => 'Kode buku wajib diisi.',
            'kode.unique' => 'Kode buku sudah digunakan.',
            'judul.required' => 'Judul buku wajib diisi.',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori tidak valid.',
        ]);
    }
}
