<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\DashboardStats;

final class DashboardController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private DashboardStats $statsModel;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->statsModel = new DashboardStats();
    }

    public function index(): void
    {
        AuthMiddleware::requireAuth();
        $userId = AuthMiddleware::userId();

        View::render('dashboard/index', [
            'pageTitle' => 'Dashboard',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'activeRoute' => '/dashboard',
            'kpis' => $this->statsModel->kpisForUser($userId),
            'recentConversations' => $this->statsModel->recentConversations($userId),
            'mostUsedChatbots' => $this->statsModel->mostUsedChatbots($userId),
            'popularQuestions' => $this->statsModel->popularQuestions($userId),
            'unansweredQuestions' => $this->statsModel->unansweredQuestions($userId),
            'success' => View::flash('success'),
            'error' => View::flash('error'),
        ]);
    }

    public function phasePlaceholder(string $title, string $route, string $phaseLabel, string $description): void
    {
        AuthMiddleware::requireAuth();
        View::render('errors/phase_pending', [
            'pageTitle' => $title,
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'activeRoute' => $route,
            'phaseLabel' => $phaseLabel,
            'description' => $description,
        ]);
    }
}
