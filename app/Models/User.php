<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    // protected $fillable = [
    //     'name',
    //     'email',
    //     'password',
    // ];
    public function menus()
    {
        return $this->hasMany(Menu::class);
    }
    public function langganan()
    {
        return $this->hasMany(Langganan::class,  'id_langganan');
    }

    protected $guarded = [
        'id'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'qr_order_aktif' => 'boolean',
        'aktif' => 'boolean',
    ];

    /** Peran akun kedai. '1' = pemilik (nilai lama dipertahankan). */
    public const PERAN = [
        '1' => 'Pemilik',
        'kasir' => 'Kasir',
        'dapur' => 'Dapur',
    ];

    public const PERAN_KARYAWAN = ['kasir', 'dapur'];

    /**
     * Akun pemilik kedai tempat karyawan ini bekerja.
     */
    public function pemilik()
    {
        return $this->belongsTo(User::class, 'kedai_id');
    }

    public function karyawan()
    {
        return $this->hasMany(User::class, 'kedai_id');
    }

    /**
     * ID kedai yang datanya dipakai: milik sendiri untuk pemilik, milik atasan untuk karyawan.
     */
    public function kedaiId(): int
    {
        return (int) ($this->kedai_id ?: $this->id);
    }

    /**
     * Profil kedai (nama, pajak, QRIS, info struk) yang dipakai akun ini.
     */
    public function profilKedai(): self
    {
        return $this->kedai_id ? $this->pemilik : $this;
    }

    public function isPemilik(): bool
    {
        return (string) $this->role === '1';
    }

    public function getPeranLabelAttribute(): string
    {
        return self::PERAN[(string) $this->role] ?? ucfirst((string) $this->role);
    }
}
