<x-guest-layout>
<section class="py-5 my-5">
    <div class="container py-5 my-5">
        <h1 class="mt-5 mb-3 text-center">Berlangganan</h1>
        @if ($langgananSaya)
            <div class="alert alert-{{ ['1' => 'warning', '2' => 'success', '3' => 'danger'][(string) $langgananSaya->status] ?? 'secondary' }}">
                Langganan Anda ({{ $langgananSaya->kode }}, {{ $langgananSaya->paket->nama_paket ?? '-' }}):
                <strong>{{ $langgananSaya->status_label }}</strong>
                @if ((string) $langgananSaya->status === '2' && $langgananSaya->end_date)
                    sampai {{ $langgananSaya->end_date->format('d-m-Y') }}.
                @endif
                @if ($langgananSaya->catatan)
                    <br><small>{{ $langgananSaya->catatan }}</small>
                @endif
                @if ($langgananSaya->menungguPembayaran())
                    <a href="{{ route('langganan.bayar', $langgananSaya) }}" class="alert-link ms-2">Lanjutkan pembayaran</a>
                @endif
            </div>
        @endif
        <div class="row">
            @foreach($paketLangganan as $paket)
                <div class="col-sm-6 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">{{ $paket->nama_paket }}</h5>
                            <p class="card-text">{{ $paket->description }}</p>
                            <p class="card-text">Rp{{ number_format($paket->price, 0, ',', '.') }}</p>
                            <form action="{{ route('langganan.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="id_paketLangganan" value="{{ $paket->id }}">
                                @if($paket->id == 1)
                                <button type="submit" class="btn btn-primary">Berlangganan</button>
                                @else
                                <button disabled class="btn btn-secondary">Berlangganan</button>
                                @endif
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach

        </div>
    </div>

    <!-- --------------------------- Footer Section ---------------------------- -->
</section>
</x-guest-layout>


