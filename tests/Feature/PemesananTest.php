<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Langganan;
use App\Models\PaketLangganan;
use App\Models\Transaksi;
use App\Models\TransaksiItem;
use App\Models\User;
use App\Services\Midtrans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pesanan mandiri pelanggan, alur dapur, pengaturan kedai, dan langganan.
 */
class PemesananTest extends TestCase
{
    use RefreshDatabase;
    use BantuanData;

    private $midtrans;

    protected function setUp(): void
    {
        parent::setUp();

        config(['midtrans.server_key2' => 'kunci-langganan']);

        // Midtrans palsu untuk pembayaran langganan: tidak memanggil server sungguhan.
        $this->midtrans = new class extends Midtrans {
            public array $params = [];

            public function snapToken(array $params, string $serverKey): string
            {
                $this->params = $params;

                return '11111111-2222-3333-4444-555555555555';
            }
        };
        $this->app->instance(Midtrans::class, $this->midtrans);
    }

    // ---------------------------------------------------------------- pesanan mandiri

    public function test_checkout_pelanggan_membuat_satu_tagihan_untuk_seluruh_keranjang()
    {
        $kedai = $this->buatKedai(['pajak_persen' => 10]);
        $pelanggan = $this->buatPelanggan($kedai);
        $meja = $this->buatMeja($kedai, '7');
        $nasi = $this->buatMenu($kedai, 15000, 'Nasi Goreng');
        $teh = $this->buatMenu($kedai, 5000, 'Es Teh');
        Cart::create(['id_pelanggan' => $pelanggan->id, 'id_menu' => $nasi->id, 'quantity' => 2]);
        Cart::create(['id_pelanggan' => $pelanggan->id, 'id_menu' => $teh->id, 'quantity' => 3]);

        $response = $this->actingAs($pelanggan, 'pelanggan')->post('/carts/checkout', [
            'jenis' => 'dine_in',
            'table_id' => $meja->id,
            'catatan' => 'Sambal dipisah',
        ]);

        $transaksi = Transaksi::with('items')->sole();
        $this->assertMatchesRegularExpression('/^PSN-\d{6}-[A-HJ-NP-Z2-9]{4}$/', $transaksi->kode);
        $this->assertSame('pelanggan', $transaksi->sumber);
        $this->assertSame($meja->id, (int) $transaksi->table_id);
        $this->assertSame(45000, $transaksi->subtotal);
        $this->assertSame(4500, $transaksi->pajak);
        $this->assertSame(49500, $transaksi->total);
        $this->assertSame(['menunggu'], $transaksi->items->pluck('status')->unique()->values()->all());
        $this->assertSame(0, Cart::count());
        $response->assertRedirect(route('pembayaran', $transaksi->kode));

        $this->actingAs($pelanggan, 'pelanggan')->get(route('pembayaran', $transaksi->kode))
            ->assertOk()
            ->assertSee($transaksi->kode)
            ->assertSee('Rp49.500')
            ->assertSee('Meja 7')
            ->assertSee('Bayar di kasir')
            ->assertDontSee('Bayar dengan QRIS');
    }

    public function test_halaman_bayar_menampilkan_qris_kedai()
    {
        [$transaksi, $pelanggan, $kedai] = $this->pesanMandiri();
        $kedai->update(['qris_image' => 'images/qris/contoh.png']);

        $this->actingAs($pelanggan, 'pelanggan')->get(route('pembayaran', $transaksi->kode))
            ->assertOk()
            ->assertSee('Bayar dengan QRIS')
            ->assertSee('images/qris/contoh.png');
    }

    public function test_setelah_kasir_mencatat_pembayaran_pesanan_masuk_dapur()
    {
        [$transaksi, $pelanggan, $kedai] = $this->pesanMandiri();

        // Kasir melihat tagihan di daftar "belum dibayar".
        $this->actingAs($kedai)->get('/pesanan/pembayaran')->assertOk()->assertSee($transaksi->kode);

        $this->actingAs($kedai)->post(route('kasir.bayar', $transaksi->kode), ['metode' => 'qris', 'jumlah' => 24000])
            ->assertSessionHasNoErrors();

        $transaksi->refresh();
        $this->assertSame('lunas', $transaksi->status_bayar);
        $this->assertSame('selesai', $transaksi->status);
        $this->assertSame(['antri'], $transaksi->items()->pluck('status')->unique()->values()->all());

        // Halaman bayar pelanggan sekarang diarahkan ke invoice.
        $this->actingAs($pelanggan, 'pelanggan')->get(route('pembayaran', $transaksi->kode))
            ->assertRedirect(route('invoice', $transaksi->kode));
        $this->actingAs($pelanggan, 'pelanggan')->get(route('invoice', $transaksi->kode))
            ->assertOk()->assertSee('Lunas')->assertSee('QRIS')->assertSee('Antri');
    }

    public function test_checkout_keranjang_kosong_tidak_membuat_tagihan()
    {
        $pelanggan = $this->buatPelanggan($this->buatKedai());

        $this->actingAs($pelanggan, 'pelanggan')->post('/carts/checkout', ['jenis' => 'take_away'])
            ->assertRedirect(route('cart', $pelanggan->id));

        $this->assertSame(0, Transaksi::count());
    }

    public function test_pelanggan_tidak_bisa_memilih_meja_kedai_lain()
    {
        $kedai = $this->buatKedai();
        $pelanggan = $this->buatPelanggan($kedai);
        Cart::create(['id_pelanggan' => $pelanggan->id, 'id_menu' => $this->buatMenu($kedai, 10000)->id, 'quantity' => 1]);
        $mejaLain = $this->buatMeja($this->buatKedai());

        $this->actingAs($pelanggan, 'pelanggan')
            ->post('/carts/checkout', ['jenis' => 'dine_in', 'table_id' => $mejaLain->id])
            ->assertSessionHasErrors('table_id');

        $this->assertSame(0, Transaksi::count());
        $this->assertSame(1, Cart::count(), 'Keranjang tidak boleh hilang saat checkout gagal');
    }

    public function test_tamu_tidak_bisa_checkout()
    {
        $this->post('/carts/checkout', ['jenis' => 'take_away'])->assertRedirect(route('login'));
    }

    // ---------------------------------------------------------------- keranjang

    public function test_ubah_jumlah_dan_hapus_item_keranjang()
    {
        $kedai = $this->buatKedai();
        $pelanggan = $this->buatPelanggan($kedai);
        $menu = $this->buatMenu($kedai, 10000);
        $this->buatMeja($kedai, '3');

        $this->actingAs($pelanggan, 'pelanggan')->post('/carts/add', ['id_menu' => $menu->id, 'quantity' => 1]);
        $this->actingAs($pelanggan, 'pelanggan')->post('/carts/update', ['id_menu' => $menu->id, 'aksi' => 'tambah']);
        $this->assertSame(2, (int) Cart::first()->quantity);

        $this->actingAs($pelanggan, 'pelanggan')->get(route('cart', $pelanggan->id))->assertOk()->assertSee('Meja 3');

        $this->actingAs($pelanggan, 'pelanggan')->post('/carts/update', ['id_menu' => $menu->id, 'aksi' => 'kurang']);
        $this->actingAs($pelanggan, 'pelanggan')->post('/carts/update', ['id_menu' => $menu->id, 'aksi' => 'kurang']);
        $this->assertSame(0, Cart::count(), 'Jumlah 0 berarti item dihapus');

        $this->actingAs($pelanggan, 'pelanggan')->post('/carts/add', ['id_menu' => $menu->id, 'quantity' => 1]);
        $this->actingAs($pelanggan, 'pelanggan')->post('/carts/remove', ['id_menu' => $menu->id]);
        $this->assertSame(0, Cart::count());
    }

    public function test_pelanggan_tidak_bisa_memesan_menu_kedai_lain()
    {
        $pelanggan = $this->buatPelanggan($this->buatKedai());
        $menuKedaiLain = $this->buatMenu($this->buatKedai(), 10000);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post('/carts/add', ['id_menu' => $menuKedaiLain->id, 'quantity' => 1])
            ->assertSessionHas('error');

        $this->assertSame(0, Cart::count());
    }

    // ---------------------------------------------------------------- invoice & riwayat

    public function test_pelanggan_tidak_bisa_melihat_tagihan_orang_lain()
    {
        [$transaksi, $pemilik, $kedai] = $this->pesanMandiri();
        $orangLain = $this->buatPelanggan($kedai);

        $this->actingAs($pemilik, 'pelanggan')->get(route('invoice', $transaksi->kode))->assertOk()->assertSee($transaksi->kode);
        $this->actingAs($orangLain, 'pelanggan')->get(route('invoice', $transaksi->kode))->assertNotFound();
        $this->actingAs($orangLain, 'pelanggan')->get(route('pembayaran', $transaksi->kode))->assertNotFound();
    }

    public function test_riwayat_transaksi_tampil()
    {
        [$transaksi, $pelanggan] = $this->pesanMandiri();

        $this->actingAs($pelanggan, 'pelanggan')->get('/orders')->assertOk()->assertSee($transaksi->kode);
    }

    // ---------------------------------------------------------------- alur dapur

    public function test_status_dapur_maju_antri_dimasak_selesai()
    {
        [$transaksi, , $kedai] = $this->pesanMandiri('Soto');
        $item = $transaksi->items()->first();

        // Belum dibayar: tidak bisa diproses dapur.
        $this->actingAs($kedai)->post(route('ubah-status', $item->id))->assertSessionHas('warning');
        $this->assertSame('menunggu', $item->fresh()->status);

        $this->actingAs($kedai)->post(route('kasir.bayar', $transaksi->kode), ['metode' => 'tunai', 'jumlah' => 24000, 'diterima' => 50000]);

        $this->actingAs($kedai)->get('/pesanan/antri')->assertOk()->assertSee('Soto');
        $this->actingAs($kedai)->post(route('ubah-status', $item->id));
        $this->assertSame('dimasak', $item->fresh()->status);
        $this->actingAs($kedai)->post(route('ubah-status', $item->id));
        $this->assertSame('selesai', $item->fresh()->status);

        // Tidak melewati "selesai".
        $this->actingAs($kedai)->post(route('ubah-status', $item->id))->assertSessionHas('warning');
        $this->assertSame('selesai', $item->fresh()->status);
    }

    public function test_tamu_dan_pelanggan_tidak_bisa_membuka_halaman_kedai()
    {
        [$transaksi, $pelanggan] = $this->pesanMandiri();
        $item = $transaksi->items()->first();

        $this->actingAs($pelanggan, 'pelanggan')->get('/pesanan')->assertForbidden();
        $this->actingAs($pelanggan, 'pelanggan')->get('/kasir')->assertForbidden();
        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('kasir.bayar', $transaksi->kode), ['metode' => 'tunai', 'jumlah' => 24000])
            ->assertForbidden();

        $this->keluar();
        $this->get('/pesanan')->assertRedirect(route('login'));
        $this->get('/kasir')->assertRedirect(route('login'));
        $this->post(route('ubah-status', $item->id))->assertRedirect(route('login'));

        $this->assertSame('belum', $transaksi->fresh()->status_bayar);
    }

    public function test_kedai_hanya_melihat_dan_mengubah_pesanan_miliknya()
    {
        [$transaksi, , $kedaiA] = $this->pesanMandiri('Soto Kedai A');
        $kedaiB = $this->buatKedai();
        $this->actingAs($kedaiA)->post(route('kasir.bayar', $transaksi->kode), ['metode' => 'tunai', 'jumlah' => 24000]);
        $item = $transaksi->items()->first();

        $this->actingAs($kedaiA)->get('/pesanan')->assertOk()->assertSee('Soto Kedai A');
        $this->actingAs($kedaiB)->get('/pesanan')->assertOk()->assertDontSee('Soto Kedai A');

        $this->actingAs($kedaiB)->post(route('ubah-status', $item->id));
        $this->assertSame('antri', $item->fresh()->status);

        $this->actingAs($kedaiB)->get(route('kasir.show', $transaksi->kode))->assertNotFound();
    }

    public function test_kedai_tidak_bisa_mengubah_menu_atau_meja_kedai_lain()
    {
        $kedaiA = $this->buatKedai();
        $kedaiB = $this->buatKedai();
        $menu = $this->buatMenu($kedaiA, 10000);
        $meja = $this->buatMeja($kedaiA);

        $this->actingAs($kedaiB)->delete(route('admin.menus.destroy', $menu))->assertForbidden();
        $this->actingAs($kedaiB)->delete(route('admin.tables.destroy', $meja))->assertForbidden();
        $this->assertNotNull($menu->fresh());
        $this->assertNotNull($meja->fresh());

        $this->actingAs($kedaiA)->delete(route('admin.tables.destroy', $meja))->assertRedirect();
        $this->assertNull($meja->fresh());
    }

    // ---------------------------------------------------------------- pengaturan kedai

    public function test_kedai_mengatur_pajak_service_dan_struk()
    {
        $kedai = $this->buatKedai();

        $this->actingAs($kedai)->get(route('admin.pengaturan.edit'))->assertOk()->assertSee('Belum ada QRIS');

        $this->actingAs($kedai)->post(route('admin.pengaturan.update'), [
            'pajak_persen' => 10,
            'service_persen' => 5,
            'alamat' => 'Jl. Malioboro 1',
            'telepon' => '0812',
            'footer_struk' => 'Sampai jumpa!',
            'lebar_struk' => 80,
        ])->assertRedirect(route('admin.pengaturan.edit'));

        $kedai->refresh();
        $this->assertEquals(10, $kedai->pajak_persen);
        $this->assertEquals(5, $kedai->service_persen);
        $this->assertSame(80, (int) $kedai->lebar_struk);

        $this->actingAs($kedai)->post(route('admin.pengaturan.update'), [
            'pajak_persen' => 150, 'service_persen' => 0, 'lebar_struk' => 100,
        ])->assertSessionHasErrors(['pajak_persen', 'lebar_struk']);
    }

    public function test_kedai_bisa_mengunggah_qris()
    {
        $folderPublic = sys_get_temp_dir() . '/pesanin-test-' . Str::random(8);
        $this->app->instance('path.public', $folderPublic);
        $kedai = $this->buatKedai();

        $this->actingAs($kedai)->post(route('admin.pengaturan.qris'), [
            'qris' => UploadedFile::fake()->image('qris.png', 300, 300),
        ])->assertRedirect(route('admin.pengaturan.edit'));

        $path = $kedai->fresh()->qris_image;
        $this->assertStringStartsWith('images/qris/', $path);
        $this->assertFileExists($folderPublic . '/' . $path);

        // Mengganti QRIS menghapus file lama.
        $this->actingAs($kedai->fresh())->post(route('admin.pengaturan.qris'), [
            'qris' => UploadedFile::fake()->image('qris-baru.png', 300, 300),
        ]);
        $this->assertFileDoesNotExist($folderPublic . '/' . $path);

        File::deleteDirectory($folderPublic);
    }

    public function test_upload_qris_harus_gambar()
    {
        $kedai = $this->buatKedai();

        $this->actingAs($kedai)->post(route('admin.pengaturan.qris'), [
            'qris' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('qris');

        $this->assertNull($kedai->fresh()->qris_image);
    }

    // ---------------------------------------------------------------- langganan & registrasi

    public function test_harga_langganan_diambil_dari_database_bukan_dari_form()
    {
        $kedai = $this->buatKedai();
        $paket = PaketLangganan::create(['nama_paket' => 'Silver', 'price' => 99000, 'type' => 'Silver']);

        $this->actingAs($kedai)->post('/carts/berlangganan', [
            'id_paketLangganan' => $paket->id,
            'price' => 1,
        ])->assertOk();

        $this->assertEquals(99000, $this->midtrans->params['transaction_details']['gross_amount']);
        $this->assertSame($kedai->id, (int) Langganan::first()->user_id);
    }

    public function test_callback_langganan_mengaktifkan_paket_satu_bulan()
    {
        $orderId = $this->mulaiLangganan();

        $this->postJson('/api/midtrans-callback2', $this->notifikasi($orderId, 'settlement', 'kunci-langganan'))
            ->assertOk();

        $langganan = Langganan::first();
        $this->assertSame('2', (string) $langganan->status);
        $this->assertNotNull($langganan->start_date);
        $this->assertTrue(now()->addMonth()->subMinute()->lt($langganan->end_date));
    }

    public function test_callback_langganan_dengan_signature_palsu_ditolak()
    {
        $orderId = $this->mulaiLangganan();

        $this->postJson('/api/midtrans-callback2', $this->notifikasi($orderId, 'settlement', 'kunci-salah'))
            ->assertStatus(403);

        $this->assertSame('1', (string) Langganan::first()->status);
    }

    public function test_registrasi_tidak_bisa_memilih_role_sendiri()
    {
        $this->post('/register', [
            'nama_user' => 'Kedai Baru',
            'email' => 'baru@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'superadmin',
        ])->assertRedirect(route('langganan.index'));

        $this->assertSame('1', (string) User::where('email', 'baru@example.com')->value('role'));
        $this->get('/langganan')->assertOk();
    }

    // ---------------------------------------------------------------- helper

    private function mulaiLangganan(): string
    {
        $kedai = $this->buatKedai();
        $paket = PaketLangganan::create(['nama_paket' => 'Silver', 'price' => 99000, 'type' => 'Silver']);
        $this->actingAs($kedai)->post('/carts/berlangganan', ['id_paketLangganan' => $paket->id]);

        return $this->midtrans->params['transaction_details']['order_id'];
    }

    private function notifikasi(string $orderId, string $status, string $serverKey): array
    {
        $data = [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '99000.00',
            'transaction_status' => $status,
        ];
        $data['signature_key'] = hash('sha512', $data['order_id'] . $data['status_code'] . $data['gross_amount'] . $serverKey);

        return $data;
    }
}
