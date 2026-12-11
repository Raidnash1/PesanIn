<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'tersedia' => 'boolean',
    ];

    /**
     * Menu baru selalu tersedia (nilai default kolom belum terbaca sebelum disimpan ulang).
     */
    protected $attributes = [
        'tersedia' => true,
    ];

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'category_menu');
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function Order()
    {
        return $this->hasMany(Order::class);
    }
    public function carts()
    {
        return $this->hasMany(Cart::class);
    }
}
