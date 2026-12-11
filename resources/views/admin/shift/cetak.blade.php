@php
    $rp = fn ($n) => ($n < 0 ? '-' : '') . number_format(abs($n), 0, ',', '.');
    $lebar = in_array((int) $kedai->lebar_struk, [58, 80], true) ? (int) $kedai->lebar_struk : 58;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $kode }}</title>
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
        hr { border: 0; border-top: 1px dashed #000; margin: 4px 0; }
        .aksi { margin: 12px 0; text-align: center; font-family: sans-serif; }
        .aksi button { padding: 6px 14px; margin: 0 4px; }
        @media print { .aksi { display: none; } }
    </style>
</head>
<body>
    <div class="tengah">
        <div class="tebal">{{ $kedai->nama_user }}</div>
        <div>LAPORAN SHIFT</div>
        @if ($shift->terbuka())<div>(SEMENTARA)</div>@endif
    </div>
    <hr>
    <div class="baris"><span>{{ $kode }}</span><span>{{ $shift->kasir->nama_user ?? '-' }}</span></div>
    <div class="baris"><span>Buka</span><span>{{ $shift->dibuka_at->format('d/m/y H:i') }}</span></div>
    <div class="baris"><span>Tutup</span><span>{{ optional($shift->ditutup_at)->format('d/m/y H:i') ?? '-' }}</span></div>
    <hr>
    @foreach ($ringkasan['per_metode'] as $metode)
        <div class="baris"><span>{{ $metode['label'] }} ({{ $metode['kali'] }})</span><span>{{ $rp($metode['total']) }}</span></div>
    @endforeach
    <div class="baris tebal"><span>Total penjualan</span><span>{{ $rp($ringkasan['total_penjualan']) }}</span></div>
    <div>{{ $ringkasan['jumlah_tagihan'] }} tagihan</div>
    <hr>
    <div class="baris"><span>Modal awal</span><span>{{ $rp($shift->kas_awal) }}</span></div>
    <div class="baris"><span>Tunai</span><span>{{ $rp($ringkasan['penjualan_tunai']) }}</span></div>
    <div class="baris"><span>Kas masuk</span><span>{{ $rp($ringkasan['kas_masuk']) }}</span></div>
    <div class="baris"><span>Kas keluar</span><span>-{{ $rp($ringkasan['kas_keluar']) }}</span></div>
    <div class="baris tebal"><span>Seharusnya</span><span>{{ $rp($shift->kas_seharusnya ?? $ringkasan['kas_seharusnya']) }}</span></div>
    @unless ($shift->terbuka())
        <div class="baris"><span>Dihitung</span><span>{{ $rp($shift->kas_dihitung) }}</span></div>
        <div class="baris tebal"><span>Selisih</span><span>{{ $rp($shift->selisih) }}</span></div>
    @endunless
    @if ($ringkasan['pembatalan'] || $ringkasan['hapus_item'] || $ringkasan['diskon'])
        <hr>
        <div>Batal: {{ $ringkasan['pembatalan'] }} · Hapus item: {{ $ringkasan['hapus_item'] }} · Diskon: {{ $ringkasan['diskon'] }}</div>
    @endif
    <hr>
    <div class="tengah">Dicetak {{ now()->format('d/m/y H:i') }}</div>
    <br>
    <div class="baris"><span>Kasir</span><span>Pemeriksa</span></div>
    <br><br>
    <div class="baris"><span>(________)</span><span>(________)</span></div>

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
