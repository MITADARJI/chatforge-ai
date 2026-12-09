<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\View;
use App\Middleware\CsrfMiddleware;
use App\Models\LoginAttempt;
use App\Models\User;

final class AuthController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private User $userModel;
    private LoginAttempt $attemptModel;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->userModel = new User();
        $this->attemptModel = new LoginAttempt();
    }

    public function showLogin(): void
    {
        if (!empty($_SESSION['user_id'])) {
            View::redirect('/dashboard');
        }

        View::render('auth/login', [
            'pageTitle' => 'Admin Sign In',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'error' => View::flash('error'),
            'success' => View::flash('success'),
        ], null);
    }

    public function login(): void
    {
        CsrfMiddleware::verifyOrRedirect('/login');

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $ip = Security::clientIp();

        $maxAttempts = (int) ($this->appConfig['security']['login_max_attempts'] ?? 5);
        $lockoutMinutes = (int) ($this->appConfig['security']['login_lockout_minutes'] ?? 15);

        if ($this->attemptModel->recentFailedCount($email, $ip, $lockoutMinutes) >= $maxAttempts) {
            View::flash('error', "Too many failed attempts. Please wait {$lockoutMinutes} minutes before trying again.");
            View::redirect('/login');
        }

        $user = $this->userModel->findByEmail($email);
        if (
            $user === null
            || (string) $user['status'] !== 'active'
            || !password_verify($password, (string) $user['password_hash'])
        ) {
            $this->attemptModel->record($email, $ip, false);
            View::flash('error', 'Invalid email address or password.');
            View::redirect('/login');
        }

        $this->attemptModel->record($email, $ip, true);
        $this->attemptModel->clearFailed($email, $ip);
        $this->userModel->recordLogin((int) $user['id']);

        session_regenerate_id(true);
        Security::rotateCsrfToken();

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = (string) $user['name'];
        $_SESSION['user_email'] = (string) $user['email'];
        $_SESSION['user_role'] = (string) $user['role'];
        $_SESSION['must_change_password'] = !empty($user['must_change_password']);

        if (!empty($user['must_change_password'])) {
            View::flash('warning', 'Please replace the seeded administrator password before deploying.');
            View::redirect('/profile');
        }

        View::redirect('/dashboard');
    }

    public function logout(): void
    {
        CsrfMiddleware::verifyOrRedirect('/dashboard');
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
        }
        session_destroy();
        session_start();
        Security::rotateCsrfToken();
        View::flash('success', 'You have been securely signed out.');
        View::redirect('/login');
    }
}
