<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Chatbot;
use App\Models\TrainingCategory;
use App\Models\TrainingData;
use App\Services\TrainingService;

final class TrainingController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private Chatbot $chatbotModel;
    private TrainingData $trainingModel;
    private TrainingCategory $categoryModel;
    private TrainingService $trainingService;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->chatbotModel = new Chatbot();
        $this->trainingModel = new TrainingData();
        $this->categoryModel = new TrainingCategory();
        $this->trainingService = new TrainingService($this->trainingModel, $this->categoryModel, $this->chatbotModel);
    }

    public function index(): void
    {
        AuthMiddleware::requireAuth();
        $userId = AuthMiddleware::userId();
        $chatbots = $this->chatbotModel->allByUser($userId);

        $requestedBotId = (int) ($_GET['chatbot_id'] ?? 0);
        $selectedChatbot = null;
        foreach ($chatbots as $bot) {
            if ((int) $bot['id'] === $requestedBotId) {
                $selectedChatbot = $bot;
                break;
            }
        }
        if ($selectedChatbot === null && $chatbots !== []) {
            $selectedChatbot = $chatbots[0];
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        $categoryFilter = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int) $_GET['category_id'] : null;
        $statusFilter = (string) ($_GET['status'] ?? 'all');

        $records = [];
        $categories = [];
        $totalCount = 0;

        if ($selectedChatbot !== null) {
            $botId = (int) $selectedChatbot['id'];
            $records = $this->trainingModel->allByChatbot($botId, $userId, $search, $categoryFilter, $statusFilter);
            $categories = $this->categoryModel->allByChatbot($botId, $userId);
            $totalCount = $this->trainingModel->countByChatbot($botId, $userId);
        }

        View::render('training/index', [
            'pageTitle' => 'Training Center',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'activeRoute' => '/training',
            'chatbots' => $chatbots,
            'selectedChatbot' => $selectedChatbot,
            'records' => $records,
            'categories' => $categories,
            'totalCount' => $totalCount,
            'search' => $search,
            'categoryFilter' => $categoryFilter,
            'statusFilter' => $statusFilter,
            'success' => View::flash('success'),
            'error' => View::flash('error'),
        ]);
    }

    public function store(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/training?chatbot_id=' . $chatbotId);

        $res = $this->trainingService->saveRecord($chatbotId, AuthMiddleware::userId(), $_POST);
        View::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Training Q&A record saved.' : (string) $res['error']);
        View::redirect('/training?chatbot_id=' . $chatbotId);
    }

    public function update(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $id = (int) ($_POST['id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/training?chatbot_id=' . $chatbotId);

        $res = $this->trainingService->saveRecord($chatbotId, AuthMiddleware::userId(), $_POST, $id);
        View::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Training Q&A record updated.' : (string) $res['error']);
        View::redirect('/training?chatbot_id=' . $chatbotId);
    }

    public function toggleStatus(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $id = (int) ($_POST['id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/training?chatbot_id=' . $chatbotId);

        $next = $this->trainingModel->toggleStatus($id, $chatbotId, AuthMiddleware::userId());
        View::flash($next !== null ? 'success' : 'error', $next !== null ? "Record status changed to {$next}." : 'Record not found.');
        View::redirect('/training?chatbot_id=' . $chatbotId);
    }

    public function delete(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $id = (int) ($_POST['id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/training?chatbot_id=' . $chatbotId);

        $ok = $this->trainingModel->delete($id, $chatbotId, AuthMiddleware::userId());
        View::flash($ok ? 'success' : 'error', $ok ? 'Training record deleted.' : 'Record not found.');
        View::redirect('/training?chatbot_id=' . $chatbotId);
    }

    public function importCsv(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/training?chatbot_id=' . $chatbotId);

        $csvContent = '';
        if (!empty($_FILES['csv_file']['tmp_name']) && is_uploaded_file((string) $_FILES['csv_file']['tmp_name'])) {
            $tmpPath = (string) $_FILES['csv_file']['tmp_name'];
            $ext = strtolower(pathinfo((string) ($_FILES['csv_file']['name'] ?? ''), PATHINFO_EXTENSION));
            $size = (int) ($_FILES['csv_file']['size'] ?? 0);
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($tmpPath);
            $allowedMimes = ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel'];
            if ($ext !== 'csv' || $size > 2 * 1024 * 1024 || !in_array($mime, $allowedMimes, true)) {
                View::flash('error', 'Upload a valid .csv file under 2 MB.');
                View::redirect('/training?chatbot_id=' . $chatbotId);
            }
            $csvContent = (string) file_get_contents($tmpPath);
        } else {
            $csvContent = (string) ($_POST['bulk_csv'] ?? '');
        }

        $report = $this->trainingService->importCsvContent($chatbotId, AuthMiddleware::userId(), $csvContent);
        if (!$report['ok']) {
            View::flash('error', implode(' ', $report['errors']));
        } else {
            View::flash('success', "CSV import complete: {$report['imported']} imported, {$report['skipped_duplicates']} duplicate(s) skipped, " . count($report['errors']) . ' error(s).');
        }
        View::redirect('/training?chatbot_id=' . $chatbotId);
    }

    public function exportCsv(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_GET['chatbot_id'] ?? 0);
        $chatbot = $this->chatbotModel->findOwnedById($chatbotId, AuthMiddleware::userId());
        if ($chatbot === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/training');
        }

        $csv = $this->trainingService->exportCsv($chatbotId, AuthMiddleware::userId());
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="training-' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $chatbot['public_id']) . '.csv"');
        echo $csv;
    }

    public function testPreview(): void
    {
        AuthMiddleware::requireAuth();
        header('Content-Type: application/json; charset=UTF-8');
        $token = (string) ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!Security::verifyCsrfToken($token)) {
            http_response_code(419);
            echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
            return;
        }

        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $query = trim((string) ($_POST['query'] ?? ''));
        $draft = [
            'question' => (string) ($_POST['draft_question'] ?? ''),
            'answer' => (string) ($_POST['draft_answer'] ?? ''),
            'keywords' => (string) ($_POST['draft_keywords'] ?? ''),
        ];

        echo json_encode([
            'ok' => true,
            'result' => $this->trainingService->previewMatchBeforeSave($chatbotId, AuthMiddleware::userId(), $query, $draft),
        ]);
    }

    public function categories(): void
    {
        AuthMiddleware::requireAuth();
        $userId = AuthMiddleware::userId();
        $chatbots = $this->chatbotModel->allByUser($userId);
        $requestedBotId = (int) ($_GET['chatbot_id'] ?? 0);
        $selectedChatbot = null;
        foreach ($chatbots as $bot) {
            if ((int) $bot['id'] === $requestedBotId) {
                $selectedChatbot = $bot;
                break;
            }
        }
        if ($selectedChatbot === null && $chatbots !== []) {
            $selectedChatbot = $chatbots[0];
        }

        $categories = $selectedChatbot !== null
            ? $this->categoryModel->allByChatbot((int) $selectedChatbot['id'], $userId)
            : [];

        View::render('training/categories', [
            'pageTitle' => 'Training Categories',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'activeRoute' => '/training/categories',
            'chatbots' => $chatbots,
            'selectedChatbot' => $selectedChatbot,
            'categories' => $categories,
            'success' => View::flash('success'),
            'error' => View::flash('error'),
        ]);
    }

    public function storeCategory(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/training/categories?chatbot_id=' . $chatbotId);

        if ($this->chatbotModel->findOwnedById($chatbotId, AuthMiddleware::userId()) === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/training/categories');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        if (mb_strlen($name) < 2) {
            View::flash('error', 'Category name must be at least 2 characters.');
            View::redirect('/training/categories?chatbot_id=' . $chatbotId);
        }

        $this->categoryModel->create($chatbotId, $name, (string) ($_POST['description'] ?? ''));
        View::flash('success', 'Category created for this chatbot.');
        View::redirect('/training/categories?chatbot_id=' . $chatbotId);
    }

    public function updateCategory(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/training/categories?chatbot_id=' . $chatbotId);
        View::redirect('/training/categories?chatbot_id=' . $chatbotId);
    }

    public function deleteCategory(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $id = (int) ($_POST['id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/training/categories?chatbot_id=' . $chatbotId);

        $ok = $this->categoryModel->delete($id, $chatbotId, AuthMiddleware::userId());
        View::flash($ok ? 'success' : 'error', $ok ? 'Category deleted.' : 'Category not found.');
        View::redirect('/training/categories?chatbot_id=' . $chatbotId);
    }
}
