@extends('layouts.backend.master')

@section('title', 'Laporan Shift — PesanIn')
@section('content')

@php
    $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp' . number_format(abs((int) $n), 0, ',', '.');
@endphp

<div class="container-fluid pt-3">
    <div class="card">
        <div class="card-header pb-0">
            <h5>Laporan Shift</h5>
            <p class="mb-0">Selisih merah = uang di laci kurang dari yang seharusnya.</p>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-sm-4 col-lg-3">
                    <input type="date" name="tanggal" class="form-control" value="{{ request('tanggal') }}" aria-label="Tanggal">
                </div>
                <div class="col-sm-4 col-lg-3">
                    <select name="kasir" class="form-select form-control" aria-label="Kasir">
                        <option value="">Semua kasir</option>
                        @foreach ($kasir as $k)
                            <option value="{{ $k->id }}" @selected(request('kasir') == $k->id)>{{ $k->nama_user }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-lg-2 d-grid"><button class="btn btn-outline-primary">Saring</button></div>
            </form>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kasir</th>
                            <th>Dibuka</th>
                            <th>Ditutup</th>
                            <th class="text-end">Penjualan</th>
                            <th class="text-end">Seharusnya</th>
                            <th class="text-end">Dihitung</th>
                            <th class="text-end">Selisih</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($shifts as $shift)
                            <tr>
                                <td>{{ $shift->kasir->nama_user ?? '-' }}</td>
                                <td>{{ $shift->dibuka_at->format('d-m-Y H:i') }}</td>
                                <td>
                                    @if ($shift->terbuka())
                                        <span class="badge bg-warning text-dark">Masih terbuka</span>
                                    @else
                                        {{ $shift->ditutup_at->format('d-m-Y H:i') }}
                                    @endif
                                </td>
                                <td class="text-end">{{ $rp($shift->total_penjualan ?? 0) }}</td>
                                <td class="text-end">{{ $shift->terbuka() ? '-' : $rp($shift->kas_seharusnya) }}</td>
                                <td class="text-end">{{ $shift->terbuka() ? '-' : $rp($shift->kas_dihitung) }}</td>
                                <td class="text-end fw-bold {{ $shift->terbuka() ? '' : ($shift->selisih < 0 ? 'text-danger' : ($shift->selisih > 0 ? 'text-warning' : 'text-success')) }}">
                                    {{ $shift->terbuka() ? '-' : ($shift->selisih === 0 ? 'Pas' : $rp($shift->selisih)) }}
                                </td>
                                <td><a href="{{ route('shift.show', $shift) }}">Laporan</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-muted">Belum ada shift.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $shifts->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>
@endsection
