<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR code dibuat di server (SVG), tanpa layanan pihak ketiga.
 */
class QrCode
{
    public static function svg(string $isi, int $ukuran = 220): string
    {
        $renderer = new ImageRenderer(new RendererStyle($ukuran, 1), new SvgImageBackEnd());

        // Buang deklarasi XML supaya SVG bisa disisipkan langsung ke HTML.
        return preg_replace('/^<\?xml.*?\?>\s*/', '', (new Writer($renderer))->writeString($isi));
    }
}
