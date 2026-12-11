@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
@endphp
<x-guest-layout>
    <div class="container py-4">
        <div class="row g-4">
            <div class="col-lg-7">
                <h3 class="mb-1">Pembayaran</h3>
                <p class="text-muted">Sebutkan kode ini ke kasir saat membayar:</p>
                <div class="border rounded p-3 mb-4 text-center bg-light">
                    <div class="fs-2 fw-bold" style="letter-spacing: 2px">{{ $transaksi->kode }}</div>
                    <small class="text-muted">
                        {{ $transaksi->jenis_label }}@if ($transaksi->meja) · Meja {{ $transaksi->meja->name }}@endif
                    </small>
                </div>

                <h5>Rincian Pesanan</h5>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Menu</th>
                                <th>Banyak</th>
                                <th class="text-end">Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transaksi->items as $item)
                                <tr>
                                    <td>{{ $item->nama_menu }}</td>
                                    <td>{{ $item->qty }}</td>
                                    <td class="text-end">{{ $rp($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            @if ($transaksi->diskon || $transaksi->service || $transaksi->pajak)
                                <tr><td colspan="2">Subtotal</td><td class="text-end">{{ $rp($transaksi->subtotal) }}</td></tr>
                            @endif
                            @if ($transaksi->diskon)
                                <tr><td colspan="2">Diskon</td><td class="text-end">-{{ $rp($transaksi->diskon) }}</td></tr>
                            @endif
                            @if ($transaksi->service)
                                <tr><td colspan="2">Service {{ (float) $transaksi->service_persen }}%</td><td class="text-end">{{ $rp($transaksi->service) }}</td></tr>
                            @endif
                            @if ($transaksi->pajak)
                                <tr><td colspan="2">Pajak {{ (float) $transaksi->pajak_persen }}%</td><td class="text-end">{{ $rp($transaksi->pajak) }}</td></tr>
                            @endif
                            <tr>
                                <th colspan="2">Total yang harus dibayar</th>
                                <th class="text-end">{{ $rp($transaksi->sisa) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="col-lg-5">
                @if ($kedai && $kedai->qris_image)
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <h5 class="card-title">Bayar dengan QRIS</h5>
                            <img src="{{ url($kedai->qris_image) }}" alt="QRIS {{ $kedai->nama_user }}"
                                class="img-fluid my-2" style="max-width: 280px">
                            <ol class="text-start small mb-0">
                                <li>Scan dengan aplikasi bank atau e-wallet apa pun.</li>
                                <li>Masukkan nominal <strong>{{ $rp($transaksi->sisa) }}</strong>.</li>
                                <li>Tunjukkan bukti bayar dan kode <strong>{{ $transaksi->kode }}</strong> ke kasir.</li>
                            </ol>
                        </div>
                    </div>
                @endif

                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Bayar di kasir</h5>
                        <p class="mb-0 small">Datang ke kasir, sebutkan kode <strong>{{ $transaksi->kode }}</strong>, lalu bayar
                            <strong>{{ $rp($transaksi->sisa) }}</strong> (tunai, kartu, atau transfer).</p>
                    </div>
                </div>

                <div class="alert alert-warning small mb-0">
                    Pesanan mulai dibuat setelah kasir mencatat pembayaran. Halaman ini akan
                    berpindah otomatis ke invoice setelah pembayaran diterima.
                </div>
            </div>
        </div>
    </div>

    <script>
        // Muat ulang berkala; begitu kasir mencatat pembayaran, server mengarahkan ke invoice.
        setTimeout(function () { window.location.reload(); }, 15000);
    </script>
</x-guest-layout>
