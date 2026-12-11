<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Langganan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Superadmin PesanIn: konfirmasi pembayaran langganan kedai.
 */
class LanggananController extends Controller
{
    public function index()
    {
        $menunggu = Langganan::with(['user', 'paket'])->where('status', '1')->orderBy('id')->get();
        $riwayat = Langganan::with(['user', 'paket'])->where('status', '!=', '1')->latest('updated_at')->limit(50)->get();

        return view('superadmin.langganan', compact('menunggu', 'riwayat'));
    }

    public function konfirmasi(Langganan $langganan)
    {
        if (! $langganan->menungguPembayaran()) {
            return redirect()->back()->with('warning', "{$langganan->kode} sudah diproses.");
        }

        // Paket belum punya durasi sendiri; masa aktif 1 bulan sejak dikonfirmasi.
        $langganan->update([
            'status' => '2',
            'start_date' => now(),
            'end_date' => now()->addMonth(),
            'catatan' => null,
        ]);

        return redirect()->back()->with('success', "{$langganan->kode} aktif sampai " . $langganan->end_date->format('d-m-Y') . '.');
    }

    public function tolak(Request $request, Langganan $langganan)
    {
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:255']]);

        if (! $langganan->menungguPembayaran()) {
            return redirect()->back()->with('warning', "{$langganan->kode} sudah diproses.");
        }

        $langganan->update(['status' => '3', 'catatan' => $data['catatan'] ?? 'Pembayaran tidak ditemukan']);

        return redirect()->back()->with('warning', "{$langganan->kode} ditolak.");
    }

    public function pengaturan()
    {
        return view('superadmin.pengaturan', ['admin' => Auth::user()]);
    }

    /**
     * Rekening / instruksi dan QRIS PesanIn yang ditampilkan ke kedai saat membayar langganan.
     */
    public function simpanPengaturan(Request $request)
    {
        $data = $request->validate([
            'info_pembayaran' => ['nullable', 'string', 'max:1000'],
            'qris' => ['nullable', 'image', 'max:2048'],
        ]);

        $admin = Auth::user();
        $admin->info_pembayaran = $data['info_pembayaran'] ?? null;

        if ($request->hasFile('qris')) {
            $nama = 'pesanin-' . Str::random(10) . '.' . $request->file('qris')->extension();
            $request->file('qris')->move(public_path('images/qris'), $nama);
            if ($admin->qris_image) {
                File::delete(public_path($admin->qris_image));
            }
            $admin->qris_image = 'images/qris/' . $nama;
        }

        $admin->save();

        return redirect()->route('superadmin.pengaturan')->with('success', 'Info pembayaran disimpan.');
    }
}
