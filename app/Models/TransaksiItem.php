<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiItem extends Model
{
    public const STATUS = [
        'menunggu' => 'Menunggu Kasir',
        'antri' => 'Antri',
        'dimasak' => 'Dimasak',
        'selesai' => 'Selesai',
        'batal' => 'Batal',
    ];

    /** Urutan status dapur. */
    public const ALUR_DAPUR = ['antri' => 'dimasak', 'dimasak' => 'selesai'];

    protected $guarded = ['id'];

    protected $casts = [
        'ke_dapur_at' => 'datetime',
        'harga' => 'integer',
        'qty' => 'integer',
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class);
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function getSubtotalAttribute(): int
    {
        return $this->harga * $this->qty;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
