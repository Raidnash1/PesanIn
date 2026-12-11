<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Buat akun superadmin PesanIn (yang mengonfirmasi pembayaran langganan kedai).
| Contoh: php artisan pesanin:superadmin admin@pesanin.id
*/
Artisan::command('pesanin:superadmin {email} {--nama=Admin PesanIn}', function (string $email) {
    $validator = \Illuminate\Support\Facades\Validator::make(['email' => $email], ['email' => 'required|email']);
    if ($validator->fails()) {
        $this->error('Email tidak valid.');

        return 1;
    }

    $user = \App\Models\User::firstOrNew(['email' => $email]);

    if ($user->exists && $user->role !== 'superadmin'
        && ! $this->confirm("Akun {$email} sudah ada (role: {$user->role}). Jadikan superadmin? Akses kedainya akan hilang.")) {
        return 1;
    }

    $password = $this->secret('Password (minimal 8 karakter)');
    if (strlen((string) $password) < 8) {
        $this->error('Password minimal 8 karakter.');

        return 1;
    }

    $user->fill([
        'nama_user' => $user->nama_user ?: $this->option('nama'),
        'password' => \Illuminate\Support\Facades\Hash::make($password),
        'role' => 'superadmin',
        'email_verified_at' => $user->email_verified_at ?? now(),
    ])->save();

    $this->info("Superadmin {$email} siap. Login lewat /login lalu buka /superadmin.");

    return 0;
})->purpose('Buat atau jadikan akun superadmin PesanIn');
