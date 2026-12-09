<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Chatbot;
use App\Models\Lead;

final class LeadController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private Chatbot $chatbots;
    private Lead $leads;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->chatbots = new Chatbot();
        $this->leads = new Lead();
    }

    public function index(): void
    {
        AuthMiddleware::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $chatbots = $this->chatbots->allByUser($userId);

        $chatbotFilter = isset($_GET['chatbot_id']) && $_GET['chatbot_id'] !== '' ? (int) $_GET['chatbot_id'] : null;
        $statusFilter = (string) ($_GET['status'] ?? 'all');
        $search = trim((string) ($_GET['search'] ?? ''));

        $rows = $this->leads->listForUser($userId, $chatbotFilter, $statusFilter, $search);

        View::render('leads/index', [
            'pageTitle' => 'Leads',
            'activeRoute' => '/leads',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'chatbots' => $chatbots,
            'leads' => $rows,
            'allowedStatuses' => Lead::ALLOWED_STATUSES,
            'chatbotFilter' => $chatbotFilter,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'error' => View::flash('error'),
            'success' => View::flash('success'),
        ]);
    }

    public function updateStatus(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/leads');

        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'new');
        $ok = $this->leads->updateStatus($id, (int) $_SESSION['user_id'], $status);

        View::flash($ok ? 'success' : 'error', $ok ? "Lead stage updated to {$status}." : 'Lead not found or invalid status.');
        View::redirect('/leads');
    }

    public function delete(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/leads');

        $id = (int) ($_POST['id'] ?? 0);
        $ok = $this->leads->delete($id, (int) $_SESSION['user_id']);
        View::flash($ok ? 'success' : 'error', $ok ? 'Lead removed.' : 'Lead not found.');
        View::redirect('/leads');
    }

    public function exportCsv(): void
    {
        AuthMiddleware::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $chatbotFilter = isset($_GET['chatbot_id']) && $_GET['chatbot_id'] !== '' ? (int) $_GET['chatbot_id'] : null;
        $statusFilter = (string) ($_GET['status'] ?? 'all');
        $search = trim((string) ($_GET['search'] ?? ''));

        $rows = $this->leads->listForUser($userId, $chatbotFilter, $statusFilter, $search);
        $csv = Lead::formatCsv($rows);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="chatforge-leads-' . date('Ymd-His') . '.csv"');
        echo $csv;
    }
}
