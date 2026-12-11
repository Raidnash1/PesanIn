<?php

namespace App\Services;

use Illuminate\Http\Request;

/**
 * Pembungkus kecil untuk Midtrans Snap, supaya konfigurasi ada di satu tempat
 * dan bisa diganti dengan versi palsu saat testing.
 */
class Midtrans
{
    public function snapToken(array $params, string $serverKey): string
    {
        \Midtrans\Config::$serverKey = $serverKey;
        // Set true untuk transaksi sungguhan (production).
        \Midtrans\Config::$isProduction = false;
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        return \Midtrans\Snap::getSnapToken($params);
    }

    /**
     * Pastikan notifikasi benar-benar dari Midtrans (bukan dikirim orang lain).
     */
    public function signatureValid(Request $request, string $serverKey): bool
    {
        $expected = hash(
            'sha512',
            $request->input('order_id') . $request->input('status_code') . $request->input('gross_amount') . $serverKey
        );

        return hash_equals($expected, (string) $request->input('signature_key'));
    }

    /**
     * Kartu kredit mengirim "capture"; QRIS, e-wallet, transfer bank, dll.
     * mengirim "settlement". Keduanya berarti pembayaran berhasil.
     */
    public function isPaid(Request $request): bool
    {
        $status = $request->input('transaction_status');

        if ($status === 'settlement') {
            return true;
        }

        return $status === 'capture' && $request->input('fraud_status') !== 'challenge';
    }
}
