<?php

namespace App\Service;

class ColorService
{
    /**
     * Удаляет #, пробелы, приводит к нижнему регистру и валидирует HEX
     */
    public function sanitizeHex(string $hex): string
    {
        $hex = strtolower(trim(str_replace('#', '', $hex)));

        if (!preg_match('/^[0-9a-f]{3}$|^[0-9a-f]{6}$/', $hex)) {
            throw new \InvalidArgumentException("Invalid HEX color: {$hex}");
        }

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return $hex;
    }


    /**
     * HEX → RGB (0-255)
     */
    public function hexToRgb(string $hex): array
    {
        $hex = $this->sanitizeHex($hex);
        $int = hexdec($hex);

        $r = ($int >> 16) & 255;
        $g = ($int >> 8) & 255;
        $b = $int & 255;

        return [
            'r' => $r,
            'g' => $g,
            'b' => $b,
        ];
    }


    /**
     * RGB → HEX (#ffffff)
     */
    public function rgbToHex(int $r, int $g, int $b): string
    {
        return sprintf("#%02x%02x%02x", $r, $g, $b);
    }


    /**
     * RGB → XYZ
     */
    public function rgbToXyz(int $r, int $g, int $b): array
    {
        $r /= 255;
        $g /= 255;
        $b /= 255;

        $r = $r > 0.04045 ? pow(($r + 0.055) / 1.055, 2.4) : $r / 12.92;
        $g = $g > 0.04045 ? pow(($g + 0.055) / 1.055, 2.4) : $g / 12.92;
        $b = $b > 0.04045 ? pow(($b + 0.055) / 1.055, 2.4) : $b / 12.92;

        $x = ($r * 0.4124 + $g * 0.3576 + $b * 0.1805) * 100;
        $y = ($r * 0.2126 + $g * 0.7152 + $b * 0.0722) * 100;
        $z = ($r * 0.0193 + $g * 0.1192 + $b * 0.9505) * 100;
        return [
            'x' => $x,
            'y' => $y,
            'z' => $z,
        ];
    }


    /**
     * XYZ → Lab
     */
    public function xyzToLab(float $x, float $y, float $z): array
    {
        $xr = $x / 95.047;
        $yr = $y / 100.000;
        $zr = $z / 108.883;

        $fx = $xr > 0.008856 ? pow($xr, 1/3) : (7.787 * $xr) + 16/116;
        $fy = $yr > 0.008856 ? pow($yr, 1/3) : (7.787 * $yr) + 16/116;
        $fz = $zr > 0.008856 ? pow($zr, 1/3) : (7.787 * $zr) + 16/116;

        $l = (116 * $fy) - 16;
        $a = 500 * ($fx - $fy);
        $b = 200 * ($fy - $fz);

        return [
            'l' => $l,
            'a' => $a,
            'b' => $b,
        ];
    }


    /**
     * HEX → LAB
     */
    public function hexToLab(string $hex): array
    {
        $rgb = $this->hexToRgb($hex);
        $xyz = $this->rgbToXyz($rgb['r'], $rgb['g'], $rgb['b']);
        return $this->xyzToLab($xyz['x'], $xyz['y'], $xyz['z']);
    }


    /**
     * ΔE (CIE76)
     */
    public function deltaE(array $lab1, array $lab2): float
    {
        return sqrt(
            pow($lab1['l'] - $lab2['l'], 2) +
            pow($lab1['a'] - $lab2['a'], 2) +
            pow($lab1['b'] - $lab2['b'], 2)
        );
    }


    /**
     * Определить средний цвет изображения через ImageMagick
     */
    public function averageHexFromImage(string $path): string
    {
        if (!file_exists($path)) {
            throw new \Exception("Image not found: $path");
        }

        // удаляем белые пиксели (фон)
        $cmd = sprintf(
            'magick "%s" -fuzz 15%% -transparent white -alpha remove -scale 1x1\! -format "%%[hex:p{0,0}]" info:',
            $path
        );

        $hex = trim(shell_exec($cmd));

        if (!$hex) {
            throw new \Exception("Cannot extract color from image: $path");
        }

        return '#' . strtolower($hex);
    }
}