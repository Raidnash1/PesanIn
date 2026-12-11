<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>QR Meja — {{ $kedai->nama_user }}</title>
    <style>
        @page { size: A4; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #111; }
        .aksi { padding: 12px; text-align: center; background: #f3f4f6; }
        .aksi button, .aksi a { padding: 8px 16px; margin: 0 4px; font-size: 14px; }
        .lembar { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8mm; padding: 8mm; }
        .kartu {
            border: 1.5px dashed #999; border-radius: 6mm; padding: 6mm;
            text-align: center; break-inside: avoid; page-break-inside: avoid;
        }
        .kedai { font-size: 15px; font-weight: 600; }
        .meja { font-size: 34px; font-weight: 800; margin: 2mm 0; }
        .qr svg { width: 55mm; height: 55mm; }
        .ajakan { font-size: 15px; font-weight: 600; margin-top: 2mm; }
        .langkah { font-size: 11px; color: #555; margin-top: 1mm; }
        .alamat { font-size: 8px; color: #888; margin-top: 2mm; word-break: break-all; }
        .kosong { padding: 40px; text-align: center; }
        @media print { .aksi { display: none; } .lembar { padding: 0; } }
    </style>
</head>
<body>
    <div class="aksi">
        <button type="button" onclick="window.print()">Cetak</button>
        <a href="{{ route('admin.tables.index') }}">Kembali ke Data Meja</a>
    </div>

    <div class="lembar">
        @forelse ($daftar as $meja)
            <div class="kartu">
                <div class="kedai">{{ $kedai->nama_user }}</div>
                <div class="meja">Meja {{ $meja->name }}</div>
                <div class="qr">{!! \App\Support\QrCode::svg($meja->url_pesan, 260) !!}</div>
                <div class="ajakan">Scan untuk lihat menu &amp; pesan</div>
                <div class="langkah">Pilih menu → kirim pesanan → bayar di kasir</div>
                <div class="alamat">{{ $meja->url_pesan }}</div>
            </div>
        @empty
            <div class="kosong">Belum ada meja. Tambahkan meja dulu di menu Data Meja.</div>
        @endforelse
    </div>
</body>
</html>
