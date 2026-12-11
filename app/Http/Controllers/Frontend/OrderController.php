<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    /**
     * Riwayat transaksi milik pelanggan yang sedang login.
     */
    public function index()
    {
        $transaksis = Transaksi::with('items')
            ->where('pelanggan_id', Auth::guard('pelanggan')->id())
            ->orderByDesc('id')
            ->get();

        return view('user.orders.riwayat', compact('transaksis'));
    }

    /**
     * Halaman bayar: QRIS statis kedai atau bayar di kasir. Setelah kasir
     * mencatat pembayaran, halaman ini otomatis berpindah ke invoice.
     */
    public function pembayaran(string $kode)
    {
        $transaksi = $this->transaksiMilikPelanggan($kode);

        if ($transaksi->status !== 'aktif') {
            return redirect()->route('invoice', $kode);
        }

        return view('user.orders.index', ['transaksi' => $transaksi, 'kedai' => $transaksi->kedai]);
    }

    public function invoice(string $kode)
    {
        return view('user.orders.invoice', ['transaksi' => $this->transaksiMilikPelanggan($kode)]);
    }

    /**
     * Pelanggan hanya boleh melihat transaksinya sendiri.
     */
    private function transaksiMilikPelanggan(string $kode): Transaksi
    {
        return Transaksi::with(['items', 'pembayarans', 'kedai', 'meja', 'pelanggan'])
            ->where('kode', $kode)
            ->where('pelanggan_id', Auth::guard('pelanggan')->id())
            ->firstOrFail();
    }
}
