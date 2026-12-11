<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Models\TransaksiItem;
use Illuminate\Support\Facades\Auth;

class PesananController extends Controller
{
    public function index()
    {
        return $this->tampilkan();
    }

    public function pembayaran()
    {
        return $this->tampilkan('menunggu');
    }

    public function antri()
    {
        return $this->tampilkan('antri');
    }

    public function dimasak()
    {
        return $this->tampilkan('dimasak');
    }

    public function selesai()
    {
        return $this->tampilkan('selesai');
    }

    /**
     * Majukan status dapur satu item: Antri -> Dimasak -> Selesai.
     */
    public function updateStatus($itemId)
    {
        $item = $this->itemKedai()->find($itemId);

        if (! $item) {
            return redirect()->back()->with('danger', 'Pesanan tidak ditemukan');
        }

        if ($item->status === 'menunggu') {
            return redirect()->back()->with('warning', 'Pesanan ini belum dibayar. Proses pembayarannya dulu di kasir.');
        }

        $berikutnya = TransaksiItem::ALUR_DAPUR[$item->status] ?? null;

        if (! $berikutnya) {
            return redirect()->back()->with('warning', 'Pesanan sudah selesai');
        }

        $item->update(['status' => $berikutnya]);

        return redirect()->back()->with('success', 'Status pesanan diperbarui');
    }

    /**
     * Item pesanan milik kedai yang sedang login.
     */
    private function itemKedai()
    {
        return TransaksiItem::with('transaksi.meja', 'transaksi.pelanggan')
            ->whereHas('transaksi', fn ($query) => $query->where('user_id', Auth::id()));
    }

    private function tampilkan(?string $status = null)
    {
        $items = $this->itemKedai()
            ->where('status', '!=', 'batal')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderBy('id')
            ->get();

        // Tagihan yang belum lunas, diproses lewat halaman kasir.
        $menungguBayar = in_array($status, [null, 'menunggu'], true)
            ? Transaksi::milikKedai(Auth::id())->with('meja', 'pelanggan', 'items')->where('status', 'aktif')->orderBy('id')->get()
            : collect();

        return view('admin.pesanan.index', compact('items', 'menungguBayar'));
    }
}
