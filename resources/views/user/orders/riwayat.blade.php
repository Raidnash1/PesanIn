<x-guest-layout>
    <div class="container py-4">
        <h3 class="mb-3">Riwayat Transaksi</h3>

        @forelse ($transaksis as $transaksi)
            <div class="card mb-3">
                <div class="card-body d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <h6 class="mb-1">{{ $transaksi->kode }}</h6>
                        <small class="text-muted">
                            {{ $transaksi->created_at->format('d-m-Y H:i') }} &middot;
                            {{ $transaksi->items->pluck('nama_menu')->join(', ') }}
                        </small>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold">Rp{{ number_format($transaksi->total, 0, ',', '.') }}</div>
                        <small class="text-muted d-block">{{ $transaksi->status_bayar_label }}</small>
                        @if ($transaksi->status === 'aktif')
                            <a href="{{ route('pembayaran', $transaksi->kode) }}" class="btn btn-sm btn-warning mt-1">Bayar</a>
                        @else
                            <a href="{{ route('invoice', $transaksi->kode) }}" class="btn btn-sm btn-outline-secondary mt-1">Lihat invoice</a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <p>Belum ada transaksi. <a href="{{ route('menus.index') }}">Lihat menu</a></p>
        @endforelse
    </div>
</x-guest-layout>
