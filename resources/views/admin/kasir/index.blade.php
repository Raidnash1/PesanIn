@extends('layouts.backend.master')

@section('title', 'Kasir — PesanIn')
@section('content')

<style>
    .pos-menu { cursor: pointer; transition: transform .08s; border: 1px solid #eee; }
    .pos-menu:active { transform: scale(.97); }
    .pos-menu img { height: 90px; object-fit: cover; }
    .pos-menu .nama { font-weight: 600; font-size: 13px; line-height: 1.2; min-height: 32px; }
    .pos-keranjang { max-height: 42vh; overflow-y: auto; }
    .pos-keranjang .catatan { font-size: 12px; padding: 2px 6px; }
    .pos-qty button { width: 28px; padding: 0; }
    .kategori-btn.active { color: #fff; }
    .pos-menu.habis { opacity: .45; cursor: not-allowed; }
</style>

<div class="container-fluid pt-3">
    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if (! $shift)
        <div class="alert alert-{{ auth()->user()->isPemilik() ? 'light border' : 'warning' }} d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>
                Belum buka shift.
                {{ auth()->user()->isPemilik()
                    ? 'Buka shift supaya uang laci & penjualan tercatat per sesi (opsional untuk pemilik).'
                    : 'Buka shift dulu sebelum menerima pembayaran.' }}
            </span>
            <a href="{{ route('shift.index') }}" class="btn btn-sm {{ auth()->user()->isPemilik() ? 'btn-outline-dark' : 'btn-dark' }}">Buka Shift</a>
        </div>
    @endif

    @if ($tambahKe)
        <div class="alert alert-info d-flex justify-content-between align-items-center">
            <span>
                Menambah item ke tagihan <strong>{{ $tambahKe->kode }}</strong>
                ({{ $tambahKe->nama_tampil }}@if ($tambahKe->meja), meja {{ $tambahKe->meja->name }}@endif)
            </span>
            <a href="{{ route('kasir.show', $tambahKe->kode) }}" class="btn btn-light btn-sm">Batal</a>
        </div>
    @endif

    <div class="row">
        {{-- Daftar menu --}}
        <div class="col-xl-8 col-lg-7">
            <div class="card">
                <div class="card-body">
                    <input type="search" id="cari" class="form-control mb-2" autocomplete="off"
                        placeholder="Cari menu… (tekan / untuk mencari, Enter untuk menambah hasil pertama)">
                    <div class="mb-3">
                        <button type="button" class="btn btn-sm btn-outline-primary kategori-btn active bg-primary" data-kategori="">Semua</button>
                        @foreach ($kategori as $kat)
                            <button type="button" class="btn btn-sm btn-outline-primary kategori-btn" data-kategori="{{ $kat->id }}">{{ $kat->name }}</button>
                        @endforeach
                    </div>

                    <div class="row g-2">
                        @forelse ($menus as $menu)
                            <div class="col-6 col-md-4 col-xl-3 pos-col mb-2">
                                <div class="card pos-menu h-100 mb-0 {{ $menu->tersedia ? '' : 'habis' }}" role="button" tabindex="0"
                                    @unless ($menu->tersedia) data-habis="1" title="Habis" @endunless
                                    data-id="{{ $menu->id }}"
                                    data-nama="{{ $menu->name }}"
                                    data-harga="{{ (int) $menu->price }}"
                                    data-kategori="{{ $menu->categories->pluck('id')->join(',') }}">
                                    <img src="{{ url($menu->image) }}" class="card-img-top" alt="" loading="lazy" onerror="this.style.display='none'">
                                    <div class="p-2">
                                        <div class="nama">{{ $menu->name }}@unless ($menu->tersedia) <span class="badge bg-danger">Habis</span>@endunless</div>
                                        <div class="text-primary">Rp{{ number_format($menu->price, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted">Belum ada menu. <a href="{{ route('admin.menus.create') }}">Tambah menu</a></p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Pesanan berjalan --}}
        <div class="col-xl-4 col-lg-5">
            <form id="form-pos" method="POST"
                action="{{ $tambahKe ? route('kasir.item.store', $tambahKe->kode) : route('kasir.store') }}">
                @csrf
                <div class="card">
                    <div class="card-header pb-0">
                        <h5>{{ $tambahKe ? 'Tambah ke ' . $tambahKe->kode : 'Pesanan Baru' }}</h5>
                    </div>
                    <div class="card-body">
                        @unless ($tambahKe)
                            <div class="btn-group w-100 mb-2" role="group">
                                @foreach (\App\Models\Transaksi::JENIS as $nilai => $label)
                                    <input type="radio" class="btn-check" name="jenis" id="jenis-{{ $nilai }}" value="{{ $nilai }}"
                                        @checked(old('jenis', 'dine_in') === $nilai)>
                                    <label class="btn btn-outline-primary btn-sm" for="jenis-{{ $nilai }}">{{ $label }}</label>
                                @endforeach
                            </div>
                            <div id="pilih-meja" class="mb-2">
                                <select name="table_id" class="form-select form-control form-control-sm">
                                    <option value="">— Tanpa meja —</option>
                                    @foreach ($meja as $m)
                                        <option value="{{ $m->id }}" @selected(old('table_id', $mejaDipilih) == $m->id)>
                                            Meja {{ $m->name }} ({{ $m->guest_number }} orang){{ in_array($m->id, $mejaTerisi) ? ' — terisi' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <input type="text" name="nama_pelanggan" class="form-control form-control-sm mb-2"
                                placeholder="Nama pelanggan (opsional)" value="{{ old('nama_pelanggan') }}" maxlength="100">
                        @endunless

                        <div id="keranjang" class="pos-keranjang border-top border-bottom py-2 mb-2">
                            <p class="text-muted text-center my-3 mb-0" id="keranjang-kosong">Klik menu untuk menambahkan.</p>
                        </div>

                        @unless ($tambahKe)
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text">Diskon</span>
                                <select name="diskon_tipe" id="diskon-tipe" class="form-select form-control">
                                    <option value="nominal">Rp</option>
                                    <option value="persen">%</option>
                                </select>
                                <input type="number" name="diskon_nilai" id="diskon-nilai" class="form-control" min="0" step="any" placeholder="0">
                            </div>
                        @endunless

                        <table class="table table-sm mb-2">
                            <tr><td>Subtotal</td><td class="text-end" id="t-subtotal">Rp0</td></tr>
                            @unless ($tambahKe)
                                <tr><td>Diskon</td><td class="text-end" id="t-diskon">-Rp0</td></tr>
                                @if ($kedai->service_persen > 0)
                                    <tr><td>Service {{ (float) $kedai->service_persen }}%</td><td class="text-end" id="t-service">Rp0</td></tr>
                                @endif
                                @if ($kedai->pajak_persen > 0)
                                    <tr><td>Pajak {{ (float) $kedai->pajak_persen }}%</td><td class="text-end" id="t-pajak">Rp0</td></tr>
                                @endif
                                <tr class="fw-bold fs-5"><td>Total</td><td class="text-end" id="t-total">Rp0</td></tr>
                            @endunless
                        </table>

                        <div id="item-inputs"></div>

                        @if ($tambahKe)
                            <button type="submit" class="btn btn-primary w-100 tombol-kirim" disabled>Tambah ke tagihan</button>
                        @else
                            <div class="d-flex gap-2">
                                <button type="submit" name="aksi" value="simpan" class="btn btn-outline-primary w-50 tombol-kirim" disabled
                                    title="Simpan sebagai tagihan terbuka, bayar nanti">Simpan (Open Bill)</button>
                                <button type="submit" name="aksi" value="bayar" class="btn btn-success w-50 tombol-kirim" disabled>Bayar</button>
                            </div>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Pesanan mandiri (QR meja / aplikasi) yang menunggu kasir --}}
            @php $pesananBaru = $tagihanTerbuka->where('menunggu_count', '>', 0); @endphp
            @if ($pesananBaru->isNotEmpty())
                <div class="card border-warning">
                    <div class="card-header pb-0"><h5>Pesanan Baru ({{ $pesananBaru->count() }})</h5></div>
                    <div class="card-body">
                        @foreach ($pesananBaru as $t)
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                                <a href="{{ route('kasir.show', $t->kode) }}" class="text-decoration-none text-dark">
                                    <strong>{{ $t->meja ? 'Meja ' . $t->meja->name : $t->kode }}</strong> · {{ $t->nama_tampil }}<br>
                                    <small class="text-muted">{{ $t->kode }} · {{ $t->menunggu_count }} item menunggu</small>
                                </a>
                                <form action="{{ route('kasir.terima', $t->kode) }}" method="POST" class="m-0">
                                    @csrf
                                    <button class="btn btn-warning btn-sm text-nowrap">Terima</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Tagihan terbuka --}}
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between">
                    <h5>Tagihan Terbuka ({{ $tagihanTerbuka->count() }})</h5>
                    <a href="{{ route('kasir.meja') }}" class="small">Denah meja ›</a>
                </div>
                <div class="card-body">
                    @forelse ($tagihanTerbuka as $t)
                        <a href="{{ route('kasir.show', $t->kode) }}" class="d-flex justify-content-between border-bottom py-2 text-decoration-none text-dark">
                            <span>
                                <strong>{{ $t->kode }}</strong><br>
                                <small class="text-muted">
                                    {{ $t->jenis_label }}@if ($t->meja) · Meja {{ $t->meja->name }}@endif · {{ $t->nama_tampil }}
                                </small>
                            </span>
                            <span class="text-end">
                                Rp{{ number_format($t->total, 0, ',', '.') }}<br>
                                <small class="text-muted">{{ $t->status_bayar_label }}</small>
                            </span>
                        </a>
                    @empty
                        <p class="text-muted mb-0">Tidak ada tagihan terbuka.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@include('admin.kasir._notifikasi', ['awal' => $tagihanTerbuka->where('menunggu_count', '>', 0)->count()])
@endsection

@push('scripts')
<script>
(function () {
    const SERVICE = {{ (float) $kedai->service_persen }};
    const PAJAK = {{ (float) $kedai->pajak_persen }};
    const keranjang = new Map();
    const kartu = Array.from(document.querySelectorAll('.pos-menu'));
    const cari = document.getElementById('cari');
    const daftar = document.getElementById('keranjang');
    const kosong = document.getElementById('keranjang-kosong');
    const form = document.getElementById('form-pos');
    const diskonTipe = document.getElementById('diskon-tipe');
    const diskonNilai = document.getElementById('diskon-nilai');
    let kategoriAktif = '';

    const rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const tampil = (el) => el.closest('.pos-col').style.display !== 'none';

    function tambah(el) {
        if (el.dataset.habis) return;
        const id = el.dataset.id;
        const item = keranjang.get(id);
        if (item) {
            item.qty++;
        } else {
            keranjang.set(id, { id, nama: el.dataset.nama, harga: Number(el.dataset.harga), qty: 1, catatan: '' });
        }
        render();
    }

    function saring() {
        const q = cari.value.trim().toLowerCase();
        kartu.forEach((k) => {
            const cocokNama = k.dataset.nama.toLowerCase().includes(q);
            const cocokKategori = !kategoriAktif || k.dataset.kategori.split(',').includes(kategoriAktif);
            k.closest('.pos-col').style.display = cocokNama && cocokKategori ? '' : 'none';
        });
    }

    function tombol(label, kelas, onClick) {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn btn-sm ' + kelas;
        b.textContent = label;
        b.addEventListener('click', onClick);
        return b;
    }

    function render() {
        daftar.querySelectorAll('.baris-item').forEach((el) => el.remove());
        kosong.style.display = keranjang.size ? 'none' : '';

        keranjang.forEach((item, id) => {
            const baris = document.createElement('div');
            baris.className = 'baris-item mb-2';

            const atas = document.createElement('div');
            atas.className = 'd-flex justify-content-between align-items-center';
            const nama = document.createElement('div');
            nama.className = 'me-2';
            nama.textContent = item.nama;
            const harga = document.createElement('small');
            harga.className = 'd-block text-muted';
            harga.textContent = rupiah(item.harga * item.qty);
            nama.appendChild(harga);

            const qty = document.createElement('div');
            qty.className = 'pos-qty d-flex align-items-center gap-1 text-nowrap';
            qty.appendChild(tombol('−', 'btn-light', () => { item.qty--; if (item.qty < 1) keranjang.delete(id); render(); }));
            const angka = document.createElement('span');
            angka.className = 'px-1';
            angka.textContent = item.qty;
            qty.appendChild(angka);
            qty.appendChild(tombol('+', 'btn-light', () => { item.qty++; render(); }));
            qty.appendChild(tombol('×', 'btn-outline-danger ms-1', () => { keranjang.delete(id); render(); }));

            atas.appendChild(nama);
            atas.appendChild(qty);

            const catatan = document.createElement('input');
            catatan.type = 'text';
            catatan.maxLength = 150;
            catatan.className = 'form-control catatan mt-1';
            catatan.placeholder = 'Catatan (mis. tidak pedas)';
            catatan.value = item.catatan;
            catatan.addEventListener('input', () => { item.catatan = catatan.value; });

            baris.appendChild(atas);
            baris.appendChild(catatan);
            daftar.appendChild(baris);
        });

        hitung();
    }

    function hitung() {
        let subtotal = 0;
        keranjang.forEach((item) => { subtotal += item.harga * item.qty; });

        let diskon = 0;
        if (diskonNilai && Number(diskonNilai.value) > 0) {
            const nilai = Number(diskonNilai.value);
            diskon = diskonTipe.value === 'persen'
                ? Math.round(subtotal * Math.min(100, nilai) / 100)
                : Math.min(subtotal, Math.round(nilai));
        }
        const dasar = subtotal - diskon;
        const service = Math.round(dasar * SERVICE / 100);
        const pajak = Math.round((dasar + service) * PAJAK / 100);

        const isi = (id, teks) => { const el = document.getElementById(id); if (el) el.textContent = teks; };
        isi('t-subtotal', rupiah(subtotal));
        isi('t-diskon', '-' + rupiah(diskon));
        isi('t-service', rupiah(service));
        isi('t-pajak', rupiah(pajak));
        isi('t-total', rupiah(dasar + service + pajak));

        form.querySelectorAll('.tombol-kirim').forEach((b) => { b.disabled = keranjang.size === 0; });
    }

    kartu.forEach((k) => {
        k.addEventListener('click', () => tambah(k));
        k.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); tambah(k); } });
    });

    cari.addEventListener('input', saring);
    cari.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const pertama = kartu.find((k) => tampil(k) && !k.dataset.habis);
        if (pertama) {
            tambah(pertama);
            cari.value = '';
            saring();
        }
    });

    document.addEventListener('keydown', (e) => {
        const mengetik = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName);
        if (e.key === '/' && !mengetik) {
            e.preventDefault();
            cari.focus();
        }
    });

    document.querySelectorAll('.kategori-btn').forEach((b) => {
        b.addEventListener('click', () => {
            document.querySelectorAll('.kategori-btn').forEach((x) => x.classList.remove('active', 'bg-primary'));
            b.classList.add('active', 'bg-primary');
            kategoriAktif = b.dataset.kategori;
            saring();
        });
    });

    if (diskonNilai) {
        diskonNilai.addEventListener('input', hitung);
        diskonTipe.addEventListener('change', hitung);
    }

    const pilihMeja = document.getElementById('pilih-meja');
    function aturMeja() {
        const jenis = form.querySelector('input[name="jenis"]:checked');
        if (pilihMeja) pilihMeja.style.display = jenis && jenis.value === 'dine_in' ? '' : 'none';
    }
    form.querySelectorAll('input[name="jenis"]').forEach((r) => r.addEventListener('change', aturMeja));
    aturMeja();

    form.addEventListener('submit', (e) => {
        if (!keranjang.size) {
            e.preventDefault();
            return;
        }
        const wadah = document.getElementById('item-inputs');
        wadah.innerHTML = '';
        let i = 0;
        keranjang.forEach((item) => {
            [['menu_id', item.id], ['qty', item.qty], ['catatan', item.catatan]].forEach(([kunci, nilai]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `items[${i}][${kunci}]`;
                input.value = nilai;
                wadah.appendChild(input);
            });
            i++;
        });
    });

    cari.focus();
})();
</script>
@endpush
