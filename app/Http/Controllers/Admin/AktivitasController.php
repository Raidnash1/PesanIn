<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aktivitas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Pemilik: log tindakan penting kasir (batal, hapus item, diskon, kas keluar, shift).
 */
class AktivitasController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'aksi' => ['nullable', Rule::in(array_keys(Aktivitas::AKSI))],
            'user' => ['nullable', 'integer'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $aktivitas = Aktivitas::with('user')
            ->where('kedai_id', $this->kedaiId())
            ->when($data['aksi'] ?? null, fn ($q, $aksi) => $q->where('aksi', $aksi))
            ->when($data['user'] ?? null, fn ($q, $user) => $q->where('user_id', $user))
            ->when($data['tanggal'] ?? null, fn ($q, $tanggal) => $q->whereDate('created_at', $tanggal))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $pengguna = User::where(fn ($q) => $q->where('kedai_id', $this->kedaiId())->orWhere('id', $this->kedaiId()))
            ->orderBy('nama_user')
            ->get(['id', 'nama_user']);

        return view('admin.aktivitas.index', compact('aktivitas', 'pengguna'));
    }
}
