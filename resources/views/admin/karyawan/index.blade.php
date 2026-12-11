@extends('layouts.backend.master')

@section('title', 'Karyawan — PesanIn')
@section('content')

<div class="container-fluid pt-3">
    <div class="card">
        <div class="card-header pb-0 d-flex flex-wrap justify-content-between align-items-center">
            <div class="mb-2">
                <h5>Karyawan</h5>
                <p class="mb-0">
                    <strong>Kasir</strong>: kasir, denah meja, shift, layar dapur.
                    <strong>Dapur</strong>: layar dapur & daftar pesanan.
                    Karyawan login lewat halaman login biasa.
                </p>
            </div>
            <a href="{{ route('admin.karyawan.create') }}" class="btn btn-primary mb-2">Tambah Karyawan</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($karyawan as $k)
                            <tr class="{{ $k->aktif ? '' : 'text-muted' }}">
                                <td>{{ $k->nama_user }}</td>
                                <td>{{ $k->email }}</td>
                                <td>{{ $k->peran_label }}</td>
                                <td>
                                    @if (! $k->aktif)
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @elseif ($shiftTerbuka->has($k->id))
                                        <span class="badge bg-success">Shift sejak {{ \Illuminate\Support\Carbon::parse($shiftTerbuka[$k->id])->format('H:i') }}</span>
                                    @else
                                        <span class="badge bg-light text-dark">Aktif</span>
                                    @endif
                                </td>
                                <td class="text-nowrap text-end">
                                    <a href="{{ route('admin.karyawan.edit', $k) }}" class="btn btn-light btn-sm">Ubah</a>
                                    <form action="{{ route('admin.karyawan.aktif', $k) }}" method="POST" class="d-inline"
                                        @if ($k->aktif) onsubmit="return confirm('Nonaktifkan {{ $k->nama_user }}? Akun ini tidak bisa login lagi.')" @endif>
                                        @csrf
                                        <button class="btn btn-sm {{ $k->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                            {{ $k->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">Belum ada karyawan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
