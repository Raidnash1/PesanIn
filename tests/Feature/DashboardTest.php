<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dashboard pemilik: ringkasan penjualan & pesanan hari ini, hanya milik kedainya sendiri.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;
    use BantuanData;

    public function test_dashboard_menampilkan_ringkasan_hari_ini_milik_kedai_sendiri()
    {
        $kedai = $this->buatKedai(['pajak_persen' => 0, 'service_persen' => 0]);
        $lain = $this->buatKedai(['pajak_persen' => 0, 'service_persen' => 0]);

        $soto = $this->buatMenu($kedai, 23000, 'Soto Ayam');
        $this->actingAs($kedai)->post(route('kasir.store'), [
            'jenis' => 'take_away', 'aksi' => 'simpan', 'items' => [['menu_id' => $soto->id, 'qty' => 2]],
        ]);
        $lunas = Transaksi::latest('id')->first();
        $this->actingAs($kedai)->post(route('kasir.bayar', $lunas->kode), ['metode' => 'qris', 'jumlah' => 46000]);
        $this->actingAs($kedai)->post(route('kasir.store'), [
            'jenis' => 'take_away', 'aksi' => 'simpan', 'items' => [['menu_id' => $soto->id, 'qty' => 1]],
        ]);

        // Penjualan kedai lain tidak boleh ikut terhitung.
        $gudeg = $this->buatMenu($lain, 99000, 'Gudeg Rahasia');
        $this->actingAs($lain)->post(route('kasir.store'), [
            'jenis' => 'take_away', 'aksi' => 'simpan', 'items' => [['menu_id' => $gudeg->id, 'qty' => 1]],
        ]);
        $this->actingAs($lain)->post(route('kasir.bayar', Transaksi::latest('id')->first()->kode), ['metode' => 'tunai', 'jumlah' => 99000]);

        $this->actingAs($kedai)->get(route('admin.index'))
            ->assertOk()
            ->assertSee('Rp46.000')
            ->assertSee('1 tagihan dibayar')
            ->assertSee('Soto Ayam')
            ->assertDontSee('Gudeg Rahasia')
            ->assertDontSee('Rp99.000')
            ->assertViewHas('tagihanTerbuka', 1)
            ->assertViewHas('penjualan', 46000);
    }

    public function test_karyawan_tidak_bisa_membuka_dashboard_pemilik()
    {
        $kedai = $this->buatKedai();
        $kasir = \App\Models\User::create([
            'nama_user' => 'Dewi', 'email' => 'dewi@example.com', 'password' => bcrypt('password'),
            'role' => 'kasir', 'kedai_id' => $kedai->id, 'aktif' => true, 'email_verified_at' => now(),
        ]);

        $this->actingAs($kasir)->get(route('admin.index'))->assertForbidden();
    }
}
