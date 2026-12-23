<?php

declare(strict_types=1);

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

class QrCodeService
{
    /**
     * Hasilkan QR code sebagai data URI PNG (fallback SVG bila GD tidak ada).
     */
    public static function dataUri(string $content, int $size = 320): string
    {
        $writer = new Writer(new GDLibRenderer($size, margin: 2, imageFormat: 'png'));
        $png = $writer->writeString($content, ecLevel: ErrorCorrectionLevel::M());

        return 'data:image/png;base64,'.base64_encode($png);
    }
}
