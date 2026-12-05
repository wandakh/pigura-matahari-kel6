<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Daftar</title></head>
<body>
    <h2>Daftar pelanggan <small>(tampilan sementara, desain menyusul)</small></h2>
    @if ($errors->any())
        <ul style="color:#b00">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif
    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <p><label>Nama <input name="nama" value="{{ old('nama') }}" required></label></p>
        <p><label>Username <input name="username" value="{{ old('username') }}" required></label></p>
        <p><label>No. HP <input name="no_hp" value="{{ old('no_hp') }}"></label></p>
        <p><label>Alamat <textarea name="alamat">{{ old('alamat') }}</textarea></label></p>
        <p><label>Password <input type="password" name="password" required></label></p>
        <p><label>Ulangi password <input type="password" name="password_confirmation" required></label></p>
        <button type="submit">Daftar</button>
    </form>
    <p><a href="{{ route('login') }}">Sudah punya akun? Login</a></p>
</body>
</html>
