<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Chatbot;
use App\Models\TrainingCategory;
use App\Models\TrainingData;
use App\Services\IndustryTemplateCatalog;
use App\Services\TrainingService;
use Config\Database;

final class ChatbotController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private Chatbot $chatbotModel;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->chatbotModel = new Chatbot();
    }

    public function index(): void
    {
        AuthMiddleware::requireAuth();
        $userId = AuthMiddleware::userId();
        $search = trim((string) ($_GET['search'] ?? ''));
        $status = (string) ($_GET['status'] ?? 'all');

        View::render('chatbots/index', [
            'pageTitle' => 'My Chatbots',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'activeRoute' => '/chatbots',
            'chatbots' => $this->chatbotModel->allByUser($userId, $search, $status),
            'search' => $search,
            'status' => $status,
            'success' => View::flash('success'),
            'error' => View::flash('error'),
        ]);
    }

    public function create(): void
    {
        AuthMiddleware::requireAuth();
        View::render('chatbots/form', [
            'pageTitle' => 'Create Chatbot',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'activeRoute' => '/chatbots/create',
            'mode' => 'create',
            'chatbot' => null,
            'industryTemplates' => IndustryTemplateCatalog::all(),
            'error' => View::flash('error'),
        ]);
    }

    public function store(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/chatbots/create');

        $payload = $this->validateInput($_POST);
        if (isset($payload['error'])) {
            View::flash('error', (string) $payload['error']);
            View::redirect('/chatbots/create');
        }

        $userId = AuthMiddleware::userId();
        $template = IndustryTemplateCatalog::find((string) ($_POST['template_id'] ?? ''));
        if ($template !== null) {
            $payload['primary_color'] = (string) ($payload['primary_color'] ?? $template['primary_color']);
            $payload['input_placeholder'] = (string) ($payload['input_placeholder'] ?? $template['input_placeholder']);
        }

        $newId = $this->chatbotModel->create($userId, $payload);

        if ($template !== null) {
            $this->seedTemplateIntoChatbot($newId, $userId, $template);
            View::flash('success', 'Chatbot created from ' . (string) $template['sector'] . ' blueprint with starter categories & Q&As.');
        } else {
            View::flash('success', 'Chatbot created with a cryptographically secure public ID.');
        }
        View::redirect('/chatbots/show?id=' . $newId);
    }

    /**
     * @param array<string, mixed> $template
     */
    private function seedTemplateIntoChatbot(int $chatbotId, int $userId, array $template): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            'UPDATE chatbot_settings
             SET secondary_color = :secondary_color, suggested_questions = :suggested_questions
             WHERE chatbot_id = :chatbot_id'
        );
        $stmt->execute([
            'secondary_color' => (string) ($template['secondary_color'] ?? '#E2E8F0'),
            'suggested_questions' => json_encode($template['suggested_questions'] ?? [], JSON_UNESCAPED_UNICODE),
            'chatbot_id' => $chatbotId,
        ]);

        $catModel = new TrainingCategory($db);
        $trainingService = new TrainingService(new TrainingData($db), $catModel, $this->chatbotModel);
        $catMap = [];

        foreach ((array) ($template['categories'] ?? []) as $cat) {
            if (!is_array($cat) || empty($cat['name'])) {
                continue;
            }
            $catId = $catModel->create($chatbotId, (string) $cat['name'], (string) ($cat['description'] ?? ''));
            $catMap[(string) $cat['name']] = $catId;
        }

        foreach ((array) ($template['qas'] ?? []) as $qa) {
            if (!is_array($qa)) {
                continue;
            }
            $catName = (string) ($qa['category'] ?? '');
            $trainingService->saveRecord($chatbotId, $userId, [
                'question' => (string) ($qa['question'] ?? ''),
                'answer' => (string) ($qa['answer'] ?? ''),
                'keywords' => (string) ($qa['keywords'] ?? ''),
                'category_id' => $catMap[$catName] ?? null,
                'status' => 'active',
            ]);
        }
    }

    public function show(): void
    {
        AuthMiddleware::requireAuth();
        $id = (int) ($_GET['id'] ?? 0);
        $chatbot = $this->chatbotModel->findOwnedById($id, AuthMiddleware::userId());
        if ($chatbot === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/chatbots');
        }

        View::render('chatbots/show', [
            'pageTitle' => (string) $chatbot['name'],
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'activeRoute' => '/chatbots',
            'chatbot' => $chatbot,
            'success' => View::flash('success'),
            'error' => View::flash('error'),
        ]);
    }

    public function edit(): void
    {
        AuthMiddleware::requireAuth();
        $id = (int) ($_GET['id'] ?? 0);
        $chatbot = $this->chatbotModel->findOwnedById($id, AuthMiddleware::userId());
        if ($chatbot === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/chatbots');
        }

        View::render('chatbots/form', [
            'pageTitle' => 'Edit ' . (string) $chatbot['name'],
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'activeRoute' => '/chatbots',
            'mode' => 'edit',
            'chatbot' => $chatbot,
            'error' => View::flash('error'),
        ]);
    }

    public function update(): void
    {
        AuthMiddleware::requireAuth();
        $id = (int) ($_POST['id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/chatbots/edit?id=' . $id);

        $payload = $this->validateInput($_POST);
        if (isset($payload['error'])) {
            View::flash('error', (string) $payload['error']);
            View::redirect('/chatbots/edit?id=' . $id);
        }

        if (!$this->chatbotModel->update($id, AuthMiddleware::userId(), $payload)) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/chatbots');
        }

        View::flash('success', 'Chatbot updated successfully.');
        View::redirect('/chatbots/show?id=' . $id);
    }

    public function toggleStatus(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/chatbots');
        $id = (int) ($_POST['id'] ?? 0);
        $next = $this->chatbotModel->toggleStatus($id, AuthMiddleware::userId());
        View::flash($next !== null ? 'success' : 'error', $next !== null ? "Status updated to {$next}." : 'Chatbot not found.');
        View::redirect('/chatbots');
    }

    public function duplicate(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/chatbots');
        $id = (int) ($_POST['id'] ?? 0);
        $newId = $this->chatbotModel->duplicate($id, AuthMiddleware::userId());
        if ($newId === null) {
            View::flash('error', 'Could not duplicate chatbot.');
            View::redirect('/chatbots');
        }
        View::flash('success', 'Chatbot duplicated with a new isolated Public ID.');
        View::redirect('/chatbots/show?id=' . $newId);
    }

    public function delete(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/chatbots');
        $id = (int) ($_POST['id'] ?? 0);
        $ok = $this->chatbotModel->delete($id, AuthMiddleware::userId());
        View::flash($ok ? 'success' : 'error', $ok ? 'Chatbot deleted permanently.' : 'Chatbot not found.');
        View::redirect('/chatbots');
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    private function validateInput(array $post): array
    {
        $name = trim((string) ($post['name'] ?? ''));
        $websiteUrl = trim((string) ($post['website_url'] ?? ''));
        $threshold = (int) ($post['matching_threshold'] ?? 70);

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            return ['error' => 'Chatbot name must be between 2 and 150 characters.'];
        }
        if ($websiteUrl !== '') {
            $scheme = strtolower((string) parse_url($websiteUrl, PHP_URL_SCHEME));
            if (!in_array($scheme, ['http', 'https'], true) || !filter_var($websiteUrl, FILTER_VALIDATE_URL)) {
                return ['error' => 'Website URL must be a valid http:// or https:// address.'];
            }
        }
        if ($threshold < 30 || $threshold > 100) {
            return ['error' => 'Matching threshold must be between 30 and 100.'];
        }

        $payload = [
            'name' => $name,
            'description' => trim((string) ($post['description'] ?? '')),
            'website_url' => $websiteUrl !== '' ? $websiteUrl : null,
            'welcome_message' => trim((string) ($post['welcome_message'] ?? 'Hello! How can I help you today?')),
            'fallback_message' => trim((string) ($post['fallback_message'] ?? 'I do not have an exact answer for that yet.')),
            'no_match_message' => trim((string) ($post['no_match_message'] ?? 'I could not find a matching answer.')),
            'matching_threshold' => $threshold,
            'status' => ((string) ($post['status'] ?? 'active')) === 'inactive' ? 'inactive' : 'active',
        ];

        $primaryColor = trim((string) ($post['primary_color'] ?? ''));
        if ($primaryColor !== '' && preg_match('/^#[0-9A-Fa-f]{6}$/', $primaryColor) === 1) {
            $payload['primary_color'] = $primaryColor;
        }
        $inputPlaceholder = trim((string) ($post['input_placeholder'] ?? ''));
        if ($inputPlaceholder !== '') {
            $payload['input_placeholder'] = mb_substr($inputPlaceholder, 0, 150);
        }

        return $payload;
    }
}
