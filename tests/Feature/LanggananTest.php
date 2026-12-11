<?php

namespace Tests\Feature;

use App\Models\Langganan;
use App\Models\PaketLangganan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Langganan kedai dibayar manual: kedai unggah bukti, superadmin konfirmasi.
 */
class LanggananTest extends TestCase
{
    use RefreshDatabase;
    use BantuanData;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_kedai_memilih_paket_dengan_harga_dari_database()
    {
        $kedai = $this->buatKedai();
        $paket = $this->buatPaket(99000);

        $this->actingAs($kedai)->post(route('langganan.store'), ['id_paketLangganan' => $paket->id, 'price' => 1])
            ->assertRedirect(route('langganan.bayar', Langganan::sole()));

        $langganan = Langganan::sole();
        $this->assertSame(99000, $langganan->harga);
        $this->assertSame($kedai->id, (int) $langganan->user_id);
        $this->assertTrue($langganan->menungguPembayaran());
    }

    public function test_tidak_membuat_langganan_ganda_selama_masih_menunggu()
    {
        $kedai = $this->buatKedai();
        $paket = $this->buatPaket();

        $this->actingAs($kedai)->post(route('langganan.store'), ['id_paketLangganan' => $paket->id]);
        $this->actingAs($kedai)->post(route('langganan.store'), ['id_paketLangganan' => $paket->id])
            ->assertSessionHas('warning');

        $this->assertSame(1, Langganan::count());
    }

    public function test_halaman_bayar_menampilkan_info_rekening_pesanin()
    {
        $this->buatSuperadmin(['info_pembayaran' => "BCA 1234567890\na.n. PesanIn"]);
        $langganan = $this->pesanLangganan();

        $this->actingAs($langganan->user)->get(route('langganan.bayar', $langganan))
            ->assertOk()
            ->assertSee($langganan->kode)
            ->assertSee('Rp99.000')
            ->assertSee('BCA 1234567890<br />', false)
            ->assertSee('Kirim bukti');
    }

    public function test_alur_lengkap_unggah_bukti_lalu_dikonfirmasi_superadmin()
    {
        $langganan = $this->pesanLangganan();
        $kedai = $langganan->user;
        $superadmin = $this->buatSuperadmin();

        $this->actingAs($kedai)->post(route('langganan.bukti', $langganan), [
            'bukti' => UploadedFile::fake()->image('transfer.jpg'),
        ])->assertRedirect(route('langganan.bayar', $langganan));

        $path = $langganan->fresh()->bukti_bayar;
        $this->assertStringStartsWith('bukti-langganan/', $path);
        Storage::disk('local')->assertExists($path);

        // Bukti tidak berada di folder public, hanya bisa dibuka pemilik & superadmin.
        $this->actingAs($kedai)->get(route('langganan.bukti.lihat', $langganan))->assertOk();
        $this->actingAs($superadmin)->get(route('langganan.bukti.lihat', $langganan))->assertOk();
        $this->actingAs($this->buatKedai())->get(route('langganan.bukti.lihat', $langganan))->assertForbidden();

        $this->actingAs($superadmin)->get(route('superadmin.langganan.index'))
            ->assertOk()->assertSee($langganan->kode)->assertSee('Lihat bukti');

        $this->actingAs($superadmin)->post(route('superadmin.langganan.konfirmasi', $langganan))
            ->assertSessionHas('success');

        $langganan->refresh();
        $this->assertSame('2', (string) $langganan->status);
        $this->assertTrue($langganan->start_date->isToday());
        $this->assertTrue($langganan->end_date->isSameDay(now()->addMonth()));

        // Sudah aktif: tidak bisa dikonfirmasi ulang / diganti buktinya.
        $this->actingAs($superadmin)->post(route('superadmin.langganan.konfirmasi', $langganan))->assertSessionHas('warning');
        $this->actingAs($kedai)->post(route('langganan.bukti', $langganan), ['bukti' => UploadedFile::fake()->image('x.jpg')])
            ->assertSessionHas('warning');

        $this->actingAs($kedai)->get(route('langganan.index'))->assertOk()->assertSee('Aktif');
    }

    public function test_superadmin_menolak_dengan_alasan()
    {
        $langganan = $this->pesanLangganan();

        $this->actingAs($this->buatSuperadmin())
            ->post(route('superadmin.langganan.tolak', $langganan), ['catatan' => 'Nominal kurang'])
            ->assertSessionHas('warning');

        $langganan->refresh();
        $this->assertSame('3', (string) $langganan->status);
        $this->actingAs($langganan->user)->get(route('langganan.bayar', $langganan))
            ->assertOk()->assertSee('Ditolak')->assertSee('Nominal kurang');
    }

    public function test_bukti_harus_gambar_dan_hanya_pemilik_yang_bisa_mengunggah()
    {
        $langganan = $this->pesanLangganan();

        $this->actingAs($langganan->user)->post(route('langganan.bukti', $langganan), [
            'bukti' => UploadedFile::fake()->create('bukti.php', 5, 'application/x-php'),
        ])->assertSessionHasErrors('bukti');

        $this->actingAs($this->buatKedai())->post(route('langganan.bukti', $langganan), [
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertForbidden();

        $this->actingAs($this->buatKedai())->get(route('langganan.bayar', $langganan))->assertForbidden();
        $this->assertNull($langganan->fresh()->bukti_bayar);
    }

    public function test_hanya_superadmin_yang_bisa_mengonfirmasi()
    {
        $langganan = $this->pesanLangganan();

        $this->actingAs($langganan->user)->get(route('superadmin.langganan.index'))->assertForbidden();
        $this->actingAs($langganan->user)->post(route('superadmin.langganan.konfirmasi', $langganan))->assertForbidden();

        $this->keluar();
        $this->post(route('superadmin.langganan.konfirmasi', $langganan))->assertRedirect(route('login'));

        $this->assertTrue($langganan->fresh()->menungguPembayaran());
    }

    public function test_superadmin_mengatur_info_pembayaran()
    {
        $superadmin = $this->buatSuperadmin();

        $this->actingAs($superadmin)->get(route('superadmin.pengaturan'))->assertOk();
        $this->actingAs($superadmin)->post(route('superadmin.pengaturan.simpan'), [
            'info_pembayaran' => 'Mandiri 999 a.n. PesanIn',
        ])->assertRedirect(route('superadmin.pengaturan'));

        $this->assertSame('Mandiri 999 a.n. PesanIn', $superadmin->fresh()->info_pembayaran);
    }

    public function test_login_superadmin_diarahkan_ke_halaman_superadmin_dan_password_salah_tidak_error()
    {
        $this->buatSuperadmin(['email' => 'super@example.com', 'password' => Hash::make('rahasia123')]);

        $this->post('/login', ['email' => 'super@example.com', 'password' => 'salah-sekali'])
            ->assertSessionHasErrors('email');

        $this->post('/login', ['email' => 'super@example.com', 'password' => 'rahasia123'])
            ->assertRedirect(route('superadmin.langganan.index'));
    }

    public function test_perintah_artisan_membuat_superadmin()
    {
        $this->artisan('pesanin:superadmin', ['email' => 'admin@pesanin.test'])
            ->expectsQuestion('Password (minimal 8 karakter)', 'rahasia123')
            ->assertExitCode(0);

        $user = User::where('email', 'admin@pesanin.test')->sole();
        $this->assertSame('superadmin', $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        $this->artisan('pesanin:superadmin', ['email' => 'lain@pesanin.test'])
            ->expectsQuestion('Password (minimal 8 karakter)', 'pendek')
            ->assertExitCode(1);
        $this->assertNull(User::where('email', 'lain@pesanin.test')->first());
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

    private function buatPaket(int $harga = 99000): PaketLangganan
    {
        return PaketLangganan::create(['nama_paket' => 'Silver', 'price' => $harga, 'type' => 'Silver']);
    }

    private function buatSuperadmin(array $atribut = []): User
    {
        return $this->buatKedai(array_merge(['role' => 'superadmin', 'nama_user' => 'Admin PesanIn'], $atribut));
    }

    private function pesanLangganan(): Langganan
    {
        $kedai = $this->buatKedai();
        $this->actingAs($kedai)->post(route('langganan.store'), ['id_paketLangganan' => $this->buatPaket()->id]);

        return Langganan::with('user')->latest('id')->first();
    }
}
