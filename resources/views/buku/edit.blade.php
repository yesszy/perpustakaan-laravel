<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Ubah Buku</title>
</head>
<body>
<h1>Ubah Buku</h1>

@if ($errors->any())
    <ul>
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

<form method="POST" action="{{ route('buku.update', $buku) }}">
    @csrf
    @method('PUT')
    <p>
        <label for="kode">Kode</label><br>
        <input id="kode" type="text" name="kode" value="{{ old('kode', $buku->kode) }}" required>
    </p>
    <p>
        <label for="judul">Judul</label><br>
        <input id="judul" type="text" name="judul" value="{{ old('judul', $buku->judul) }}" required>
    </p>
    <p>
        <label for="kategori_id">Kategori</label><br>
        <select id="kategori_id" name="kategori_id" required>
            @foreach ($kategoris as $kategori)
                <option value="{{ $kategori->id }}" {{ old('kategori_id', $buku->kategori_id) == $kategori->id ? 'selected' : '' }}>
                    {{ $kategori->nama }}
                </option>
            @endforeach
        </select>
    </p>
    <p>
        <button type="submit">Simpan Perubahan</button>
        <a href="{{ route('buku.index') }}">Batal</a>
    </p>
</form>
</body>
</html>
