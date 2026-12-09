<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Security;
use App\Helpers\View;

final class CsrfMiddleware
{
    public static function verifyOrRedirect(string $fallbackPath = '/dashboard'): void
    {
        $token = isset($_POST['_csrf_token']) ? (string) $_POST['_csrf_token'] : null;
        if (!Security::verifyCsrfToken($token)) {
            View::flash('error', 'Your form session expired or CSRF token was invalid. Please try again.');
            View::redirect($fallbackPath);
        }
    }
}
