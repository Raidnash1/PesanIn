<?php

namespace App\Services;

use App\Models\Transaksi;
use App\Models\TransaksiItem;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Alur dapur: Antri -> Dimasak -> Selesai, per item maupun per tiket (satu tagihan).
 */
class Dapur
{
    public const AKSI_TIKET = [
        'masak' => ['dari' => ['antri'], 'ke' => 'dimasak'],
        'selesai' => ['dari' => ['antri', 'dimasak'], 'ke' => 'selesai'],
    ];

    /**
     * Tiket yang sedang dikerjakan dapur, yang paling lama menunggu di depan.
     */
    public function tiketAktif(int $kedaiId): Collection
    {
        return Transaksi::milikKedai($kedaiId)
            ->where('status', '!=', 'batal')
            ->whereHas('items', fn ($q) => $q->whereIn('status', ['antri', 'dimasak']))
            ->with([
                'meja',
                'pelanggan',
                'items' => fn ($q) => $q->whereIn('status', ['antri', 'dimasak'])->orderBy('id'),
            ])
            ->get()
            ->sortBy(fn (Transaksi $t) => self::masukDapur($t)->getTimestamp())
            ->values();
    }

    /**
     * Waktu tiket mulai menunggu di dapur (item paling awal yang masuk).
     */
    public static function masukDapur(Transaksi $transaksi): \Carbon\CarbonInterface
    {
        return $transaksi->items->min('ke_dapur_at') ?? $transaksi->created_at;
    }

    public function majukan(TransaksiItem $item): string
    {
        if ($item->status === 'menunggu') {
            throw ValidationException::withMessages(['item' => 'Pesanan ini belum diterima kasir / belum dibayar.']);
        }

        $berikutnya = TransaksiItem::ALUR_DAPUR[$item->status] ?? null;

        if (! $berikutnya) {
            throw ValidationException::withMessages(['item' => 'Pesanan sudah selesai.']);
        }

        $item->update(['status' => $berikutnya]);

        return $berikutnya;
    }

    public function prosesTiket(Transaksi $transaksi, string $aksi): int
    {
        $aturan = self::AKSI_TIKET[$aksi] ?? null;

        if (! $aturan) {
            throw ValidationException::withMessages(['aksi' => 'Aksi tidak dikenal.']);
        }

        return $transaksi->items()->whereIn('status', $aturan['dari'])->update(['status' => $aturan['ke']]);
    }
}
