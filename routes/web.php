<?php

declare(strict_types=1);

use App\Controllers\AnalyticsController;
use App\Controllers\AppearanceController;
use App\Controllers\AuthController;
use App\Controllers\ChatbotController;
use App\Controllers\ConversationController;
use App\Controllers\DashboardController;
use App\Controllers\IntegrationController;
use App\Controllers\KnowledgeBaseController;
use App\Controllers\LeadController;
use App\Controllers\PlaygroundController;
use App\Controllers\ProfileController;
use App\Controllers\PublicWidgetApiController;
use App\Controllers\SettingsController;
use App\Controllers\TrainingController;
use App\Helpers\View;

return static function (string $method, string $path, array $appConfig): void {
    $normalizedPath = '/' . trim($path, '/');
    if ($normalizedPath === '//') {
        $normalizedPath = '/';
    }

    // Phase 5: Public Widget REST Endpoints (unauthenticated, CORS + domain allowlist enforced)
    if (str_starts_with($normalizedPath, '/api/widget/')) {
        $widgetApi = new PublicWidgetApiController($appConfig);
        if ($method === 'OPTIONS') {
            $widgetApi->preflight();
            return;
        }
        if ($normalizedPath === '/api/widget/config' && $method === 'GET') { $widgetApi->config(); return; }
        if ($normalizedPath === '/api/widget/message' && $method === 'POST') { $widgetApi->message(); return; }
        if ($normalizedPath === '/api/widget/lead' && $method === 'POST') { $widgetApi->lead(); return; }
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Widget API endpoint not found.']);
        return;
    }

    $auth = new AuthController($appConfig);
    $dashboard = new DashboardController($appConfig);
    $profile = new ProfileController($appConfig);
    $chatbots = new ChatbotController($appConfig);
    $settings = new SettingsController($appConfig);
    $training = new TrainingController($appConfig);
    $playground = new PlaygroundController($appConfig);
    $appearance = new AppearanceController($appConfig);
    $integration = new IntegrationController($appConfig);
    $knowledge = new KnowledgeBaseController($appConfig);
    $conversations = new ConversationController($appConfig);
    $leads = new LeadController($appConfig);
    $analytics = new AnalyticsController($appConfig);

    if ($normalizedPath === '/' && $method === 'GET') {
        View::redirect(!empty($_SESSION['user_id']) ? '/dashboard' : '/login');
    }
    if ($normalizedPath === '/login' && $method === 'GET') { $auth->showLogin(); return; }
    if ($normalizedPath === '/login' && $method === 'POST') { $auth->login(); return; }
    if ($normalizedPath === '/logout' && $method === 'POST') { $auth->logout(); return; }

    // Real-time Header Notifications (Authenticated + CSRF protected)
    if (($normalizedPath === '/notifications/mark-read' || $normalizedPath === '/notifications/clear') && $method === 'POST') {
        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
            return;
        }
        $csrf = (string) ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!\App\Helpers\Security::verifyCsrfToken($csrf)) {
            http_response_code(419);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
            return;
        }
        if ($normalizedPath === '/notifications/mark-read') {
            View::markAllNotificationsRead();
        } else {
            View::clearNotifications();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true]);
        return;
    }

    // Phase 1
    if ($normalizedPath === '/dashboard' && $method === 'GET') { $dashboard->index(); return; }
    if ($normalizedPath === '/profile' && $method === 'GET') { $profile->index(); return; }
    if ($normalizedPath === '/profile/update' && $method === 'POST') { $profile->updateProfile(); return; }
    if ($normalizedPath === '/profile/password' && $method === 'POST') { $profile->updatePassword(); return; }

    // Phase 2
    if ($normalizedPath === '/chatbots' && $method === 'GET') { $chatbots->index(); return; }
    if ($normalizedPath === '/chatbots/create' && $method === 'GET') { $chatbots->create(); return; }
    if ($normalizedPath === '/chatbots/store' && $method === 'POST') { $chatbots->store(); return; }
    if ($normalizedPath === '/chatbots/show' && $method === 'GET') { $chatbots->show(); return; }
    if ($normalizedPath === '/chatbots/edit' && $method === 'GET') { $chatbots->edit(); return; }
    if ($normalizedPath === '/chatbots/update' && $method === 'POST') { $chatbots->update(); return; }
    if ($normalizedPath === '/chatbots/toggle-status' && $method === 'POST') { $chatbots->toggleStatus(); return; }
    if ($normalizedPath === '/chatbots/duplicate' && $method === 'POST') { $chatbots->duplicate(); return; }
    if ($normalizedPath === '/chatbots/delete' && $method === 'POST') { $chatbots->delete(); return; }
    if ($normalizedPath === '/settings' && $method === 'GET') { $settings->index(); return; }
    if ($normalizedPath === '/settings/update' && $method === 'POST') { $settings->update(); return; }

    // Phase 3
    if ($normalizedPath === '/training' && $method === 'GET') { $training->index(); return; }
    if ($normalizedPath === '/training/store' && $method === 'POST') { $training->store(); return; }
    if ($normalizedPath === '/training/update' && $method === 'POST') { $training->update(); return; }
    if ($normalizedPath === '/training/toggle-status' && $method === 'POST') { $training->toggleStatus(); return; }
    if ($normalizedPath === '/training/delete' && $method === 'POST') { $training->delete(); return; }
    if ($normalizedPath === '/training/import' && $method === 'POST') { $training->importCsv(); return; }
    if ($normalizedPath === '/training/export' && $method === 'GET') { $training->exportCsv(); return; }
    if ($normalizedPath === '/training/test-preview' && $method === 'POST') { $training->testPreview(); return; }
    if ($normalizedPath === '/training/categories' && $method === 'GET') { $training->categories(); return; }
    if ($normalizedPath === '/training/categories/store' && $method === 'POST') { $training->storeCategory(); return; }
    if ($normalizedPath === '/training/categories/update' && $method === 'POST') { $training->updateCategory(); return; }
    if ($normalizedPath === '/training/categories/delete' && $method === 'POST') { $training->deleteCategory(); return; }

    // Phase 4
    if ($normalizedPath === '/playground' && $method === 'GET') { $playground->index(); return; }
    if ($normalizedPath === '/playground/test' && $method === 'POST') { $playground->testMatch(); return; }
    if ($normalizedPath === '/playground/quick-train' && $method === 'POST') { $playground->quickTrain(); return; }

    // Phase 5
    if ($normalizedPath === '/appearance' && $method === 'GET') { $appearance->index(); return; }
    if ($normalizedPath === '/appearance/update' && $method === 'POST') { $appearance->update(); return; }
    if ($normalizedPath === '/integration' && $method === 'GET') { $integration->index(); return; }
    if ($normalizedPath === '/integration/domains/store' && $method === 'POST') { $integration->storeDomain(); return; }
    if ($normalizedPath === '/integration/domains/toggle' && $method === 'POST') { $integration->toggleDomain(); return; }
    if ($normalizedPath === '/integration/domains/delete' && $method === 'POST') { $integration->deleteDomain(); return; }
    if ($normalizedPath === '/integration/security' && $method === 'POST') { $integration->updateSecurity(); return; }
    if ($normalizedPath === '/integration/demo' && $method === 'GET') { $integration->demoPage(); return; }

    // Phase 6: Knowledge Base, Conversations, Leads, Analytics
    if ($normalizedPath === '/knowledge-base' && $method === 'GET') { $knowledge->index(); return; }
    if ($normalizedPath === '/knowledge-base/store' && $method === 'POST') { $knowledge->storeManual(); return; }
    if ($normalizedPath === '/knowledge-base/upload' && $method === 'POST') { $knowledge->uploadTxt(); return; }
    if ($normalizedPath === '/knowledge-base/toggle-status' && $method === 'POST') { $knowledge->toggleStatus(); return; }
    if ($normalizedPath === '/knowledge-base/delete' && $method === 'POST') { $knowledge->delete(); return; }

    if ($normalizedPath === '/conversations' && $method === 'GET') { $conversations->index(); return; }
    if ($normalizedPath === '/conversations/status' && $method === 'POST') { $conversations->updateStatus(); return; }
    if ($normalizedPath === '/conversations/convert-training' && $method === 'POST') { $conversations->convertToTraining(); return; }

    if ($normalizedPath === '/leads' && $method === 'GET') { $leads->index(); return; }
    if ($normalizedPath === '/leads/status' && $method === 'POST') { $leads->updateStatus(); return; }
    if ($normalizedPath === '/leads/delete' && $method === 'POST') { $leads->delete(); return; }
    if ($normalizedPath === '/leads/export' && $method === 'GET') { $leads->exportCsv(); return; }

    if ($normalizedPath === '/analytics' && $method === 'GET') { $analytics->index(); return; }

    http_response_code(404);
    View::render('errors/404', [
        'pageTitle' => 'Page Not Found',
        'appName' => (string) ($appConfig['name'] ?? 'ChatForge AI'),
    ], null);
};
