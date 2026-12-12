@extends('layouts.backend.master')

@section('title', 'Karyawan — PesanIn')
@section('content')

<div class="container-fluid">
    <x-spanduk gambar="karyawan" judul="Karyawan"
        teks="Kasir bisa memakai kasir, denah meja, shift, dan layar dapur. Dapur hanya layar dapur dan daftar pesanan. Karyawan masuk lewat halaman login biasa.">
        <a href="{{ route('admin.karyawan.create') }}" class="btn btn-primary">Tambah Karyawan</a>
    </x-spanduk>

    <div class="card">
        <div class="card-body pt-4">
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
                                        <span class="pi-label pi-label-merah">Nonaktif</span>
                                    @elseif ($shiftTerbuka->has($k->id))
                                        <span class="pi-label pi-label-hijau">Shift sejak {{ \Illuminate\Support\Carbon::parse($shiftTerbuka[$k->id])->format('H:i') }}</span>
                                    @else
                                        <span class="pi-label">Aktif</span>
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
