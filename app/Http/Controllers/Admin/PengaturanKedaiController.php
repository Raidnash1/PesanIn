<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PengaturanKedaiController extends Controller
{
    public function edit()
    {
        return view('admin.pengaturan.edit', ['kedai' => Auth::user()]);
    }

    /**
     * Tarif (pajak & service) dan informasi yang dicetak di struk.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'pajak_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'footer_struk' => ['nullable', 'string', 'max:255'],
            'lebar_struk' => ['required', Rule::in([58, 80])],
        ]);

        $data['qr_order_aktif'] = $request->boolean('qr_order_aktif');

        Auth::user()->update($data);

        return redirect()->route('admin.pengaturan.edit')->with('success', 'Pengaturan kedai disimpan.');
    }

    /**
     * Gambar QRIS statis kedai (dari aplikasi bank / e-wallet merchant).
     */
    public function updateQris(Request $request)
    {
        $request->validate([
            'qris' => ['required', 'image', 'max:2048'],
        ]);

        $kedai = Auth::user();
        $file = $request->file('qris');
        $nama = $kedai->id . '-' . Str::random(10) . '.' . $file->extension();
        $file->move(public_path('images/qris'), $nama);

        if ($kedai->qris_image) {
            File::delete(public_path($kedai->qris_image));
        }

        $kedai->update(['qris_image' => 'images/qris/' . $nama]);

        return redirect()->route('admin.pengaturan.edit')->with('success', 'QRIS berhasil disimpan.');
    }
}
