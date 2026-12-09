<?php

namespace App\Support;

class ColorPalette
{
    /** @return array<string, array<string, string>> */
    public static function all(): array
    {
        return config('color_palettes.palettes', []);
    }

    /** @return array<string, string> */
    public static function resolve(?string $key): array
    {
        $palettes = static::all();
        $default = (string) config('color_palettes.default', 'violeta');
        $key = is_string($key) && array_key_exists($key, $palettes) ? $key : $default;

        return ['key' => $key, ...($palettes[$key] ?? [])];
    }

    public static function rgb(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (! preg_match('/^[A-Fa-f0-9]{6}$/', $hex)) {
            return '109 40 217';
        }

        return implode(' ', [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ]);
    }
}
