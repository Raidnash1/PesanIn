@extends('layouts.backend.master')

@section('title', 'Denah Meja — PesanIn')
@section('content')

@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
@endphp

<style>
    .denah { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 12px; }
    .page-body .denah a.meja { color: var(--pi-tinta); }
    .denah .meja { border: 2px dashed var(--pi-garis); border-radius: 12px; padding: 12px; background: #fff; color: inherit; text-decoration: none; display: block; min-height: 112px; }
    .denah .meja:hover { border-color: #a9a49a; text-decoration: none; }
    .denah .meja:focus-visible { outline: 2px solid var(--pi-tinta); outline-offset: 2px; }
    .denah .meja.terisi { border: 2px solid var(--pi-tinta); }
    .denah .meja.baru { border-color: var(--pi-kuning-tua); background: var(--pi-kuning-muda); }
    .denah .nama { font-size: 20px; font-weight: 700; }
    .legenda span { display: inline-block; width: 12px; height: 12px; border-radius: 3px; vertical-align: middle; margin: 0 4px 0 12px; border: 2px solid; }
</style>

<div class="container-fluid">
    <x-spanduk gambar="meja" judul="Denah Meja"
        teks="Lihat meja mana yang kosong dan mana yang masih punya tagihan. Ketuk meja untuk membuka tagihannya.">
        <a href="{{ route('kasir.index') }}" class="btn btn-primary">Transaksi Baru</a>
    </x-spanduk>

    <div class="card">
        <div class="card-header pb-0 d-flex flex-wrap justify-content-between align-items-center">
            <h5 class="mb-2">Semua Meja</h5>
            <div class="small legenda mb-2">
                <span style="border: 2px dashed var(--pi-garis)"></span>Kosong
                <span style="border-color: var(--pi-tinta)"></span>Terisi
                <span style="border-color: var(--pi-kuning-tua); background: var(--pi-kuning-muda)"></span>Menunggu diterima
            </div>
        </div>
        <div class="card-body">
            <div class="denah">
                @forelse ($meja as $m)
                    @php
                        $daftar = $tagihan->get($m->id, collect());
                        $items = $daftar->flatMap->items;
                        $menunggu = $items->where('status', 'menunggu')->count();
                        $diDapur = $items->whereIn('status', ['antri', 'dimasak'])->count();
                        $siap = $items->where('status', 'selesai')->count();
                        $kelas = $daftar->isEmpty() ? '' : ($menunggu > 0 ? 'terisi baru' : 'terisi');
                        $tujuan = $daftar->isEmpty()
                            ? route('kasir.index', ['meja' => $m->id])
                            : route('kasir.show', $daftar->first()->kode);
                    @endphp
                    <a href="{{ $tujuan }}" class="meja {{ $kelas }}">
                        <div class="d-flex justify-content-between">
                            <span class="nama">{{ $m->name }}</span>
                            <small class="text-muted">{{ $m->guest_number }} org</small>
                        </div>
                        @if ($daftar->isEmpty())
                            <div class="text-muted small mt-2">Kosong. Ketuk untuk pesanan baru.</div>
                        @else
                            @foreach ($daftar as $t)
                                <div class="small mt-2">
                                    <strong>{{ $t->nama_tampil }}</strong> · {{ $t->kode }}<br>
                                    <span class="uang">{{ $rp($t->total) }}</span> · {{ $t->status_bayar_label }}
                                </div>
                            @endforeach
                            <div class="mt-2">
                                @if ($menunggu)<span class="pi-label pi-label-kuning">{{ $menunggu }} menunggu kasir</span>@endif
                                @if ($diDapur)<span class="pi-label pi-label-biru">{{ $diDapur }} di dapur</span>@endif
                                @if ($siap)<span class="pi-label pi-label-hijau">{{ $siap }} siap</span>@endif
                            </div>
                        @endif
                    </a>
                @empty
                    <p class="text-muted">Belum ada meja. <a href="{{ route('admin.tables.create') }}">Tambah meja</a></p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Denah diperbarui otomatis tiap 30 detik.
    setTimeout(() => location.reload(), 30000);
</script>
@endpush
@endsection
