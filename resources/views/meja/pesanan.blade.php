@extends('layouts.meja')

@section('title', 'Pesanan ' . $transaksi->kode)

@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $items = $transaksi->items->where('status', '!=', 'batal');
    $adaMenunggu = $items->contains('status', 'menunggu');
    $semuaSelesai = $items->isNotEmpty() && $items->every(fn ($i) => $i->status === 'selesai');
    $lunas = $transaksi->status_bayar === 'lunas';
    $warna = ['menunggu' => 'secondary', 'antri' => 'warning', 'dimasak' => 'primary', 'selesai' => 'success', 'batal' => 'dark'];
    $label = ['menunggu' => 'Menunggu kasir', 'antri' => 'Antri di dapur', 'dimasak' => 'Sedang dimasak', 'selesai' => 'Siap disajikan', 'batal' => 'Dibatalkan'];
@endphp

@section('content')
    <div class="card border-0 mb-3">
        <div class="card-body text-center">
            <div class="small text-muted">Kode pesanan</div>
            <div class="fs-3 fw-bold" style="letter-spacing: 2px">{{ $transaksi->kode }}</div>
            <div class="mt-1">
                @if ($transaksi->status === 'batal')
                    <span class="badge bg-dark">Pesanan dibatalkan</span>
                @elseif ($lunas)
                    <span class="badge bg-success">Lunas</span>
                @else
                    <span class="badge bg-warning text-dark">{{ $transaksi->status_bayar_label }}</span>
                @endif
            </div>
            @if ($transaksi->status !== 'batal')
                <p class="small text-muted mt-2 mb-0">
                    @if ($adaMenunggu)
                        Pesanan sudah masuk ke kasir dan sedang dicek sebelum dikirim ke dapur.
                    @elseif ($semuaSelesai)
                        Pesanan Anda siap. Selamat menikmati!
                    @else
                        Pesanan sedang disiapkan dapur.
                    @endif
                </p>
            @endif
        </div>
    </div>

    <div class="card border-0 mb-3">
        <ul class="list-group list-group-flush">
            @foreach ($transaksi->items as $item)
                <li class="list-group-item d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-semibold {{ $item->status === 'batal' ? 'text-decoration-line-through text-muted' : '' }}">
                            {{ $item->qty }}× {{ $item->nama_menu }}
                        </div>
                        @if ($item->catatan)<div class="small text-muted">“{{ $item->catatan }}”</div>@endif
                        <span class="badge bg-{{ $warna[$item->status] ?? 'secondary' }}">{{ $label[$item->status] ?? $item->status }}</span>
                    </div>
                    <span>{{ $rp($item->subtotal) }}</span>
                </li>
            @endforeach
        </ul>
        <div class="card-body">
            <div class="d-flex justify-content-between"><span>Subtotal</span><span>{{ $rp($transaksi->subtotal) }}</span></div>
            @if ($transaksi->diskon > 0)
                <div class="d-flex justify-content-between"><span>Diskon</span><span>-{{ $rp($transaksi->diskon) }}</span></div>
            @endif
            @if ($transaksi->service > 0)
                <div class="d-flex justify-content-between"><span>Service {{ (float) $transaksi->service_persen }}%</span><span>{{ $rp($transaksi->service) }}</span></div>
            @endif
            @if ($transaksi->pajak > 0)
                <div class="d-flex justify-content-between"><span>Pajak {{ (float) $transaksi->pajak_persen }}%</span><span>{{ $rp($transaksi->pajak) }}</span></div>
            @endif
            <div class="d-flex justify-content-between fw-bold fs-5 mt-1"><span>Total</span><span>{{ $rp($transaksi->total) }}</span></div>
            @if ($transaksi->dibayar > 0 && ! $lunas)
                <div class="d-flex justify-content-between text-muted"><span>Sisa</span><span>{{ $rp($transaksi->sisa) }}</span></div>
            @endif
        </div>
    </div>

    @if ($transaksi->status === 'aktif' && ! $lunas)
        <div class="card border-0 mb-3">
            <div class="card-body">
                <h6>Cara bayar</h6>
                <p class="small mb-2">Datang ke kasir dan sebutkan kode <strong>{{ $transaksi->kode }}</strong> atau Meja {{ $meja->name }}.</p>
                @if ($kedai->qris_image)
                    <p class="small mb-2">Atau scan QRIS di bawah, bayar <strong>{{ $rp($transaksi->sisa) }}</strong>, lalu tunjukkan bukti bayar ke kasir.</p>
                    <div class="text-center"><img src="{{ url($kedai->qris_image) }}" alt="QRIS {{ $kedai->nama_user }}" class="img-fluid" style="max-width: 240px"></div>
                @endif
            </div>
        </div>
    @endif

    <div class="d-grid gap-2 mb-4">
        @if ($kedai->qr_order_aktif && $transaksi->status === 'aktif' && ! $lunas)
            <a href="{{ route('meja.menu', $meja->qr_token) }}" class="btn btn-aksen">Tambah pesanan</a>
        @else
            <a href="{{ route('meja.menu', $meja->qr_token) }}" class="btn btn-outline-secondary">Kembali ke menu</a>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    @if (session('success'))
        localStorage.removeItem('pesanin-meja-{{ $meja->qr_token }}');
    @endif
    @if ($transaksi->status !== 'batal' && ($transaksi->status === 'aktif' || ! $semuaSelesai))
        // Status pesanan diperbarui otomatis.
        setTimeout(() => location.reload(), 15000);
    @endif
</script>
@endpush
