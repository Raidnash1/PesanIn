@extends('layouts.backend.master')

@section('title', 'Dashboard — PesanIn')
@section('content')

@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
@endphp

<style>
    .ringkasan-hari { display: grid; grid-template-columns: 1.4fr repeat(3, 1fr); }
    .ringkasan-hari > div { padding: 4px 24px; border-left: 1px solid #f0eee9; }
    .ringkasan-hari > div:first-child { padding-left: 0; border-left: 0; }
    .ringkasan-hari .angka { font-size: 28px; font-weight: 700; line-height: 1.2; font-variant-numeric: tabular-nums; }
    @media (max-width: 991px) {
        .ringkasan-hari { grid-template-columns: 1fr 1fr; row-gap: 20px; }
        .ringkasan-hari > div:nth-child(odd) { padding-left: 0; border-left: 0; }
        .ringkasan-hari > div:first-child { grid-column: 1 / -1; }
        .ringkasan-hari > div:nth-child(2) { padding-left: 0; border-left: 0; }
        .ringkasan-hari > div:nth-child(3) { padding-left: 24px; border-left: 1px solid #f0eee9; }
        .ringkasan-hari > div:nth-child(4) { padding-left: 0; border-left: 0; }
    }
</style>

<div class="container-fluid">
    @php
        $jam = now()->hour;
        $salam = $jam < 11 ? 'pagi' : ($jam < 15 ? 'siang' : ($jam < 18 ? 'sore' : 'malam'));
    @endphp
    <x-spanduk gambar="dasbor" judul="Selamat {{ $salam }}"
        teks="Ringkasan {{ auth()->user()->nama_user }} untuk {{ now()->locale('id')->translatedFormat('l, j F Y') }}.">
        <a href="{{ route('kasir.index') }}" class="btn btn-primary">Buka Kasir</a>
        <a href="{{ route('dapur.index') }}" target="_blank" class="btn btn-light">Layar Dapur</a>
    </x-spanduk>

    <div class="card">
        <div class="card-body pt-4">
            <div class="ringkasan-hari">
                <div>
                    <div class="pi-layar d-block">
                        <div class="teks">Penjualan</div>
                        <div class="angka">{{ $rp($penjualan) }}</div>
                        <div class="teks">{{ $jumlahTagihanDibayar }} tagihan dibayar</div>
                    </div>
                </div>
                <div>
                    <div class="text-muted">Tagihan terbuka</div>
                    <div class="angka">{{ $tagihanTerbuka }}</div>
                    <a href="{{ route('kasir.meja') }}" class="small">Lihat denah meja</a>
                </div>
                <div>
                    <div class="text-muted">Item di dapur</div>
                    <div class="angka">{{ $itemDiDapur }}</div>
                    <span class="small text-muted">antri &amp; sedang dimasak</span>
                </div>
                <div>
                    <div class="text-muted">Menunggu diterima</div>
                    <div class="angka {{ $menungguDiterima ? 'text-warning' : '' }}">{{ $menungguDiterima }}</div>
                    <a href="{{ route('kasir.index') }}" class="small">Buka kasir</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header pb-0"><h5>Penjualan per Metode</h5></div>
                <div class="card-body">
                    <table class="pi-ringkasan">
                        @foreach ($perMetode as $metode)
                            <tr>
                                <td>{{ $metode['label'] }} <small class="text-muted">({{ $metode['kali'] }}×)</small></td>
                                <td>{{ $rp($metode['total']) }}</td>
                            </tr>
                        @endforeach
                        <tr class="pi-jumlah"><td>Total</td><td>{{ $rp($penjualan) }}</td></tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header pb-0"><h5>Menu Terlaris</h5></div>
                <div class="card-body">
                    @if ($terlaris->isEmpty())
                        <p class="text-muted mb-0">Belum ada pesanan hari ini.</p>
                    @else
                        <table class="pi-ringkasan">
                            @foreach ($terlaris as $menu)
                                <tr><td>{{ $menu->nama_menu }}</td><td>{{ (int) $menu->jumlah }}×</td></tr>
                            @endforeach
                        </table>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header pb-0"><h5>Shift Berjalan</h5></div>
                <div class="card-body">
                    @forelse ($shiftBerjalan as $shift)
                        <div class="d-flex justify-content-between align-items-center gap-2 {{ $loop->first ? '' : 'border-top' }} py-2">
                            <span>
                                <strong>{{ $shift->kasir->nama_user ?? '-' }}</strong><br>
                                <small class="text-muted">Sejak {{ $shift->dibuka_at->format('H:i') }}{{ $shift->dibuka_at->isToday() ? '' : ', ' . $shift->dibuka_at->format('d-m') }}</small>
                            </span>
                            <a href="{{ route('shift.show', $shift) }}" class="btn btn-light btn-sm">Lihat</a>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Tidak ada shift yang terbuka.</p>
                    @endforelse
                    <div class="border-top pt-2 mt-2 small"><a href="{{ route('admin.shift.index') }}">Semua laporan shift</a></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
