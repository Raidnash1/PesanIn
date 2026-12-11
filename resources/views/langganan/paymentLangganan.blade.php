@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $harga = $langganan->harga ?? (int) ($langganan->paket->price ?? 0);
@endphp
<x-guest-layout>
    <div class="container py-5 my-4">
        <div class="row g-4">
            <div class="col-lg-6">
                <h3 class="mb-1">Pembayaran Langganan</h3>
                <p class="text-muted">Cantumkan kode ini di berita transfer:</p>
                <div class="border rounded p-3 mb-4 text-center bg-light">
                    <div class="fs-2 fw-bold" style="letter-spacing: 2px">{{ $langganan->kode }}</div>
                </div>

                <table class="table">
                    <tr><td>Paket</td><td class="text-end">{{ $langganan->paket->nama_paket ?? '-' }}</td></tr>
                    <tr><td>Masa aktif</td><td class="text-end">1 bulan sejak dikonfirmasi</td></tr>
                    <tr class="fw-bold"><td>Total</td><td class="text-end">{{ $rp($harga) }}</td></tr>
                    <tr><td>Status</td><td class="text-end"><strong>{{ $langganan->status_label }}</strong></td></tr>
                </table>

                @if ($langganan->catatan)
                    <div class="alert alert-danger">{{ $langganan->catatan }}</div>
                @endif

                @if ($langganan->menungguPembayaran())
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Unggah bukti pembayaran</h5>
                            @if ($langganan->bukti_bayar)
                                <p class="small text-success mb-2">
                                    Bukti sudah terkirim dan menunggu konfirmasi admin PesanIn.
                                    <a href="{{ route('langganan.bukti.lihat', $langganan) }}" target="_blank">Lihat bukti</a>
                                </p>
                            @endif
                            <form action="{{ route('langganan.bukti', $langganan) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <input type="file" name="bukti" accept="image/*" class="form-control mb-2" required>
                                <button type="submit" class="btn btn-warning">
                                    {{ $langganan->bukti_bayar ? 'Ganti bukti' : 'Kirim bukti' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @elseif ((string) $langganan->status === '2')
                    <div class="alert alert-success">
                        Langganan aktif sampai {{ optional($langganan->end_date)->format('d-m-Y') }}.
                        <a href="{{ url('/admin') }}" class="alert-link">Buka dashboard kedai</a>
                    </div>
                @endif
            </div>

            <div class="col-lg-6">
                @if ($platform && ($platform->qris_image || $platform->info_pembayaran))
                    <div class="card">
                        <div class="card-body text-center">
                            <h5 class="card-title">Bayar ke PesanIn</h5>
                            @if ($platform->qris_image)
                                <img src="{{ url($platform->qris_image) }}" alt="QRIS PesanIn" class="img-fluid my-2" style="max-width: 260px">
                                <p class="small mb-2">Scan QRIS lalu masukkan nominal <strong>{{ $rp($harga) }}</strong>.</p>
                            @endif
                            @if ($platform->info_pembayaran)
                                <div class="text-start small border-top pt-2">{!! nl2br(e($platform->info_pembayaran)) !!}</div>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="alert alert-info">
                        Info rekening PesanIn belum tersedia. Silakan hubungi admin PesanIn untuk cara pembayaran,
                        lalu unggah bukti pembayarannya di halaman ini.
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-guest-layout>
