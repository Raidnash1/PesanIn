<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aktivitas;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Pemilik kedai mengelola akun kasir & dapur. Akun tidak dihapus (riwayat shift tetap utuh),
 * cukup dinonaktifkan.
 */
class KaryawanController extends Controller
{
    public function index()
    {
        $karyawan = User::where('kedai_id', Auth::id())->orderByDesc('aktif')->orderBy('nama_user')->get();
        $shiftTerbuka = Shift::belumDitutup()->whereIn('kasir_id', $karyawan->pluck('id'))->pluck('dibuka_at', 'kasir_id');

        return view('admin.karyawan.index', compact('karyawan', 'shiftTerbuka'));
    }

    public function create()
    {
        return view('admin.karyawan.form', ['karyawan' => new User(['role' => 'kasir'])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturan());

        $karyawan = User::create([
            'nama_user' => $data['nama_user'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'kedai_id' => Auth::id(),
            'aktif' => true,
            'email_verified_at' => now(),
        ]);

        Aktivitas::catat(Auth::user(), 'karyawan', "Menambah {$karyawan->peran_label} {$karyawan->nama_user}");

        return redirect()->route('admin.karyawan.index')
            ->with('success', "Akun {$karyawan->nama_user} dibuat. Login dengan email {$karyawan->email}.");
    }

    public function edit(User $karyawan)
    {
        $this->pastikanKaryawan($karyawan);

        return view('admin.karyawan.form', compact('karyawan'));
    }

    public function update(Request $request, User $karyawan)
    {
        $this->pastikanKaryawan($karyawan);
        $data = $request->validate($this->aturan($karyawan));

        $karyawan->fill([
            'nama_user' => $data['nama_user'],
            'email' => $data['email'],
            'role' => $data['role'],
        ]);

        if (! empty($data['password'])) {
            $karyawan->password = Hash::make($data['password']);
        }

        $karyawan->save();
        Aktivitas::catat(Auth::user(), 'karyawan', "Mengubah akun {$karyawan->nama_user}" . (! empty($data['password']) ? ' (password diganti)' : ''));

        return redirect()->route('admin.karyawan.index')->with('success', "Akun {$karyawan->nama_user} diperbarui.");
    }

    public function aktif(User $karyawan)
    {
        $this->pastikanKaryawan($karyawan);

        $karyawan->update(['aktif' => ! $karyawan->aktif]);
        Aktivitas::catat(Auth::user(), 'karyawan', ($karyawan->aktif ? 'Mengaktifkan ' : 'Menonaktifkan ') . $karyawan->nama_user);

        return redirect()->route('admin.karyawan.index')->with(
            $karyawan->aktif ? 'success' : 'warning',
            $karyawan->aktif ? "{$karyawan->nama_user} bisa login lagi." : "{$karyawan->nama_user} tidak bisa login lagi."
        );
    }

    private function aturan(?User $karyawan = null): array
    {
        return [
            'nama_user' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($karyawan?->id)],
            'role' => ['required', Rule::in(User::PERAN_KARYAWAN)],
            'password' => [$karyawan ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ];
    }

    private function pastikanKaryawan(User $karyawan): void
    {
        abort_unless((int) $karyawan->kedai_id === (int) Auth::id(), 404);
    }
}
