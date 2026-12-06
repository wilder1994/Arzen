<?php

namespace App\Models\Concerns;

trait ResolvesCatalogName
{
    public static function resolveByName(?string $name, string $kind = 'weapon'): ?static
    {
        $name = trim((string) $name);

        if ($name === '') {
            return null;
        }

        return static::findByName($name, $kind) ?? static::query()->create([
            'name' => mb_convert_case(mb_strtolower($name), MB_CASE_TITLE, 'UTF-8'),
            'kind' => $kind,
            'sort_order' => ((int) static::query()->where('kind', $kind)->max('sort_order')) + 10,
        ]);
    }

    public static function findByName(string $name, string $kind = 'weapon'): ?static
    {
        $key = static::catalogKey($name);

        return static::query()->where('kind', $kind)->get()->first(
            fn (self $item): bool => static::catalogKey($item->name) === $key
        );
    }

    public static function catalogKey(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = strtr($value, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);

        // "9 MM" y "9MM" deben coincidir al asignar munición.
        return preg_replace('/[\s\-_.]+/u', '', $value) ?? '';
    }
}
