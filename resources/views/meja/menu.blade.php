@extends('layouts.meja')

@section('title', 'Menu')

@push('head')
<style>
    .kategori { overflow-x: auto; white-space: nowrap; scrollbar-width: none; }
    .kategori::-webkit-scrollbar { display: none; }
    .kategori .btn { border-radius: 99px; }
    .kategori .btn.active { background: #fff5d1; border-color: var(--tinta); color: var(--tinta); box-shadow: inset 0 0 0 1px var(--tinta); font-weight: 600; }
    .menu-item { background: #fff; border-radius: 12px; }
    .menu-item img { width: 84px; height: 84px; object-fit: cover; border-radius: 10px; background: #eee; flex-shrink: 0; }
    .menu-item .desk { font-size: 13px; color: #6c757d; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .menu-item.habis { opacity: .5; }
    .stepper { display: inline-flex; align-items: center; gap: 6px; }
    .stepper button { width: 32px; height: 32px; padding: 0; border-radius: 50%; font-weight: 700; line-height: 1; }
    .stepper .n { min-width: 20px; text-align: center; font-weight: 600; }
    .bilah {
        position: fixed; left: 0; right: 0; bottom: 0; z-index: 20;
        padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
        background: #fff; border-top: 1px solid #eee; box-shadow: 0 -4px 16px rgba(0,0,0,.06);
    }
    .lembar {
        position: fixed; inset: 0; z-index: 30; background: #f6f6f4; overflow-y: auto;
        padding-bottom: 110px; display: none;
    }
    .lembar.buka { display: block; }
</style>
@endpush

@section('content')
    @if ($pesananSaya->isNotEmpty())
        <div class="card border-0 mb-3">
            <div class="card-body py-2">
                <div class="small text-muted mb-1">Pesanan Anda</div>
                @foreach ($pesananSaya as $p)
                    <a href="{{ route('meja.pesanan', [$meja->qr_token, $p->kode]) }}" class="d-flex justify-content-between text-decoration-none text-dark py-1">
                        <span><strong>{{ $p->kode }}</strong> · {{ $p->status_bayar_label }}</span>
                        <span class="text-aksen">Lihat status ›</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @unless ($kedai->qr_order_aktif)
        <div class="alert alert-warning">Pemesanan lewat QR sedang tidak tersedia. Silakan pesan ke pelayan.</div>
    @endunless

    @if ($kategori->isNotEmpty())
        <div class="kategori mb-3" role="tablist">
            <button type="button" class="btn btn-sm btn-outline-secondary active" data-kategori="">Semua</button>
            @foreach ($kategori as $kat)
                <button type="button" class="btn btn-sm btn-outline-secondary" data-kategori="{{ $kat->id }}">{{ $kat->name }}</button>
            @endforeach
        </div>
    @endif

    <div id="daftar-menu">
        @forelse ($menus as $menu)
            <div class="menu-item d-flex gap-3 p-2 mb-2 {{ $menu->tersedia ? '' : 'habis' }}"
                data-id="{{ $menu->id }}"
                data-nama="{{ $menu->name }}"
                data-harga="{{ (int) $menu->price }}"
                data-kategori="{{ $menu->categories->pluck('id')->join(',') }}">
                <img src="{{ url($menu->image) }}" alt="" loading="lazy" onerror="this.style.visibility='hidden'">
                <div class="flex-grow-1 d-flex flex-column">
                    <div class="fw-semibold">{{ $menu->name }}</div>
                    <div class="desk">{{ $menu->description }}</div>
                    <div class="d-flex justify-content-between align-items-center mt-auto pt-1">
                        <span class="fw-semibold">Rp{{ number_format($menu->price, 0, ',', '.') }}</span>
                        @if (! $menu->tersedia)
                            <span class="badge bg-secondary">Habis</span>
                        @elseif ($kedai->qr_order_aktif)
                            <span class="stepper" data-stepper="{{ $menu->id }}">
                                <button type="button" class="btn btn-outline-secondary" data-kurang aria-label="Kurangi {{ $menu->name }}">−</button>
                                <span class="n">0</span>
                                <button type="button" class="btn btn-aksen" data-tambah aria-label="Tambah {{ $menu->name }}">+</button>
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <p class="text-muted text-center py-5">Menu belum tersedia.</p>
        @endforelse
    </div>

    @if ($kedai->qr_order_aktif)
        <div class="bilah d-none" id="bilah">
            <div class="container d-flex justify-content-between align-items-center" style="max-width: 720px">
                <div>
                    <div class="small text-muted"><span id="bilah-jumlah">0</span> item</div>
                    <div class="fw-bold" id="bilah-total">Rp0</div>
                </div>
                <button type="button" class="btn btn-aksen px-4" id="buka-lembar">Lihat pesanan</button>
            </div>
        </div>

        <section class="lembar" id="lembar" aria-label="Pesanan Anda">
            <div class="container py-3" style="max-width: 720px">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Pesanan Anda · Meja {{ $meja->name }}</h5>
                    <button type="button" class="btn btn-light" id="tutup-lembar">Tambah menu</button>
                </div>

                <form method="POST" action="{{ route('meja.pesan', $meja->qr_token) }}" id="form-pesan">
                    @csrf
                    <div id="isi-pesanan" class="mb-3"></div>

                    <div class="mb-2">
                        <label class="form-label small mb-1" for="nama_pelanggan">Nama Anda</label>
                        <input type="text" class="form-control" id="nama_pelanggan" name="nama_pelanggan" maxlength="50" required
                            autocomplete="given-name" value="{{ old('nama_pelanggan') }}" placeholder="Supaya pelayan bisa memanggil Anda">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small mb-1" for="catatan">Catatan untuk kedai (opsional)</label>
                        <input type="text" class="form-control" id="catatan" name="catatan" maxlength="255" value="{{ old('catatan') }}">
                    </div>

                    <div class="small text-muted mb-2">
                        Harga belum termasuk pajak/service bila ada. Pesanan dikonfirmasi kasir, lalu dibayar
                        {{ $kedai->qris_image ? 'di kasir atau lewat QRIS.' : 'di kasir.' }}
                    </div>
                    <div class="bilah">
                        <div class="container" style="max-width: 720px">
                            <button type="submit" class="btn btn-aksen w-100 py-2 fw-semibold" id="kirim">
                                Kirim pesanan · <span id="lembar-total">Rp0</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    const KUNCI = 'pesanin-meja-{{ $meja->qr_token }}';
    const rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const kartu = Array.from(document.querySelectorAll('.menu-item'));
    const infoMenu = Object.fromEntries(kartu.map((k) => [k.dataset.id, { nama: k.dataset.nama, harga: Number(k.dataset.harga) }]));

    // Filter kategori
    document.querySelectorAll('[data-kategori]').forEach((tombol) => {
        if (!tombol.matches('button')) return;
        tombol.addEventListener('click', () => {
            document.querySelectorAll('.kategori .btn').forEach((b) => b.classList.toggle('active', b === tombol));
            const kat = tombol.dataset.kategori;
            kartu.forEach((k) => {
                k.classList.toggle('d-none', Boolean(kat) && !k.dataset.kategori.split(',').includes(kat));
                k.classList.toggle('d-flex', !kat || k.dataset.kategori.split(',').includes(kat));
            });
        });
    });

    const bilah = document.getElementById('bilah');
    if (!bilah) return;

    // Keranjang disimpan di HP tamu sampai pesanan terkirim.
    let keranjang = {};
    try { keranjang = JSON.parse(localStorage.getItem(KUNCI) || '{}'); } catch (e) { keranjang = {}; }
    Object.keys(keranjang).forEach((id) => { if (!infoMenu[id] || !document.querySelector(`[data-stepper="${id}"]`)) delete keranjang[id]; });

    const lembar = document.getElementById('lembar');
    const isi = document.getElementById('isi-pesanan');
    const form = document.getElementById('form-pesan');

    function simpan() { localStorage.setItem(KUNCI, JSON.stringify(keranjang)); }

    function ubah(id, selisih) {
        const item = keranjang[id] || { qty: 0, catatan: '' };
        item.qty = Math.max(0, Math.min(50, item.qty + selisih));
        if (item.qty === 0) delete keranjang[id]; else keranjang[id] = item;
        simpan();
        render();
    }

    function render() {
        let jumlah = 0, total = 0;
        document.querySelectorAll('[data-stepper]').forEach((s) => {
            s.querySelector('.n').textContent = keranjang[s.dataset.stepper]?.qty || 0;
        });

        isi.innerHTML = '';
        Object.entries(keranjang).forEach(([id, item]) => {
            const menu = infoMenu[id];
            jumlah += item.qty;
            total += item.qty * menu.harga;

            const baris = document.createElement('div');
            baris.className = 'bg-white rounded-3 p-2 mb-2';
            baris.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <div><div class="fw-semibold"></div><div class="small text-muted"></div></div>
                    <span class="stepper">
                        <button type="button" class="btn btn-outline-secondary" data-aksi="-1" aria-label="Kurangi">−</button>
                        <span class="n"></span>
                        <button type="button" class="btn btn-aksen" data-aksi="1" aria-label="Tambah">+</button>
                    </span>
                </div>
                <input type="text" class="form-control form-control-sm mt-2" maxlength="150" placeholder="Catatan, mis. tidak pedas">`;
            baris.querySelector('.fw-semibold').textContent = menu.nama;
            baris.querySelector('.small').textContent = rupiah(menu.harga * item.qty);
            baris.querySelector('.n').textContent = item.qty;
            const catatan = baris.querySelector('input');
            catatan.value = item.catatan || '';
            catatan.addEventListener('input', () => { item.catatan = catatan.value; simpan(); });
            baris.querySelectorAll('[data-aksi]').forEach((b) => b.addEventListener('click', () => ubah(id, Number(b.dataset.aksi))));
            isi.appendChild(baris);
        });

        if (!jumlah) {
            isi.innerHTML = '<p class="text-muted text-center py-4">Belum ada menu dipilih.</p>';
            lembar.classList.remove('buka');
        }

        bilah.classList.toggle('d-none', !jumlah);
        document.getElementById('bilah-jumlah').textContent = jumlah;
        document.getElementById('bilah-total').textContent = rupiah(total);
        document.getElementById('lembar-total').textContent = rupiah(total);
    }

    document.querySelectorAll('[data-stepper]').forEach((s) => {
        s.querySelector('[data-tambah]').addEventListener('click', () => ubah(s.dataset.stepper, 1));
        s.querySelector('[data-kurang]').addEventListener('click', () => ubah(s.dataset.stepper, -1));
    });

    document.getElementById('buka-lembar').addEventListener('click', () => { lembar.classList.add('buka'); window.scrollTo(0, 0); });
    document.getElementById('tutup-lembar').addEventListener('click', () => lembar.classList.remove('buka'));

    form.addEventListener('submit', (e) => {
        form.querySelectorAll('input[name^="items["]').forEach((el) => el.remove());
        const entri = Object.entries(keranjang);
        if (!entri.length) { e.preventDefault(); return; }
        entri.forEach(([id, item], i) => {
            [['menu_id', id], ['qty', item.qty], ['catatan', item.catatan || '']].forEach(([kunci, nilai]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `items[${i}][${kunci}]`;
                input.value = nilai;
                form.appendChild(input);
            });
        });
        document.getElementById('kirim').disabled = true;
    });

    render();
    @if ($errors->any() || old('nama_pelanggan'))
        if (Object.keys(keranjang).length) lembar.classList.add('buka');
    @endif
})();
</script>
@endpush
