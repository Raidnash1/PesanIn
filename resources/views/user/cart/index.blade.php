<x-guest-layout>
    @push('datatable-styles')
        <link rel="stylesheet" type="text/css" href="{{ url('cuba/assets/css/vendors/scrollable.css') }}">
        <link rel="stylesheet" type="text/css" href="{{ url('cuba/assets/css/vendors/datatables.css') }}">
        <link rel="stylesheet" type="text/css" href="{{ url('cuba/assets/css/vendors/datatable-extension.css') }}">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@splidejs/splide@3.3.1/dist/css/splide.min.css">
    @endpush

    <!-- Cart Start -->
    <div class="container-lg">
        <div class="row px-xl-5 pt-5">

            <div class="col-lg-9 table-responsive mb-5">

                <div class="container">
                    <h3>Keranjang</h3>
                </div>

                @forelse ($carts as $cart)
                    <div class="container mb-3">
                        <hr>
                        <div class="row">
                            <div class="col-2">
                                <img src="{{ url($cart->menu->image) }}" class="card-img-top"
                                    alt="{{ $cart->menu->name }}" style="width: 100px;">
                            </div>
                            <div class="col">
                                <h5>{{ $cart->menu->name }}</h5>
                                <h5>Rp. {{ number_format($cart->menu->price, 2, ',', '.') }}</h5>
                                <input type="text" placeholder="Tulis catatan" style="border:0">
                            </div>
                            <div class="col-3 position-relative">
                                <div class="position-absolute top-50 end-0 d-flex align-items-center">
                                    <form action="{{ route('cart.remove') }}" method="POST" class="d-inline me-2">
                                        @csrf
                                        <input type="hidden" name="id_menu" value="{{ $cart->id_menu }}">
                                        <button type="submit" class="btn btn-danger">Hapus</button>
                                    </form>
                                    <form action="{{ route('cart.update') }}" method="POST" class="number-input d-inline">
                                        @csrf
                                        <input type="hidden" name="id_menu" value="{{ $cart->id_menu }}">
                                        <button type="submit" name="aksi" value="kurang" class="btn btn-secondary">-</button>
                                        <span class="number-display">{{ $cart->quantity }}</span>
                                        <button type="submit" name="aksi" value="tambah" class="btn btn-secondary">+</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="mt-4">Keranjang belanja Anda kosong. <a href="{{ route('menus.index') }}">Lihat menu</a></p>
                @endforelse
            </div>

            @if ($carts->isNotEmpty())
                <div class="col-lg-3 mb-5 pb-2">
                    <div class="bg-light">
                        <form action="{{ route('cart.clear') }}" method="POST" class="mb-3"
                            onsubmit="return confirm('Kosongkan seluruh keranjang?')">
                            @csrf
                            <button type="submit" class="btn btn-danger mb-2">Hapus Keranjang</button>
                        </form>

                        <h5 class="section-title position-relative mb-3"><span class="bg-light pe-3">Ringkasan
                                Pesanan</span></h5>
                        <div class=" p-30 mb-5">
                            <div class="border-bottom pb-2">
                                <div class="d-flex justify-content-between mb-3">
                                    <h6>Subtotal</h6>
                                    <h6>Rp. {{ number_format($totalHarga, 2, ',', '.') }}</h6>
                                </div>
                            </div>
                            <div class="pt-2">
                                <div class="d-flex justify-content-between mt-2">
                                    <h5>Total Harga</h5>
                                    <h5>Rp. {{ number_format($totalHarga, 2, ',', '.') }}</h5>
                                </div>
                                <small class="text-muted d-block">Pajak/service (jika ada) dihitung di halaman pembayaran.</small>
                                {{-- Total dihitung ulang di server, form ini tidak perlu mengirim harga. --}}
                                <form action="{{ route('cart.checkout') }}" method="POST" class="mt-3">
                                    @csrf
                                    <label class="form-label mb-1">Pesanan untuk</label>
                                    <select name="jenis" id="jenis-pesanan" class="form-select mb-2">
                                        <option value="dine_in" @selected(old('jenis', 'dine_in') === 'dine_in')>Makan di tempat</option>
                                        <option value="take_away" @selected(old('jenis') === 'take_away')>Bawa pulang</option>
                                    </select>
                                    @if ($meja->isNotEmpty())
                                        <select name="table_id" id="pilih-meja" class="form-select mb-2">
                                            <option value="">Pilih meja</option>
                                            @foreach ($meja as $m)
                                                <option value="{{ $m->id }}" @selected(old('table_id') == $m->id)>Meja {{ $m->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    <textarea name="catatan" class="form-control mb-2" rows="2" maxlength="255"
                                        placeholder="Catatan untuk dapur (opsional)">{{ old('catatan') }}</textarea>
                                    <button type="submit" class="btn btn-warning px-5">Pesan</button>
                                </form>
                                <script>
                                    (function () {
                                        var jenis = document.getElementById('jenis-pesanan');
                                        var meja = document.getElementById('pilih-meja');
                                        if (!meja) return;
                                        function atur() { meja.style.display = jenis.value === 'dine_in' ? '' : 'none'; }
                                        jenis.addEventListener('change', atur);
                                        atur();
                                    })();
                                </script>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-guest-layout>
