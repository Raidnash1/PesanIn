<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KasMutasi;
use App\Models\Shift;
use App\Models\User;
use App\Services\KelolaShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Shift kasir: buka dengan modal awal, catat kas masuk/keluar, tutup dengan hitung uang laci.
 */
class ShiftController extends Controller
{
    public function __construct(private KelolaShift $kelola)
    {
    }

    public function index()
    {
        $shift = Shift::milik(Auth::user());

        return view('admin.shift.index', [
            'shift' => $shift?->load('kasMutasis.user'),
            'ringkasan' => $shift ? $this->kelola->ringkasan($shift) : null,
            'riwayat' => Shift::where('kasir_id', Auth::id())->whereNotNull('ditutup_at')->latest('id')->limit(10)->get(),
        ]);
    }

    public function buka(Request $request)
    {
        $data = $request->validate(['kas_awal' => ['required', 'integer', 'min:0', 'max:1000000000']]);
        $this->kelola->buka(Auth::user(), (int) $data['kas_awal']);

        return redirect()->route('shift.index')->with('success', 'Shift dibuka. Selamat bekerja!');
    }

    public function kas(Request $request, Shift $shift)
    {
        $this->pastikanBoleh($shift);

        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(KasMutasi::JENIS))],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'keterangan' => ['required', 'string', 'max:150'],
        ]);

        $this->kelola->catatKas($shift, Auth::user(), $data['jenis'], (int) $data['jumlah'], $data['keterangan']);

        return redirect()->back()->with('success', KasMutasi::JENIS[$data['jenis']] . ' dicatat.');
    }

    public function tutup(Request $request, Shift $shift)
    {
        $this->pastikanBoleh($shift);

        $data = $request->validate([
            'kas_dihitung' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $shift = $this->kelola->tutup($shift, Auth::user(), (int) $data['kas_dihitung'], $data['catatan'] ?? null);

        $pesan = match (true) {
            $shift->selisih === 0 => 'Shift ditutup. Uang laci pas.',
            $shift->selisih > 0 => 'Shift ditutup. Uang laci lebih Rp' . number_format($shift->selisih, 0, ',', '.') . '.',
            default => 'Shift ditutup. Uang laci kurang Rp' . number_format(abs($shift->selisih), 0, ',', '.') . '.',
        };

        return redirect()->route('shift.show', $shift)->with($shift->selisih === 0 ? 'success' : 'warning', $pesan);
    }

    public function show(Shift $shift)
    {
        $this->pastikanBoleh($shift);
        $this->pastikanBolehLihatAngka($shift);

        return view('admin.shift.show', $this->dataLaporan($shift));
    }

    /**
     * Laporan shift untuk printer thermal.
     */
    public function cetak(Shift $shift)
    {
        $this->pastikanBoleh($shift);
        $this->pastikanBolehLihatAngka($shift);

        return view('admin.shift.cetak', $this->dataLaporan($shift));
    }

    /**
     * Pemilik: semua shift kedai, terbaru di atas.
     */
    public function riwayat(Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'kasir' => ['nullable', 'integer'],
        ]);

        $shifts = Shift::with('kasir')
            ->withSum('pembayarans as total_penjualan', 'jumlah')
            ->where('user_id', $this->kedaiId())
            ->when($data['tanggal'] ?? null, fn ($q, $tanggal) => $q->whereDate('dibuka_at', $tanggal))
            ->when($data['kasir'] ?? null, fn ($q, $kasir) => $q->where('kasir_id', $kasir))
            ->latest('dibuka_at')
            ->paginate(30)
            ->withQueryString();

        $kasir = User::where(fn ($q) => $q->where('kedai_id', $this->kedaiId())->orWhere('id', $this->kedaiId()))
            ->orderBy('nama_user')
            ->get(['id', 'nama_user']);

        return view('admin.shift.riwayat', compact('shifts', 'kasir'));
    }

    private function dataLaporan(Shift $shift): array
    {
        $shift->load(['kasir', 'penutup', 'kasMutasis.user', 'pembayarans' => fn ($q) => $q->with('transaksi')->orderBy('id')]);

        return [
            'shift' => $shift,
            'ringkasan' => $this->kelola->ringkasan($shift),
            'kedai' => $this->kedai(),
            'kode' => $this->kelola->kode($shift),
        ];
    }

    /**
     * Tutup shift "buta": selama shift berjalan, kasir tidak melihat uang yang seharusnya di laci.
     */
    private function pastikanBolehLihatAngka(Shift $shift): void
    {
        if ($shift->terbuka() && ! Auth::user()->isPemilik()) {
            abort(redirect()->route('shift.index'));
        }
    }

    /**
     * Kasir hanya mengelola shift miliknya; pemilik boleh melihat & menutup shift siapa pun di kedainya.
     */
    private function pastikanBoleh(Shift $shift): void
    {
        $user = Auth::user();

        abort_unless(
            (int) $shift->user_id === $user->kedaiId() && ($user->isPemilik() || (int) $shift->kasir_id === (int) $user->id),
            404
        );
    }
}
