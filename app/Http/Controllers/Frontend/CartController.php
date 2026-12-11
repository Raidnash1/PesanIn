<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Langganan;
use App\Models\Menu;
use App\Models\PaketLangganan;
use App\Models\Table;
use App\Models\User;
use App\Services\Kasir;
use App\Services\Midtrans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    public function index()
    {
        $carts = Cart::with('menu')->where('id_pelanggan', $this->pelangganId())->get();
        $totalHarga = $carts->sum(fn ($cart) => $cart->menu->price * $cart->quantity);
        $meja = Table::where('user_id', Auth::guard('pelanggan')->user()->user_id)->orderBy('name')->get();

        return view('user.cart.index', [
            'carts' => $carts,
            'subtotal' => $totalHarga,
            'totalHarga' => $totalHarga,
            'meja' => $meja,
        ]);
    }

    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'id_menu' => ['required', 'exists:menus,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        // Pelanggan terdaftar di satu kedai, jadi hanya boleh memesan menu kedai itu
        // (pembayarannya masuk ke QRIS / kasir kedai tersebut).
        $menu = Menu::findOrFail($data['id_menu']);
        if ((int) $menu->user_id !== (int) Auth::guard('pelanggan')->user()->user_id) {
            return redirect()->back()->with('error', 'Menu ini bukan dari kedai Anda.');
        }

        $cart = Cart::firstOrNew([
            'id_pelanggan' => $this->pelangganId(),
            'id_menu' => $data['id_menu'],
        ]);
        $cart->quantity = (int) $cart->quantity + (int) ($data['quantity'] ?? 1);
        $cart->save();

        return redirect()->back()->with('success', 'Menu ditambahkan ke keranjang.');
    }

    public function updateCart(Request $request)
    {
        $data = $request->validate([
            'id_menu' => ['required', 'integer'],
            'aksi' => ['required', 'in:tambah,kurang'],
        ]);

        $cart = Cart::where('id_pelanggan', $this->pelangganId())
            ->where('id_menu', $data['id_menu'])
            ->firstOrFail();

        $cart->quantity += $data['aksi'] === 'tambah' ? 1 : -1;
        $cart->quantity > 0 ? $cart->save() : $cart->delete();

        return redirect()->route('cart', $this->pelangganId());
    }

    public function removeItem(Request $request)
    {
        $request->validate(['id_menu' => ['required', 'integer']]);

        Cart::where('id_pelanggan', $this->pelangganId())
            ->where('id_menu', $request->input('id_menu'))
            ->delete();

        return redirect()->route('cart', $this->pelangganId());
    }

    public function clearCart()
    {
        Cart::where('id_pelanggan', $this->pelangganId())->delete();

        return redirect()->route('cart', $this->pelangganId());
    }

    /**
     * Pesanan mandiri pelanggan: dibuat sebagai tagihan di kasir kedai,
     * dan baru dikirim ke dapur setelah kasir mencatat pembayarannya.
     */
    public function checkout(Request $request, Kasir $kasir)
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['dine_in', 'take_away'])],
            'table_id' => ['nullable', 'integer'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $pelanggan = Auth::guard('pelanggan')->user();
        $carts = Cart::where('id_pelanggan', $pelanggan->id)->get();

        if ($carts->isEmpty()) {
            return redirect()->route('cart', $pelanggan->id)->with('error', 'Keranjang Anda masih kosong.');
        }

        $items = $carts->map(fn ($cart) => ['menu_id' => $cart->id_menu, 'qty' => $cart->quantity])->all();

        $transaksi = DB::transaction(function () use ($kasir, $pelanggan, $data, $items, $carts) {
            $transaksi = $kasir->buatTransaksi(User::findOrFail($pelanggan->user_id), $data, $items, 'pelanggan', null, $pelanggan);
            Cart::whereIn('id', $carts->pluck('id'))->delete();

            return $transaksi;
        });

        return redirect()->route('pembayaran', $transaksi->kode);
    }

    public function berlangganan(Request $request, Midtrans $midtrans)
    {
        $data = $request->validate([
            'id_paketLangganan' => ['required', 'exists:paket_langganans,id'],
        ]);

        $user = Auth::guard('web')->user();
        // Harga selalu diambil dari database, bukan dari form.
        $paket = PaketLangganan::findOrFail($data['id_paketLangganan']);

        $langganan = Langganan::create([
            'user_id' => $user->id,
            'paket_langganan_id' => $paket->id,
            'status' => '1',
        ]);

        try {
            $snapToken = $midtrans->snapToken([
                'transaction_details' => [
                    'order_id' => 'LGN-' . $langganan->id . '-' . now()->format('YmdHis'),
                    'gross_amount' => (int) $paket->price,
                ],
                'customer_details' => [
                    'first_name' => $user->nama_user,
                    'email' => $user->email,
                ],
            ], config('midtrans.server_key2'));
        } catch (\Exception $e) {
            Log::error('Gagal membuat transaksi langganan Midtrans', ['langganan' => $langganan->id, 'error' => $e->getMessage()]);
            $langganan->delete();

            return redirect()->route('langganan.index')
                ->with('error', 'Pembayaran sedang tidak bisa diproses. Silakan coba lagi.');
        }

        return view('langganan.paymentLangganan', compact('snapToken', 'user', 'paket', 'langganan'));
    }

    /**
     * Notifikasi pembayaran langganan dari Midtrans (routes/api.php).
     */
    public function callback2(Request $request, Midtrans $midtrans)
    {
        if (! $midtrans->signatureValid($request, config('midtrans.server_key2'))) {
            return response()->json(['message' => 'Signature tidak valid'], 403);
        }

        // Format order_id: "LGN-{id}-{waktu}" (transaksi lama memakai id saja).
        $cocok = preg_match('/^(?:LGN-)?(\d+)(?:-\d+)?$/', (string) $request->input('order_id'), $m);

        if ($cocok && $midtrans->isPaid($request)) {
            $langganan = Langganan::find($m[1]);

            if ($langganan && (string) $langganan->status === '1') {
                $langganan->update([
                    'status' => '2',
                    'start_date' => now(),
                    'end_date' => now()->addMonth(),
                ]);
            }
        }

        return response()->json(['message' => 'OK']);
    }

    private function pelangganId()
    {
        return Auth::guard('pelanggan')->id();
    }
}
