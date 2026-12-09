<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;

final class SettingsController
{
    /** @var array<string, mixed> */
    private array $appConfig;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
    }

    public function index(): void
    {
        AuthMiddleware::requireAuth();
        View::render('settings/index', [
            'pageTitle' => 'Settings',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'activeRoute' => '/settings',
            'defaults' => $_SESSION['platform_defaults'] ?? [
                'matching_threshold' => 70,
                'primary_color' => '#1E40AF',
                'widget_position' => 'bottom-right',
                'lead_capture_enabled' => true,
            ],
            'success' => View::flash('success'),
        ]);
    }

    public function update(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/settings');

        $threshold = max(30, min(100, (int) ($_POST['matching_threshold'] ?? 70)));
        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($_POST['primary_color'] ?? ''))
            ? (string) $_POST['primary_color']
            : '#1E40AF';

        $_SESSION['platform_defaults'] = [
            'matching_threshold' => $threshold,
            'primary_color' => $color,
            'widget_position' => ((string) ($_POST['widget_position'] ?? 'bottom-right')) === 'bottom-left' ? 'bottom-left' : 'bottom-right',
            'lead_capture_enabled' => !empty($_POST['lead_capture_enabled']),
        ];

        View::flash('success', 'Default platform settings updated.');
        View::redirect('/settings');
    }
}
