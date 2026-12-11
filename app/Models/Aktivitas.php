<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catatan tindakan penting kasir (batal, hapus item, diskon, shift, kas) untuk diperiksa pemilik.
 */
class Aktivitas extends Model
{
    public const AKSI = [
        'buka_shift' => 'Buka shift',
        'tutup_shift' => 'Tutup shift',
        'kas_masuk' => 'Kas masuk',
        'kas_keluar' => 'Kas keluar',
        'batal_tagihan' => 'Batalkan tagihan',
        'hapus_item' => 'Hapus item',
        'diskon' => 'Ubah diskon',
        'karyawan' => 'Kelola karyawan',
    ];

    /** Aksi yang perlu diperhatikan pemilik. */
    public const PENTING = ['batal_tagihan', 'hapus_item', 'diskon', 'kas_keluar'];

    protected $table = 'aktivitas';

    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getAksiLabelAttribute(): string
    {
        return self::AKSI[$this->aksi] ?? $this->aksi;
    }

    public static function catat(User $user, string $aksi, ?string $keterangan = null, ?string $kode = null): self
    {
        return static::create([
            'kedai_id' => $user->kedaiId(),
            'user_id' => $user->id,
            'aksi' => $aksi,
            'kode' => $kode,
            'keterangan' => $keterangan ? mb_substr($keterangan, 0, 255) : null,
        ]);
    }
}
