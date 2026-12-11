<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\TransaksiItem;
use App\Services\Dapur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Layar dapur (Kitchen Display): tiket per tagihan, diperbarui otomatis.
 */
class DapurController extends Controller
{
    public function __construct(private Dapur $dapur)
    {
    }

    public function index()
    {
        return view('admin.dapur.index', [
            'kedai' => $this->kedai(),
            'tiket' => $this->dapur->tiketAktif($this->kedaiId()),
            'menus' => Menu::where('user_id', $this->kedaiId())->orderBy('name')->get(['id', 'name', 'tersedia']),
        ]);
    }

    /**
     * Potongan HTML daftar tiket, diambil ulang berkala oleh layar dapur.
     */
    public function tiket()
    {
        return view('admin.dapur._tiket', ['tiket' => $this->dapur->tiketAktif($this->kedaiId())]);
    }

    public function majukanItem(Request $request, int $item)
    {
        $item = TransaksiItem::whereHas('transaksi', fn ($q) => $q->where('user_id', $this->kedaiId()))->findOrFail($item);
        $status = $this->dapur->majukan($item);

        return $this->balas($request, ['status' => $status], $item->nama_menu . ': ' . TransaksiItem::STATUS[$status]);
    }

    public function prosesTiket(Request $request, string $kode)
    {
        $data = $request->validate(['aksi' => ['required', Rule::in(array_keys(Dapur::AKSI_TIKET))]]);
        $jumlah = $this->dapur->prosesTiket($this->transaksiKedai($kode), $data['aksi']);

        return $this->balas($request, ['diubah' => $jumlah], "{$kode}: {$jumlah} item diperbarui.");
    }

    /**
     * Tiket dapur untuk printer thermal: tanpa harga, fokus ke menu, jumlah, dan catatan.
     */
    public function cetak(string $kode)
    {
        $transaksi = $this->transaksiKedai($kode);
        $transaksi->load(['meja', 'pelanggan', 'items' => fn ($q) => $q->whereNotIn('status', ['batal', 'menunggu'])->orderBy('id')]);

        return view('admin.dapur.cetak', ['transaksi' => $transaksi, 'kedai' => $this->kedai()]);
    }

    /**
     * Tandai menu habis / tersedia lagi.
     */
    public function aturMenu(Request $request, Menu $menu)
    {
        abort_unless((int) $menu->user_id === $this->kedaiId(), 403);

        $menu->update(['tersedia' => ! $menu->tersedia]);

        return $this->balas($request, ['tersedia' => $menu->tersedia], $menu->name . ($menu->tersedia ? ' tersedia lagi.' : ' ditandai habis.'));
    }

    private function balas(Request $request, array $data, string $pesan)
    {
        if ($request->expectsJson()) {
            return response()->json($data + ['pesan' => $pesan]);
        }

        return redirect()->back()->with('success', $pesan);
    }

    private function transaksiKedai(string $kode): Transaksi
    {
        return Transaksi::milikKedai($this->kedaiId())->where('kode', $kode)->firstOrFail();
    }
}
