@extends('layouts.backend.master')

@section('title', 'Pesanan — PesanIn')
@section('content')

@push('datatable-styles')
<link rel="stylesheet" type="text/css" href="{{ url('cuba/assets/css/vendors/scrollbar.css') }}">
<link rel="stylesheet" type="text/css" href="{{ url('cuba/assets/css/vendors/datatables.css') }}">
<link rel="stylesheet" type="text/css" href="{{ url('cuba/assets/css/vendors/datatable-extension.css') }}">
@endpush

@php
    $judulHalaman = [
        'menunggu' => 'Menunggu Pembayaran',
        'antri' => 'Pesanan Antri',
        'dimasak' => 'Sedang Dimasak',
        'selesai' => 'Pesanan Selesai',
    ][$status ?? ''] ?? 'Daftar Pesanan';
@endphp

<div class="container-fluid">
<x-spanduk gambar="pesanan" :judul="$judulHalaman"
    teks="Semua item pesanan beserta status dapurnya. Ubah status dari sini kalau layar dapur sedang tidak dipakai." />

@if ($menungguBayar->isNotEmpty())
<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Tagihan Belum Lunas</h5>
                <p class="mb-0">Open bill dan pesanan pelanggan yang menunggu pembayaran. Proses pembayarannya di halaman kasir.</p>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Pelanggan / Meja</th>
                                <th>Pesanan</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($menungguBayar as $transaksi)
                                <tr>
                                    <td>
                                        <strong>{{ $transaksi->kode }}</strong><br>
                                        <small class="text-muted">{{ $transaksi->jenis_label }} &middot; {{ $transaksi->created_at->format('d-m H:i') }}</small>
                                    </td>
                                    <td>
                                        {{ $transaksi->nama_tampil }}
                                        @if ($transaksi->meja)<br><small class="text-muted">Meja {{ $transaksi->meja->name }}</small>@endif
                                    </td>
                                    <td>
                                        @foreach ($transaksi->items->where('status', '!=', 'batal') as $item)
                                            <div>{{ $item->qty }}x {{ $item->nama_menu }}</div>
                                        @endforeach
                                    </td>
                                    <td>
                                        <strong class="uang">Rp{{ number_format($transaksi->total, 0, ',', '.') }}</strong>
                                        @if ($transaksi->dibayar > 0)
                                            <br><small class="text-muted">Sisa Rp{{ number_format($transaksi->sisa, 0, ',', '.') }}</small>
                                        @endif
                                    </td>
                                    <td class="text-end"><a href="{{ route('kasir.show', $transaksi->kode) }}" class="btn btn-light btn-sm text-nowrap">Proses Pembayaran</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-body">
                <div class="dt-ext table-responsive">
                    <table class="display" id="auto-fill">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Menu</th>
                                <th>Pelanggan / Meja</th>
                                <th>Jumlah</th>
                                <th>Catatan</th>
                                <th>Status</th>
                                <th>Ubah</th>
                            </tr>
                        </thead>
                        <tbody id="tabelAntrian">
                            @foreach ($items as $item)
                            <tr>
                                <td>{{ $item->transaksi->kode }}<br><small class="text-muted">{{ $item->transaksi->jenis_label }}</small></td>
                                <td>{{ $item->nama_menu }}</td>
                                <td>
                                    {{ $item->transaksi->nama_tampil }}
                                    @if ($item->transaksi->meja)<br><small class="text-muted">Meja {{ $item->transaksi->meja->name }}</small>@endif
                                </td>
                                <td>{{ $item->qty }}</td>
                                <td>{{ $item->catatan ?? '-' }}</td>
                                <td><span class="pi-label {{ ['menunggu' => 'pi-label-kuning', 'dimasak' => 'pi-label-biru', 'selesai' => 'pi-label-hijau', 'batal' => 'pi-label-merah'][$item->status] ?? '' }}">{{ $item->status_label }}</span></td>
                                <td>
                                    @if ($item->status === 'menunggu')
                                        <a href="{{ route('kasir.show', $item->transaksi->kode) }}" class="btn btn-light btn-sm text-nowrap">Proses pembayaran</a>
                                    @elseif ($berikutnya = \App\Models\TransaksiItem::ALUR_DAPUR[$item->status] ?? null)
                                        <form action="{{ route('ubah-status', $item->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-light btn-sm text-nowrap">
                                                Ubah ke {{ \App\Models\TransaksiItem::STATUS[$berikutnya] }}
                                            </button>
                                        </form>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>Kode</th>
                                <th>Menu</th>
                                <th>Pelanggan / Meja</th>
                                <th>Jumlah</th>
                                <th>Catatan</th>
                                <th>Status</th>
                                <th>Ubah</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
{{-- 
<div class="row py-4">
    <div class="col-lg-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Data Pelanggan</h4>
                <p class="card-description">
                    Daftar antrian yang belum diproses.
                </p>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Menu</th>
                                <th>Pelanggan</th>
                                <th>Quantity</th>
                                <th>Total Harga</th>
                                <th>Status</th>
                                <th>Ubah</th>
                            </tr>
                        </thead>
                        <tbody id="tabelAntrian">
                            @foreach ($orders as $order)
                            <tr>
                                <td>{{ $order->id }}</td>
                                <td>{{ $order->menu->name }}</td>
                                <td>{{ $order->pelanggan->nama }}</td>
                                <td>{{ $order->quantity }}</td>
                                <td>{{ $order->total_harga }}</td>
                                @if ($order->status == 1)
                                    <td>Menunggu Kasir</td>
                                @elseif ($order->status == 2)
                                    <td>Antri</td>
                                @elseif ($order->status == 3)
                                    <td>Dimasak</td>
                                @elseif ($order->status == 4)
                                    <td>Selesai</td>
                                @endif
                                <td><button class="btn btn-success text-dark btn-ubah" onclick="ubahStatus('{{ route('ubah-status', $order->id) }}')">Ubah status</button></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div> --}}

@push('datatable-scripts')
            <!-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"> -->
            <script src="{{ url('cuba/assets/js/datatable/datatables/jquery.dataTables.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/dataTables.buttons.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/jszip.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/buttons.colVis.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/pdfmake.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/vfs_fonts.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/dataTables.autoFill.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/dataTables.select.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/buttons.bootstrap4.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/buttons.html5.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/buttons.print.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/dataTables.bootstrap4.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/dataTables.responsive.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/responsive.bootstrap4.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/dataTables.keyTable.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/dataTables.colReorder.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/dataTables.fixedHeader.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/dataTables.rowReorder.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/dataTables.scroller.min.js') }}"></script>
            <script src="{{ url('cuba/assets/js/datatable/datatable-extension/custom.js') }}"></script>
            <script src="{{ url('cuba/assets/js/tooltip-init.js') }}"></script>
        @endpush

    @endsection