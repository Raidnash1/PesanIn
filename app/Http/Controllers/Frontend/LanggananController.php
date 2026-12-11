<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Models\PaketLangganan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Langganan kedai ke PesanIn, dibayar manual (transfer / QRIS PesanIn)
 * lalu dikonfirmasi superadmin.
 */
class LanggananController extends Controller
{
    public function index()
    {
        $paketLangganan = PaketLangganan::all();

        $langgananSaya = Auth::guard('web')->check()
            ? Langganan::with('paket')->where('user_id', Auth::id())->latest('id')->first()
            : null;

        return view('langganan.index', compact('paketLangganan', 'langgananSaya'));
    }

    public function store(Request $request)
    {
        // Hanya pemilik kedai yang berlangganan, bukan akun karyawan.
        abort_unless(Auth::user()->isPemilik(), 403);

        $data = $request->validate([
            'id_paketLangganan' => ['required', 'exists:paket_langganans,id'],
        ]);

        $menunggu = Langganan::where('user_id', Auth::id())->where('status', '1')->latest('id')->first();
        if ($menunggu) {
            return redirect()->route('langganan.bayar', $menunggu)
                ->with('warning', 'Anda masih punya langganan yang menunggu pembayaran.');
        }

        // Harga selalu diambil dari database, bukan dari form.
        $paket = PaketLangganan::findOrFail($data['id_paketLangganan']);

        $langganan = Langganan::create([
            'user_id' => Auth::id(),
            'paket_langganan_id' => $paket->id,
            'harga' => (int) $paket->price,
            'status' => '1',
        ]);

        return redirect()->route('langganan.bayar', $langganan);
    }

    public function bayar(Langganan $langganan)
    {
        $this->pastikanPemilik($langganan);

        return view('langganan.paymentLangganan', [
            'langganan' => $langganan->load('paket'),
            'platform' => User::where('role', 'superadmin')->orderBy('id')->first(),
        ]);
    }

    public function unggahBukti(Request $request, Langganan $langganan)
    {
        $this->pastikanPemilik($langganan);

        if (! $langganan->menungguPembayaran()) {
            return redirect()->route('langganan.bayar', $langganan)->with('warning', 'Langganan ini sudah diproses.');
        }

        $request->validate([
            'bukti' => ['required', 'image', 'max:4096'],
        ]);

        // Disimpan di storage privat (bukan folder public) karena berisi data transaksi.
        $path = $request->file('bukti')->storeAs(
            'bukti-langganan',
            $langganan->id . '-' . Str::random(12) . '.' . $request->file('bukti')->extension(),
            'local'
        );

        if ($langganan->bukti_bayar) {
            Storage::disk('local')->delete($langganan->bukti_bayar);
        }

        $langganan->update(['bukti_bayar' => $path, 'catatan' => null]);

        return redirect()->route('langganan.bayar', $langganan)
            ->with('success', 'Bukti pembayaran terkirim. Langganan aktif setelah dikonfirmasi admin PesanIn.');
    }

    /**
     * Bukti pembayaran hanya bisa dilihat pemilik langganan dan superadmin.
     */
    public function lihatBukti(Langganan $langganan)
    {
        $user = Auth::user();
        abort_unless($user->role === 'superadmin' || (int) $langganan->user_id === (int) $user->id, 403);
        abort_unless($langganan->bukti_bayar && Storage::disk('local')->exists($langganan->bukti_bayar), 404);

        return response()->file(Storage::disk('local')->path($langganan->bukti_bayar));
    }

    private function pastikanPemilik(Langganan $langganan): void
    {
        abort_unless((int) $langganan->user_id === (int) Auth::id(), 403);
    }
}
