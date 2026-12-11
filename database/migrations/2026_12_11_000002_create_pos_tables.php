<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fondasi POS:
     * - transaksis       : satu nota/tagihan (jenis pesanan, meja, diskon, pajak, service, total)
     * - transaksi_items  : isi nota (harga disalin saat dipesan, catatan, status dapur)
     * - pembayarans      : satu nota bisa dibayar beberapa kali / campur metode
     * - pengaturan kasir per kedai di tabel users, meja milik kedai di tabel tables
     *
     * Data di tabel `orders` lama disalin ke struktur baru; tabel lama tidak dihapus.
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'qris_image')) {
                $table->string('qris_image')->nullable();
            }
            $table->decimal('pajak_persen', 5, 2)->default(0);
            $table->decimal('service_persen', 5, 2)->default(0);
            $table->string('alamat')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('footer_struk')->nullable();
            $table->unsignedSmallInteger('lebar_struk')->default(58);
        });

        Schema::table('tables', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->index();
        });

        Schema::create('transaksis', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->foreignId('user_id')->constrained('users');               // kedai
            $table->foreignId('kasir_id')->nullable()->constrained('users');  // yang mencatat
            $table->foreignId('pelanggan_id')->nullable()->constrained('pelanggans');
            $table->string('nama_pelanggan')->nullable();
            $table->string('jenis', 20)->default('dine_in');   // dine_in, take_away, delivery
            $table->unsignedBigInteger('table_id')->nullable()->index();
            $table->string('sumber', 20)->default('kasir');    // kasir, pelanggan
            $table->text('catatan')->nullable();
            $table->string('diskon_tipe', 10)->nullable();      // nominal, persen
            $table->decimal('diskon_nilai', 12, 2)->default(0);
            $table->decimal('pajak_persen', 5, 2)->default(0);
            $table->decimal('service_persen', 5, 2)->default(0);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('diskon')->default(0);
            $table->unsignedBigInteger('service')->default(0);
            $table->unsignedBigInteger('pajak')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('dibayar')->default(0);
            $table->string('status', 20)->default('aktif');        // aktif, selesai, batal
            $table->string('status_bayar', 20)->default('belum');  // belum, sebagian, lunas
            $table->timestamp('dibayar_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('transaksi_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksis')->cascadeOnDelete();
            $table->unsignedBigInteger('menu_id')->nullable()->index();
            $table->string('nama_menu');
            $table->unsignedBigInteger('harga');
            $table->unsignedInteger('qty');
            $table->string('catatan')->nullable();
            $table->string('status', 20)->default('antri');  // menunggu, antri, dimasak, selesai, batal
            $table->timestamps();
        });

        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksis')->cascadeOnDelete();
            $table->string('metode', 20);                      // tunai, qris, transfer, debit
            $table->unsignedBigInteger('jumlah');              // yang dipakai melunasi tagihan
            $table->unsignedBigInteger('diterima')->nullable(); // uang yang diserahkan (tunai)
            $table->unsignedBigInteger('kembalian')->default(0);
            $table->string('catatan')->nullable();             // mis. no. referensi transfer
            $table->foreignId('kasir_id')->nullable()->constrained('users');
            $table->timestamps();
        });

        $this->salinDataLama();
    }

    public function down()
    {
        Schema::dropIfExists('pembayarans');
        Schema::dropIfExists('transaksi_items');
        Schema::dropIfExists('transaksis');

        Schema::table('tables', function (Blueprint $table) {
            $table->dropColumn('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['pajak_persen', 'service_persen', 'alamat', 'telepon', 'footer_struk', 'lebar_struk']);
        });
    }

    private function salinDataLama(): void
    {
        // Meja lama belum punya pemilik: berikan ke akun kedai pertama (pemilik menu awal).
        $kedaiPertama = DB::table('users')->where('role', '1')->orderBy('id')->value('id');
        if ($kedaiPertama) {
            DB::table('tables')->whereNull('user_id')->update(['user_id' => $kedaiPertama]);
        }

        $punyaKode = Schema::hasColumn('orders', 'kode_transaksi');
        $punyaMetode = Schema::hasColumn('orders', 'metode_pembayaran');

        $orders = DB::table('orders')
            ->join('menus', 'menus.id', '=', 'orders.id_menu')
            ->select('orders.*', 'menus.user_id as kedai_id', 'menus.name as nama_menu', 'menus.price as harga_menu')
            ->orderBy('orders.id')
            ->get();

        $grup = $orders->groupBy(fn ($o) => ($punyaKode && $o->kode_transaksi) ? $o->kode_transaksi : 'LAMA-' . $o->id);
        $statusItem = ['1' => 'menunggu', '2' => 'antri', '3' => 'dimasak', '4' => 'selesai'];

        foreach ($grup as $kode => $items) {
            $pertama = $items->first();
            $subtotal = $items->sum(fn ($o) => (int) $o->harga_menu * (int) $o->quantity);
            $lunas = $items->contains(fn ($o) => (int) $o->status >= 2);

            $transaksiId = DB::table('transaksis')->insertGetId([
                'kode' => $kode,
                'user_id' => $pertama->kedai_id,
                'pelanggan_id' => $pertama->id_pelanggan,
                'jenis' => 'dine_in',
                'sumber' => 'pelanggan',
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'dibayar' => $lunas ? $subtotal : 0,
                'status' => $lunas ? 'selesai' : 'aktif',
                'status_bayar' => $lunas ? 'lunas' : 'belum',
                'dibayar_at' => $lunas ? ($pertama->dibayar_at ?? $pertama->updated_at) : null,
                'created_at' => $pertama->created_at,
                'updated_at' => $pertama->updated_at,
            ]);

            foreach ($items as $o) {
                DB::table('transaksi_items')->insert([
                    'transaksi_id' => $transaksiId,
                    'menu_id' => $o->id_menu,
                    'nama_menu' => $o->nama_menu,
                    'harga' => (int) $o->harga_menu,
                    'qty' => (int) $o->quantity,
                    'status' => $statusItem[(string) $o->status] ?? 'selesai',
                    'created_at' => $o->created_at,
                    'updated_at' => $o->updated_at,
                ]);
            }

            if ($lunas) {
                DB::table('pembayarans')->insert([
                    'transaksi_id' => $transaksiId,
                    'metode' => ($punyaMetode && $pertama->metode_pembayaran) ? $pertama->metode_pembayaran : 'lainnya',
                    'jumlah' => $subtotal,
                    'catatan' => 'Data lama',
                    'created_at' => $pertama->updated_at,
                    'updated_at' => $pertama->updated_at,
                ]);
            }
        }
    }
};
