<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Menu;
use App\Models\Pelanggan;
use App\Models\Table;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Pembuat data uji yang dipakai bersama oleh test pemesanan dan kasir.
 */
trait BantuanData
{
    protected function buatKedai(array $atribut = []): User
    {
        return User::create(array_merge([
            'nama_user' => 'Kedai ' . Str::random(4),
            'email' => Str::random(8) . '@example.com',
            'password' => Hash::make('password'),
            'role' => '1',
        ], $atribut));
    }

    protected function buatPelanggan(User $kedai): Pelanggan
    {
        return Pelanggan::create([
            'user_id' => $kedai->id,
            'nama' => 'Budi',
            'email' => Str::random(8) . '@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    protected function buatMenu(User $kedai, int $harga, string $nama = 'Nasi Goreng'): Menu
    {
        return Menu::create([
            'user_id' => $kedai->id,
            'name' => $nama,
            'description' => 'Enak',
            'image' => 'images/menu/contoh.jpg',
            'price' => $harga,
        ]);
    }

    protected function buatMeja(User $kedai, string $nama = '1'): Table
    {
        return Table::create([
            'user_id' => $kedai->id,
            'name' => $nama,
            'guest_number' => 4,
            'status' => 'avaliable',
            'location' => 'inside',
        ]);
    }

    /**
     * Pesanan mandiri pelanggan: satu menu, 2 porsi x Rp12.000, lewat alur checkout sungguhan.
     *
     * @return array{0: Transaksi, 1: Pelanggan, 2: User}
     */
    protected function pesanMandiri(string $namaMenu = 'Nasi Goreng', ?User $kedai = null): array
    {
        $kedai ??= $this->buatKedai();
        $pelanggan = $this->buatPelanggan($kedai);
        $menu = $this->buatMenu($kedai, 12000, $namaMenu);
        Cart::create(['id_pelanggan' => $pelanggan->id, 'id_menu' => $menu->id, 'quantity' => 2]);

        $this->actingAs($pelanggan, 'pelanggan')->post('/carts/checkout', ['jenis' => 'take_away']);

        return [Transaksi::latest('id')->first(), $pelanggan, $kedai];
    }

    /**
     * Kembali menjadi tamu setelah actingAs() dengan guard lain.
     */
    protected function keluar(): void
    {
        config(['auth.defaults.guard' => 'web']);
        $this->app['auth']->forgetGuards();
    }
}
