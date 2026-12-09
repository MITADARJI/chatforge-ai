<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\User;

final class ProfileController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private User $userModel;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->userModel = new User();
    }

    public function index(): void
    {
        AuthMiddleware::requireAuth();
        $user = $this->userModel->findById(AuthMiddleware::userId());

        View::render('profile/index', [
            'pageTitle' => 'My Profile',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'activeRoute' => '/profile',
            'user' => $user,
            'success' => View::flash('success'),
            'warning' => View::flash('warning'),
            'error' => View::flash('error'),
        ]);
    }

    public function updateProfile(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/profile');

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));

        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            View::flash('error', 'Please enter a valid full name and email address.');
            View::redirect('/profile');
        }

        $this->userModel->updateProfile(AuthMiddleware::userId(), $name, $email);
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;

        View::flash('success', 'Profile details updated successfully.');
        View::redirect('/profile');
    }

    public function updatePassword(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/profile');

        $current = (string) ($_POST['current_password'] ?? '');
        $next = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $user = $this->userModel->findByEmail((string) ($_SESSION['user_email'] ?? ''));
        if ($user === null || !password_verify($current, (string) $user['password_hash'])) {
            View::flash('error', 'Current password is incorrect.');
            View::redirect('/profile');
        }

        if (strlen($next) < 10 || $next !== $confirm) {
            View::flash('error', 'New password must be at least 10 characters and match confirmation.');
            View::redirect('/profile');
        }

        $this->userModel->updatePassword(AuthMiddleware::userId(), password_hash($next, PASSWORD_BCRYPT, ['cost' => 12]));
        session_regenerate_id(true);
        Security::rotateCsrfToken();
        $_SESSION['must_change_password'] = false;

        View::flash('success', 'Password changed and session rotated securely.');
        View::redirect('/profile');
    }
}
