@extends('layouts.backend.master')

@section('title', 'Tagihan ' . $transaksi->kode . ' — PesanIn')
@section('content')

@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $bisaDiubah = $transaksi->bisaDiubah();
    $bisaHapusItem = $bisaDiubah && $transaksi->dibayar == 0;
    $labelBayar = $transaksi->status === 'batal'
        ? 'pi-label-merah'
        : (['belum' => 'pi-label-kuning', 'sebagian' => 'pi-label-biru', 'lunas' => 'pi-label-hijau'][$transaksi->status_bayar] ?? '');
    $labelItem = ['menunggu' => 'pi-label-kuning', 'dimasak' => 'pi-label-biru', 'selesai' => 'pi-label-hijau', 'batal' => 'pi-label-merah'];
@endphp

<style>
    .pi-uang-cepat { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
    .pi-uang-cepat .btn { padding-left: .25rem; padding-right: .25rem; }
    .tabel-item td, .tabel-item th { padding-left: 0; }
</style>

<div class="container-fluid">
    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <x-spanduk gambar="struk" :ringkas="true" :judul="$transaksi->kode">
        <x-slot name="info">
            <span class="pi-label {{ $labelBayar }}">{{ $transaksi->status_bayar_label }}</span>
            <span class="pi-label">{{ $transaksi->jenis_label }}</span>
            @if ($transaksi->meja)<span class="pi-label">Meja {{ $transaksi->meja->name }}</span>@endif
            <span class="pi-label">{{ $transaksi->nama_tampil }}</span>
            @if ($transaksi->sumber === 'pelanggan')<span class="pi-label">Pesan mandiri</span>@endif
            @if ($transaksi->sumber === 'qr')<span class="pi-label">Pesan lewat QR meja</span>@endif
        </x-slot>
        <a href="{{ route('kasir.index') }}" class="btn btn-light">Kembali ke Kasir</a>
        @if ($bisaDiubah)
            <a href="{{ route('kasir.index', ['tambah' => $transaksi->kode]) }}" class="btn btn-light">Tambah Item</a>
        @endif
        <a href="{{ route('dapur.cetak', [$transaksi->kode, 'cetak' => 1]) }}" target="_blank" class="btn btn-light">Tiket Dapur</a>
        <a href="{{ route('kasir.struk', [$transaksi->kode, 'cetak' => 1]) }}" target="_blank" class="btn btn-light">
            {{ $transaksi->status_bayar === 'lunas' ? 'Cetak Struk' : 'Cetak Bill' }}
        </a>
    </x-spanduk>

    @php $jumlahMenunggu = $transaksi->items->where('status', 'menunggu')->count(); @endphp
    @if ($bisaDiubah && $jumlahMenunggu > 0)
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>
                <strong>{{ $jumlahMenunggu }} item belum dikirim ke dapur.</strong>
                Terima sekarang (bayar belakangan), atau terima pembayaran dulu: item otomatis masuk dapur saat lunas.
            </span>
            <form action="{{ route('kasir.terima', $transaksi->kode) }}" method="POST" class="m-0">
                @csrf
                <button class="btn btn-primary btn-sm">Terima &amp; kirim ke dapur</button>
            </form>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header pb-0"><h5>Rincian</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table tabel-item mb-2">
                            <thead>
                                <tr>
                                    <th>Menu</th>
                                    <th class="text-center">Jml</th>
                                    <th class="text-end d-none d-sm-table-cell">Harga</th>
                                    <th class="text-end">Subtotal</th>
                                    <th class="text-center">Status</th>
                                    @if ($bisaHapusItem)<th><span class="sr-only">Hapus</span></th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($transaksi->items as $item)
                                    <tr class="{{ $item->status === 'batal' ? 'text-muted text-decoration-line-through' : '' }}">
                                        <td>
                                            {{ $item->nama_menu }}
                                            @if ($item->catatan)<br><small class="text-muted">“{{ $item->catatan }}”</small>@endif
                                        </td>
                                        <td class="text-center">{{ $item->qty }}</td>
                                        <td class="text-end d-none d-sm-table-cell">{{ $rp($item->harga) }}</td>
                                        <td class="text-end">{{ $rp($item->subtotal) }}</td>
                                        <td class="text-center"><span class="pi-label {{ $labelItem[$item->status] ?? '' }}">{{ $item->status_label }}</span></td>
                                        @if ($bisaHapusItem)
                                            <td class="text-end pr-0">
                                                <form action="{{ route('kasir.item.destroy', [$transaksi->kode, $item->id]) }}" method="POST" class="m-0"
                                                    onsubmit="return confirm('Hapus {{ $item->nama_menu }} dari tagihan?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-sm btn-outline-danger btn-ikon" title="Hapus item" aria-label="Hapus {{ $item->nama_menu }}">×</button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-muted">Belum ada item.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="row justify-content-end">
                        <div class="col-md-7">
                            <table class="pi-ringkasan">
                                <tr><td>Subtotal</td><td>{{ $rp($transaksi->subtotal) }}</td></tr>
                                @if ($transaksi->diskon > 0)
                                    <tr>
                                        <td>Diskon{{ $transaksi->diskon_tipe === 'persen' ? ' ' . (float) $transaksi->diskon_nilai . '%' : '' }}</td>
                                        <td>-{{ $rp($transaksi->diskon) }}</td>
                                    </tr>
                                @endif
                                @if ($transaksi->service > 0)
                                    <tr><td>Service {{ (float) $transaksi->service_persen }}%</td><td>{{ $rp($transaksi->service) }}</td></tr>
                                @endif
                                @if ($transaksi->pajak > 0)
                                    <tr><td>Pajak {{ (float) $transaksi->pajak_persen }}%</td><td>{{ $rp($transaksi->pajak) }}</td></tr>
                                @endif
                                <tr class="pi-jumlah"><td>Total</td><td>{{ $rp($transaksi->total) }}</td></tr>
                                @if ($transaksi->dibayar > 0)
                                    <tr><td>Sudah dibayar</td><td>{{ $rp($transaksi->dibayar) }}</td></tr>
                                    <tr class="fw-bold"><td>Sisa</td><td>{{ $rp($transaksi->sisa) }}</td></tr>
                                @endif
                            </table>
                        </div>
                    </div>

                    @if ($bisaDiubah)
                        <form action="{{ route('kasir.diskon', $transaksi->kode) }}" method="POST" class="mt-3">
                            @csrf
                            <div class="input-group input-group-sm" style="max-width: 340px">
                                <div class="input-group-prepend"><span class="input-group-text">Diskon</span></div>
                                <select name="diskon_tipe" class="form-control" style="max-width: 70px" aria-label="Jenis diskon">
                                    <option value="nominal" @selected($transaksi->diskon_tipe !== 'persen')>Rp</option>
                                    <option value="persen" @selected($transaksi->diskon_tipe === 'persen')>%</option>
                                </select>
                                <input type="number" name="diskon_nilai" min="0" step="any" class="form-control" aria-label="Nilai diskon"
                                    value="{{ $transaksi->diskon_tipe ? (float) $transaksi->diskon_nilai : '' }}" placeholder="0">
                                <div class="input-group-append"><button class="btn btn-light">Simpan</button></div>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            @if ($transaksi->pembayarans->isNotEmpty())
                <div class="card">
                    <div class="card-header pb-0"><h5>Pembayaran</h5></div>
                    <div class="card-body">
                        <table class="pi-ringkasan">
                            @foreach ($transaksi->pembayarans as $bayar)
                                <tr>
                                    <td>
                                        {{ $bayar->metode_label }} <small class="text-muted">{{ $bayar->created_at->format('d-m-Y H:i') }}</small>
                                        @if ($bayar->catatan)<br><small class="text-muted">{{ $bayar->catatan }}</small>@endif
                                    </td>
                                    <td>
                                        {{ $rp($bayar->jumlah) }}
                                        @if ($bayar->kembalian > 0)
                                            <br><small class="text-muted">Diterima {{ $rp($bayar->diterima) }}, kembali {{ $rp($bayar->kembalian) }}</small>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                </div>
            @endif

            @if ($bisaHapusItem)
                <form action="{{ route('kasir.batal', $transaksi->kode) }}" method="POST" class="mb-4"
                    onsubmit="return confirm('Batalkan tagihan {{ $transaksi->kode }}?')">
                    @csrf
                    <button class="btn btn-link text-danger px-0">Batalkan tagihan ini</button>
                </form>
            @endif
        </div>

        <div class="col-lg-5">
            @if ($bisaDiubah && $transaksi->total > 0 && $wajibShift && ! $shift)
                <div class="card border-warning">
                    <div class="card-body text-center pt-4">
                        <p class="mb-3">Buka shift dulu sebelum menerima pembayaran.</p>
                        <a href="{{ route('shift.index') }}" class="btn btn-primary">Buka Shift</a>
                    </div>
                </div>
            @elseif ($bisaDiubah && $transaksi->total > 0)
                <div class="card">
                    <div class="card-header pb-0"><h5>Terima Pembayaran</h5></div>
                    <div class="card-body">
                        <div class="pi-layar mb-3">
                            <span class="teks">{{ $transaksi->dibayar > 0 ? 'Sisa tagihan' : 'Harus dibayar' }}</span>
                            <span class="angka">{{ $rp($transaksi->sisa) }}</span>
                        </div>

                        <form action="{{ route('kasir.bayar', $transaksi->kode) }}" method="POST" id="form-bayar">
                            @csrf
                            <div class="pi-pilihan-2 mb-3" role="radiogroup" aria-label="Metode pembayaran">
                                @foreach (\App\Models\Transaksi::METODE as $nilai => $label)
                                    <input type="radio" class="btn-check" name="metode" id="metode-{{ $nilai }}" value="{{ $nilai }}"
                                        @checked(old('metode', 'tunai') === $nilai)>
                                    <label class="btn btn-light" for="metode-{{ $nilai }}">{{ $label }}</label>
                                @endforeach
                            </div>

                            @if ($kedai->qris_image)
                                <div id="qris-kedai" class="text-center mb-3" style="display:none">
                                    <img src="{{ url($kedai->qris_image) }}" alt="QRIS" class="img-fluid" style="max-width: 220px">
                                    <div class="small text-muted">Tunjukkan ke pelanggan, lalu cek uang masuk sebelum konfirmasi.</div>
                                </div>
                            @endif

                            <label class="form-label" for="jumlah">Jumlah dibayar</label>
                            <input type="number" name="jumlah" id="jumlah" class="form-control form-control-lg mb-1"
                                min="1" max="{{ $transaksi->sisa }}" value="{{ old('jumlah', $transaksi->sisa) }}" required>
                            <small class="text-muted d-block mb-3">Isi lebih kecil dari sisa untuk membayar sebagian (split bill / campur metode).</small>

                            <div id="bagian-tunai">
                                <label class="form-label" for="diterima">Uang diterima</label>
                                <input type="number" name="diterima" id="diterima" class="form-control form-control-lg mb-2" min="0"
                                    value="{{ old('diterima') }}" placeholder="{{ $transaksi->sisa }}">
                                <div class="pi-uang-cepat mb-3" id="uang-cepat"></div>
                                <div class="d-flex justify-content-between align-items-baseline mb-3">
                                    <span>Kembalian</span>
                                    <strong class="fs-4 uang" id="kembalian">Rp0</strong>
                                </div>
                            </div>

                            <div id="bagian-referensi" style="display:none">
                                <input type="text" name="catatan" class="form-control mb-3" maxlength="100" aria-label="Nomor referensi"
                                    placeholder="No. referensi / 4 digit kartu (opsional)">
                            </div>

                            <button type="submit" class="btn btn-success btn-lg w-100">Terima Pembayaran</button>
                        </form>
                    </div>
                </div>
            @elseif ($transaksi->status_bayar === 'lunas')
                <div class="card">
                    <div class="card-body text-center pt-4">
                        <span class="pi-label pi-label-hijau mb-2">Lunas</span>
                        <p class="mb-1 mt-2">Total <span class="uang">{{ $rp($transaksi->total) }}</span></p>
                        @if ($transaksi->kembalian > 0)
                            <div class="pi-layar my-3 text-left"><span class="teks">Kembalian</span><span class="angka">{{ $rp($transaksi->kembalian) }}</span></div>
                        @endif
                        <div class="pi-pilihan-2 mt-3">
                            <a href="{{ route('kasir.struk', [$transaksi->kode, 'cetak' => 1]) }}" target="_blank" class="btn btn-light">Cetak Struk</a>
                            <a href="{{ route('kasir.index') }}" class="btn btn-primary">Transaksi Baru</a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('form-bayar');
    if (!form) return;

    const jumlah = document.getElementById('jumlah');
    const diterima = document.getElementById('diterima');
    const kembalian = document.getElementById('kembalian');
    const uangCepat = document.getElementById('uang-cepat');
    const qris = document.getElementById('qris-kedai');
    const rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');

    function metode() {
        return form.querySelector('input[name="metode"]:checked').value;
    }

    function hitungKembalian() {
        const bayar = Number(jumlah.value) || 0;
        const uang = Number(diterima.value) || bayar;
        kembalian.textContent = rupiah(Math.max(0, uang - bayar));
    }

    function isiUangCepat() {
        const bayar = Number(jumlah.value) || 0;
        const pilihan = new Set([bayar]);
        [5000, 10000, 20000, 50000, 100000].forEach((pecahan) => pilihan.add(Math.ceil(bayar / pecahan) * pecahan));
        pilihan.add(100000 * Math.max(1, Math.ceil(bayar / 100000)));
        uangCepat.innerHTML = '';
        Array.from(pilihan).filter((n) => n >= bayar && n > 0).sort((a, b) => a - b).slice(0, 5).forEach((n) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-sm btn-light uang';
            b.textContent = n === bayar ? 'Uang pas' : rupiah(n);
            b.addEventListener('click', () => { diterima.value = n; hitungKembalian(); });
            uangCepat.appendChild(b);
        });
    }

    function aturMetode() {
        const tunai = metode() === 'tunai';
        document.getElementById('bagian-tunai').style.display = tunai ? '' : 'none';
        document.getElementById('bagian-referensi').style.display = tunai ? 'none' : '';
        if (qris) qris.style.display = metode() === 'qris' ? '' : 'none';
        if (!tunai) diterima.value = '';
    }

    form.querySelectorAll('input[name="metode"]').forEach((r) => r.addEventListener('change', aturMetode));
    jumlah.addEventListener('input', () => { isiUangCepat(); hitungKembalian(); });
    diterima.addEventListener('input', hitungKembalian);

    form.addEventListener('submit', (e) => {
        if (metode() === 'tunai' && diterima.value && Number(diterima.value) < Number(jumlah.value)) {
            e.preventDefault();
            alert('Uang diterima kurang dari jumlah yang dibayar.');
        }
    });

    aturMetode();
    isiUangCepat();
    hitungKembalian();
})();
</script>
@endpush
