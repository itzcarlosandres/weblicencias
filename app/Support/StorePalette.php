<?php

namespace App\Support;

use App\Models\Setting;

final class StorePalette
{
    public const DEFAULTS = [
        'accent' => '#E8552E',
        'background' => '#F5F5F5',
        'surface' => '#FFFFFF',
        'text' => '#12141A',
        'dark' => '#12141A',
    ];

    public const SECTIONS = [
        'header' => 'Cabecera y menú',
        'hero' => 'Portada',
        'cards' => 'Tarjetas de productos',
        'buttons' => 'Botones',
        'cart' => 'Carrito',
        'account' => 'Cuenta del cliente',
    ];

    public static function key(string $section, string $role): string
    {
        return "store_palette_{$section}_{$role}";
    }

    public static function valid(mixed $value): bool
    {
        return is_string($value) && (bool) preg_match('/\A#[0-9a-fA-F]{6}\z/', $value);
    }

    public static function configured(): bool
    {
        return Setting::get('store_palette_configured') === '1';
    }

    public static function values(): array
    {
        $result = [];
        foreach (['global', ...array_keys(self::SECTIONS)] as $section) {
            foreach (self::DEFAULTS as $role => $default) {
                $value = Setting::get(self::key($section, $role));
                $result[$section][$role] = self::valid($value) ? strtoupper($value) : ($result['global'][$role] ?? $default);
            }
            if ($section !== 'global' && Setting::get(self::key($section, 'enabled')) !== '1') {
                $result[$section] = $result['global'];
            }
        }
        return $result;
    }
}
