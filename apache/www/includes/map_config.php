<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Mengembalikan pasangan URL style MapLibre GL JS (Light & Dark Mode) dari konfigurasi environment.
 *
 * @return array{light: string, dark: string}
 */
function chargekita_get_map_style_urls(): array
{
    $rawLightStyle = chargekita_read_env_string('MAP_STYLE_LIGHT_URL', 'https://tiles.openfreemap.org/styles/bright');
    $legacyDarkFallback = chargekita_read_env_string('MAP_STYLE_3D_URL', 'https://tiles.openfreemap.org/styles/dark');
    $rawDarkStyle = chargekita_read_env_string('MAP_STYLE_DARK_URL', $legacyDarkFallback);
    $rawMapApiKey = chargekita_read_env_string('MAP_API_KEY', '');

    if ($rawMapApiKey !== '') {
        $encodedKey = rawurlencode($rawMapApiKey);
        $light = str_contains($rawLightStyle, '{key}')
            ? str_replace('{key}', $encodedKey, $rawLightStyle)
            : $rawLightStyle;
        $dark = str_contains($rawDarkStyle, '{key}')
            ? str_replace('{key}', $encodedKey, $rawDarkStyle)
            : $rawDarkStyle;
        return ['light' => $light, 'dark' => $dark];
    }

    return [
        'light' => $rawLightStyle,
        'dark'  => $rawDarkStyle,
    ];
}
