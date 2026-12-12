@extends('layouts.backend.master')

@section('title', 'Pengaturan Kedai — PesanIn')
@section('content')

<div class="container-fluid">
    <x-spanduk gambar="pengaturan" judul="Pengaturan Kedai"
        teks="Atur tarif pajak dan service, tulisan di struk, dan QRIS kedai untuk pembayaran non-tunai." />

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header pb-0">
                    <h5>Tarif & Struk</h5>
                    <p class="mb-0">Tarif berlaku untuk tagihan baru. Tagihan lama tetap memakai tarif saat dibuat.</p>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.pengaturan.update') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="pajak_persen">Pajak (%)</label>
                                <input type="number" step="0.01" min="0" max="100" class="form-control" id="pajak_persen"
                                    name="pajak_persen" value="{{ old('pajak_persen', (float) $kedai->pajak_persen) }}">
                                <small class="text-muted">Mis. PB1 10%. Isi 0 jika tidak dipungut.</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="service_persen">Service charge (%)</label>
                                <input type="number" step="0.01" min="0" max="100" class="form-control" id="service_persen"
                                    name="service_persen" value="{{ old('service_persen', (float) $kedai->service_persen) }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="alamat">Alamat (dicetak di struk)</label>
                            <input type="text" class="form-control" id="alamat" name="alamat" maxlength="255"
                                value="{{ old('alamat', $kedai->alamat) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="telepon">Telepon</label>
                            <input type="text" class="form-control" id="telepon" name="telepon" maxlength="30"
                                value="{{ old('telepon', $kedai->telepon) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="footer_struk">Pesan di bawah struk</label>
                            <input type="text" class="form-control" id="footer_struk" name="footer_struk" maxlength="255"
                                value="{{ old('footer_struk', $kedai->footer_struk) }}" placeholder="Terima kasih atas kunjungan Anda">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="lebar_struk">Lebar kertas printer struk</label>
                            <select class="form-select form-control" id="lebar_struk" name="lebar_struk">
                                <option value="58" @selected(old('lebar_struk', $kedai->lebar_struk) == 58)>58 mm</option>
                                <option value="80" @selected(old('lebar_struk', $kedai->lebar_struk) == 80)>80 mm</option>
                            </select>
                            <small class="text-muted">
                                Struk dicetak lewat dialog cetak browser, jadi bisa ke printer thermal USB/Bluetooth apa pun
                                yang sudah terpasang di komputer/tablet kasir. Laci uang ikut terbuka jika printer diatur
                                "open cash drawer" di pengaturan driver-nya.
                            </small>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="hidden" name="qr_order_aktif" value="0">
                            <input type="checkbox" class="form-check-input" id="qr_order_aktif" name="qr_order_aktif" value="1"
                                @checked(old('qr_order_aktif', $kedai->qr_order_aktif ?? true))>
                            <label class="form-check-label" for="qr_order_aktif">Tamu bisa memesan sendiri lewat QR meja</label>
                            <div><small class="text-muted">
                                Matikan sementara bila ada pesanan iseng. QR tiap meja bisa dicetak di menu
                                <a href="{{ route('admin.tables.index') }}">Meja &amp; QR</a>.
                            </small></div>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header pb-0">
                    <h5>QRIS Kedai</h5>
                    <p class="mb-0">Ditampilkan ke pelanggan di halaman bayar dan di layar kasir saat memilih QRIS.</p>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        @if ($kedai->qris_image)
                            <img src="{{ url($kedai->qris_image) }}" alt="QRIS {{ $kedai->nama_user }}" class="img-fluid" style="max-width: 260px">
                        @else
                            <p class="text-muted mb-0">Belum ada QRIS. Pelanggan hanya bisa membayar di kasir.</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('admin.pengaturan.qris') }}" enctype="multipart/form-data">
                        @csrf
                        <label for="qris" class="form-label">{{ $kedai->qris_image ? 'Ganti' : 'Unggah' }} gambar QRIS (JPG/PNG, maks. 2 MB)</label>
                        <input type="file" name="qris" id="qris" accept="image/*" class="form-control mb-2" required>
                        <button type="submit" class="btn btn-primary">Simpan QRIS</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
