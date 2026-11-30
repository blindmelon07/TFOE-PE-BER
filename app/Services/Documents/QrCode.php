<?php

namespace App\Services\Documents;

use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

/**
 * Renders QR codes as PNG data URIs for embedding in PDF documents. PNG (via the GD extension) is used because
 * dompdf draws raster images more reliably than SVG.
 */
class QrCode
{
    /**
     * @param  int  $size  Width and height in pixels; render larger than printed so the code stays sharp.
     */
    public function pngDataUri(string $contents, int $size = 300): string
    {
        $png = (new Writer(new GDLibRenderer($size, margin: 1)))->writeString($contents);

        return 'data:image/png;base64,'.base64_encode($png);
    }
}
