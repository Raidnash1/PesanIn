@extends('layouts.backend.master')

@section('title', 'Shift Saya — PesanIn')
@section('content')

@php
    $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp' . number_format(abs($n), 0, ',', '.');
    // Tutup shift "buta": kasir menghitung laci tanpa melihat angka sistem; pemilik melihat semuanya.
    $tampilkanSeharusnya = auth()->user()->isPemilik();
@endphp

<div class="container-fluid">
    @if ($shift)
        <x-spanduk gambar="shift" judul="Shift sedang berjalan"
            teks="Dibuka {{ $shift->dibuka_at->format('d-m-Y H:i') }} ({{ $shift->dibuka_at->locale('id')->diffForHumans(null, true) }} lalu). Tutup shift di akhir jam kerja untuk mencocokkan uang di laci.">
            <a href="{{ route('kasir.index') }}" class="btn btn-primary">Ke Kasir</a>
            @if ($tampilkanSeharusnya)
                <a href="{{ route('shift.cetak', [$shift, 'cetak' => 1]) }}" target="_blank" class="btn btn-light">Cetak Rekap Sementara</a>
            @endif
        </x-spanduk>
    @else
        <x-spanduk gambar="shift" judul="Shift Saya"
            teks="Buka shift sebelum mulai berjualan supaya uang laci dan penjualan tercatat atas nama Anda." />
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @unless ($shift)
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5>Buka Shift</h5>
                        <p class="mb-0">Hitung uang di laci kasir sebelum mulai berjualan.</p>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('shift.buka') }}">
                            @csrf
                            <label class="form-label" for="kas_awal">Modal awal di laci (Rp)</label>
                            <input type="number" class="form-control form-control-lg mb-3" id="kas_awal" name="kas_awal"
                                min="0" step="1" required autofocus value="{{ old('kas_awal', 0) }}">
                            <button type="submit" class="btn btn-primary w-100">Buka Shift</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="row">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header pb-0"><h5>Rekap</h5></div>
                    <div class="card-body">
                        <table class="pi-ringkasan">
                            <tr><td>Modal awal</td><td class="text-end">{{ $rp($shift->kas_awal) }}</td></tr>
                            <tr><td>Penjualan tunai</td><td class="text-end">{{ $rp($ringkasan['penjualan_tunai']) }}</td></tr>
                            <tr><td>Kas masuk</td><td class="text-end">{{ $rp($ringkasan['kas_masuk']) }}</td></tr>
                            <tr><td>Kas keluar</td><td class="text-end">-{{ $rp($ringkasan['kas_keluar']) }}</td></tr>
                            @if ($tampilkanSeharusnya)
                                <tr class="pi-jumlah"><td>Uang yang seharusnya di laci</td><td class="text-end">{{ $rp($ringkasan['kas_seharusnya']) }}</td></tr>
                            @endif
                        </table>
                        <h6 class="mt-4 mb-2">Penjualan per metode</h6>
                        <table class="pi-ringkasan">
                            @foreach ($ringkasan['per_metode'] as $metode)
                                <tr>
                                    <td>{{ $metode['label'] }} <small class="text-muted">({{ $metode['kali'] }}×)</small></td>
                                    <td class="text-end">{{ $rp($metode['total']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="pi-jumlah"><td>Total penjualan ({{ $ringkasan['jumlah_tagihan'] }} tagihan)</td><td class="text-end">{{ $rp($ringkasan['total_penjualan']) }}</td></tr>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header pb-0"><h5>Kas Masuk / Keluar</h5></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('shift.kas', $shift) }}" class="row g-2 align-items-end mb-3">
                            @csrf
                            <div class="col-6">
                                <select name="jenis" class="form-select form-control" aria-label="Jenis">
                                    @foreach (\App\Models\KasMutasi::JENIS as $nilai => $label)
                                        <option value="{{ $nilai }}" @selected(old('jenis', 'keluar') === $nilai)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <input type="number" name="jumlah" class="form-control" min="1" step="1" placeholder="Jumlah" required value="{{ old('jumlah') }}" aria-label="Jumlah">
                            </div>
                            <div class="col-sm-9">
                                <input type="text" name="keterangan" class="form-control" maxlength="150" placeholder="Keterangan, mis. beli es batu" required value="{{ old('keterangan') }}" aria-label="Keterangan">
                            </div>
                            <div class="col-sm-3 d-grid">
                                <button type="submit" class="btn btn-primary">Catat</button>
                            </div>
                        </form>

                        @forelse ($shift->kasMutasis as $mutasi)
                            <div class="d-flex justify-content-between gap-2 border-bottom py-2">
                                <span>
                                    {{ $mutasi->created_at->format('H:i') }} · {{ $mutasi->keterangan }}
                                    <small class="text-muted">({{ $mutasi->user->nama_user ?? '-' }})</small>
                                </span>
                                <span class="uang text-nowrap {{ $mutasi->jenis === 'keluar' ? 'text-danger' : 'text-success' }}">
                                    {{ $mutasi->jenis === 'keluar' ? '-' : '+' }}{{ $rp($mutasi->jumlah) }}
                                </span>
                            </div>
                        @empty
                            <p class="text-muted mb-0">Belum ada kas masuk/keluar.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5>Tutup Shift</h5>
                        <p class="mb-0">Hitung semua uang tunai di laci, lalu masukkan jumlahnya.</p>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('shift.tutup', $shift) }}"
                            onsubmit="return confirm('Tutup shift sekarang? Shift yang ditutup tidak bisa dibuka lagi.')">
                            @csrf
                            <label class="form-label" for="kas_dihitung">Uang tunai di laci (Rp)</label>
                            <input type="number" class="form-control form-control-lg mb-2" id="kas_dihitung" name="kas_dihitung"
                                min="0" step="1" required value="{{ old('kas_dihitung') }}">
                            <div class="small mb-3" id="info-selisih" aria-live="polite"></div>
                            <label class="form-label" for="catatan">Catatan (opsional)</label>
                            <input type="text" class="form-control mb-3" id="catatan" name="catatan" maxlength="255" value="{{ old('catatan') }}">
                            <button type="submit" class="btn btn-primary w-100">Tutup Shift</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endunless

    @if ($riwayat->isNotEmpty())
        <div class="card">
            <div class="card-header pb-0"><h5>Shift Saya Sebelumnya</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Dibuka</th><th>Ditutup</th><th class="text-end">Seharusnya</th><th class="text-end">Dihitung</th><th class="text-end">Selisih</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($riwayat as $r)
                                <tr>
                                    <td>{{ $r->dibuka_at->format('d-m H:i') }}</td>
                                    <td>{{ $r->ditutup_at->format('d-m H:i') }}</td>
                                    <td class="text-end">{{ $rp($r->kas_seharusnya) }}</td>
                                    <td class="text-end">{{ $rp($r->kas_dihitung) }}</td>
                                    <td class="text-end {{ $r->selisih < 0 ? 'text-danger' : ($r->selisih > 0 ? 'text-warning' : 'text-success') }}">{{ $rp($r->selisih) }}</td>
                                    <td><a href="{{ route('shift.show', $r) }}">Laporan</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>

@if ($shift && $tampilkanSeharusnya)
    @push('scripts')
    <script>
    (function () {
        const seharusnya = {{ (int) $ringkasan['kas_seharusnya'] }};
        const input = document.getElementById('kas_dihitung');
        const info = document.getElementById('info-selisih');
        const rp = (n) => (n < 0 ? '-' : '') + 'Rp' + Math.abs(n).toLocaleString('id-ID');
        input.addEventListener('input', () => {
            if (input.value === '') { info.textContent = ''; return; }
            const selisih = Number(input.value) - seharusnya;
            info.textContent = selisih === 0 ? 'Pas dengan yang seharusnya.' : (selisih > 0 ? 'Lebih ' : 'Kurang ') + rp(Math.abs(selisih)) + ' dari yang seharusnya.';
            info.className = 'small mb-3 ' + (selisih === 0 ? 'text-success' : 'text-danger');
        });
    })();
    </script>
    @endpush
@endif
@endsection
