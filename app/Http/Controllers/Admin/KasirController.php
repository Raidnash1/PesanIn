<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Table;
use App\Models\Transaksi;
use App\Services\Kasir;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class KasirController extends Controller
{
    public function __construct(private Kasir $kasir)
    {
    }

    /**
     * Layar POS: pilih menu, atur pesanan, simpan sebagai open bill atau langsung bayar.
     * Dengan ?tambah=KODE, menu yang dipilih ditambahkan ke tagihan yang sudah ada.
     */
    public function index(Request $request)
    {
        $kedai = Auth::user();
        $menus = Menu::with('categories')->where('user_id', $kedai->id)->orderBy('name')->get();
        $kategori = $menus->pluck('categories')->flatten()->unique('id')->sortBy('name')->values();

        $tagihanTerbuka = Transaksi::milikKedai($kedai->id)
            ->with('meja')
            ->withCount(['items as menunggu_count' => fn ($q) => $q->where('status', 'menunggu')])
            ->where('status', 'aktif')
            ->latest()
            ->get();

        $mejaTerisi = $tagihanTerbuka->pluck('table_id')->filter()->all();
        $meja = Table::where('user_id', $kedai->id)->orderBy('name')->get();

        $tambahKe = $request->filled('tambah')
            ? $this->transaksiKedai($request->query('tambah'))
            : null;

        $mejaDipilih = (int) $request->query('meja') ?: null;

        return view('admin.kasir.index', compact('kedai', 'menus', 'kategori', 'tagihanTerbuka', 'meja', 'mejaTerisi', 'tambahKe', 'mejaDipilih'));
    }

    /**
     * Denah meja: kosong / terisi / ada pesanan baru dari QR.
     */
    public function meja()
    {
        $tagihan = Transaksi::milikKedai(Auth::id())
            ->with('items')
            ->where('status', 'aktif')
            ->whereNotNull('table_id')
            ->orderBy('id')
            ->get()
            ->groupBy('table_id');

        $meja = Table::where('user_id', Auth::id())->orderBy('name')->get();

        return view('admin.kasir.meja', compact('meja', 'tagihan'));
    }

    /**
     * Jumlah tagihan yang punya pesanan menunggu kasir, untuk notifikasi di layar kasir.
     */
    public function notifikasi()
    {
        $menunggu = Transaksi::milikKedai(Auth::id())
            ->where('status', 'aktif')
            ->whereHas('items', fn ($q) => $q->where('status', 'menunggu'))
            ->with('meja')
            ->orderBy('id')
            ->get();

        return response()->json([
            'jumlah' => $menunggu->count(),
            'tagihan' => $menunggu->map(fn (Transaksi $t) => [
                'kode' => $t->kode,
                'meja' => optional($t->meja)->name,
                'nama' => $t->nama_tampil,
                'url' => route('kasir.show', $t->kode),
            ]),
        ]);
    }

    /**
     * Terima pesanan mandiri (QR meja / aplikasi) dan kirim ke dapur; dibayar belakangan.
     */
    public function terima(string $kode)
    {
        $jumlah = $this->kasir->terimaPesanan($this->transaksiKedai($kode));

        return redirect()->back()->with('success', "{$jumlah} item dari {$kode} dikirim ke dapur.");
    }

    public function store(Request $request)
    {
        $data = $request->validate(array_merge([
            'jenis' => ['required', Rule::in(array_keys(Transaksi::JENIS))],
            'table_id' => ['nullable', 'integer'],
            'nama_pelanggan' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'diskon_tipe' => ['nullable', Rule::in(['nominal', 'persen'])],
            'diskon_nilai' => ['nullable', 'numeric', 'min:0'],
            'aksi' => ['required', Rule::in(['simpan', 'bayar'])],
        ], $this->aturanItem()));

        $transaksi = $this->kasir->buatTransaksi(Auth::user(), $data, $data['items'], 'kasir', Auth::user());

        if ($data['aksi'] === 'bayar') {
            return redirect()->route('kasir.show', $transaksi->kode);
        }

        return redirect()->route('kasir.index')->with('success', "Tagihan {$transaksi->kode} disimpan sebagai open bill.");
    }

    public function show(string $kode)
    {
        $transaksi = $this->transaksiKedai($kode);
        $transaksi->load(['items', 'pembayarans', 'meja', 'pelanggan']);

        return view('admin.kasir.show', ['transaksi' => $transaksi, 'kedai' => Auth::user()]);
    }

    public function tambahItem(Request $request, string $kode)
    {
        $data = $request->validate($this->aturanItem());
        $transaksi = $this->kasir->tambahItem($this->transaksiKedai($kode), $data['items']);

        return redirect()->route('kasir.show', $transaksi->kode)->with('success', 'Item ditambahkan ke tagihan.');
    }

    public function hapusItem(string $kode, int $item)
    {
        $this->kasir->hapusItem($this->transaksiKedai($kode), $item);

        return redirect()->route('kasir.show', $kode)->with('success', 'Item dihapus dari tagihan.');
    }

    public function diskon(Request $request, string $kode)
    {
        $data = $request->validate([
            'diskon_tipe' => ['required', Rule::in(['nominal', 'persen'])],
            'diskon_nilai' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->kasir->aturDiskon($this->transaksiKedai($kode), $data['diskon_tipe'], (float) ($data['diskon_nilai'] ?? 0));

        return redirect()->route('kasir.show', $kode)->with('success', 'Diskon diperbarui.');
    }

    public function bayar(Request $request, string $kode)
    {
        $data = $request->validate([
            'metode' => ['required', Rule::in(array_keys(Transaksi::METODE))],
            'jumlah' => ['required', 'integer', 'min:1'],
            'diterima' => ['nullable', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:100'],
        ]);

        $pembayaran = $this->kasir->bayar(
            $this->transaksiKedai($kode),
            $data['metode'],
            (int) $data['jumlah'],
            isset($data['diterima']) ? (int) $data['diterima'] : null,
            Auth::user(),
            $data['catatan'] ?? null
        );

        $pesan = $pembayaran->kembalian > 0
            ? 'Pembayaran diterima. Kembalian: Rp' . number_format($pembayaran->kembalian, 0, ',', '.')
            : 'Pembayaran diterima.';

        return redirect()->route('kasir.show', $kode)->with('success', $pesan);
    }

    public function batal(string $kode)
    {
        $this->kasir->batalkan($this->transaksiKedai($kode));

        return redirect()->route('kasir.index')->with('warning', "Tagihan {$kode} dibatalkan.");
    }

    /**
     * Struk / bill untuk printer thermal (58 / 80 mm) lewat dialog cetak browser.
     */
    public function struk(string $kode)
    {
        $transaksi = $this->transaksiKedai($kode);
        $transaksi->load(['items' => fn ($q) => $q->where('status', '!=', 'batal'), 'pembayarans', 'meja', 'pelanggan', 'kasir']);

        return view('admin.kasir.struk', ['transaksi' => $transaksi, 'kedai' => Auth::user()]);
    }

    private function transaksiKedai(string $kode): Transaksi
    {
        return Transaksi::milikKedai(Auth::id())->where('kode', $kode)->firstOrFail();
    }

    private function aturanItem(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.catatan' => ['nullable', 'string', 'max:150'],
        ];
    }
}
