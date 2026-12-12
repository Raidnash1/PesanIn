@extends('layouts.backend.master')

@section('title', ($karyawan->exists ? 'Ubah' : 'Tambah') . ' Karyawan — PesanIn')
@section('content')

<div class="container-fluid">
    <x-spanduk gambar="karyawan" :judul="$karyawan->exists ? 'Ubah Akun ' . $karyawan->nama_user : 'Tambah Karyawan'"
        teks="Karyawan masuk dengan email dan kata sandi ini. Peran menentukan halaman yang bisa dibuka." />

    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header pb-0"><h5>Data akun</h5></div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ $karyawan->exists ? route('admin.karyawan.update', $karyawan) : route('admin.karyawan.store') }}">
                        @csrf
                        @if ($karyawan->exists) @method('PUT') @endif

                        <div class="mb-3">
                            <label class="form-label" for="nama_user">Nama</label>
                            <input type="text" class="form-control" id="nama_user" name="nama_user" maxlength="100" required
                                value="{{ old('nama_user', $karyawan->nama_user) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="email">Email (untuk login)</label>
                            <input type="email" class="form-control" id="email" name="email" required autocomplete="off"
                                value="{{ old('email', $karyawan->email) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label d-block">Peran</label>
                            @foreach (\App\Models\User::PERAN_KARYAWAN as $peran)
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="role" id="peran-{{ $peran }}" value="{{ $peran }}"
                                        @checked(old('role', $karyawan->role) === $peran)>
                                    <label class="form-check-label" for="peran-{{ $peran }}">{{ \App\Models\User::PERAN[$peran] }}</label>
                                </div>
                            @endforeach
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">
                                Password @if ($karyawan->exists)<small class="text-muted">(kosongkan bila tidak diganti)</small>@endif
                            </label>
                            <input type="password" class="form-control" id="password" name="password" minlength="8" autocomplete="new-password"
                                @unless ($karyawan->exists) required @endunless>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password_confirmation">Ulangi password</label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password"
                                @unless ($karyawan->exists) required @endunless>
                        </div>

                        <a href="{{ route('admin.karyawan.index') }}" class="btn btn-light">Batal</a>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
