<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title') — {{ $kedai->nama_user }}</title>
    <link rel="icon" href="{{ url('cuba/assets/images/favicon.ico') }}" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-0evHe/X+R7YkIZDRvuzKMRqM+OrBnVFBL6DOitfPri4tjfHxaWutUpFmBp4vmVor" crossorigin="anonymous">
    <style>
        :root { --aksen: #e8590c; }
        body { background: #f6f6f4; padding-bottom: 96px; }
        .kepala { background: #fff; border-bottom: 1px solid #eee; }
        .kepala .meja { display: inline-block; background: var(--aksen); color: #fff; border-radius: 99px; padding: 2px 12px; font-weight: 600; }
        .btn-aksen { background: var(--aksen); border-color: var(--aksen); color: #fff; }
        .btn-aksen:hover, .btn-aksen:focus { background: #c94d0a; border-color: #c94d0a; color: #fff; }
        .text-aksen { color: var(--aksen); }
        .notif > .container { padding: 0; }
        .notif > .container:last-child { margin-bottom: 1rem; }
    </style>
    @stack('head')
</head>
<body>
    <header class="kepala py-3 mb-3">
        <div class="container" style="max-width: 720px">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="fw-bold fs-5">{{ $kedai->nama_user }}</div>
                    @if ($kedai->alamat)<div class="small text-muted">{{ $kedai->alamat }}</div>@endif
                </div>
                <span class="meja">Meja {{ $meja->name }}</span>
            </div>
        </div>
    </header>

    <main class="container" style="max-width: 720px">
        <div class="notif">
            @include('partials.flash')
            @include('partials.errors')
        </div>
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
