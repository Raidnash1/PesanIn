@extends('layouts.backend.master')

@section('title', 'Info Pembayaran — PesanIn')
@section('content')

<div class="container-fluid">
    <x-spanduk gambar="pembayaran" judul="Info Pembayaran"
        teks="Rekening dan QRIS PesanIn yang dilihat kedai saat membayar langganan." />

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <div class="card-header pb-0">
            <h5>Info Pembayaran Langganan</h5>
            <p class="mb-0">Ditampilkan ke kedai di halaman pembayaran langganan.</p>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('superadmin.pengaturan.simpan') }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-lg-7 mb-3">
                        <label class="form-label" for="info_pembayaran">Rekening & instruksi</label>
                        <textarea name="info_pembayaran" id="info_pembayaran" rows="6" class="form-control" maxlength="1000"
                            placeholder="BCA 1234567890 a.n. PesanIn&#10;Cantumkan kode langganan di berita transfer.">{{ old('info_pembayaran', $admin->info_pembayaran) }}</textarea>
                    </div>
                    <div class="col-lg-5 mb-3">
                        <label class="form-label" for="qris">QRIS PesanIn (opsional)</label>
                        @if ($admin->qris_image)
                            <div class="mb-2"><img src="{{ url($admin->qris_image) }}" alt="QRIS" class="img-fluid" style="max-width: 200px"></div>
                        @endif
                        <input type="file" name="qris" id="qris" accept="image/*" class="form-control">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </form>
        </div>
    </div>
</div>
@endsection
