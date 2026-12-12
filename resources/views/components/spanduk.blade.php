{{--
    Spanduk kuning di atas halaman: judul, keterangan, tombol, dan gambar di kanan.
    <x-spanduk gambar="menu" judul="Menu" teks="...">  tombol-tombol  </x-spanduk>
    Gambar ada di public/img/spanduk/{gambar}.svg. ringkas = versi pendek untuk layar kerja (kasir, tagihan).
--}}
@props(['gambar', 'judul', 'teks' => null, 'ringkas' => false])

<div class="pi-spanduk-wadah">
<div {{ $attributes->class(['pi-spanduk', 'pi-spanduk-ringkas' => $ringkas]) }}>
    <div class="isi">
        <h1 class="judul">{{ $judul }}</h1>
        @isset($info)
            <div class="info">{{ $info }}</div>
        @endisset
        @if ($teks)
            <p>{{ $teks }}</p>
        @endif
        @if (trim((string) $slot) !== '')
            <div class="pi-aksi">{{ $slot }}</div>
        @endif
    </div>
    <img class="gambar" src="{{ asset('img/spanduk/' . $gambar . '.svg') }}" alt="" aria-hidden="true">
</div>
</div>
