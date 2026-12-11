@extends('layouts.backend.master')

@section('title', 'Pesanan — PesanIn')
@section('content')

@push('datatable-styles')
<link rel="stylesheet" type="text/css" href="{{ url('cuba/assets/css/vendors/scrollbar.css') }}">
<link rel="stylesheet" type="text/css" href="{{ url('cuba/assets/css/vendors/datatables.css') }}">
<link rel="stylesheet" type="text/css" href="{{ url('cuba/assets/css/vendors/datatable-extension.css') }}">
@endpush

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
                                        <strong>Rp{{ number_format($transaksi->total, 0, ',', '.') }}</strong>
                                        @if ($transaksi->dibayar > 0)
                                            <br><small class="text-muted">Sisa Rp{{ number_format($transaksi->sisa, 0, ',', '.') }}</small>
                                        @endif
                                    </td>
                                    <td><a href="{{ route('kasir.show', $transaksi->kode) }}" class="btn btn-success btn-sm">Proses Pembayaran</a></td>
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
                                <td>{{ $item->status_label }}</td>
                                <td>
                                    @if ($item->status === 'menunggu')
                                        <a href="{{ route('kasir.show', $item->transaksi->kode) }}" class="btn btn-outline-success btn-sm">Proses pembayaran</a>
                                    @elseif ($berikutnya = \App\Models\TransaksiItem::ALUR_DAPUR[$item->status] ?? null)
                                        <form action="{{ route('ubah-status', $item->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-info btn-sm px-2">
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
                                    <td>Menunggu Pembayaran</td>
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

<!-- Modal -->
<div class="modal fade" id="modalRincian" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Data Pesanan</h5>
            </div>
            <div class="modal-body p-0">
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-primary text-white">Nama</span>
                                </div>
                                <input type="text" id="nama" class="form-control" disabled
                                    aria-label="Amount (to the nearest dollar)">
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-primary text-white">No Meja</span>
                                </div>
                                <input type="number" id="noMeja" class="form-control" disabled
                                    aria-label="Amount (to the nearest dollar)">
                            </div>
                        </div>
                    </div>
                </div>

                <table class="table text-center bg-white" id="dataTable">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Jml</th>
                            <th>Harga</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody id="tabelRincian">
                        <td colspan="5">Memuat data</td>
                    </tbody>
                </table>
                <div class="row">
                    <div class="col-3"></div>
                    <div class="col-6">
                        <div class="form-group">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-primary text-white">Rp.</span>
                                </div>
                                <input type="number" id="totalHarga" class="form-control" disabled
                                    aria-label="Amount (to the nearest dollar)" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="col-3"></div>
                </div>
            </div>
            <div class="modal-footer">
                <input type="hidden" id="idTransaksi">
                <input type="hidden" id="statusTransaksi">
                <button type="button" class="btn btn-secondary" onclick="tutupModalRincian()">Tutup</button>
                <button type="button" class="btn btn-primary" onclick="proses()" id="proses">Bayar</button>
            </div>
        </div>
    </div>
</div>
<script>
    function ubahStatus(route) {
        if (confirm('Apakah Anda yakin ingin mengubah status?')) {
            location.href = route;
        }
    }
</script>
<script>
    tampilkanAntrian()
    tampilkanAntrianSelesai()

    function tampilkanAntrian() {
        var isiPesanan = ""
        $.ajax({
            type: 'POST',
            url: '/antrian/dataAntrian',
            dataType: 'json',
            success: function (data) {
                if (data.length) {
                    for (let i = 0; i < data.length; i++) {
                        isiPesanan += "<tr><td>" + data[i].noMeja + "</td><td>" + data[i].nama + "</td><td>"

                        if (data[i].status == 0) {
                            isiPesanan += "<label class='badge badge-danger'>Bayar"
                        } else {
                            isiPesanan += "<label class='badge badge-success'>Memasak"
                        }

                        isiPesanan += "</label></td><td><button href='#' class='btn btn-inverse-info btn-sm' onClick='modalRincian(" + data[i].id + ", \"" + data[i].nama + "\", " + data[i].noMeja + "," + data[i].status + ")'><i class='mdi mdi-format-list-bulleted-type'></i><i class='mdi mdi-food-fork-drink'></i></button></td></tr>"
                    }
                } else {
                    isiPesanan = "<td colspan='4'>Antrian Masih Kosong </td>"
                }
                $("#tabelAntrian").html(isiPesanan)
            }
        });
    }

    function tampilkanAntrianSelesai() {
        var isiPesanan = ""
        $.ajax({
            type: 'POST',
            url: '/antrian/dataAntrianSelesai',
            dataType: 'json',
            success: function (data) {
                if (data.length) {
                    for (let i = 0; i < data.length; i++) {
                        isiPesanan += "<tr><td>" + data[i].noMeja + "</td><td>" + data[i].nama + "</td><td><label class='badge badge-success'>Selesai </label></td><td><button href='#' class='btn btn-inverse-success btn-sm' onClick='modalRincian(" + data[i].id + ", \"" + data[i].nama + "\", " + data[i].noMeja + "," + data[i].status + ")'><i class='mdi mdi-playlist-check'></i><i class='mdi mdi-food'></i></button></td></tr>"
                    }
                } else {
                    isiPesanan = "<td colspan='4' class='text-center'>Antrian Masih Kosong </td>"
                }
                $("#tabelAntrianSelesai").html(isiPesanan)
            }
        });
    }

    function modalRincian(id, nama, noMeja, status) {
        $("#nama").val(nama)
        $("#noMeja").val(noMeja)
        $("#proses").show()

        tampilkanRincian(id)
        if (status == 0) {
            $("#proses").html("Bayar")
        } else if (status == 1) {
            $("#proses").html("Selesai")
        } else {
            $("#proses").hide()
        }

        $("#idTransaksi").val(id)
        $("#statusTransaksi").val(status)

        $("#modalRincian").modal("show")
    }

    function proses() {
        var id = $("#idTransaksi").val()
        var status = $("#statusTransaksi").val()

        $.ajax({
            url: '/antrian/proses',
            method: 'post',
            data: "idTransaksi=" + id + "&statusTransaksi=" + status,
            dataType: 'json',
            success: function (data) {
                tampilkanAntrian()
                tampilkanAntrianSelesai()
                tutupModalRincian()
            }
        });
    }

    function tampilkanRincian(id) {
        var isiPesanan = ""
        var totalHarga = 0
        $.ajax({
            url: '/antrian/rincianPesanan',
            method: 'post',
            data: "idAntrian=" + id,
            dataType: 'json',
            success: function (data) {
                if (data.length) {
                    for (let i = 0; i < data.length; i++) {
                        totalHarga += data[i].harga * data[i].jumlah
                        isiPesanan += "<tr><td>" + data[i].nama + "</td><td>" + data[i].jumlah + "</td><td>" + formatRupiah(data[i].harga.toString()) + "</td><td>" + formatRupiah((data[i].harga * data[i].jumlah).toString()) + "</td></tr>"
                    }
                } else {
                    isiPesanan = "<td colspan='4'>Antrian Masih Kosong </td>"
                }
                $("#tabelRincian").html(isiPesanan)
                $("#totalHarga").val(formatRupiah(totalHarga.toString()))

            }
        });
    }

    function tutupModalRincian() {
        $("#modalRincian").modal("hide")
    }

    function formatRupiah(angka, prefix) {
        var number_string = angka.replace(/[^,\d]/g, '').toString(),
            split = number_string.split(','),
            sisa = split[0].length % 3,
            rupiah = split[0].substr(0, sisa),
            ribuan = split[0].substr(sisa).match(/\d{3}/gi);

        // tambahkan titik jika yang di input sudah menjadi angka ribuan
        if (ribuan) {
            separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }

        rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
        return prefix == undefined ? rupiah : (rupiah ? 'Rp. ' + rupiah : '');
    }
</script>
<script>
    function ubahStatus(orderId) {
        // Mengambil elemen status berdasarkan ID order
        const statusElement = document.getElementById(`status-${orderId}`);
    
        // Memastikan elemen status ditemukan
        if (!statusElement) {
            console.error('Element status tidak ditemukan');
            return;
        }
    
        // Mendapatkan status saat ini dari elemen HTML
        const currentStatus = statusElement.innerText;
    
        // Mengirim permintaan Ajax untuk memperbarui status di server
        fetch(orderId, {
            method: 'POST', // atau 'PUT' tergantung pada metode yang digunakan di backend Anda
            headers: {
                'Content-Type': 'application/json',
                // Mungkin Anda perlu menambahkan header lain sesuai kebutuhan
            },
            body: JSON.stringify({
                // Data yang ingin Anda kirim ke server, misalnya status baru
                newStatus: incrementStatus(currentStatus), // Menggunakan fungsi untuk menambah 1 ke status
            }),
        })
        .then(response => response.json())
        .then(data => {
            // Update status di tampilan HTML setelah mendapatkan respons dari server
            statusElement.innerText = data.newStatus;
        })
        .catch(error => {
            console.error('Terjadi kesalahan:', error);
        });
    }
    
    // Fungsi untuk menambah 1 ke status
    function incrementStatus(currentStatus) {
        // Menggunakan parsing string ke integer dan menambahkan 1
        const newStatus = parseInt(currentStatus) + 1;
    
        // Mengembalikan hasil sebagai string
        return newStatus.toString();
    }
    </script>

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