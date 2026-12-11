<?php

namespace App\Models;

use App\Enums\TableLocation;
use App\Enums\TableStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Table extends Model
{
    use HasFactory;
    protected $fillable = ['user_id', 'name', 'guest_number', 'status', 'location', 'qr_token'];

    protected $casts = [
        'status' => TableStatus::class,
        'location' => TableLocation::class
    ];

    protected static function booted()
    {
        static::creating(function (Table $meja) {
            $meja->qr_token ??= self::tokenBaru();
        });
    }

    public static function tokenBaru(): string
    {
        return Str::random(32);
    }

    public function kedai()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transaksis()
    {
        return $this->hasMany(Transaksi::class);
    }

    /**
     * Alamat yang dibuka saat QR di meja dipindai.
     */
    public function getUrlPesanAttribute(): string
    {
        return route('meja.menu', $this->qr_token);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
}
