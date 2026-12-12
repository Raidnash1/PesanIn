<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Models\TransaksiItem;

class AdminController extends Controller
{
    /**
     * Ringkasan hari ini untuk pemilik kedai.
     */
    public function index()
    {
        $kedaiId = $this->kedaiId();
        $milikKedai = fn ($q) => $q->milikKedai($kedaiId);

        $pembayaran = Pembayaran::whereHas('transaksi', $milikKedai)
            ->whereDate('created_at', today())
            ->get(['transaksi_id', 'metode', 'jumlah']);

        $perMetode = collect(Transaksi::METODE)->map(fn ($label, $metode) => [
            'label' => $label,
            'total' => (int) $pembayaran->where('metode', $metode)->sum('jumlah'),
            'kali' => $pembayaran->where('metode', $metode)->count(),
        ]);

        $itemAktif = TransaksiItem::whereHas('transaksi', fn ($q) => $q->milikKedai($kedaiId)->where('status', 'aktif'));

        return view('admin.index', [
            'penjualan' => (int) $pembayaran->sum('jumlah'),
            'jumlahTagihanDibayar' => $pembayaran->pluck('transaksi_id')->unique()->count(),
            'perMetode' => $perMetode,
            'tagihanTerbuka' => Transaksi::milikKedai($kedaiId)->where('status', 'aktif')->where('status_bayar', '!=', 'lunas')->count(),
            'itemDiDapur' => (clone $itemAktif)->whereIn('status', ['antri', 'dimasak'])->sum('qty'),
            'menungguDiterima' => (clone $itemAktif)->where('status', 'menunggu')->distinct()->count('transaksi_id'),
            'terlaris' => TransaksiItem::whereHas('transaksi', fn ($q) => $q->milikKedai($kedaiId)->where('status', '!=', 'batal'))
                ->where('status', '!=', 'batal')
                ->whereDate('created_at', today())
                ->selectRaw('nama_menu, SUM(qty) as jumlah')
                ->groupBy('nama_menu')
                ->orderByDesc('jumlah')
                ->limit(5)
                ->get(),
            'shiftBerjalan' => Shift::belumDitutup()
                ->whereHas('kasir', fn ($q) => $q->where('id', $kedaiId)->orWhere('kedai_id', $kedaiId))
                ->with('kasir')
                ->orderBy('dibuka_at')
                ->get(),
        ]);
    }
}
