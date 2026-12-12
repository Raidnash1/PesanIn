@extends('layouts.backend.master')

@section('title', 'Kasir — PesanIn')
@section('content')

<style>
    .pos-menu { cursor: pointer; border: 1px solid var(--pi-garis); border-radius: 10px; overflow: hidden; transition: border-color .1s, transform .08s; }
    .pos-menu:hover { border-color: #b9b4a9; }
    .pos-menu:focus-visible { outline: 2px solid var(--pi-tinta); outline-offset: 2px; }
    .pos-menu:active { transform: scale(.97); }
    .pos-menu img { height: 90px; object-fit: cover; }
    .pos-menu .nama { font-weight: 600; font-size: 13px; line-height: 1.25; min-height: 33px; letter-spacing: .1px; }
    .pos-menu .harga { font-size: 13px; font-weight: 600; color: var(--pi-tinta); }
    .pos-menu.habis { opacity: .5; cursor: not-allowed; }
    .pos-keranjang { max-height: 42vh; overflow-y: auto; }
    .pos-keranjang .catatan { font-size: 12px; padding: 2px 8px; height: 28px; }
    .pos-qty .btn-ikon { width: 28px; height: 28px; font-size: 16px; line-height: 1; }
    .pos-qty .jumlah { min-width: 22px; text-align: center; font-weight: 600; }
    .pos-daftar a { display: block; padding: 10px 0; border-top: 1px solid #f0eee9; }
    .pos-daftar a:first-child { border-top: 0; padding-top: 0; }
    .pos-daftar a:hover { text-decoration: none; }
    .pos-daftar a:hover strong { text-decoration: underline; }
</style>

@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $labelBayar = ['belum' => 'pi-label-kuning', 'sebagian' => 'pi-label-biru'];
    $pemilik = auth()->user()->isPemilik();
@endphp

<div class="container-fluid">
    <x-spanduk gambar="kasir" :ringkas="true"
        :judul="$tambahKe ? 'Tambah item ke ' . $tambahKe->kode : 'Kasir'"
        teks="Ketuk menu untuk menambahkannya, lalu simpan sebagai open bill atau langsung bayar." />

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if (! $shift)
        <div class="alert alert-{{ $pemilik ? 'light' : 'warning' }} d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>
                Belum buka shift.
                {{ $pemilik
                    ? 'Buka shift supaya uang laci & penjualan tercatat per sesi (opsional untuk pemilik).'
                    : 'Buka shift dulu sebelum menerima pembayaran.' }}
            </span>
            <a href="{{ route('shift.index') }}" class="btn btn-sm {{ $pemilik ? 'btn-light' : 'btn-primary' }}">Buka Shift</a>
        </div>
    @endif

    @if ($tambahKe)
        <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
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
                <div class="card-body pt-4">
                    <input type="search" id="cari" class="form-control mb-3" autocomplete="off"
                        placeholder="Cari menu… (tekan / untuk mencari, Enter untuk menambah hasil pertama)">
                    <div class="pi-chips mb-3">
                        <button type="button" class="btn btn-sm btn-light pi-chip kategori-btn active" data-kategori="">Semua</button>
                        @foreach ($kategori as $kat)
                            <button type="button" class="btn btn-sm btn-light pi-chip kategori-btn" data-kategori="{{ $kat->id }}">{{ $kat->name }}</button>
                        @endforeach
                    </div>

                    <div class="row g-2">
                        @forelse ($menus as $menu)
                            <div class="col-6 col-md-4 col-xl-3 pos-col">
                                <div class="pos-menu h-100 bg-white {{ $menu->tersedia ? '' : 'habis' }}" role="button" tabindex="0"
                                    @unless ($menu->tersedia) data-habis="1" title="Habis" @endunless
                                    data-id="{{ $menu->id }}"
                                    data-nama="{{ $menu->name }}"
                                    data-harga="{{ (int) $menu->price }}"
                                    data-kategori="{{ $menu->categories->pluck('id')->join(',') }}">
                                    <img src="{{ url($menu->image) }}" class="w-100 d-block" alt="" loading="lazy" onerror="this.style.display='none'">
                                    <div class="p-2">
                                        <div class="nama">{{ $menu->name }}</div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="harga uang">{{ $rp($menu->price) }}</span>
                                            @unless ($menu->tersedia)<span class="pi-label pi-label-merah">Habis</span>@endunless
                                        </div>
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
                            <div class="pi-pilihan mb-2" role="radiogroup" aria-label="Jenis pesanan">
                                @foreach (\App\Models\Transaksi::JENIS as $nilai => $label)
                                    <input type="radio" class="btn-check" name="jenis" id="jenis-{{ $nilai }}" value="{{ $nilai }}"
                                        @checked(old('jenis', 'dine_in') === $nilai)>
                                    <label class="btn btn-light btn-sm" for="jenis-{{ $nilai }}">{{ $label }}</label>
                                @endforeach
                            </div>
                            <div id="pilih-meja" class="mb-2">
                                <select name="table_id" class="form-control form-control-sm" aria-label="Meja">
                                    <option value="">Tanpa meja</option>
                                    @foreach ($meja as $m)
                                        <option value="{{ $m->id }}" @selected(old('table_id', $mejaDipilih) == $m->id)>
                                            Meja {{ $m->name }} ({{ $m->guest_number }} orang){{ in_array($m->id, $mejaTerisi) ? ' — terisi' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <input type="text" name="nama_pelanggan" class="form-control form-control-sm mb-2" aria-label="Nama pelanggan"
                                placeholder="Nama pelanggan (opsional)" value="{{ old('nama_pelanggan') }}" maxlength="100">
                        @endunless

                        <div id="keranjang" class="pos-keranjang border-top border-bottom py-2 mb-3">
                            <p class="text-muted text-center my-3" id="keranjang-kosong">Pilih menu di sebelah kiri untuk menambahkan.</p>
                        </div>

                        @unless ($tambahKe)
                            <div class="input-group input-group-sm mb-3">
                                <div class="input-group-prepend"><span class="input-group-text">Diskon</span></div>
                                <select name="diskon_tipe" id="diskon-tipe" class="form-control" style="max-width: 70px" aria-label="Jenis diskon">
                                    <option value="nominal">Rp</option>
                                    <option value="persen">%</option>
                                </select>
                                <input type="number" name="diskon_nilai" id="diskon-nilai" class="form-control" min="0" step="any" placeholder="0" aria-label="Nilai diskon">
                            </div>
                        @endunless

                        <table class="pi-ringkasan mb-2">
                            <tr><td>Subtotal</td><td id="t-subtotal">Rp0</td></tr>
                            @unless ($tambahKe)
                                <tr><td>Diskon</td><td id="t-diskon">-Rp0</td></tr>
                                @if ($kedai->service_persen > 0)
                                    <tr><td>Service {{ (float) $kedai->service_persen }}%</td><td id="t-service">Rp0</td></tr>
                                @endif
                                @if ($kedai->pajak_persen > 0)
                                    <tr><td>Pajak {{ (float) $kedai->pajak_persen }}%</td><td id="t-pajak">Rp0</td></tr>
                                @endif
                            @endunless
                        </table>
                        @unless ($tambahKe)
                            <div class="pi-layar mb-3"><span class="teks">Total</span><span class="angka" id="t-total">Rp0</span></div>
                        @endunless

                        <div id="item-inputs"></div>

                        @if ($tambahKe)
                            <button type="submit" class="btn btn-primary w-100 tombol-kirim" disabled>Tambah ke tagihan</button>
                        @else
                            <div class="pi-pilihan-2">
                                <button type="submit" name="aksi" value="simpan" class="btn btn-light tombol-kirim" disabled
                                    title="Simpan sebagai tagihan terbuka, bayar nanti">Open Bill</button>
                                <button type="submit" name="aksi" value="bayar" class="btn btn-success tombol-kirim" disabled>Bayar</button>
                            </div>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Pesanan mandiri (QR meja / aplikasi) yang menunggu kasir --}}
            @php $pesananBaru = $tagihanTerbuka->where('menunggu_count', '>', 0); @endphp
            @if ($pesananBaru->isNotEmpty())
                <div class="card border-warning">
                    <div class="card-header pb-0">
                        <h5>Menunggu Diterima ({{ $pesananBaru->count() }})</h5>
                        <p class="mb-0">Pesanan dari QR meja. Terima untuk mengirim ke dapur.</p>
                    </div>
                    <div class="card-body pos-daftar">
                        @foreach ($pesananBaru as $t)
                            <div class="d-flex justify-content-between align-items-center gap-2 py-2 border-bottom">
                                <a href="{{ route('kasir.show', $t->kode) }}" class="text-dark p-0 border-0">
                                    <strong>{{ $t->meja ? 'Meja ' . $t->meja->name : $t->kode }}</strong> · {{ $t->nama_tampil }}<br>
                                    <small class="text-muted">{{ $t->menunggu_count }} item · {{ $t->kode }}</small>
                                </a>
                                <form action="{{ route('kasir.terima', $t->kode) }}" method="POST" class="m-0">
                                    @csrf
                                    <button class="btn btn-primary btn-sm text-nowrap">Terima</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Tagihan terbuka --}}
            <div class="card">
                <div class="card-header pb-0"><h5>Tagihan Terbuka ({{ $tagihanTerbuka->count() }})</h5></div>
                <div class="card-body pos-daftar">
                    @forelse ($tagihanTerbuka as $t)
                        <a href="{{ route('kasir.show', $t->kode) }}" class="text-dark">
                            <div class="d-flex justify-content-between gap-2">
                                <strong>{{ $t->meja ? 'Meja ' . $t->meja->name : $t->jenis_label }} · {{ $t->nama_tampil }}</strong>
                                <span class="uang fw-semibold text-nowrap">{{ $rp($t->total) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mt-1">
                                <small class="text-muted">{{ $t->kode }}</small>
                                <span class="pi-label {{ $labelBayar[$t->status_bayar] ?? '' }}">{{ $t->status_bayar_label }}</span>
                            </div>
                        </a>
                    @empty
                        <p class="text-muted mb-0">Tidak ada tagihan terbuka.</p>
                    @endforelse
                    <div class="border-top pt-2 mt-1 small"><a href="{{ route('kasir.meja') }}">Lihat denah meja</a></div>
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

    function tombol(label, kelas, onClick, keterangan) {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn btn-sm ' + kelas;
        b.textContent = label;
        if (keterangan) b.setAttribute('aria-label', keterangan);
        b.addEventListener('click', onClick);
        return b;
    }

    function render() {
        daftar.querySelectorAll('.baris-item').forEach((el) => el.remove());
        kosong.style.display = keranjang.size ? 'none' : '';

        keranjang.forEach((item, id) => {
            const baris = document.createElement('div');
            baris.className = 'baris-item mb-3';

            const atas = document.createElement('div');
            atas.className = 'd-flex justify-content-between align-items-center';
            const nama = document.createElement('div');
            nama.className = 'me-2 fw-semibold';
            nama.textContent = item.nama;
            const harga = document.createElement('small');
            harga.className = 'd-block text-muted fw-normal uang';
            harga.textContent = rupiah(item.harga * item.qty);
            nama.appendChild(harga);

            const qty = document.createElement('div');
            qty.className = 'pos-qty d-flex align-items-center gap-1 text-nowrap';
            qty.appendChild(tombol('−', 'btn-light btn-ikon', () => { item.qty--; if (item.qty < 1) keranjang.delete(id); render(); }, 'Kurangi ' + item.nama));
            const angka = document.createElement('span');
            angka.className = 'jumlah';
            angka.textContent = item.qty;
            qty.appendChild(angka);
            qty.appendChild(tombol('+', 'btn-light btn-ikon', () => { item.qty++; render(); }, 'Tambah ' + item.nama));
            qty.appendChild(tombol('×', 'btn-outline-danger btn-ikon ms-1', () => { keranjang.delete(id); render(); }, 'Hapus ' + item.nama));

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
            document.querySelectorAll('.kategori-btn').forEach((x) => x.classList.remove('active'));
            b.classList.add('active');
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
