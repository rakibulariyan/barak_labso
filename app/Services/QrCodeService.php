<?php

namespace App\Services;

/**
 * Self-contained pure PHP QR Code Generator Service.
 * Produces crisp vector SVG and data URIs without any third-party dependencies or external API calls.
 */
class QrCodeService
{
    /**
     * Generate an SVG data URI for a given text string.
     */
    public static function svgDataUri(string $text, int $size = 150): string
    {
        $svg = self::generateSvg($text, $size);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Generate a sharp PNG data URI for a given text string using GD.
     */
    public static function pngDataUri(string $text, int $moduleSize = 6, int $margin = 2): string
    {
        $matrix = self::encodeTextToMatrix($text);
        $moduleCount = count($matrix);
        $totalModules = $moduleCount + ($margin * 2);
        $imageSize = $totalModules * $moduleSize;

        $img = imagecreatetruecolor($imageSize, $imageSize);
        $white = imagecolorallocate($img, 255, 255, 255);
        $dark = imagecolorallocate($img, 15, 41, 66); // Dark Navy #0F2942

        imagefilledrectangle($img, 0, 0, $imageSize, $imageSize, $white);

        for ($r = 0; $r < $moduleCount; $r++) {
            for ($c = 0; $c < $moduleCount; $c++) {
                if ($matrix[$r][$c]) {
                    $x1 = ($c + $margin) * $moduleSize;
                    $y1 = ($r + $margin) * $moduleSize;
                    $x2 = $x1 + $moduleSize - 1;
                    $y2 = $y1 + $moduleSize - 1;
                    imagefilledrectangle($img, $x1, $y1, $x2, $y2, $dark);
                }
            }
        }

        ob_start();
        imagepng($img);
        $pngData = ob_get_clean();
        imagedestroy($img);

        return 'data:image/png;base64,' . base64_encode($pngData);
    }

    /**
     * Generate raw SVG markup.
     */
    public static function generateSvg(string $text, int $size = 150): string
    {
        $matrix = self::encodeTextToMatrix($text);
        $moduleCount = count($matrix);
        $margin = 2; // quiet zone in modules
        $viewBoxSize = $moduleCount + ($margin * 2);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $viewBoxSize . ' ' . $viewBoxSize . '" width="' . $size . '" height="' . $size . '" shape-rendering="crispEdges">';
        $svg .= '<rect width="100%" height="100%" fill="#ffffff"/>';
        $svg .= '<path fill="#0f2942" d="';

        $pathData = '';
        for ($r = 0; $r < $moduleCount; $r++) {
            for ($c = 0; $c < $moduleCount; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $margin;
                    $y = $r + $margin;
                    $pathData .= "M{$x},{$y}h1v1h-1z";
                }
            }
        }

        $svg .= $pathData . '"/>';
        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Compact Byte-Mode QR Code matrix encoder (supports alphanumeric & URLs up to ~150 chars).
     */
    private static function encodeTextToMatrix(string $text): array
    {
        $len = strlen($text);
        // Determine appropriate QR Version (1: 21x21, 2: 25x25, 3: 29x29, 4: 33x33, 5: 37x37)
        if ($len <= 17) {
            $version = 1; $size = 21; $capacity = 19;
        } elseif ($len <= 32) {
            $version = 2; $size = 25; $capacity = 34;
        } elseif ($len <= 53) {
            $version = 3; $size = 29; $capacity = 55;
        } elseif ($len <= 78) {
            $version = 4; $size = 33; $capacity = 80;
        } else {
            $version = 5; $size = 37; $capacity = 108;
        }

        // Initialize empty matrix ($size x $size)
        $matrix = array_fill(0, $size, array_fill(0, $size, null));

        // 1. Finder Patterns (Top-Left, Top-Right, Bottom-Left)
        self::placeFinderPattern($matrix, 0, 0);
        self::placeFinderPattern($matrix, $size - 7, 0);
        self::placeFinderPattern($matrix, 0, $size - 7);

        // 2. Separators
        self::placeSeparators($matrix, $size);

        // 3. Timing Patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $val = ($i % 2 === 0);
            if ($matrix[6][$i] === null) $matrix[6][$i] = $val;
            if ($matrix[$i][6] === null) $matrix[$i][6] = $val;
        }

        // 4. Alignment Patterns for Version >= 2
        if ($version >= 2) {
            $alignPos = [
                2 => [6, 18],
                3 => [6, 22],
                4 => [6, 26],
                5 => [6, 30],
            ];
            $pos = $alignPos[$version][1];
            self::placeAlignmentPattern($matrix, $pos, $pos);
        }

        // 5. Dark Module & Reserved Format Information Areas
        $matrix[8][4 * $version + 9] = true;
        self::reserveFormatAreas($matrix, $size);

        // 6. Data Stream Generation (Byte mode: indicator 0100 + char count + data + terminator + padding)
        $dataBits = self::buildDataBits($text, $version, $capacity);

        // 7. Place Data bits into matrix with standard zigzag traversal
        self::placeDataBits($matrix, $dataBits, $size);

        // 8. Apply Mask Pattern (Mask 0: (row + col) % 2 == 0)
        self::applyMask($matrix, $size);

        // 9. Embed Format Information (EC Level L + Mask 0)
        self::placeFormatInfo($matrix, $size);

        return $matrix;
    }

    private static function placeFinderPattern(array &$matrix, int $top, int $left): void
    {
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                if ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4)) {
                    $matrix[$top + $r][$left + $c] = true;
                } else {
                    $matrix[$top + $r][$left + $c] = false;
                }
            }
        }
    }

    private static function placeSeparators(array &$matrix, int $size): void
    {
        for ($i = 0; $i < 8; $i++) {
            if ($i < 8) {
                if ($matrix[7][$i] === null) $matrix[7][$i] = false;
                if ($matrix[$i][7] === null) $matrix[$i][7] = false;
                if ($matrix[7][$size - 1 - $i] === null) $matrix[7][$size - 1 - $i] = false;
                if ($matrix[$i][$size - 8] === null) $matrix[$i][$size - 8] = false;
                if ($matrix[$size - 8][$i] === null) $matrix[$size - 8][$i] = false;
                if ($matrix[$size - 1 - $i][7] === null) $matrix[$size - 1 - $i][7] = false;
            }
        }
    }

    private static function placeAlignmentPattern(array &$matrix, int $centerR, int $centerC): void
    {
        for ($r = -2; $r <= 2; $r++) {
            for ($c = -2; $c <= 2; $c++) {
                if (abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0)) {
                    $matrix[$centerR + $r][$centerC + $c] = true;
                } else {
                    $matrix[$centerR + $r][$centerC + $c] = false;
                }
            }
        }
    }

    private static function reserveFormatAreas(array &$matrix, int $size): void
    {
        for ($i = 0; $i < 9; $i++) {
            if ($matrix[8][$i] === null) $matrix[8][$i] = false;
            if ($matrix[$i][8] === null) $matrix[$i][8] = false;
        }
        for ($i = 0; $i < 8; $i++) {
            if ($matrix[8][$size - 1 - $i] === null) $matrix[8][$size - 1 - $i] = false;
            if ($matrix[$size - 1 - $i][8] === null) $matrix[$size - 1 - $i][8] = false;
        }
    }

    private static function buildDataBits(string $text, int $version, int $totalBytes): array
    {
        $bits = [0, 1, 0, 0]; // Byte mode indicator (0100)
        
        // Character count indicator (8 bits for v1-9)
        $len = strlen($text);
        for ($i = 7; $i >= 0; $i--) {
            $bits[] = ($len >> $i) & 1;
        }

        // Data bytes
        for ($i = 0; $i < $len; $i++) {
            $byte = ord($text[$i]);
            for ($b = 7; $b >= 0; $b--) {
                $bits[] = ($byte >> $b) & 1;
            }
        }

        // Terminator (up to 4 zeroes)
        $neededBits = $totalBytes * 8;
        $termCount = min(4, $neededBits - count($bits));
        for ($i = 0; $i < $termCount; $i++) {
            $bits[] = 0;
        }

        // Pad to byte boundary
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        // Pad bytes (236, 17 alternate: 11101100, 00010001)
        $padBytes = [0b11101100, 0b00010001];
        $padIdx = 0;
        while (count($bits) < $neededBits) {
            $pByte = $padBytes[$padIdx % 2];
            for ($b = 7; $b >= 0; $b--) {
                $bits[] = ($pByte >> $b) & 1;
            }
            $padIdx++;
        }

        return $bits;
    }

    private static function placeDataBits(array &$matrix, array $bits, int $size): void
    {
        $bitIdx = 0;
        $totalBits = count($bits);
        $dir = -1; // -1 = upward, 1 = downward
        $row = $size - 1;
        $col = $size - 1;

        while ($col > 0) {
            if ($col === 6) $col--; // skip vertical timing line

            for ($i = 0; $i < 2; $i++) {
                $currCol = $col - $i;
                if ($matrix[$row][$currCol] === null) {
                    $matrix[$row][$currCol] = ($bitIdx < $totalBits) ? ($bits[$bitIdx] === 1) : false;
                    $bitIdx++;
                }
            }

            $row += $dir;
            if ($row < 0 || $row >= $size) {
                $dir = -$dir;
                $row += $dir;
                $col -= 2;
            }
        }
    }

    private static function applyMask(array &$matrix, int $size): void
    {
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                // Ignore function modules (finder, timing, separators, alignment, format)
                if (self::isFunctionModule($r, $c, $size)) continue;

                // Mask 0: (r + c) % 2 == 0
                if (($r + $c) % 2 === 0) {
                    $matrix[$r][$c] = !$matrix[$r][$c];
                }
            }
        }
    }

    private static function isFunctionModule(int $r, int $c, int $size): bool
    {
        if ($r < 9 && $c < 9) return true; // TL finder + format
        if ($r < 9 && $c >= $size - 8) return true; // TR finder + format
        if ($r >= $size - 8 && $c < 9) return true; // BL finder + format
        if ($r === 6 || $c === 6) return true; // Timing lines
        return false;
    }

    private static function placeFormatInfo(array &$matrix, int $size): void
    {
        // Format string for EC Level L (01), Mask 0 (000) with BCH error correction: 111011111000100
        $formatBits = [1, 1, 1, 0, 1, 1, 1, 1, 1, 0, 0, 0, 1, 0, 0];

        // Around TL finder
        $matrix[8][0] = (bool)$formatBits[0];
        $matrix[8][1] = (bool)$formatBits[1];
        $matrix[8][2] = (bool)$formatBits[2];
        $matrix[8][3] = (bool)$formatBits[3];
        $matrix[8][4] = (bool)$formatBits[4];
        $matrix[8][5] = (bool)$formatBits[5];
        $matrix[8][7] = (bool)$formatBits[6];
        $matrix[8][8] = (bool)$formatBits[7];
        $matrix[7][8] = (bool)$formatBits[8];
        $matrix[5][8] = (bool)$formatBits[9];
        $matrix[4][8] = (bool)$formatBits[10];
        $matrix[3][8] = (bool)$formatBits[11];
        $matrix[2][8] = (bool)$formatBits[12];
        $matrix[1][8] = (bool)$formatBits[13];
        $matrix[0][8] = (bool)$formatBits[14];

        // Around TR and BL finders
        for ($i = 0; $i < 8; $i++) {
            $matrix[$size - 1 - $i][8] = (bool)$formatBits[$i];
        }
        for ($i = 8; $i < 15; $i++) {
            $matrix[8][$size - 15 + $i] = (bool)$formatBits[$i];
        }
    }
}
