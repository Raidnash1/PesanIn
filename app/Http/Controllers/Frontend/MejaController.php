<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Table;
use App\Models\Transaksi;
use App\Services\Kasir;
use Illuminate\Http\Request;

/**
 * Pesan dari meja lewat QR, tanpa perlu daftar akun.
 *
 * Pesanan masuk sebagai "Menunggu Kasir": dapur baru menerimanya setelah kasir
 * menerima pesanan (bayar belakangan) atau tagihannya lunas (bayar duluan).
 * Tamu hanya bisa melihat pesanan yang dibuat dari sesi browsernya sendiri.
 */
class MejaController extends Controller
{
    private const SESI = 'pesanan_qr';

    public function __construct(private Kasir $kasir)
    {
    }

    public function menu(Request $request, string $token)
    {
        $meja = $this->meja($token);
        $kedai = $meja->kedai;

        $menus = Menu::with('categories')->where('user_id', $kedai->id)->orderByDesc('tersedia')->orderBy('name')->get();
        $kategori = $menus->pluck('categories')->flatten()->unique('id')->sortBy('name')->values();

        $pesananSaya = Transaksi::whereIn('kode', $this->kodeSaya($request))
            ->where('table_id', $meja->id)
            ->latest('id')
            ->get();

        return view('meja.menu', compact('meja', 'kedai', 'menus', 'kategori', 'pesananSaya'));
    }

    public function pesan(Request $request, string $token)
    {
        $meja = $this->meja($token);
        $kedai = $meja->kedai;

        if (! $kedai->qr_order_aktif) {
            return redirect()->route('meja.menu', $token)->with('warning', 'Pemesanan lewat QR sedang tidak tersedia. Silakan pesan ke pelayan.');
        }

        $data = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:50'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.menu_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.catatan' => ['nullable', 'string', 'max:150'],
        ], [], ['nama_pelanggan' => 'nama', 'items' => 'pesanan']);

        // Pesanan susulan dari meja yang sama masuk ke tagihan yang masih terbuka.
        $transaksi = Transaksi::whereIn('kode', $this->kodeSaya($request))
            ->where('table_id', $meja->id)
            ->where('status', 'aktif')
            ->where('status_bayar', '!=', 'lunas')
            ->latest('id')
            ->first();

        if ($transaksi) {
            $this->kasir->tambahItem($transaksi, $data['items'], false);
        } else {
            $transaksi = $this->kasir->buatTransaksi($kedai, [
                'jenis' => 'dine_in',
                'table_id' => $meja->id,
                'nama_pelanggan' => $data['nama_pelanggan'],
                'catatan' => $data['catatan'] ?? null,
            ], $data['items'], 'qr');

            $kode = array_slice(array_merge($this->kodeSaya($request), [$transaksi->kode]), -20);
            $request->session()->put(self::SESI, $kode);
        }

        return redirect()->route('meja.pesanan', [$token, $transaksi->kode])
            ->with('success', 'Pesanan terkirim. Kasir akan segera memprosesnya.');
    }

    public function pesanan(Request $request, string $token, string $kode)
    {
        $meja = $this->meja($token);
        abort_unless(in_array($kode, $this->kodeSaya($request), true), 404);

        $transaksi = Transaksi::where('kode', $kode)->where('table_id', $meja->id)->firstOrFail();
        $transaksi->load(['items' => fn ($q) => $q->orderBy('id')]);

        return view('meja.pesanan', ['meja' => $meja, 'kedai' => $meja->kedai, 'transaksi' => $transaksi]);
    }

    private function meja(string $token): Table
    {
        return Table::with('kedai')->where('qr_token', $token)->whereNotNull('user_id')->firstOrFail();
    }

    private function kodeSaya(Request $request): array
    {
        return (array) $request->session()->get(self::SESI, []);
    }
}
