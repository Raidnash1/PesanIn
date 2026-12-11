<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Layar kasir (POS): jenis pesanan, open bill, diskon/pajak/service,
 * pembayaran campur & kembalian, pembatalan, dan struk.
 */
class KasirTest extends TestCase
{
    use RefreshDatabase;
    use BantuanData;

    public function test_layar_kasir_hanya_menampilkan_menu_kedai_sendiri()
    {
        $kedai = $this->buatKedai();
        $this->buatMenu($kedai, 15000, 'Bakso Urat');
        $this->buatMenu($this->buatKedai(), 15000, 'Menu Tetangga');

        $this->actingAs($kedai)->get(route('kasir.index'))
            ->assertOk()
            ->assertSee('Bakso Urat')
            ->assertDontSee('Menu Tetangga');
    }

    public function test_simpan_open_bill_makan_di_tempat()
    {
        $kedai = $this->buatKedai();
        $meja = $this->buatMeja($kedai, '5');
        $nasi = $this->buatMenu($kedai, 15000, 'Nasi Goreng');

        $this->actingAs($kedai)->post(route('kasir.store'), [
            'jenis' => 'dine_in',
            'table_id' => $meja->id,
            'nama_pelanggan' => 'Pak Andi',
            'aksi' => 'simpan',
            'items' => [['menu_id' => $nasi->id, 'qty' => 2, 'catatan' => 'tidak pedas', 'harga' => 1]],
        ])->assertRedirect(route('kasir.index'));

        $transaksi = Transaksi::with('items')->sole();
        $this->assertSame('aktif', $transaksi->status);
        $this->assertSame('belum', $transaksi->status_bayar);
        $this->assertSame('kasir', $transaksi->sumber);
        $this->assertSame($kedai->id, (int) $transaksi->kasir_id);
        $this->assertSame(30000, $transaksi->total, 'Harga dari database, bukan dari form');
        $this->assertSame('antri', $transaksi->items->first()->status, 'Pesanan kasir langsung masuk dapur');
        $this->assertSame('tidak pedas', $transaksi->items->first()->catatan);

        $this->actingAs($kedai)->get(route('kasir.index'))
            ->assertSee($transaksi->kode)
            ->assertSee('Meja 5 (4 orang) — terisi', false);
    }

    public function test_tombol_bayar_langsung_membuka_halaman_pembayaran()
    {
        $kedai = $this->buatKedai();
        $menu = $this->buatMenu($kedai, 20000);

        $response = $this->actingAs($kedai)->post(route('kasir.store'), [
            'jenis' => 'take_away',
            'aksi' => 'bayar',
            'items' => [['menu_id' => $menu->id, 'qty' => 1]],
        ]);

        $transaksi = Transaksi::sole();
        $this->assertNull($transaksi->table_id, 'Bawa pulang tidak memakai meja');
        $response->assertRedirect(route('kasir.show', $transaksi->kode));
        $this->actingAs($kedai)->get(route('kasir.show', $transaksi->kode))
            ->assertOk()->assertSee('Terima Pembayaran')->assertSee('Rp20.000');
    }

    public function test_menu_atau_meja_kedai_lain_ditolak()
    {
        $kedai = $this->buatKedai();
        $kedaiLain = $this->buatKedai();
        $menuSaya = $this->buatMenu($kedai, 10000);

        $this->actingAs($kedai)->post(route('kasir.store'), [
            'jenis' => 'take_away', 'aksi' => 'simpan',
            'items' => [['menu_id' => $this->buatMenu($kedaiLain, 10000)->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');

        $this->actingAs($kedai)->post(route('kasir.store'), [
            'jenis' => 'dine_in', 'aksi' => 'simpan', 'table_id' => $this->buatMeja($kedaiLain)->id,
            'items' => [['menu_id' => $menuSaya->id, 'qty' => 1]],
        ])->assertSessionHasErrors('table_id');

        $this->assertSame(0, Transaksi::count());
    }

    public function test_perhitungan_diskon_service_dan_pajak()
    {
        $kedai = $this->buatKedai(['pajak_persen' => 10, 'service_persen' => 5]);
        $menu = $this->buatMenu($kedai, 50000);

        $this->actingAs($kedai)->post(route('kasir.store'), [
            'jenis' => 'dine_in', 'aksi' => 'simpan',
            'diskon_tipe' => 'persen', 'diskon_nilai' => 10,
            'items' => [['menu_id' => $menu->id, 'qty' => 2]],
        ]);

        // 100.000 - diskon 10% = 90.000; service 5% = 4.500; pajak 10% x 94.500 = 9.450
        $t = Transaksi::sole();
        $this->assertSame(100000, $t->subtotal);
        $this->assertSame(10000, $t->diskon);
        $this->assertSame(4500, $t->service);
        $this->assertSame(9450, $t->pajak);
        $this->assertSame(103950, $t->total);

        // Tarif disalin ke nota: mengubah pengaturan tidak mengubah tagihan yang sudah ada.
        $kedai->update(['pajak_persen' => 0]);
        $this->actingAs($kedai)->post(route('kasir.diskon', $t->kode), ['diskon_tipe' => 'nominal', 'diskon_nilai' => 0]);
        $this->assertSame(10500, $t->fresh()->pajak);
    }

    public function test_tambah_dan_hapus_item_open_bill()
    {
        $kedai = $this->buatKedai();
        $nasi = $this->buatMenu($kedai, 15000, 'Nasi Goreng');
        $teh = $this->buatMenu($kedai, 5000, 'Es Teh');
        $t = $this->bukaTagihan($kedai, [['menu_id' => $nasi->id, 'qty' => 1]]);

        $this->actingAs($kedai)->get(route('kasir.index', ['tambah' => $t->kode]))->assertOk()->assertSee('Tambah ke ' . $t->kode);

        $this->actingAs($kedai)->post(route('kasir.item.store', $t->kode), [
            'items' => [['menu_id' => $teh->id, 'qty' => 2]],
        ])->assertRedirect(route('kasir.show', $t->kode));
        $this->assertSame(25000, $t->fresh()->total);

        $itemTeh = $t->items()->where('menu_id', $teh->id)->first();
        $this->actingAs($kedai)->delete(route('kasir.item.destroy', [$t->kode, $itemTeh->id]));
        $this->assertSame(15000, $t->fresh()->total);
    }

    public function test_bayar_campur_metode_dengan_kembalian()
    {
        $kedai = $this->buatKedai();
        $t = $this->bukaTagihan($kedai, [['menu_id' => $this->buatMenu($kedai, 25000)->id, 'qty' => 2]]);

        // 50.000: sebagian lewat QRIS, sisanya tunai dengan uang 50.000.
        $this->actingAs($kedai)->post(route('kasir.bayar', $t->kode), ['metode' => 'qris', 'jumlah' => 20000, 'catatan' => 'REF123']);
        $t->refresh();
        $this->assertSame('sebagian', $t->status_bayar);
        $this->assertSame(30000, $t->sisa);
        $this->assertSame('aktif', $t->status);

        $this->actingAs($kedai)->post(route('kasir.bayar', $t->kode), ['metode' => 'tunai', 'jumlah' => 30000, 'diterima' => 50000])
            ->assertSessionHas('success', 'Pembayaran diterima. Kembalian: Rp20.000');

        $t->refresh();
        $this->assertSame('lunas', $t->status_bayar);
        $this->assertSame('selesai', $t->status);
        $this->assertNotNull($t->dibayar_at);
        $this->assertSame(['qris', 'tunai'], $t->pembayarans()->orderBy('id')->pluck('metode')->all());
        $this->assertSame(20000, $t->kembalian);

        // Tagihan lunas sudah ditutup.
        $this->actingAs($kedai)->post(route('kasir.bayar', $t->kode), ['metode' => 'tunai', 'jumlah' => 1000])
            ->assertSessionHasErrors('transaksi');
        $this->actingAs($kedai)->post(route('kasir.item.store', $t->kode), ['items' => [['menu_id' => 1, 'qty' => 1]]])
            ->assertSessionHasErrors('transaksi');
        $this->assertSame(2, $t->pembayarans()->count());

        $this->actingAs($kedai)->get(route('kasir.show', $t->kode))->assertOk()->assertSee('Lunas')->assertSee('Cetak Struk');
    }

    public function test_uang_tunai_kurang_ditolak_dan_bayar_lebih_dibatasi_sisa()
    {
        $kedai = $this->buatKedai();
        $t = $this->bukaTagihan($kedai, [['menu_id' => $this->buatMenu($kedai, 30000)->id, 'qty' => 1]]);

        $this->actingAs($kedai)->post(route('kasir.bayar', $t->kode), ['metode' => 'tunai', 'jumlah' => 30000, 'diterima' => 20000])
            ->assertSessionHasErrors('diterima');
        $this->assertSame(0, $t->fresh()->dibayar);

        $this->actingAs($kedai)->post(route('kasir.bayar', $t->kode), ['metode' => 'debit', 'jumlah' => 999999]);
        $this->assertSame(30000, $t->pembayarans()->sole()->jumlah);
        $this->assertSame('lunas', $t->fresh()->status_bayar);
    }

    public function test_batalkan_tagihan_belum_dibayar()
    {
        $kedai = $this->buatKedai();
        $menu = $this->buatMenu($kedai, 10000);
        $t = $this->bukaTagihan($kedai, [['menu_id' => $menu->id, 'qty' => 1]]);

        $this->actingAs($kedai)->post(route('kasir.batal', $t->kode))->assertRedirect(route('kasir.index'));
        $this->assertSame('batal', $t->fresh()->status);
        $this->assertSame(['batal'], $t->items()->pluck('status')->unique()->values()->all());
        $this->actingAs($kedai)->get(route('kasir.index')); // pesan flash "dibatalkan" tampil di sini
        $this->actingAs($kedai)->get('/pesanan')->assertDontSee($t->kode);

        // Yang sudah dibayar sebagian tidak bisa dibatalkan.
        $t2 = $this->bukaTagihan($kedai, [['menu_id' => $menu->id, 'qty' => 2]]);
        $this->actingAs($kedai)->post(route('kasir.bayar', $t2->kode), ['metode' => 'tunai', 'jumlah' => 5000]);
        $this->actingAs($kedai)->post(route('kasir.batal', $t2->kode))->assertSessionHasErrors('transaksi');
        $this->assertSame('aktif', $t2->fresh()->status);
    }

    public function test_diskon_tidak_boleh_membuat_total_di_bawah_yang_sudah_dibayar()
    {
        $kedai = $this->buatKedai();
        $t = $this->bukaTagihan($kedai, [['menu_id' => $this->buatMenu($kedai, 40000)->id, 'qty' => 1]]);
        $this->actingAs($kedai)->post(route('kasir.bayar', $t->kode), ['metode' => 'qris', 'jumlah' => 30000]);

        $this->actingAs($kedai)->post(route('kasir.diskon', $t->kode), ['diskon_tipe' => 'nominal', 'diskon_nilai' => 20000])
            ->assertSessionHasErrors('diskon');

        $this->assertSame(40000, $t->fresh()->total);
    }

    public function test_struk_dan_bill_bisa_dicetak()
    {
        $kedai = $this->buatKedai([
            'nama_user' => 'Warung Bu Sri',
            'alamat' => 'Jl. Kaliurang 5',
            'footer_struk' => 'Matur nuwun',
            'lebar_struk' => 80,
        ]);
        $t = $this->bukaTagihan($kedai, [['menu_id' => $this->buatMenu($kedai, 18000, 'Gudeg')->id, 'qty' => 1]]);

        $this->actingAs($kedai)->get(route('kasir.struk', $t->kode))
            ->assertOk()
            ->assertSee('Warung Bu Sri')
            ->assertSee('Gudeg')
            ->assertSee('BELUM LUNAS')
            ->assertSee('80mm', false);

        $this->actingAs($kedai)->post(route('kasir.bayar', $t->kode), ['metode' => 'tunai', 'jumlah' => 18000, 'diterima' => 20000]);

        $this->actingAs($kedai)->get(route('kasir.struk', $t->kode))
            ->assertOk()
            ->assertSee('Jl. Kaliurang 5')
            ->assertSee('Kembali')
            ->assertSee('2.000')
            ->assertSee('Matur nuwun')
            ->assertDontSee('BELUM LUNAS');
    }

    public function test_kedai_lain_tidak_bisa_membuka_atau_membayar_tagihan()
    {
        $kedai = $this->buatKedai();
        $t = $this->bukaTagihan($kedai, [['menu_id' => $this->buatMenu($kedai, 10000)->id, 'qty' => 1]]);
        $kedaiLain = $this->buatKedai();

        $this->actingAs($kedaiLain)->get(route('kasir.show', $t->kode))->assertNotFound();
        $this->actingAs($kedaiLain)->get(route('kasir.struk', $t->kode))->assertNotFound();
        $this->actingAs($kedaiLain)->post(route('kasir.bayar', $t->kode), ['metode' => 'tunai', 'jumlah' => 10000])->assertNotFound();
        $this->assertSame(0, $t->fresh()->dibayar);
    }

    private function bukaTagihan(User $kedai, array $items, string $jenis = 'dine_in'): Transaksi
    {
        $this->actingAs($kedai)->post(route('kasir.store'), [
            'jenis' => $jenis,
            'aksi' => 'simpan',
            'items' => $items,
        ])->assertSessionHasNoErrors();

        return Transaksi::latest('id')->first();
    }
}
