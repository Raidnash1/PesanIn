<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'dibuka_at' => 'datetime',
        'ditutup_at' => 'datetime',
        'kas_awal' => 'integer',
        'kas_seharusnya' => 'integer',
        'kas_dihitung' => 'integer',
        'selisih' => 'integer',
    ];

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function penutup()
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }

    public function kasMutasis()
    {
        return $this->hasMany(KasMutasi::class)->orderBy('id');
    }

    public function pembayarans()
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function scopeBelumDitutup(Builder $query): Builder
    {
        return $query->whereNull('ditutup_at');
    }

    public function terbuka(): bool
    {
        return $this->ditutup_at === null;
    }

    /**
     * Shift yang sedang dibuka oleh pengguna ini, bila ada.
     */
    public static function milik(User $user): ?self
    {
        return static::belumDitutup()->where('kasir_id', $user->id)->latest('id')->first();
    }
}
