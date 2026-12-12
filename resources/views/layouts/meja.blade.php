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
        /* Warna sama dengan aplikasi kasir PesanIn: kuning dengan teks gelap. */
        :root { --aksen: #ffc107; --aksen-tua: #e8ad00; --tinta: #2b2b2b; --tautan: #8a5a00; }
        body { background: #f6f6f4; padding-bottom: 96px; color: var(--tinta); }
        /* Spanduk kuning dengan gambar, sama seperti spanduk di halaman admin */
        .kepala { background: var(--aksen); position: relative; overflow: hidden; isolation: isolate; }
        .kepala .container { position: relative; min-height: 128px; padding-top: 18px; padding-bottom: 18px; padding-right: 180px; }
        .kepala .container::before { content: ""; position: absolute; z-index: -1; width: 270px; height: 270px; border-radius: 50%; background: #f5a300; right: -60px; top: -50px; }
        .kepala .gambar { position: absolute; z-index: -1; right: 0; bottom: 0; height: 112px; width: auto; }
        .kepala .nama { font-weight: 700; font-size: 1.35rem; line-height: 1.25; }
        .kepala .alamat { font-size: .875rem; color: #3a3200; }
        .kepala .meja { display: inline-block; margin-bottom: 8px; background: var(--tinta); color: var(--aksen); border-radius: 99px; padding: 2px 12px; font-weight: 600; font-size: .9rem; }
        .btn-aksen { background: var(--aksen); border-color: var(--aksen); color: var(--tinta); font-weight: 600; }
        .btn-aksen:hover, .btn-aksen:focus, .btn-aksen:active { background: var(--aksen-tua) !important; border-color: var(--aksen-tua) !important; color: var(--tinta) !important; }
        .btn:focus-visible { outline: 2px solid var(--tinta); outline-offset: 2px; box-shadow: none; }
        .text-aksen { color: var(--tautan); }
        .notif > .container { padding: 0; }
        .notif > .container:last-child { margin-bottom: 1rem; }
    </style>
    @stack('head')
</head>
<body>
    <header class="kepala mb-3">
        <div class="container" style="max-width: 720px">
            <span class="meja">Meja {{ $meja->name }}</span>
            <div class="nama">{{ $kedai->nama_user }}</div>
            @if ($kedai->alamat)<div class="alamat">{{ $kedai->alamat }}</div>@endif
            <img class="gambar" src="{{ asset('img/spanduk/menu.svg') }}" alt="" aria-hidden="true">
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
