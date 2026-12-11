<?php

namespace App\Services;

use App\Models\Aktivitas;
use App\Models\KasMutasi;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Shift kasir: modal awal laci, uang masuk/keluar, lalu tutup dengan menghitung uang di laci.
 */
class KelolaShift
{
    public function buka(User $kasir, int $kasAwal): Shift
    {
        return DB::transaction(function () use ($kasir, $kasAwal) {
            // Kunci baris akun supaya dua klik bersamaan tidak membuka dua shift.
            User::whereKey($kasir->id)->lockForUpdate()->first();

            if (Shift::milik($kasir)) {
                throw ValidationException::withMessages(['shift' => 'Anda masih punya shift yang terbuka.']);
            }

            $shift = Shift::create([
                'user_id' => $kasir->kedaiId(),
                'kasir_id' => $kasir->id,
                'kas_awal' => max(0, $kasAwal),
                'dibuka_at' => now(),
            ]);

            Aktivitas::catat($kasir, 'buka_shift', 'Kas awal ' . $this->rupiah($shift->kas_awal), $this->kode($shift));

            return $shift;
        });
    }

    public function catatKas(Shift $shift, User $user, string $jenis, int $jumlah, string $keterangan): KasMutasi
    {
        $this->pastikanTerbuka($shift);

        if (! array_key_exists($jenis, KasMutasi::JENIS)) {
            throw ValidationException::withMessages(['jenis' => 'Jenis kas tidak dikenal.']);
        }

        if ($jenis === 'keluar' && $jumlah > $this->ringkasan($shift)['kas_seharusnya']) {
            throw ValidationException::withMessages(['jumlah' => 'Kas keluar melebihi uang yang seharusnya ada di laci.']);
        }

        $mutasi = $shift->kasMutasis()->create([
            'user_id' => $user->id,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'keterangan' => $keterangan,
        ]);

        Aktivitas::catat($user, 'kas_' . $jenis, $this->rupiah($jumlah) . ' — ' . $keterangan, $this->kode($shift));

        return $mutasi;
    }

    public function tutup(Shift $shift, User $penutup, int $kasDihitung, ?string $catatan = null): Shift
    {
        return DB::transaction(function () use ($shift, $penutup, $kasDihitung, $catatan) {
            $shift = Shift::whereKey($shift->id)->lockForUpdate()->first();
            $this->pastikanTerbuka($shift);

            $seharusnya = $this->ringkasan($shift)['kas_seharusnya'];

            $shift->update([
                'ditutup_at' => now(),
                'ditutup_oleh' => $penutup->id,
                'kas_seharusnya' => $seharusnya,
                'kas_dihitung' => max(0, $kasDihitung),
                'selisih' => max(0, $kasDihitung) - $seharusnya,
                'catatan' => $catatan,
            ]);

            Aktivitas::catat($penutup, 'tutup_shift', sprintf(
                'Seharusnya %s, dihitung %s, selisih %s',
                $this->rupiah($seharusnya),
                $this->rupiah($shift->kas_dihitung),
                $this->rupiah($shift->selisih)
            ), $this->kode($shift));

            return $shift;
        });
    }

    /**
     * Rekap shift: penjualan per metode, kas masuk/keluar, dan uang yang seharusnya ada di laci.
     */
    public function ringkasan(Shift $shift): array
    {
        $pembayaran = $shift->pembayarans()->get(['transaksi_id', 'metode', 'jumlah']);
        $mutasi = $shift->kasMutasis()->get(['jenis', 'jumlah']);

        $perMetode = collect(Transaksi::METODE)->map(fn ($label, $metode) => [
            'label' => $label,
            'kali' => $pembayaran->where('metode', $metode)->count(),
            'total' => (int) $pembayaran->where('metode', $metode)->sum('jumlah'),
        ]);

        $tunai = $perMetode['tunai']['total'];
        $masuk = (int) $mutasi->where('jenis', 'masuk')->sum('jumlah');
        $keluar = (int) $mutasi->where('jenis', 'keluar')->sum('jumlah');

        $penting = Aktivitas::where('user_id', $shift->kasir_id)
            ->whereIn('aksi', ['batal_tagihan', 'hapus_item', 'diskon'])
            ->where('created_at', '>=', $shift->dibuka_at)
            ->when($shift->ditutup_at, fn ($q) => $q->where('created_at', '<=', $shift->ditutup_at))
            ->get(['aksi']);

        return [
            'per_metode' => $perMetode,
            'total_penjualan' => (int) $pembayaran->sum('jumlah'),
            'jumlah_tagihan' => $pembayaran->pluck('transaksi_id')->unique()->count(),
            'penjualan_tunai' => $tunai,
            'kas_masuk' => $masuk,
            'kas_keluar' => $keluar,
            'kas_seharusnya' => $shift->kas_awal + $tunai + $masuk - $keluar,
            'pembatalan' => $penting->where('aksi', 'batal_tagihan')->count(),
            'hapus_item' => $penting->where('aksi', 'hapus_item')->count(),
            'diskon' => $penting->where('aksi', 'diskon')->count(),
        ];
    }

    public function kode(Shift $shift): string
    {
        return 'SHIFT-' . $shift->id;
    }

    private function pastikanTerbuka(?Shift $shift): void
    {
        if (! $shift || ! $shift->terbuka()) {
            throw ValidationException::withMessages(['shift' => 'Shift ini sudah ditutup.']);
        }
    }

    private function rupiah(int $nilai): string
    {
        return ($nilai < 0 ? '-' : '') . 'Rp' . number_format(abs($nilai), 0, ',', '.');
    }
}
