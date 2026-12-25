<?php

namespace App\Services;

class ReportChartService
{
    /**
     * Render a crisp, anti-aliased donut progress ring as a base64 PNG data URI.
     * Uses PHP GD so it renders 100% reliably inside DomPDF (unlike inline SVG stroke-dasharray).
     */
    public static function donutChartDataUri(?float $percentage, string $accentHex = '#c9a24b'): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return '';
        }

        // 2x supersampling for smooth anti-aliased edges
        $size = 320;
        $cx = $size / 2;
        $cy = $size / 2;
        $outerD = 276;
        $innerD = 204;

        $img = imagecreatetruecolor($size, $size);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        $white = imagecolorallocate($img, 255, 255, 255);
        imagefill($img, 0, 0, $white);

        $trackColor = imagecolorallocate($img, 226, 232, 240); // #e2e8f0
        $navyColor = imagecolorallocate($img, 20, 55, 92);     // #14375c
        [$ar, $ag, $ab] = self::hexToRgb($accentHex);
        $accentColor = imagecolorallocate($img, $ar, $ag, $ab);

        // Background track ring
        imagefilledarc($img, (int) $cx, (int) $cy, $outerD, $outerD, 0, 360, $trackColor, IMG_ARC_PIE);

        $pct = $percentage !== null ? max(0, min(100, (float) $percentage)) : 0;
        if ($pct > 0) {
            $totalAngle = ($pct / 100) * 360;
            // Dual-tone ring matching the royal navy + gold mockup aesthetic
            $firstArc = min($totalAngle, 180);
            imagefilledarc($img, (int) $cx, (int) $cy, $outerD, $outerD, -90, (int) round(-90 + $firstArc), $navyColor, IMG_ARC_PIE);
            if ($totalAngle > 180) {
                imagefilledarc($img, (int) $cx, (int) $cy, $outerD, $outerD, 90, (int) round(-90 + $totalAngle), $accentColor, IMG_ARC_PIE);
            }
        }

        // Punch out inner circle
        imagefilledellipse($img, (int) $cx, (int) $cy, $innerD, $innerD, $white);

        // Center percentage text
        $label = $percentage !== null ? ((int) round($pct)) . '%' : '—';
        $fontBold = public_path('fonts/Tajawal-Bold.ttf');
        if (function_exists('imagettftext') && is_file($fontBold)) {
            $fontSize = $percentage !== null ? 44 : 40;
            $bbox = imagettfbbox($fontSize, 0, $fontBold, $label);
            $textW = $bbox[2] - $bbox[0];
            $textH = $bbox[1] - $bbox[7];
            $tx = (int) round(($size - $textW) / 2);
            $ty = (int) round(($size + $textH) / 2 - 4);
            imagettftext($img, $fontSize, 0, $tx, $ty, $navyColor, $fontBold, $label);
        }

        // Downsample to 160x160 for crisp anti-aliasing
        $out = imagecreatetruecolor(160, 160);
        imagecopyresampled($out, $img, 0, 0, 0, 0, 160, 160, $size, $size);

        ob_start();
        imagepng($out, null, 6);
        $png = ob_get_clean();

        imagedestroy($img);
        imagedestroy($out);

        return 'data:image/png;base64,' . base64_encode($png);
    }

    /**
     * Render a crisp horizontal comparison bar chart as a base64 PNG data URI.
     *
     * @param  array<int, array{label: string, value: float, color: string}>  $bars
     */
    public static function barChartDataUri(array $bars): string
    {
        if (! function_exists('imagecreatetruecolor') || empty($bars)) {
            return '';
        }

        $width = 680;
        $rowH = 38;
        $height = max(76, count($bars) * $rowH + 16);

        $img = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($img, 255, 255, 255);
        $track = imagecolorallocate($img, 232, 238, 245);
        $navy = imagecolorallocate($img, 20, 55, 92);
        imagefill($img, 0, 0, $white);

        $fontRegular = public_path('fonts/Tajawal-Regular.ttf');
        $fontBold = public_path('fonts/Tajawal-Bold.ttf');
        $hasTtf = function_exists('imagettftext') && is_file($fontRegular) && is_file($fontBold);

        $barLeft = 175;
        $barRight = $width - 68;
        $barMaxW = $barRight - $barLeft;
        $y = 14;

        foreach ($bars as $bar) {
            $pct = max(0, min(100, (float) $bar['value']));
            [$r, $g, $b] = self::hexToRgb($bar['color']);
            $fillColor = imagecolorallocate($img, $r, $g, $b);

            if ($hasTtf) {
                imagettftext($img, 14, 0, 10, $y + 18, $navy, $fontBold, $bar['label']);
                imagettftext($img, 13, 0, $barRight + 12, $y + 18, $navy, $fontBold, ((int) round($pct)) . '%');
            }

            // Track bar
            imagefilledrectangle($img, $barLeft, $y + 3, $barRight, $y + 21, $track);
            if ($pct > 0) {
                $fillW = (int) round(($pct / 100) * $barMaxW);
                imagefilledrectangle($img, $barLeft, $y + 3, $barLeft + $fillW, $y + 21, $fillColor);
            }

            $y += $rowH;
        }

        ob_start();
        imagepng($img, null, 6);
        $png = ob_get_clean();
        imagedestroy($img);

        return 'data:image/png;base64,' . base64_encode($png);
    }

    /**
     * @return array{0:int,1:int,2:int}
     */
    private static function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }
}
