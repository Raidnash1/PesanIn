@extends('layouts.backend.master')

@section('title', 'Laporan ' . $kode . ' — PesanIn')
@section('content')

@php
    $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp' . number_format(abs($n), 0, ',', '.');
    $kelasSelisih = fn ($n) => $n < 0 ? 'text-danger' : ($n > 0 ? 'text-warning' : 'text-success');
@endphp

<div class="container-fluid pt-3">
    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Laporan {{ $kode }}</h4>
            <span class="badge bg-{{ $shift->terbuka() ? 'warning' : 'secondary' }}">{{ $shift->terbuka() ? 'Masih terbuka' : 'Ditutup' }}</span>
            <span class="badge bg-light text-dark">{{ $shift->kasir->nama_user ?? '-' }}</span>
        </div>
        <div class="mt-2 mt-md-0">
            @if (auth()->user()->isPemilik())
                <a href="{{ route('admin.shift.index') }}" class="btn btn-light">Semua Shift</a>
            @else
                <a href="{{ route('shift.index') }}" class="btn btn-light">Shift Saya</a>
            @endif
            <a href="{{ route('shift.cetak', [$shift, 'cetak' => 1]) }}" target="_blank" class="btn btn-outline-dark">Cetak</a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header pb-0"><h5>Kas</h5></div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td>Dibuka</td><td class="text-end">{{ $shift->dibuka_at->format('d-m-Y H:i') }}</td></tr>
                        <tr><td>Ditutup</td><td class="text-end">{{ optional($shift->ditutup_at)->format('d-m-Y H:i') ?? '-' }}@if ($shift->penutup && $shift->penutup->id !== $shift->kasir_id) <small class="text-muted">oleh {{ $shift->penutup->nama_user }}</small>@endif</td></tr>
                        <tr><td>Modal awal</td><td class="text-end">{{ $rp($shift->kas_awal) }}</td></tr>
                        <tr><td>Penjualan tunai</td><td class="text-end">{{ $rp($ringkasan['penjualan_tunai']) }}</td></tr>
                        <tr><td>Kas masuk</td><td class="text-end">{{ $rp($ringkasan['kas_masuk']) }}</td></tr>
                        <tr><td>Kas keluar</td><td class="text-end">-{{ $rp($ringkasan['kas_keluar']) }}</td></tr>
                        <tr class="fw-bold"><td>Seharusnya di laci</td><td class="text-end">{{ $rp($shift->kas_seharusnya ?? $ringkasan['kas_seharusnya']) }}</td></tr>
                        @unless ($shift->terbuka())
                            <tr><td>Dihitung kasir</td><td class="text-end">{{ $rp($shift->kas_dihitung) }}</td></tr>
                            <tr class="fw-bold">
                                <td class="{{ $kelasSelisih($shift->selisih) }}">Selisih</td>
                                <td class="text-end {{ $kelasSelisih($shift->selisih) }}">{{ $shift->selisih === 0 ? 'Pas' : ($shift->selisih > 0 ? 'Lebih ' : 'Kurang ') . $rp(abs($shift->selisih)) }}</td>
                            </tr>
                        @endunless
                    </table>
                    @if ($shift->catatan)
                        <p class="small text-muted mt-2 mb-0">Catatan: {{ $shift->catatan }}</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header pb-0"><h5>Penjualan per Metode</h5></div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        @foreach ($ringkasan['per_metode'] as $metode)
                            <tr>
                                <td>{{ $metode['label'] }} <small class="text-muted">({{ $metode['kali'] }}×)</small></td>
                                <td class="text-end">{{ $rp($metode['total']) }}</td>
                            </tr>
                        @endforeach
                        <tr class="fw-bold"><td>Total ({{ $ringkasan['jumlah_tagihan'] }} tagihan)</td><td class="text-end">{{ $rp($ringkasan['total_penjualan']) }}</td></tr>
                    </table>
                    @if ($ringkasan['pembatalan'] || $ringkasan['hapus_item'] || $ringkasan['diskon'])
                        <div class="alert alert-light border small mt-3 mb-0">
                            Selama shift: {{ $ringkasan['pembatalan'] }} tagihan dibatalkan,
                            {{ $ringkasan['hapus_item'] }} item dihapus, {{ $ringkasan['diskon'] }} kali ubah diskon.
                            @if (auth()->user()->isPemilik())
                                <a href="{{ route('admin.aktivitas.index', ['user' => $shift->kasir_id, 'tanggal' => $shift->dibuka_at->format('Y-m-d')]) }}">Lihat rinciannya</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            @if ($shift->terbuka() && auth()->user()->isPemilik() && $shift->kasir_id !== auth()->id())
                <div class="card border-dark">
                    <div class="card-header pb-0"><h5>Tutup Shift Ini</h5><p class="mb-0">Untuk kasir yang lupa menutup shift.</p></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('shift.tutup', $shift) }}" class="row g-2"
                            onsubmit="return confirm('Tutup shift {{ $shift->kasir->nama_user ?? '' }}?')">
                            @csrf
                            <div class="col-6"><input type="number" name="kas_dihitung" class="form-control" min="0" required placeholder="Uang di laci" aria-label="Uang di laci"></div>
                            <div class="col-6"><input type="text" name="catatan" class="form-control" maxlength="255" placeholder="Catatan" aria-label="Catatan"></div>
                            <div class="col-12 d-grid"><button class="btn btn-dark">Tutup Shift</button></div>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header pb-0"><h5>Pembayaran ({{ $shift->pembayarans->count() }})</h5></div>
                <div class="card-body">
                    <div style="max-height: 420px; overflow-y: auto">
                        @forelse ($shift->pembayarans as $bayar)
                            <div class="d-flex justify-content-between gap-2 border-bottom py-1">
                                <span>
                                    @if ($bayar->transaksi)
                                        <a href="{{ route('kasir.show', $bayar->transaksi->kode) }}">{{ $bayar->transaksi->kode }}</a>
                                    @endif
                                    <small class="text-muted">· {{ $bayar->created_at->format('H:i') }} · {{ $bayar->metode_label }}</small>
                                </span>
                                <span class="text-nowrap">{{ $rp($bayar->jumlah) }}</span>
                            </div>
                        @empty
                            <p class="text-muted mb-0">Belum ada pembayaran.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header pb-0"><h5>Kas Masuk / Keluar</h5></div>
                <div class="card-body">
                    @forelse ($shift->kasMutasis as $mutasi)
                        <div class="d-flex justify-content-between border-bottom py-1">
                            <span>{{ $mutasi->created_at->format('H:i') }} · {{ $mutasi->keterangan }} <small class="text-muted">({{ $mutasi->user->nama_user ?? '-' }})</small></span>
                            <span class="{{ $mutasi->jenis === 'keluar' ? 'text-danger' : 'text-success' }}">{{ $mutasi->jenis === 'keluar' ? '-' : '+' }}{{ $rp($mutasi->jumlah) }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Tidak ada.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
