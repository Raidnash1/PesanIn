@extends('layouts.backend.master')

@section('title', 'Aktivitas Kasir — PesanIn')
@section('content')

<div class="container-fluid">
    <x-spanduk gambar="catatan" judul="Aktivitas Kasir"
        teks="Pembatalan, hapus item, diskon, kas keluar, serta buka dan tutup shift tercatat di sini. Baris kuning perlu diperhatikan." />

    <div class="card">
        <div class="card-body pt-4">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-sm-3">
                    <input type="date" name="tanggal" class="form-control" value="{{ request('tanggal') }}" aria-label="Tanggal">
                </div>
                <div class="col-sm-3">
                    <select name="user" class="form-select form-control" aria-label="Pengguna">
                        <option value="">Semua orang</option>
                        @foreach ($pengguna as $p)
                            <option value="{{ $p->id }}" @selected(request('user') == $p->id)>{{ $p->nama_user }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-3">
                    <select name="aksi" class="form-select form-control" aria-label="Aksi">
                        <option value="">Semua aksi</option>
                        @foreach (\App\Models\Aktivitas::AKSI as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(request('aksi') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-3 d-grid"><button class="btn btn-light">Saring</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Waktu</th><th>Oleh</th><th>Aksi</th><th>Kode</th><th>Keterangan</th></tr></thead>
                    <tbody>
                        @forelse ($aktivitas as $a)
                            <tr class="{{ in_array($a->aksi, \App\Models\Aktivitas::PENTING, true) ? 'table-warning' : '' }}">
                                <td class="text-nowrap">{{ $a->created_at->format('d-m-Y H:i') }}</td>
                                <td>{{ $a->user->nama_user ?? '-' }}</td>
                                <td>{{ $a->aksi_label }}</td>
                                <td>
                                    @if ($a->kode && str_starts_with($a->kode, 'PSN-'))
                                        <a href="{{ route('kasir.show', $a->kode) }}">{{ $a->kode }}</a>
                                    @elseif ($a->kode && str_starts_with($a->kode, 'SHIFT-'))
                                        <a href="{{ route('shift.show', (int) substr($a->kode, 6)) }}">{{ $a->kode }}</a>
                                    @else
                                        {{ $a->kode }}
                                    @endif
                                </td>
                                <td>{{ $a->keterangan }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">Belum ada aktivitas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $aktivitas->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>
@endsection
