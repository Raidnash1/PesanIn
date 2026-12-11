@php
    $rp = fn ($n) => number_format($n, 0, ',', '.');
    $lebar = in_array((int) $kedai->lebar_struk, [58, 80], true) ? (int) $kedai->lebar_struk : 58;
    $lunas = $transaksi->status_bayar === 'lunas';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $lunas ? 'Struk' : 'Bill' }} {{ $transaksi->kode }}</title>
    <style>
        @page { size: {{ $lebar }}mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body {
            width: {{ $lebar - 4 }}mm;
            margin: 0 auto;
            padding: 2mm 0;
            font-family: 'Courier New', Courier, monospace;
            font-size: {{ $lebar === 80 ? 12 : 11 }}px;
            color: #000;
        }
        .tengah { text-align: center; }
        .baris { display: flex; justify-content: space-between; gap: 4px; }
        .tebal { font-weight: bold; }
        .kecil { font-size: 0.9em; }
        hr { border: 0; border-top: 1px dashed #000; margin: 4px 0; }
        .aksi { margin: 12px 0; text-align: center; font-family: sans-serif; }
        .aksi button { padding: 6px 14px; margin: 0 4px; }
        @media print { .aksi { display: none; } }
    </style>
</head>
<body>
    <div class="tengah">
        <div class="tebal">{{ $kedai->nama_user }}</div>
        @if ($kedai->alamat)<div class="kecil">{{ $kedai->alamat }}</div>@endif
        @if ($kedai->telepon)<div class="kecil">Telp. {{ $kedai->telepon }}</div>@endif
    </div>
    <hr>
    <div class="kecil">
        <div class="baris"><span>{{ $transaksi->kode }}</span><span>{{ $transaksi->created_at->format('d/m/y H:i') }}</span></div>
        <div>{{ $transaksi->jenis_label }}@if ($transaksi->meja) · Meja {{ $transaksi->meja->name }}@endif</div>
        <div>Pelanggan: {{ $transaksi->nama_tampil }}</div>
        @if ($transaksi->kasir)<div>Kasir: {{ $transaksi->kasir->nama_user }}</div>@endif
    </div>
    <hr>

    @foreach ($transaksi->items as $item)
        <div>{{ $item->nama_menu }}</div>
        <div class="baris"><span>&nbsp;{{ $item->qty }} x {{ $rp($item->harga) }}</span><span>{{ $rp($item->subtotal) }}</span></div>
        @if ($item->catatan)<div class="kecil">&nbsp;* {{ $item->catatan }}</div>@endif
    @endforeach
    <hr>

    <div class="baris"><span>Subtotal</span><span>{{ $rp($transaksi->subtotal) }}</span></div>
    @if ($transaksi->diskon > 0)
        <div class="baris"><span>Diskon</span><span>-{{ $rp($transaksi->diskon) }}</span></div>
    @endif
    @if ($transaksi->service > 0)
        <div class="baris"><span>Service {{ (float) $transaksi->service_persen }}%</span><span>{{ $rp($transaksi->service) }}</span></div>
    @endif
    @if ($transaksi->pajak > 0)
        <div class="baris"><span>Pajak {{ (float) $transaksi->pajak_persen }}%</span><span>{{ $rp($transaksi->pajak) }}</span></div>
    @endif
    <div class="baris tebal"><span>TOTAL</span><span>{{ $rp($transaksi->total) }}</span></div>

    @if ($transaksi->pembayarans->isNotEmpty())
        <hr>
        @foreach ($transaksi->pembayarans as $bayar)
            <div class="baris"><span>{{ $bayar->metode_label }}</span><span>{{ $rp($bayar->diterima ?? $bayar->jumlah) }}</span></div>
            @if ($bayar->kembalian > 0)
                <div class="baris"><span>Kembali</span><span>{{ $rp($bayar->kembalian) }}</span></div>
            @endif
        @endforeach
    @endif

    @unless ($lunas)
        <hr>
        <div class="baris tebal"><span>SISA</span><span>{{ $rp($transaksi->sisa) }}</span></div>
        <div class="tengah tebal">*** BELUM LUNAS ***</div>
    @endunless

    <hr>
    <div class="tengah kecil">{{ $kedai->footer_struk ?: 'Terima kasih atas kunjungan Anda' }}</div>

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
