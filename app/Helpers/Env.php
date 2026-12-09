<?php

declare(strict_types=1);

namespace App\Helpers;

final class Env
{
    /** @var array<string, string> */
    private static array $values = [];

    public static function load(string $filePath): void
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            $val = trim($val, "\"'");
            if ($key !== '') {
                self::$values[$key] = $val;
                if (!isset($_ENV[$key])) {
                    $_ENV[$key] = $val;
                }
            }
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        if (isset(self::$values[$key])) {
            return self::$values[$key];
        }
        $envVal = getenv($key);
        return $envVal !== false ? (string) $envVal : $default;
    }

    public static function getInt(string $key, int $default = 0): int
    {
        $val = self::get($key, '');
        return $val !== '' ? (int) $val : $default;
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $val = strtolower(self::get($key, ''));
        if ($val === '') {
            return $default;
        }
        return in_array($val, ['1', 'true', 'yes', 'on'], true);
    }
}
