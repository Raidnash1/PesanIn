<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Fase 2: layar dapur (waktu masuk dapur per item) dan pesan lewat QR meja.
     */
    public function up()
    {
        Schema::table('tables', function (Blueprint $table) {
            // Token acak di URL QR, supaya meja tidak bisa ditebak dari ID-nya.
            $table->string('qr_token', 40)->nullable()->unique();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('qr_order_aktif')->default(true);
        });

        Schema::table('transaksi_items', function (Blueprint $table) {
            $table->timestamp('ke_dapur_at')->nullable();
        });

        Schema::table('menus', function (Blueprint $table) {
            // false = habis hari ini; tidak bisa dipesan sampai ditandai tersedia lagi.
            $table->boolean('tersedia')->default(true);
        });

        DB::table('tables')->whereNull('qr_token')->orderBy('id')->pluck('id')->each(function ($id) {
            DB::table('tables')->where('id', $id)->update(['qr_token' => Str::random(32)]);
        });

        DB::table('transaksi_items')
            ->whereIn('status', ['antri', 'dimasak', 'selesai'])
            ->update(['ke_dapur_at' => DB::raw('created_at')]);
    }

    public function down()
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn('tersedia');
        });

        Schema::table('transaksi_items', function (Blueprint $table) {
            $table->dropColumn('ke_dapur_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('qr_order_aktif');
        });

        Schema::table('tables', function (Blueprint $table) {
            $table->dropUnique(['qr_token']);
            $table->dropColumn('qr_token');
        });
    }
};
