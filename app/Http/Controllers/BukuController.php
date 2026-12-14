<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BukuController extends Controller
{
    /**
     * Tampilkan daftar buku (admin dan pembaca).
     */
    public function index(): View
    {
        $bukus = Buku::with('kategori')->orderBy('kode')->get();

        return view('buku.index', compact('bukus'));
    }

    /**
     * Tampilkan form tambah buku (khusus admin).
     */
    public function create(): View
    {
        $kategoris = Kategori::orderBy('nama')->get();

        return view('buku.create', compact('kategoris'));
    }

    /**
     * Simpan buku baru setelah validasi input.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:bukus,kode'],
            'judul' => ['required', 'string', 'max:255'],
            'kategori_id' => ['required', 'exists:kategoris,id'],
        ]);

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
        $kategoris = Kategori::orderBy('nama')->get();

        return view('buku.edit', compact('buku', 'kategoris'));
    }

    /**
     * Perbarui data buku setelah validasi input.
     */
    public function update(Request $request, Buku $buku): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:bukus,kode,' . $buku->id],
            'judul' => ['required', 'string', 'max:255'],
            'kategori_id' => ['required', 'exists:kategoris,id'],
        ]);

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
        $kode = $buku->kode;
        $buku->delete();

        return redirect()
            ->route('buku.index')
            ->with('status', "Buku {$kode} berhasil dihapus.");
    }
}
