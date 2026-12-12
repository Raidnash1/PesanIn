@extends('layouts.backend.master')

@section('title', 'Langganan Kedai — PesanIn')
@section('content')

@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
@endphp

<div class="container-fluid">
    <x-spanduk gambar="langganan" judul="Langganan Kedai"
        teks="Konfirmasi pembayaran langganan dari kedai setelah uangnya masuk, lalu pantau masa aktif setiap kedai." />

    <div class="card">
        <div class="card-header pb-0">
            <h5>Menunggu Konfirmasi ({{ $menunggu->count() }})</h5>
            <p class="mb-0">Cek uang masuk di rekening / aplikasi QRIS PesanIn sebelum mengonfirmasi.</p>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Kedai</th>
                            <th>Paket</th>
                            <th class="text-end">Harga</th>
                            <th>Bukti</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($menunggu as $langganan)
                            <tr>
                                <td>
                                    <strong>{{ $langganan->kode }}</strong><br>
                                    <small class="text-muted">{{ $langganan->created_at->format('d-m-Y H:i') }}</small>
                                </td>
                                <td>{{ $langganan->user->nama_user ?? '-' }}<br><small class="text-muted">{{ $langganan->user->email ?? '' }}</small></td>
                                <td>{{ $langganan->paket->nama_paket ?? '-' }}</td>
                                <td class="text-end">{{ $rp($langganan->harga ?? (int) ($langganan->paket->price ?? 0)) }}</td>
                                <td>
                                    @if ($langganan->bukti_bayar)
                                        <a href="{{ route('langganan.bukti.lihat', $langganan) }}" target="_blank">Lihat bukti</a>
                                    @else
                                        <span class="text-muted">Belum ada</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <form action="{{ route('superadmin.langganan.konfirmasi', $langganan) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm('Uang untuk {{ $langganan->kode }} sudah masuk? Langganan akan diaktifkan.')">
                                        @csrf
                                        <button class="btn btn-success btn-sm">Konfirmasi</button>
                                    </form>
                                    <form action="{{ route('superadmin.langganan.tolak', $langganan) }}" method="POST" class="d-inline"
                                        onsubmit="var alasan = prompt('Alasan ditolak (ditampilkan ke kedai):', 'Pembayaran tidak ditemukan'); if (alasan === null) return false; this.catatan.value = alasan; return true;">
                                        @csrf
                                        <input type="hidden" name="catatan">
                                        <button class="btn btn-outline-danger btn-sm">Tolak</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">Tidak ada langganan yang menunggu konfirmasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header pb-0"><h5>Riwayat Terakhir</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Kedai</th>
                            <th>Paket</th>
                            <th>Status</th>
                            <th>Masa aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayat as $langganan)
                            <tr>
                                <td>{{ $langganan->kode }}</td>
                                <td>{{ $langganan->user->nama_user ?? '-' }}</td>
                                <td>{{ $langganan->paket->nama_paket ?? '-' }}</td>
                                <td>
                                    {{ $langganan->status_label }}
                                    @if ($langganan->catatan)<br><small class="text-muted">{{ $langganan->catatan }}</small>@endif
                                </td>
                                <td>
                                    @if ($langganan->start_date)
                                        {{ $langganan->start_date->format('d-m-Y') }} – {{ optional($langganan->end_date)->format('d-m-Y') }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">Belum ada riwayat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
