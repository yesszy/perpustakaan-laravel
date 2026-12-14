<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Login - Katalog Buku</title>
</head>
<body>
<h1>Login Katalog Buku</h1>

@if ($errors->any())
    <ul>
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

<form method="POST" action="{{ route('login.proses') }}">
    @csrf
    <p>
        <label for="email">Email</label><br>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
    </p>
    <p>
        <label for="password">Kata Sandi</label><br>
        <input id="password" type="password" name="password" required>
    </p>
    <p>
        <button type="submit">Masuk</button>
    </p>
</form>
</body>
</html>
