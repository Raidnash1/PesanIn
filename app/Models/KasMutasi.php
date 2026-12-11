<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Uang masuk / keluar laci kasir di luar penjualan (mis. tambah uang kembalian, beli es batu).
 */
class KasMutasi extends Model
{
    public const JENIS = ['masuk' => 'Kas masuk', 'keluar' => 'Kas keluar'];

    protected $guarded = ['id'];

    protected $casts = ['jumlah' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
