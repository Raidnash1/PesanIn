@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
@endphp
<x-guest-layout>
    <div class="container py-4">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Invoice</h4>
                <p class="card-description mb-1">Kode transaksi: <strong>{{ $transaksi->kode }}</strong></p>
                <p class="card-description">
                    {{ $transaksi->nama_tampil }} &middot; {{ $transaksi->jenis_label }}@if ($transaksi->meja) · Meja {{ $transaksi->meja->name }}@endif
                    &middot; {{ $transaksi->created_at->format('d-m-Y H:i') }}<br>
                    Status: <strong>{{ $transaksi->status_bayar_label }}</strong>
                    @if ($transaksi->dibayar_at) ({{ $transaksi->dibayar_at->format('d-m-Y H:i') }})@endif
                </p>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Menu</th>
                                <th>Jumlah</th>
                                <th class="text-end">Harga</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transaksi->items as $item)
                                <tr>
                                    <td>{{ $item->nama_menu }}</td>
                                    <td>{{ $item->qty }}</td>
                                    <td class="text-end">{{ $rp($item->subtotal) }}</td>
                                    <td>{{ $item->status_label }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="2">Subtotal</td><td class="text-end">{{ $rp($transaksi->subtotal) }}</td><td></td></tr>
                            @if ($transaksi->diskon)
                                <tr><td colspan="2">Diskon</td><td class="text-end">-{{ $rp($transaksi->diskon) }}</td><td></td></tr>
                            @endif
                            @if ($transaksi->service)
                                <tr><td colspan="2">Service</td><td class="text-end">{{ $rp($transaksi->service) }}</td><td></td></tr>
                            @endif
                            @if ($transaksi->pajak)
                                <tr><td colspan="2">Pajak</td><td class="text-end">{{ $rp($transaksi->pajak) }}</td><td></td></tr>
                            @endif
                            <tr><th colspan="2">Total</th><th class="text-end">{{ $rp($transaksi->total) }}</th><th></th></tr>
                            @foreach ($transaksi->pembayarans as $bayar)
                                <tr><td colspan="2">Dibayar ({{ $bayar->metode_label }})</td><td class="text-end">{{ $rp($bayar->jumlah) }}</td><td></td></tr>
                            @endforeach
                        </tfoot>
                    </table>
                </div>

                @if ($transaksi->status === 'aktif')
                    <a href="{{ route('pembayaran', $transaksi->kode) }}" class="btn btn-warning">Cara bayar</a>
                @endif
                <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Riwayat transaksi</a>
            </div>
        </div>
    </div>
</x-guest-layout>
