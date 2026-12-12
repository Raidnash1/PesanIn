<?php

namespace Tests\Feature;

use App\Models\Table;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 2: pesan lewat QR meja, kasir menerima, layar dapur, menu habis, denah meja.
 */
class DapurDanQrMejaTest extends TestCase
{
    use RefreshDatabase;
    use BantuanData;

    // ---------------------------------------------------------------- QR meja

    public function test_meja_baru_otomatis_punya_token_qr_acak()
    {
        $kedai = $this->buatKedai();
        $a = $this->buatMeja($kedai, '1');
        $b = $this->buatMeja($kedai, '2');

        $this->assertSame(32, strlen($a->qr_token));
        $this->assertNotSame($a->qr_token, $b->qr_token);
        $this->assertStringEndsWith('/meja/' . $a->qr_token, $a->url_pesan);
    }

    public function test_tamu_membuka_menu_dari_qr_tanpa_login()
    {
        $kedai = $this->buatKedai(['nama_user' => 'Warung Bu Sri']);
        $meja = $this->buatMeja($kedai, '7');
        $this->buatMenu($kedai, 15000, 'Soto Ayam');
        $this->buatMenu($this->buatKedai(), 9000, 'Menu Kedai Lain');

        $this->get(route('meja.menu', $meja->qr_token))
            ->assertOk()
            ->assertSee('Warung Bu Sri')
            ->assertSee('Meja 7')
            ->assertSee('Soto Ayam')
            ->assertDontSee('Menu Kedai Lain');

        $this->get('/meja/token-asal-asalan')->assertNotFound();
    }

    public function test_pesanan_qr_masuk_kasir_dulu_lalu_ke_dapur_setelah_diterima()
    {
        [$kedai, $meja, $menu] = $this->siapkanKedai();

        $this->pesanDariMeja($meja, [['menu_id' => $menu->id, 'qty' => 2, 'catatan' => 'tidak pedas']], 'Rina')
            ->assertRedirect();

        $transaksi = Transaksi::sole();
        $this->assertSame('qr', $transaksi->sumber);
        $this->assertSame('dine_in', $transaksi->jenis);
        $this->assertSame($meja->id, (int) $transaksi->table_id);
        $this->assertSame('Rina', $transaksi->nama_pelanggan);
        $this->assertSame(30000, $transaksi->total);

        $item = $transaksi->items()->sole();
        $this->assertSame('menunggu', $item->status);
        $this->assertSame('tidak pedas', $item->catatan);
        $this->assertNull($item->ke_dapur_at);

        // Belum diterima: belum muncul di dapur, tapi muncul di kasir.
        $this->actingAs($kedai)->get(route('dapur.tiket'))->assertOk()->assertDontSee($transaksi->kode);
        $this->actingAs($kedai)->get(route('kasir.index'))->assertOk()->assertSee('Menunggu Diterima')->assertSee('Rina');
        $this->actingAs($kedai)->getJson(route('kasir.notifikasi'))->assertOk()->assertJson(['jumlah' => 1]);

        $this->actingAs($kedai)->post(route('kasir.terima', $transaksi->kode))->assertSessionHas('success');

        $item->refresh();
        $this->assertSame('antri', $item->status);
        $this->assertNotNull($item->ke_dapur_at);
        $this->assertSame('belum', $transaksi->fresh()->status_bayar, 'Diterima tanpa harus lunas (bayar belakangan).');

        $this->actingAs($kedai)->get(route('dapur.tiket'))->assertOk()
            ->assertSee($transaksi->kode)->assertSee('Meja ' . $meja->name)->assertSee('tidak pedas');

        // Tidak ada lagi yang menunggu.
        $this->actingAs($kedai)->post(route('kasir.terima', $transaksi->kode))->assertSessionHasErrors('transaksi');
    }

    public function test_pesanan_qr_yang_langsung_dibayar_otomatis_masuk_dapur()
    {
        [$kedai, $meja, $menu] = $this->siapkanKedai();
        $this->pesanDariMeja($meja, [['menu_id' => $menu->id, 'qty' => 1]]);
        $transaksi = Transaksi::sole();

        $this->actingAs($kedai)->post(route('kasir.bayar', $transaksi->kode), ['metode' => 'qris', 'jumlah' => 15000]);

        $this->assertSame('antri', $transaksi->items()->sole()->status);
        $this->assertSame('lunas', $transaksi->fresh()->status_bayar);
    }

    public function test_pesanan_susulan_dari_meja_yang_sama_masuk_tagihan_yang_sama()
    {
        [$kedai, $meja, $menu] = $this->siapkanKedai();
        $es = $this->buatMenu($kedai, 5000, 'Es Teh');

        $this->pesanDariMeja($meja, [['menu_id' => $menu->id, 'qty' => 1]]);
        $this->pesanDariMeja($meja, [['menu_id' => $es->id, 'qty' => 2]]);

        $transaksi = Transaksi::sole();
        $this->assertSame(25000, $transaksi->total);
        $this->assertSame(2, $transaksi->items()->where('status', 'menunggu')->count());

        // Setelah lunas, pesanan berikutnya membuka tagihan baru.
        $this->actingAs($kedai)->post(route('kasir.bayar', $transaksi->kode), ['metode' => 'tunai', 'jumlah' => 25000, 'diterima' => 25000]);
        $this->keluar();
        $this->pesanDariMeja($meja, [['menu_id' => $es->id, 'qty' => 1]]);

        $this->assertSame(2, Transaksi::count());
    }

    public function test_item_tambahan_kasir_pada_tagihan_qr_langsung_ke_dapur()
    {
        [$kedai, $meja, $menu] = $this->siapkanKedai();
        $this->pesanDariMeja($meja, [['menu_id' => $menu->id, 'qty' => 1]]);
        $transaksi = Transaksi::sole();

        $this->actingAs($kedai)->post(route('kasir.item.store', $transaksi->kode), [
            'items' => [['menu_id' => $menu->id, 'qty' => 1]],
        ]);

        $this->assertEqualsCanonicalizing(['menunggu', 'antri'], $transaksi->items()->pluck('status')->all());
    }

    public function test_status_pesanan_hanya_bisa_dilihat_dari_hp_pemesan()
    {
        [, $meja, $menu] = $this->siapkanKedai();
        $this->pesanDariMeja($meja, [['menu_id' => $menu->id, 'qty' => 1]], 'Rina')
            ->assertRedirect(route('meja.pesanan', [$meja->qr_token, Transaksi::sole()->kode]));
        $kode = Transaksi::sole()->kode;

        $this->get(route('meja.pesanan', [$meja->qr_token, $kode]))
            ->assertOk()->assertSee($kode)->assertSee('Menunggu kasir');
        $this->get(route('meja.menu', $meja->qr_token))->assertSee($kode);

        // Browser lain (sesi baru) tidak bisa menebak kode pesanan orang lain.
        $this->flushSession();
        $this->get(route('meja.pesanan', [$meja->qr_token, $kode]))->assertNotFound();
        $this->get(route('meja.menu', $meja->qr_token))->assertDontSee($kode);
    }

    public function test_qr_meja_tidak_bisa_memesan_menu_kedai_lain_atau_menu_habis()
    {
        [, $meja, $menu] = $this->siapkanKedai();
        $menuLain = $this->buatMenu($this->buatKedai(), 1000, 'Menu Kedai Lain');

        $this->pesanDariMeja($meja, [['menu_id' => $menuLain->id, 'qty' => 1]])->assertSessionHasErrors('items');

        $menu->update(['tersedia' => false]);
        $this->pesanDariMeja($meja, [['menu_id' => $menu->id, 'qty' => 1]])->assertSessionHasErrors('items');

        $this->get(route('meja.menu', $meja->qr_token))->assertSee('Habis');
        $this->assertSame(0, Transaksi::count());
    }

    public function test_validasi_pesanan_qr()
    {
        [, $meja, $menu] = $this->siapkanKedai();

        $this->post(route('meja.pesan', $meja->qr_token), ['items' => [['menu_id' => $menu->id, 'qty' => 1]]])
            ->assertSessionHasErrors('nama_pelanggan');
        $this->post(route('meja.pesan', $meja->qr_token), ['nama_pelanggan' => 'Rina', 'items' => []])
            ->assertSessionHasErrors('items');
        $this->post(route('meja.pesan', $meja->qr_token), ['nama_pelanggan' => 'Rina', 'items' => [['menu_id' => $menu->id, 'qty' => 500]]])
            ->assertSessionHasErrors('items.0.qty');

        $this->assertSame(0, Transaksi::count());
    }

    public function test_kedai_bisa_mematikan_pesan_lewat_qr()
    {
        [$kedai, $meja, $menu] = $this->siapkanKedai();

        $this->actingAs($kedai)->post(route('admin.pengaturan.update'), [
            'pajak_persen' => 0, 'service_persen' => 0, 'lebar_struk' => 58, 'qr_order_aktif' => '0',
        ]);
        $this->assertFalse($kedai->fresh()->qr_order_aktif);

        $this->keluar();
        $this->get(route('meja.menu', $meja->qr_token))->assertOk()->assertSee('sedang tidak tersedia');
        $this->pesanDariMeja($meja, [['menu_id' => $menu->id, 'qty' => 1]])->assertSessionHas('warning');
        $this->assertSame(0, Transaksi::count());
    }

    public function test_cetak_dan_ganti_qr_meja()
    {
        [$kedai, $meja] = $this->siapkanKedai();
        $tokenLama = $meja->qr_token;

        $this->actingAs($kedai)->get(route('admin.tables.index'))->assertOk()->assertSee('Cetak QR');
        $this->actingAs($kedai)->get(route('admin.tables.qr', $meja))->assertOk()->assertSee('<svg', false)->assertSee($tokenLama);
        $this->actingAs($kedai)->get(route('admin.tables.qr.semua'))->assertOk()->assertSee('Meja ' . $meja->name);

        $this->actingAs($this->buatKedai())->get(route('admin.tables.qr', $meja))->assertForbidden();
        $this->actingAs($this->buatKedai())->post(route('admin.tables.qr.reset', $meja))->assertForbidden();

        $this->actingAs($kedai)->post(route('admin.tables.qr.reset', $meja))->assertSessionHas('success');
        $this->assertNotSame($tokenLama, $meja->fresh()->qr_token);

        $this->keluar();
        $this->get(route('meja.menu', $tokenLama))->assertNotFound();
        $this->get(route('meja.menu', $meja->fresh()->qr_token))->assertOk();
    }

    // ---------------------------------------------------------------- layar dapur

    public function test_layar_dapur_memajukan_item_dan_tiket()
    {
        [$kedai, $meja, $menu] = $this->siapkanKedai();
        $es = $this->buatMenu($kedai, 5000, 'Es Teh');
        $transaksi = $this->pesanKasir($kedai, [$menu->id, $es->id], $meja);
        [$soto, $teh] = $transaksi->items()->orderBy('id')->get()->all();

        $this->actingAs($kedai)->get(route('dapur.index'))->assertOk()->assertSee($transaksi->kode)->assertSee('Es Teh');

        // Per item (JSON, dipakai layar dapur).
        $this->actingAs($kedai)->postJson(route('dapur.item', $soto->id))->assertOk()->assertJson(['status' => 'dimasak']);

        // Satu tiket sekaligus.
        $this->actingAs($kedai)->postJson(route('dapur.proses', $transaksi->kode), ['aksi' => 'masak'])->assertJson(['diubah' => 1]);
        $this->assertSame('dimasak', $teh->fresh()->status);

        $this->actingAs($kedai)->postJson(route('dapur.proses', $transaksi->kode), ['aksi' => 'selesai'])->assertJson(['diubah' => 2]);
        $this->assertSame(['selesai', 'selesai'], $transaksi->items()->orderBy('id')->pluck('status')->all());

        // Tiket yang selesai hilang dari layar dapur.
        $this->actingAs($kedai)->get(route('dapur.tiket'))->assertOk()->assertDontSee($transaksi->kode);

        $this->actingAs($kedai)->postJson(route('dapur.item', $soto->id))->assertStatus(422);
        $this->actingAs($kedai)->postJson(route('dapur.proses', $transaksi->kode), ['aksi' => 'hapus'])->assertStatus(422);
    }

    public function test_tiket_dapur_diurutkan_dari_yang_paling_lama_menunggu()
    {
        [$kedai, , $menu] = $this->siapkanKedai();
        $lama = $this->pesanKasir($kedai, [$menu->id]);
        $baru = $this->pesanKasir($kedai, [$menu->id]);
        $lama->items()->update(['ke_dapur_at' => now()->subMinutes(25)]);

        $this->actingAs($kedai)->get(route('dapur.tiket'))
            ->assertOk()
            ->assertSeeInOrder([$lama->kode, $baru->kode])
            ->assertSee('25<small> mnt</small>', false);
    }

    public function test_dapur_kedai_lain_tidak_bisa_mengubah_pesanan()
    {
        [$kedai, , $menu] = $this->siapkanKedai();
        $transaksi = $this->pesanKasir($kedai, [$menu->id]);
        $item = $transaksi->items()->sole();
        $lain = $this->buatKedai();

        $this->actingAs($lain)->get(route('dapur.tiket'))->assertOk()->assertDontSee($transaksi->kode);
        $this->actingAs($lain)->postJson(route('dapur.item', $item->id))->assertNotFound();
        $this->actingAs($lain)->postJson(route('dapur.proses', $transaksi->kode), ['aksi' => 'selesai'])->assertNotFound();
        $this->actingAs($lain)->get(route('dapur.cetak', $transaksi->kode))->assertNotFound();
        $this->actingAs($lain)->postJson(route('dapur.menu', $menu->id))->assertForbidden();

        $this->assertSame('antri', $item->fresh()->status);

        $this->keluar();
        $this->get(route('dapur.index'))->assertRedirect(route('login'));
    }

    public function test_cetak_tiket_dapur_tanpa_harga()
    {
        [$kedai, $meja, $menu] = $this->siapkanKedai();
        $transaksi = $this->pesanKasir($kedai, [$menu->id], $meja);

        $this->actingAs($kedai)->get(route('dapur.cetak', $transaksi->kode))
            ->assertOk()
            ->assertSee('TIKET DAPUR')
            ->assertSee('MEJA ' . $meja->name)
            ->assertSee('Soto Ayam')
            ->assertDontSee('15.000');
    }

    public function test_dapur_menandai_menu_habis_dan_kasir_tidak_bisa_menjualnya()
    {
        [$kedai, , $menu] = $this->siapkanKedai();

        $this->actingAs($kedai)->postJson(route('dapur.menu', $menu->id))->assertOk()->assertJson(['tersedia' => false]);
        $this->assertFalse($menu->fresh()->tersedia);

        $this->actingAs($kedai)->get(route('kasir.index'))->assertOk()->assertSee('Habis');
        $this->actingAs($kedai)->post(route('kasir.store'), [
            'jenis' => 'take_away', 'aksi' => 'simpan', 'items' => [['menu_id' => $menu->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');

        $this->actingAs($kedai)->postJson(route('dapur.menu', $menu->id))->assertJson(['tersedia' => true]);
        $this->assertTrue($menu->fresh()->tersedia);
    }

    // ---------------------------------------------------------------- denah meja

    public function test_denah_meja_menampilkan_meja_kosong_terisi_dan_pesanan_baru()
    {
        [$kedai, $mejaQr, $menu] = $this->siapkanKedai();
        $mejaKasir = $this->buatMeja($kedai, 'B2');
        $mejaKosong = $this->buatMeja($kedai, 'C3');

        $this->pesanDariMeja($mejaQr, [['menu_id' => $menu->id, 'qty' => 1]], 'Rina');
        $this->pesanKasir($kedai, [$menu->id], $mejaKasir);

        $this->actingAs($kedai)->get(route('kasir.meja'))
            ->assertOk()
            ->assertSee('Rina')
            ->assertSee('1 menunggu kasir')
            ->assertSee('1 di dapur')
            ->assertSee(route('kasir.index', ['meja' => $mejaKosong->id]), false);

        $this->actingAs($kedai)->get(route('kasir.index', ['meja' => $mejaKosong->id]))
            ->assertOk()
            ->assertSee('value="' . $mejaKosong->id . '" selected', false);
    }

    // ---------------------------------------------------------------- bantuan

    /**
     * @return array{0: User, 1: Table, 2: \App\Models\Menu}
     */
    private function siapkanKedai(): array
    {
        $kedai = $this->buatKedai();

        return [$kedai, $this->buatMeja($kedai, 'A1'), $this->buatMenu($kedai, 15000, 'Soto Ayam')];
    }

    private function pesanDariMeja(Table $meja, array $items, string $nama = 'Tamu')
    {
        return $this->post(route('meja.pesan', $meja->qr_token), ['nama_pelanggan' => $nama, 'items' => $items]);
    }

    private function pesanKasir(User $kedai, array $menuIds, ?Table $meja = null): Transaksi
    {
        $this->actingAs($kedai)->post(route('kasir.store'), [
            'jenis' => $meja ? 'dine_in' : 'take_away',
            'table_id' => $meja?->id,
            'aksi' => 'simpan',
            'items' => array_map(fn ($id) => ['menu_id' => $id, 'qty' => 1], $menuIds),
        ]);
        $this->keluar();

        return Transaksi::latest('id')->first();
    }
}
