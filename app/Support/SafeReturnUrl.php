<?php

declare(strict_types=1);

namespace App\Support;

final class SafeReturnUrl
{
    /**
     * @param  list<string>  $allowed  "map" or a named route
     * @return array{0: string, 1: string}
     */
    public static function resolve(?string $return, array $allowed, string $fallbackUrl, string $fallbackLabel): array
    {
        $kept = self::keep($return, $allowed);
        if ($kept === '') {
            return [$fallbackUrl, $fallbackLabel];
        }

        if ($kept === 'map') {
            return [route('maps.index'), __('Volver al mapa')];
        }

        $weaponsPath = (string) parse_url((string) route('weapons.index'), PHP_URL_PATH);
        $label = str_starts_with($kept, $weaponsPath) ? __('Volver al listado') : $fallbackLabel;

        return [$kept, $label];
    }

    /**
     * @param  list<string>  $allowed
     */
    public static function url(?string $return, array $allowed, string $fallbackUrl): string
    {
        return self::resolve($return, $allowed, $fallbackUrl, '')[0];
    }

    /**
     * @param  list<string>  $allowed
     */
    public static function keep(?string $return, array $allowed): string
    {
        if (! is_string($return) || $return === '') {
            return '';
        }

        if ($return === 'map' && in_array('map', $allowed, true)) {
            return 'map';
        }

        if (! str_starts_with($return, '/') || str_starts_with($return, '//') || str_contains($return, '\\') || str_contains($return, '://')) {
            return '';
        }

        $parts = parse_url($return);
        $path = $parts['path'] ?? '';
        if (! is_string($path) || $path === '') {
            return '';
        }

        foreach ($allowed as $name) {
            if ($name === 'map') {
                continue;
            }

            $routePath = parse_url((string) route($name), PHP_URL_PATH);
            if (! is_string($routePath) || $path !== $routePath) {
                continue;
            }

            $query = isset($parts['query']) && is_string($parts['query']) && $parts['query'] !== ''
                ? '?'.$parts['query']
                : '';

            return $path.$query;
        }

        return '';
    }
}
