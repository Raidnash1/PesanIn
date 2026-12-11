<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Table;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika inti POS, dipakai oleh layar kasir maupun pesanan mandiri pelanggan.
 * Harga selalu diambil dari database, tidak pernah dari input pengguna.
 */
class Kasir
{
    /**
     * @param  array  $data   jenis, table_id, nama_pelanggan, catatan, diskon_tipe, diskon_nilai
     * @param  array  $items  [['menu_id' => 1, 'qty' => 2, 'catatan' => 'pedas'], ...]
     * @param  string $sumber kasir (langsung ke dapur) | pelanggan / qr (ke dapur setelah diterima kasir atau lunas)
     */
    public function buatTransaksi(User $kedai, array $data, array $items, string $sumber, ?User $kasir = null, ?Pelanggan $pelanggan = null): Transaksi
    {
        $mejaId = $data['table_id'] ?? null;
        if ($mejaId && ! Table::where('id', $mejaId)->where('user_id', $kedai->id)->exists()) {
            throw ValidationException::withMessages(['table_id' => 'Meja tidak ditemukan.']);
        }

        return DB::transaction(function () use ($kedai, $data, $items, $sumber, $kasir, $pelanggan, $mejaId) {
            $transaksi = Transaksi::create([
                'kode' => Transaksi::kodeBaru(),
                'user_id' => $kedai->id,
                'kasir_id' => $kasir?->id,
                'pelanggan_id' => $pelanggan?->id,
                'nama_pelanggan' => $data['nama_pelanggan'] ?? null,
                'jenis' => $data['jenis'] ?? 'dine_in',
                'table_id' => ($data['jenis'] ?? 'dine_in') === 'dine_in' ? $mejaId : null,
                'sumber' => $sumber,
                'catatan' => $data['catatan'] ?? null,
                'diskon_tipe' => ! empty($data['diskon_nilai']) ? ($data['diskon_tipe'] ?? 'nominal') : null,
                'diskon_nilai' => $data['diskon_nilai'] ?? 0,
                // Tarif disalin ke nota supaya perubahan pengaturan tidak mengubah nota lama.
                'pajak_persen' => $kedai->pajak_persen ?? 0,
                'service_persen' => $kedai->service_persen ?? 0,
            ]);

            $this->simpanItem($transaksi, $items, $sumber === 'kasir' ? 'antri' : 'menunggu');

            return $transaksi->hitungUlang();
        });
    }

    /**
     * @param  bool  $keDapur  true bila ditambahkan kasir (langsung ke dapur), false bila dari pesanan mandiri
     */
    public function tambahItem(Transaksi $transaksi, array $items, bool $keDapur = true): Transaksi
    {
        $this->pastikanBisaDiubah($transaksi);

        return DB::transaction(function () use ($transaksi, $items, $keDapur) {
            $this->simpanItem($transaksi, $items, $keDapur ? 'antri' : 'menunggu');

            return $transaksi->hitungUlang();
        });
    }

    public function hapusItem(Transaksi $transaksi, int $itemId): Transaksi
    {
        $this->pastikanBisaDiubah($transaksi);

        if ($transaksi->dibayar > 0) {
            throw ValidationException::withMessages(['item' => 'Tagihan sudah dibayar sebagian, item tidak bisa dihapus.']);
        }

        $transaksi->items()->where('id', $itemId)->delete();

        return $transaksi->hitungUlang();
    }

    public function aturDiskon(Transaksi $transaksi, ?string $tipe, float $nilai): Transaksi
    {
        $this->pastikanBisaDiubah($transaksi);

        // Dalam transaksi DB: jika total jadi di bawah yang sudah dibayar, perubahan dibatalkan.
        return DB::transaction(function () use ($transaksi, $tipe, $nilai) {
            $transaksi->fill([
                'diskon_tipe' => $nilai > 0 ? $tipe : null,
                'diskon_nilai' => max(0, $nilai),
            ]);

            $transaksi->hitungUlang();

            if ($transaksi->dibayar > $transaksi->total) {
                throw ValidationException::withMessages(['diskon' => 'Total setelah diskon lebih kecil dari yang sudah dibayar.']);
            }

            return $transaksi;
        });
    }

    /**
     * Catat satu pembayaran. Bisa berkali-kali (split / campur metode) sampai lunas.
     */
    public function bayar(Transaksi $transaksi, string $metode, int $jumlah, ?int $diterima = null, ?User $kasir = null, ?string $catatan = null, ?int $shiftId = null): Pembayaran
    {
        if (! array_key_exists($metode, Transaksi::METODE)) {
            throw ValidationException::withMessages(['metode' => 'Metode pembayaran tidak dikenal.']);
        }

        return DB::transaction(function () use ($transaksi, $metode, $jumlah, $diterima, $kasir, $catatan, $shiftId) {
            $transaksi = Transaksi::whereKey($transaksi->id)->lockForUpdate()->first();
            $this->pastikanBisaDiubah($transaksi);

            if ($transaksi->total <= 0) {
                throw ValidationException::withMessages(['jumlah' => 'Tagihan masih kosong.']);
            }

            $jumlah = min($jumlah, $transaksi->sisa);
            if ($jumlah <= 0) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah pembayaran harus lebih dari 0.']);
            }

            if ($metode === 'tunai') {
                $diterima = $diterima ?: $jumlah;
                if ($diterima < $jumlah) {
                    throw ValidationException::withMessages(['diterima' => 'Uang diterima kurang dari jumlah yang dibayar.']);
                }
            } else {
                $diterima = $jumlah;
            }

            $pembayaran = $transaksi->pembayarans()->create([
                'metode' => $metode,
                'jumlah' => $jumlah,
                'diterima' => $diterima,
                'kembalian' => $diterima - $jumlah,
                'catatan' => $catatan,
                'kasir_id' => $kasir?->id,
                'shift_id' => $shiftId,
            ]);

            $transaksi->dibayar += $jumlah;

            if ($transaksi->dibayar >= $transaksi->total) {
                $transaksi->status_bayar = 'lunas';
                $transaksi->status = 'selesai';
                $transaksi->dibayar_at = now();
                // Pesanan mandiri yang belum diterima kasir langsung dikirim ke dapur.
                $this->kirimKeDapur($transaksi);
            } else {
                $transaksi->status_bayar = 'sebagian';
            }

            $transaksi->save();

            return $pembayaran;
        });
    }

    /**
     * Kasir menerima pesanan mandiri (QR meja / aplikasi): item yang menunggu dikirim ke dapur
     * tanpa harus lunas dulu (bayar belakangan).
     */
    public function terimaPesanan(Transaksi $transaksi): int
    {
        $this->pastikanBisaDiubah($transaksi);

        $jumlah = $this->kirimKeDapur($transaksi);

        if ($jumlah === 0) {
            throw ValidationException::withMessages(['transaksi' => 'Tidak ada pesanan baru yang menunggu.']);
        }

        return $jumlah;
    }

    public function batalkan(Transaksi $transaksi): Transaksi
    {
        $this->pastikanBisaDiubah($transaksi);

        if ($transaksi->dibayar > 0) {
            throw ValidationException::withMessages(['transaksi' => 'Tagihan yang sudah dibayar tidak bisa dibatalkan.']);
        }

        DB::transaction(function () use ($transaksi) {
            $transaksi->update(['status' => 'batal']);
            $transaksi->items()->update(['status' => 'batal']);
        });

        return $transaksi;
    }

    private function simpanItem(Transaksi $transaksi, array $items, string $status): void
    {
        $items = collect($items)->filter(fn ($i) => ! empty($i['menu_id']) && (int) ($i['qty'] ?? 0) > 0);

        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Pilih minimal satu menu.']);
        }

        $menus = Menu::where('user_id', $transaksi->user_id)
            ->whereIn('id', $items->pluck('menu_id'))
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $menu = $menus->get((int) $item['menu_id']);

            if (! $menu) {
                throw ValidationException::withMessages(['items' => 'Ada menu yang tidak tersedia di kedai ini.']);
            }

            if (! $menu->tersedia) {
                throw ValidationException::withMessages(['items' => "Maaf, {$menu->name} sedang habis."]);
            }

            $transaksi->items()->create([
                'menu_id' => $menu->id,
                'nama_menu' => $menu->name,
                'harga' => (int) $menu->price,
                'qty' => (int) $item['qty'],
                'catatan' => isset($item['catatan']) ? mb_substr(trim($item['catatan']), 0, 150) ?: null : null,
                'status' => $status,
                'ke_dapur_at' => $status === 'antri' ? now() : null,
            ]);
        }
    }

    private function kirimKeDapur(Transaksi $transaksi): int
    {
        return $transaksi->items()->where('status', 'menunggu')->update(['status' => 'antri', 'ke_dapur_at' => now()]);
    }

    private function pastikanBisaDiubah(Transaksi $transaksi): void
    {
        if (! $transaksi->bisaDiubah()) {
            throw ValidationException::withMessages(['transaksi' => 'Tagihan ini sudah ditutup.']);
        }
    }
}
