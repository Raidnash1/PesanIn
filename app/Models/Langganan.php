<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Langganan extends Model
{
    public const STATUS = [
        '1' => 'Menunggu Pembayaran',
        '2' => 'Aktif',
        '3' => 'Ditolak',
        '4' => 'Berakhir',
    ];

    protected $fillable = [
        'user_id',
        'paket_langganan_id',
        'status',
        'start_date',
        'end_date',
        'harga',
        'bukti_bayar',
        'catatan',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'harga' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paket()
    {
        return $this->belongsTo(PaketLangganan::class, 'paket_langganan_id');
    }

    public function getKodeAttribute(): string
    {
        return 'LGN-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[(string) $this->status] ?? '-';
    }

    public function menungguPembayaran(): bool
    {
        return (string) $this->status === '1';
    }
}
