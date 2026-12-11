<?php

namespace Tests\Feature;

use App\Models\Aktivitas;
use App\Models\Pembayaran;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Fase 3: akun karyawan, hak akses per peran, shift kasir, kas masuk/keluar, log aktivitas.
 */
class KaryawanDanShiftTest extends TestCase
{
    use RefreshDatabase;
    use BantuanData;

    // ---------------------------------------------------------------- karyawan

    public function test_pemilik_membuat_akun_kasir_yang_login_ke_layar_kasir()
    {
        $pemilik = $this->buatKedai();

        $this->actingAs($pemilik)->post(route('admin.karyawan.store'), [
            'nama_user' => 'Dewi',
            'email' => 'dewi@example.com',
            'role' => 'kasir',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('admin.karyawan.index'));

        $dewi = User::where('email', 'dewi@example.com')->sole();
        $this->assertSame('kasir', $dewi->role);
        $this->assertSame($pemilik->id, (int) $dewi->kedai_id);
        $this->assertSame($pemilik->id, $dewi->kedaiId());

        $this->keluar();
        $this->post('/login', ['email' => 'dewi@example.com', 'password' => 'rahasia123'])
            ->assertRedirect(route('kasir.index'));
    }

    public function test_akun_dapur_login_ke_layar_dapur()
    {
        $dapur = $this->buatKaryawan($this->buatKedai(), 'dapur');

        $this->post('/login', ['email' => $dapur->email, 'password' => 'password'])
            ->assertRedirect(route('dapur.index'));
    }

    public function test_peran_karyawan_hanya_kasir_atau_dapur()
    {
        $pemilik = $this->buatKedai();

        foreach (['1', 'superadmin'] as $peran) {
            $this->actingAs($pemilik)->post(route('admin.karyawan.store'), [
                'nama_user' => 'Nakal',
                'email' => "nakal-{$peran}@example.com",
                'role' => $peran,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])->assertSessionHasErrors('role');
        }

        $this->assertSame(0, User::where('kedai_id', $pemilik->id)->count());
    }

    public function test_karyawan_nonaktif_tidak_bisa_login_dan_sesinya_diputus()
    {
        $pemilik = $this->buatKedai();
        $kasir = $this->buatKaryawan($pemilik);

        $this->actingAs($kasir)->get(route('kasir.index'))->assertOk();

        $this->actingAs($pemilik)->post(route('admin.karyawan.aktif', $kasir))->assertSessionHas('warning');
        $this->assertFalse($kasir->fresh()->aktif);

        // Sesi yang masih terbuka langsung diputus.
        $this->actingAs($kasir->fresh())->get(route('kasir.index'))->assertRedirect(route('login'));

        $this->keluar();
        $this->post('/login', ['email' => $kasir->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_pemilik_tidak_bisa_mengubah_karyawan_kedai_lain()
    {
        $kasirLain = $this->buatKaryawan($this->buatKedai());
        $pemilik = $this->buatKedai();

        $this->actingAs($pemilik)->get(route('admin.karyawan.edit', $kasirLain))->assertNotFound();
        $this->actingAs($pemilik)->post(route('admin.karyawan.aktif', $kasirLain))->assertNotFound();
        $this->actingAs($pemilik)->put(route('admin.karyawan.update', $kasirLain), [
            'nama_user' => 'Dibajak', 'email' => $kasirLain->email, 'role' => 'kasir',
        ])->assertNotFound();

        $this->assertTrue($kasirLain->fresh()->aktif);
        $this->assertNotSame('Dibajak', $kasirLain->fresh()->nama_user);
    }

    public function test_ganti_password_karyawan()
    {
        $pemilik = $this->buatKedai();
        $kasir = $this->buatKaryawan($pemilik);

        $this->actingAs($pemilik)->put(route('admin.karyawan.update', $kasir), [
            'nama_user' => 'Dewi Baru', 'email' => $kasir->email, 'role' => 'dapur',
            'password' => 'passwordbaru', 'password_confirmation' => 'passwordbaru',
        ])->assertRedirect(route('admin.karyawan.index'));

        $kasir->refresh();
        $this->assertSame('Dewi Baru', $kasir->nama_user);
        $this->assertSame('dapur', $kasir->role);
        $this->assertTrue(Hash::check('passwordbaru', $kasir->password));
    }

    // ---------------------------------------------------------------- hak akses

    public function test_kasir_memakai_data_dan_tarif_kedai_pemiliknya()
    {
        $pemilik = $this->buatKedai(['pajak_persen' => 10]);
        $menu = $this->buatMenu($pemilik, 10000, 'Nasi Uduk');
        $kasir = $this->buatKaryawan($pemilik);

        $this->actingAs($kasir)->get(route('kasir.index'))->assertOk()->assertSee('Nasi Uduk');

        $this->actingAs($kasir)->post(route('kasir.store'), [
            'jenis' => 'take_away', 'aksi' => 'simpan', 'items' => [['menu_id' => $menu->id, 'qty' => 1]],
        ]);

        $transaksi = Transaksi::sole();
        $this->assertSame($pemilik->id, (int) $transaksi->user_id);
        $this->assertSame($kasir->id, (int) $transaksi->kasir_id);
        $this->assertSame(11000, $transaksi->total);

        // Pemilik melihat tagihan yang dibuat kasirnya.
        $this->actingAs($pemilik)->get(route('kasir.show', $transaksi->kode))->assertOk();
    }

    public function test_hak_akses_per_peran()
    {
        $pemilik = $this->buatKedai();
        $kasir = $this->buatKaryawan($pemilik, 'kasir');
        $dapur = $this->buatKaryawan($pemilik, 'dapur');

        foreach (['/admin', '/admin/menus', '/admin/pengaturan', '/admin/karyawan', '/admin/shift', '/admin/aktivitas'] as $url) {
            $this->actingAs($kasir)->get($url)->assertForbidden();
            $this->actingAs($dapur)->get($url)->assertForbidden();
        }

        foreach (['/kasir', '/kasir/meja', '/shift'] as $url) {
            $this->actingAs($kasir)->get($url)->assertOk();
            $this->actingAs($dapur)->get($url)->assertForbidden();
        }

        foreach (['/dapur', '/pesanan'] as $url) {
            $this->actingAs($kasir)->get($url)->assertOk();
            $this->actingAs($dapur)->get($url)->assertOk();
        }

        $this->actingAs($kasir)->get('/kasir')->assertSee('Shift Saya')->assertDontSee('Karyawan');
        $this->actingAs($pemilik)->get('/kasir')->assertSee('Karyawan')->assertSee('Laporan Shift');
    }

    public function test_akun_dapur_memproses_pesanan_kedai_pemiliknya()
    {
        $pemilik = $this->buatKedai();
        $dapur = $this->buatKaryawan($pemilik, 'dapur');
        $transaksi = $this->buatTagihan($pemilik);
        $item = $transaksi->items()->sole();

        $this->actingAs($dapur)->get(route('dapur.tiket'))->assertOk()->assertSee($transaksi->kode);
        $this->actingAs($dapur)->postJson(route('dapur.item', $item->id))->assertOk();
        $this->assertSame('dimasak', $item->fresh()->status);
    }

    public function test_karyawan_tidak_bisa_berlangganan()
    {
        $kasir = $this->buatKaryawan($this->buatKedai());
        $paket = \App\Models\PaketLangganan::create(['nama_paket' => 'Silver', 'price' => 50000, 'type' => 'Silver']);

        $this->actingAs($kasir)->post(route('langganan.store'), ['id_paketLangganan' => $paket->id])->assertForbidden();
    }

    // ---------------------------------------------------------------- shift

    public function test_kasir_wajib_buka_shift_sebelum_menerima_pembayaran()
    {
        $pemilik = $this->buatKedai();
        $kasir = $this->buatKaryawan($pemilik);
        $transaksi = $this->buatTagihan($pemilik);

        $this->actingAs($kasir)->get(route('kasir.show', $transaksi->kode))->assertSee('Buka shift dulu');
        $this->actingAs($kasir)->post(route('kasir.bayar', $transaksi->kode), ['metode' => 'tunai', 'jumlah' => 15000])
            ->assertRedirect(route('shift.index'));
        $this->assertSame(0, Pembayaran::count());

        $this->actingAs($kasir)->post(route('shift.buka'), ['kas_awal' => 100000])->assertRedirect(route('shift.index'));
        $shift = Shift::sole();

        $this->actingAs($kasir)->post(route('kasir.bayar', $transaksi->kode), ['metode' => 'tunai', 'jumlah' => 15000]);
        $this->assertSame($shift->id, (int) Pembayaran::sole()->shift_id);
    }

    public function test_pemilik_boleh_menerima_pembayaran_tanpa_shift()
    {
        $pemilik = $this->buatKedai();
        $transaksi = $this->buatTagihan($pemilik);

        $this->actingAs($pemilik)->post(route('kasir.bayar', $transaksi->kode), ['metode' => 'qris', 'jumlah' => 15000]);

        $this->assertNull(Pembayaran::sole()->shift_id);
        $this->assertSame('lunas', $transaksi->fresh()->status_bayar);
    }

    public function test_rekap_dan_tutup_shift_menghitung_selisih_kas()
    {
        $pemilik = $this->buatKedai();
        $kasir = $this->buatKaryawan($pemilik);
        $this->actingAs($kasir)->post(route('shift.buka'), ['kas_awal' => 100000]);
        $shift = Shift::sole();

        $a = $this->buatTagihan($pemilik, 30000);
        $b = $this->buatTagihan($pemilik, 20000);
        $this->actingAs($kasir)->post(route('kasir.bayar', $a->kode), ['metode' => 'tunai', 'jumlah' => 30000, 'diterima' => 50000]);
        $this->actingAs($kasir)->post(route('kasir.bayar', $b->kode), ['metode' => 'qris', 'jumlah' => 20000]);
        $this->actingAs($kasir)->post(route('shift.kas', $shift), ['jenis' => 'masuk', 'jumlah' => 50000, 'keterangan' => 'Tambah uang kecil']);
        $this->actingAs($kasir)->post(route('shift.kas', $shift), ['jenis' => 'keluar', 'jumlah' => 10000, 'keterangan' => 'Beli es batu']);

        // Kas keluar tidak boleh melebihi isi laci (100rb + 30rb + 50rb - 10rb = 170rb).
        $this->actingAs($kasir)->post(route('shift.kas', $shift), ['jenis' => 'keluar', 'jumlah' => 170001, 'keterangan' => 'Terlalu besar'])
            ->assertSessionHasErrors('jumlah');

        // Tidak bisa membuka shift kedua.
        $this->actingAs($kasir)->post(route('shift.buka'), ['kas_awal' => 0])->assertSessionHasErrors('shift');

        $this->actingAs($kasir)->post(route('shift.tutup', $shift), ['kas_dihitung' => 165000, 'catatan' => 'Kurang 5rb'])
            ->assertRedirect(route('shift.show', $shift))
            ->assertSessionHas('warning');

        $shift->refresh();
        $this->assertFalse($shift->terbuka());
        $this->assertSame(170000, $shift->kas_seharusnya);
        $this->assertSame(165000, $shift->kas_dihitung);
        $this->assertSame(-5000, $shift->selisih);
        $this->assertSame($kasir->id, (int) $shift->ditutup_oleh);

        $this->actingAs($kasir)->get(route('shift.show', $shift))
            ->assertOk()
            ->assertSee('Kurang Rp5.000')
            ->assertSee('Rp30.000')
            ->assertSee('Rp20.000')
            ->assertSee('Beli es batu');

        $this->actingAs($kasir)->get(route('shift.cetak', $shift))->assertOk()->assertSee('LAPORAN SHIFT')->assertSee('170.000');

        // Shift yang sudah ditutup tidak bisa diubah.
        $this->actingAs($kasir)->post(route('shift.kas', $shift), ['jenis' => 'masuk', 'jumlah' => 1, 'keterangan' => 'x'])
            ->assertSessionHasErrors('shift');
        $this->actingAs($kasir)->post(route('shift.tutup', $shift), ['kas_dihitung' => 0])->assertSessionHasErrors('shift');
    }

    public function test_kasir_menghitung_laci_tanpa_melihat_angka_sistem()
    {
        $pemilik = $this->buatKedai();
        $kasir = $this->buatKaryawan($pemilik);
        $this->actingAs($kasir)->post(route('shift.buka'), ['kas_awal' => 123456]);
        $shift = Shift::sole();

        $this->actingAs($kasir)->get(route('shift.index'))->assertOk()
            ->assertSee('Tutup Shift')
            ->assertDontSee('Uang yang seharusnya di laci');
        $this->actingAs($kasir)->get(route('shift.show', $shift))->assertRedirect(route('shift.index'));
        $this->actingAs($kasir)->get(route('shift.cetak', $shift))->assertRedirect(route('shift.index'));

        $this->actingAs($pemilik)->get(route('shift.show', $shift))->assertOk()->assertSee('Seharusnya di laci')->assertSee('Rp123.456');
    }

    public function test_pemilik_menutup_shift_kasir_yang_lupa_dan_kasir_lain_tidak_bisa()
    {
        $pemilik = $this->buatKedai();
        $kasirA = $this->buatKaryawan($pemilik);
        $kasirB = $this->buatKaryawan($pemilik);
        $this->actingAs($kasirA)->post(route('shift.buka'), ['kas_awal' => 50000]);
        $shift = Shift::sole();

        $this->actingAs($kasirB)->get(route('shift.show', $shift))->assertNotFound();
        $this->actingAs($kasirB)->post(route('shift.tutup', $shift), ['kas_dihitung' => 0])->assertNotFound();
        $this->actingAs($this->buatKedai())->get(route('shift.show', $shift))->assertNotFound();

        $this->actingAs($pemilik)->get(route('admin.shift.index'))->assertOk()->assertSee($kasirA->nama_user)->assertSee('Masih terbuka');
        $this->actingAs($pemilik)->post(route('shift.tutup', $shift), ['kas_dihitung' => 50000]);

        $shift->refresh();
        $this->assertSame(0, $shift->selisih);
        $this->assertSame($pemilik->id, (int) $shift->ditutup_oleh);
        $this->actingAs($pemilik)->get(route('admin.shift.index'))->assertSee('Pas');
    }

    // ---------------------------------------------------------------- aktivitas

    public function test_tindakan_penting_kasir_tercatat_untuk_pemilik()
    {
        $pemilik = $this->buatKedai();
        $kasir = $this->buatKaryawan($pemilik, 'kasir', 'Joko');
        $es = $this->buatMenu($pemilik, 5000, 'Es Jeruk');
        $this->actingAs($kasir)->post(route('shift.buka'), ['kas_awal' => 0]);

        $a = $this->buatTagihan($pemilik);
        $this->actingAs($kasir)->post(route('kasir.item.store', $a->kode), ['items' => [['menu_id' => $es->id, 'qty' => 2]]]);
        $itemEs = $a->items()->where('nama_menu', 'Es Jeruk')->sole();
        $this->actingAs($kasir)->delete(route('kasir.item.destroy', [$a->kode, $itemEs->id]));
        $this->actingAs($kasir)->post(route('kasir.diskon', $a->kode), ['diskon_tipe' => 'persen', 'diskon_nilai' => 10]);

        $b = $this->buatTagihan($pemilik);
        $this->actingAs($kasir)->post(route('kasir.batal', $b->kode));

        $this->assertEqualsCanonicalizing(
            ['buka_shift', 'hapus_item', 'diskon', 'batal_tagihan'],
            Aktivitas::where('user_id', $kasir->id)->pluck('aksi')->all()
        );

        $this->actingAs($pemilik)->get(route('admin.aktivitas.index'))
            ->assertOk()
            ->assertSee('Joko')
            ->assertSee('2× Es Jeruk')
            ->assertSee('10%')
            ->assertSee($b->kode);

        $this->actingAs($pemilik)->get(route('admin.aktivitas.index', ['aksi' => 'batal_tagihan']))
            ->assertSee($b->kode)->assertDontSee('2× Es Jeruk');

        // Rekap shift ikut menghitung tindakan tersebut.
        $this->actingAs($pemilik)->get(route('shift.show', Shift::sole()))
            ->assertSee('1 tagihan dibatalkan')->assertSee('1 item dihapus');

        // Kedai lain tidak melihat aktivitas ini.
        $this->actingAs($this->buatKedai())->get(route('admin.aktivitas.index'))->assertOk()->assertDontSee('Joko');
    }

    // ---------------------------------------------------------------- bantuan

    private function buatKaryawan(User $pemilik, string $peran = 'kasir', ?string $nama = null): User
    {
        return $this->buatKedai([
            'nama_user' => $nama ?? ucfirst($peran) . ' ' . \Illuminate\Support\Str::random(4),
            'role' => $peran,
            'kedai_id' => $pemilik->id,
            'aktif' => true,
        ]);
    }

    /**
     * Tagihan open bill berisi satu menu, dibuat pemilik lewat layar kasir.
     */
    private function buatTagihan(User $pemilik, int $harga = 15000): Transaksi
    {
        $menu = $this->buatMenu($pemilik, $harga, 'Menu ' . $harga);

        $this->actingAs($pemilik)->post(route('kasir.store'), [
            'jenis' => 'take_away', 'aksi' => 'simpan', 'items' => [['menu_id' => $menu->id, 'qty' => 1]],
        ]);

        return Transaksi::latest('id')->first();
    }
}
