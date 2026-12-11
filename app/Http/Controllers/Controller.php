<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * ID kedai pengguna yang login (pemilik: dirinya; karyawan: pemiliknya).
     */
    protected function kedaiId(): int
    {
        return auth()->user()->kedaiId();
    }

    /**
     * Profil kedai (nama, tarif pajak/service, QRIS, info struk) pengguna yang login.
     */
    protected function kedai(): \App\Models\User
    {
        return auth()->user()->profilKedai();
    }
}
