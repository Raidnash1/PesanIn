@php
    $lebar = in_array((int) $kedai->lebar_struk, [58, 80], true) ? (int) $kedai->lebar_struk : 58;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tiket Dapur {{ $transaksi->kode }}</title>
    <style>
        @page { size: {{ $lebar }}mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body {
            width: {{ $lebar - 4 }}mm;
            margin: 0 auto;
            padding: 2mm 0;
            font-family: 'Courier New', Courier, monospace;
            font-size: {{ $lebar === 80 ? 13 : 12 }}px;
            color: #000;
        }
        .tengah { text-align: center; }
        .besar { font-size: 1.6em; font-weight: bold; }
        .baris { display: flex; justify-content: space-between; gap: 4px; }
        .item { display: flex; gap: 6px; margin: 3px 0; font-size: 1.15em; font-weight: bold; }
        .item .qty { min-width: 2.5em; }
        .catatan { font-size: .9em; font-weight: normal; padding-left: 3em; }
        .selesai { text-decoration: line-through; font-weight: normal; }
        hr { border: 0; border-top: 1px dashed #000; margin: 4px 0; }
        .aksi { margin: 12px 0; text-align: center; font-family: sans-serif; }
        .aksi button { padding: 6px 14px; margin: 0 4px; }
        @media print { .aksi { display: none; } }
    </style>
</head>
<body>
    <div class="tengah">
        <div>TIKET DAPUR</div>
        <div class="besar">{{ $transaksi->meja ? 'MEJA ' . $transaksi->meja->name : strtoupper($transaksi->jenis_label) }}</div>
    </div>
    <hr>
    <div class="baris"><span>{{ $transaksi->kode }}</span><span>{{ now()->format('H:i') }}</span></div>
    <div>{{ $transaksi->nama_tampil }}@if ($transaksi->meja) · {{ $transaksi->jenis_label }}@endif</div>
    @if ($transaksi->catatan)<div>Catatan: {{ $transaksi->catatan }}</div>@endif
    <hr>

    @forelse ($transaksi->items as $item)
        <div class="item {{ $item->status === 'selesai' ? 'selesai' : '' }}">
            <span class="qty">{{ $item->qty }}x</span>
            <span>{{ $item->nama_menu }}</span>
        </div>
        @if ($item->catatan)<div class="catatan">* {{ $item->catatan }}</div>@endif
    @empty
        <div class="tengah">Belum ada item untuk dapur.</div>
    @endforelse
    <hr>
    <div class="tengah">Dicetak {{ now()->format('d/m/y H:i') }}</div>

    <div class="aksi">
        <button type="button" onclick="window.print()">Cetak</button>
        <button type="button" onclick="window.close()">Tutup</button>
    </div>
    <script>
        if (new URLSearchParams(location.search).has('cetak')) {
            window.addEventListener('load', function () { window.print(); });
        }
    </script>
</body>
</html>
