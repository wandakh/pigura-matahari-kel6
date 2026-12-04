<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Login</title></head>
<body>
    <h2>Login <small>(tampilan sementara, desain menyusul)</small></h2>
    @if ($errors->any())<p style="color:#b00">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <p><label>Username <input name="username" value="{{ old('username') }}" required autofocus></label></p>
        <p><label>Password <input type="password" name="password" required></label></p>
        <button type="submit">Masuk</button>
    </form>
    @if (Route::has('register'))
        <p><a href="{{ route('register') }}">Daftar sebagai pelanggan</a></p>
    @endif
</body>
</html>
