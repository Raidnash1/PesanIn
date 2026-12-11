<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'jumlah' => 'integer',
        'diterima' => 'integer',
        'kembalian' => 'integer',
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function getMetodeLabelAttribute(): string
    {
        return Transaksi::METODE[$this->metode] ?? ucfirst($this->metode);
    }
}
