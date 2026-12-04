<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $nama }}</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 900px; margin: 2rem auto; padding: 0 1rem; }
        pre { background: #f4f4f4; padding: 1rem; overflow: auto; }
        .err { color: #b00; } .ok { color: #070; }
    </style>
</head>
<body>
    <h3>Placeholder view: <code>{{ $nama }}</code></h3>
    @if (session('sukses'))<p class="ok">{{ session('sukses') }}</p>@endif
    @if ($errors->any())
        <ul class="err">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif
    <p>Data yang dikirim controller ke view ini:</p>
    <pre>{{ json_encode(collect($__data)->except(['__env', 'app', 'errors', 'obLevel', 'nama'])->all(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR) }}</pre>
    <p><a href="{{ route('beranda') }}">Beranda</a></p>
</body>
</html>
