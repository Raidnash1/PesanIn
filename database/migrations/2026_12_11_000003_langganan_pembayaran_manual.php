<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Langganan dibayar manual: kedai transfer / scan QRIS PesanIn, unggah bukti,
     * lalu superadmin PesanIn mengonfirmasi.
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Untuk akun superadmin: rekening / instruksi bayar langganan.
            $table->text('info_pembayaran')->nullable();
        });

        Schema::table('langganans', function (Blueprint $table) {
            $table->unsignedBigInteger('harga')->nullable();   // harga paket saat dipesan
            $table->string('bukti_bayar')->nullable();          // path di storage privat
            $table->string('catatan')->nullable();              // mis. alasan ditolak
        });
    }

    public function down()
    {
        Schema::table('langganans', function (Blueprint $table) {
            $table->dropColumn(['harga', 'bukti_bayar', 'catatan']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('info_pembayaran');
        });
    }
};
