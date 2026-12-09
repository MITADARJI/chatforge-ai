<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\View;

final class AuthMiddleware
{
    public static function requireAuth(): void
    {
        if (empty($_SESSION['user_id'])) {
            View::flash('error', 'Please sign in to access the ChatForge AI dashboard.');
            View::redirect('/login');
        }
    }

    public static function userId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }
}
