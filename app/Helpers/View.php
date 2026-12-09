<?php

declare(strict_types=1);

namespace App\Helpers;

final class View
{
    public static function basePath(): string
    {
        return defined('APP_BASE_PATH') ? rtrim((string) APP_BASE_PATH, '/') : '';
    }

    public static function url(string $path): string
    {
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return $path;
        }
        $base = self::basePath();
        $normalized = str_starts_with($path, '/') ? $path : '/' . $path;
        if ($base === '' || $normalized === $base || str_starts_with($normalized, $base . '/')) {
            return $normalized;
        }
        return $base . $normalized;
    }

    private static function applyBasePath(string $html): string
    {
        $base = self::basePath();
        if ($base === '') {
            return $html;
        }
        $quotedBase = preg_quote($base, '#');
        // Prefix root-relative HTML attributes (href, action, src) when not already prefixed or protocol-relative
        $html = (string) preg_replace(
            '#\b(href|action|src)=([\'"])/(?!/' . '|' . ltrim($quotedBase, '/') . '(?:/|$|\?|#))#i',
            '$1=$2' . $base . '/',
            $html
        );
        // Prefix root-relative fetch('/...') calls inside inline view scripts
        $html = (string) preg_replace(
            '#\bfetch\(([\'"])/(?!/' . '|' . ltrim($quotedBase, '/') . '(?:/|$|\?|#))#i',
            'fetch($1' . $base . '/',
            $html
        );
        return $html;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $viewName, array $data = [], ?string $layout = 'layouts/admin'): void
    {
        $viewFile = BASE_PATH . '/app/Views/' . $viewName . '.php';
        if (!is_file($viewFile)) {
            http_response_code(500);
            echo 'View not found.';
            return;
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            echo self::applyBasePath($content);
            return;
        }

        $layoutFile = BASE_PATH . '/app/Views/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            echo self::applyBasePath($content);
            return;
        }

        ob_start();
        require $layoutFile;
        echo self::applyBasePath((string) ob_get_clean());
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path));
        exit;
    }

    public static function flash(string $key, ?string $value = null): ?string
    {
        if ($value !== null) {
            $_SESSION['_flash'][$key] = $value;
            self::pushNotification($key, $value);
            return null;
        }

        if (isset($_SESSION['_flash'][$key])) {
            $msg = (string) $_SESSION['_flash'][$key];
            unset($_SESSION['_flash'][$key]);
            return $msg;
        }

        return null;
    }

    public static function pushNotification(string $key, string $message, ?string $title = null): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $lower = strtolower($message);
        $type = $key;
        if ($key === 'success' && preg_match('/\b(delet|remov)/i', $lower) === 1) {
            $type = 'delete';
        } elseif (!in_array($type, ['success', 'delete', 'warning', 'error', 'info'], true)) {
            $type = 'info';
        }

        if ($title === null) {
            $title = match ($type) {
                'delete' => 'Deleted Successfully',
                'error' => 'Action Failed',
                'warning' => 'Status Updated',
                'info' => 'Activity Update',
                default => 'Saved Successfully',
            };
        }

        $list = is_array($_SESSION['_notifications'] ?? null) ? $_SESSION['_notifications'] : [];
        array_unshift($list, [
            'id' => 'ntf_' . bin2hex(random_bytes(6)),
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'time' => date('H:i:s'),
            'read' => false,
        ]);
        $_SESSION['_notifications'] = array_slice($list, 0, 25);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function notifications(): array
    {
        return is_array($_SESSION['_notifications'] ?? null) ? $_SESSION['_notifications'] : [];
    }

    public static function unreadNotificationCount(): int
    {
        $count = 0;
        foreach (self::notifications() as $item) {
            if (empty($item['read'])) {
                $count++;
            }
        }
        return $count;
    }

    public static function markAllNotificationsRead(): void
    {
        if (!is_array($_SESSION['_notifications'] ?? null)) {
            return;
        }
        foreach ($_SESSION['_notifications'] as &$item) {
            $item['read'] = true;
        }
        unset($item);
    }

    public static function clearNotifications(): void
    {
        $_SESSION['_notifications'] = [];
    }
}
