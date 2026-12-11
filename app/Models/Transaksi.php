<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    public const JENIS = [
        'dine_in' => 'Makan di tempat',
        'take_away' => 'Bawa pulang',
        'delivery' => 'Delivery',
    ];

    public const METODE = [
        'tunai' => 'Tunai',
        'qris' => 'QRIS',
        'transfer' => 'Transfer Bank',
        'debit' => 'Kartu Debit/Kredit',
    ];

    public const STATUS_BAYAR = [
        'belum' => 'Belum dibayar',
        'sebagian' => 'Dibayar sebagian',
        'lunas' => 'Lunas',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'dibayar_at' => 'datetime',
        'subtotal' => 'integer',
        'diskon' => 'integer',
        'service' => 'integer',
        'pajak' => 'integer',
        'total' => 'integer',
        'dibayar' => 'integer',
        'diskon_nilai' => 'float',
        'pajak_persen' => 'float',
        'service_persen' => 'float',
    ];

    public function items()
    {
        return $this->hasMany(TransaksiItem::class);
    }

    public function pembayarans()
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function kedai()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function meja()
    {
        return $this->belongsTo(Table::class, 'table_id');
    }

    public function scopeMilikKedai(Builder $query, $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function getSisaAttribute(): int
    {
        return max(0, $this->total - $this->dibayar);
    }

    public function getKembalianAttribute(): int
    {
        return (int) $this->pembayarans->sum('kembalian');
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getStatusBayarLabelAttribute(): string
    {
        return $this->status === 'batal' ? 'Dibatalkan' : (self::STATUS_BAYAR[$this->status_bayar] ?? $this->status_bayar);
    }

    public function getNamaTampilAttribute(): string
    {
        return $this->nama_pelanggan ?: ($this->pelanggan->nama ?? 'Pelanggan umum');
    }

    public function bisaDiubah(): bool
    {
        return $this->status === 'aktif' && $this->status_bayar !== 'lunas';
    }

    /**
     * Hitung ulang subtotal, diskon, service, pajak, dan total dari isi nota.
     * Urutan: diskon dulu, lalu service dari (subtotal - diskon), lalu pajak dari (dasar + service).
     */
    public function hitungUlang(): self
    {
        $subtotal = (int) $this->items()->where('status', '!=', 'batal')->get()
            ->sum(fn ($item) => $item->harga * $item->qty);

        $diskon = 0;
        if ($this->diskon_tipe === 'persen') {
            $diskon = (int) round($subtotal * min(100, $this->diskon_nilai) / 100);
        } elseif ($this->diskon_tipe === 'nominal') {
            $diskon = (int) min($subtotal, round($this->diskon_nilai));
        }

        $dasar = $subtotal - $diskon;
        $service = (int) round($dasar * $this->service_persen / 100);
        $pajak = (int) round(($dasar + $service) * $this->pajak_persen / 100);

        $this->fill([
            'subtotal' => $subtotal,
            'diskon' => $diskon,
            'service' => $service,
            'pajak' => $pajak,
            'total' => $dasar + $service + $pajak,
        ])->save();

        return $this;
    }

    /**
     * Kode pendek & mudah dibacakan, mis. PSN-261211-K7QX (tanpa O/0 dan I/1).
     */
    public static function kodeBaru(): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $acak = '';
            for ($i = 0; $i < 4; $i++) {
                $acak .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
            $kode = 'PSN-' . now()->format('ymd') . '-' . $acak;
        } while (self::where('kode', $kode)->exists());

        return $kode;
    }
}
