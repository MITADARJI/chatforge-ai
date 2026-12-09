<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\AnalyticsReport;
use App\Models\Chatbot;

final class AnalyticsController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private Chatbot $chatbots;
    private AnalyticsReport $analytics;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->chatbots = new Chatbot();
        $this->analytics = new AnalyticsReport();
    }

    public function index(): void
    {
        AuthMiddleware::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $chatbots = $this->chatbots->allByUser($userId);

        $chatbotFilter = isset($_GET['chatbot_id']) && $_GET['chatbot_id'] !== '' ? (int) $_GET['chatbot_id'] : null;
        if ($chatbotFilter !== null && $this->chatbots->findOwnedById($chatbotFilter, $userId) === null) {
            $chatbotFilter = null;
        }

        $report = $this->analytics->summary($userId, $chatbotFilter);

        View::render('analytics/index', [
            'pageTitle' => 'Analytics',
            'activeRoute' => '/analytics',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'chatbots' => $chatbots,
            'chatbotFilter' => $chatbotFilter,
            'report' => $report,
        ]);
    }
}
