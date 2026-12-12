<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Models\TransaksiItem;
use App\Services\Dapur;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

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
    public function updateStatus(Dapur $dapur, $itemId)
    {
        $item = $this->itemKedai()->find($itemId);

        if (! $item) {
            return redirect()->back()->with('danger', 'Pesanan tidak ditemukan');
        }

        try {
            $dapur->majukan($item);
        } catch (ValidationException $e) {
            return redirect()->back()->with('warning', collect($e->errors())->flatten()->first());
        }

        return redirect()->back()->with('success', 'Status pesanan diperbarui');
    }

    /**
     * Item pesanan milik kedai yang sedang login.
     */
    private function itemKedai()
    {
        return TransaksiItem::with('transaksi.meja', 'transaksi.pelanggan')
            ->whereHas('transaksi', fn ($query) => $query->where('user_id', $this->kedaiId()));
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
            ? Transaksi::milikKedai($this->kedaiId())->with('meja', 'pelanggan', 'items')->where('status', 'aktif')->orderBy('id')->get()
            : collect();

        return view('admin.pesanan.index', compact('items', 'menungguBayar', 'status'));
    }
}
