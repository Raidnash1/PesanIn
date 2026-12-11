<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fase 3: akun karyawan (kasir / dapur), shift kasir, kas masuk/keluar, log aktivitas.
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Karyawan menunjuk ke akun pemilik kedai; pemilik & superadmin bernilai null.
            $table->unsignedBigInteger('kedai_id')->nullable()->index();
            $table->boolean('aktif')->default(true);
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();      // kedai
            $table->unsignedBigInteger('kasir_id');               // yang membuka shift
            $table->unsignedBigInteger('kas_awal')->default(0);
            $table->timestamp('dibuka_at');
            $table->timestamp('ditutup_at')->nullable();
            $table->unsignedBigInteger('ditutup_oleh')->nullable();
            $table->unsignedBigInteger('kas_seharusnya')->nullable(); // dihitung sistem saat tutup
            $table->unsignedBigInteger('kas_dihitung')->nullable();   // dihitung kasir di laci
            $table->bigInteger('selisih')->nullable();                // dihitung - seharusnya
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->index(['kasir_id', 'ditutup_at']);
        });

        Schema::create('kas_mutasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shift_id')->index();
            $table->unsignedBigInteger('user_id');
            $table->string('jenis', 10); // masuk | keluar
            $table->unsignedBigInteger('jumlah');
            $table->string('keterangan');
            $table->timestamps();
        });

        Schema::table('pembayarans', function (Blueprint $table) {
            $table->unsignedBigInteger('shift_id')->nullable()->index();
        });

        Schema::create('aktivitas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kedai_id')->index();
            $table->unsignedBigInteger('user_id');
            $table->string('aksi', 40);
            $table->string('kode')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('aktivitas');

        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropIndex(['shift_id']);
            $table->dropColumn('shift_id');
        });

        Schema::dropIfExists('kas_mutasis');
        Schema::dropIfExists('shifts');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['kedai_id']);
            $table->dropColumn(['kedai_id', 'aktif']);
        });
    }
};
