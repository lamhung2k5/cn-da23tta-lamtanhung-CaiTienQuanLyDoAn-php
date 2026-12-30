<?php
namespace App\Core;

final class Asset
{
    private static ?array $manifest = null;

    public static function url(string $key): string
    {
        if (self::$manifest === null) {
            self::$manifest = json_decode(file_get_contents(ROOT_PATH . 'config/tvu-assets.json'), true, 512, JSON_THROW_ON_ERROR);
        }
        $path = self::$manifest['files'][$key] ?? null;
        if (!is_string($path) || !preg_match('~^assets/tvu/[a-zA-Z0-9._/-]+$~D', $path) || str_contains($path, '..')) {
            throw new \RuntimeException('Unknown asset.');
        }
        return BASE_URL . $path;
    }
}
