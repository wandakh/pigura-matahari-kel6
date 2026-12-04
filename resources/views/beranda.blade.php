<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Beranda</title></head>
<body>
    <h2>Beranda <small>(tampilan sementara)</small></h2>
    @if (session('sukses'))<p style="color:#070">{{ session('sukses') }}</p>@endif
    <p>Halo, <strong>{{ $user->nama }}</strong> (role: {{ $user->role }})</p>
    <ul>
        @foreach ($menu as $item)
            <li><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
        @endforeach
    </ul>
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Logout</button></form>
</body>
</html>
