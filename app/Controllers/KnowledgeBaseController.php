<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Chatbot;
use App\Models\KnowledgeBase;

final class KnowledgeBaseController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private Chatbot $chatbots;
    private KnowledgeBase $kb;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->chatbots = new Chatbot();
        $this->kb = new KnowledgeBase();
    }

    public function index(): void
    {
        AuthMiddleware::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $chatbots = $this->chatbots->allByUser($userId);

        $selectedId = (int) ($_GET['chatbot_id'] ?? ($chatbots[0]['id'] ?? 0));
        $activeChatbot = $selectedId > 0 ? $this->chatbots->findOwnedById($selectedId, $userId) : null;
        if ($activeChatbot === null && !empty($chatbots)) {
            $activeChatbot = $this->chatbots->findOwnedById((int) $chatbots[0]['id'], $userId);
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        $status = (string) ($_GET['status'] ?? 'all');
        $entries = $activeChatbot !== null
            ? $this->kb->entriesByChatbot((int) $activeChatbot['id'], $userId, $search, $status)
            : [];

        View::render('knowledge/index', [
            'pageTitle' => 'Knowledge Base',
            'activeRoute' => '/knowledge-base',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'chatbots' => $chatbots,
            'activeChatbot' => $activeChatbot,
            'entries' => $entries,
            'search' => $search,
            'status' => $status,
            'error' => View::flash('error'),
            'success' => View::flash('success'),
        ]);
    }

    public function storeManual(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/knowledge-base?chatbot_id=' . $chatbotId);

        $userId = (int) $_SESSION['user_id'];
        if ($this->chatbots->findOwnedById($chatbotId, $userId) === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/knowledge-base');
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $status = ((string) ($_POST['status'] ?? 'active')) === 'inactive' ? 'inactive' : 'active';

        if (mb_strlen($title) < 2 || mb_strlen($title) > 180) {
            View::flash('error', 'Article title must be between 2 and 180 characters.');
            View::redirect('/knowledge-base?chatbot_id=' . $chatbotId);
        }
        if (mb_strlen($content) < 10) {
            View::flash('error', 'Article content must be at least 10 characters.');
            View::redirect('/knowledge-base?chatbot_id=' . $chatbotId);
        }

        $this->kb->createManualEntry($chatbotId, $title, $content, $status);
        View::flash('success', 'Knowledge base article added.');
        View::redirect('/knowledge-base?chatbot_id=' . $chatbotId);
    }

    public function uploadTxt(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/knowledge-base?chatbot_id=' . $chatbotId);

        $userId = (int) $_SESSION['user_id'];
        if ($this->chatbots->findOwnedById($chatbotId, $userId) === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/knowledge-base');
        }

        $file = $_FILES['txt_file'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            View::flash('error', 'Select a valid .txt file to upload.');
            View::redirect('/knowledge-base?chatbot_id=' . $chatbotId);
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $origName = basename((string) ($file['name'] ?? 'document.txt'));
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $size = (int) ($file['size'] ?? 0);

        if ($tmpPath === '' || !is_uploaded_file($tmpPath) || $ext !== 'txt' || $size <= 0 || $size > 1024 * 1024) {
            View::flash('error', 'Only plain .txt files up to 1 MB are permitted.');
            View::redirect('/knowledge-base?chatbot_id=' . $chatbotId);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        if (!in_array($mime, ['text/plain', 'application/octet-stream'], true)) {
            View::flash('error', 'Uploaded file must be plain UTF-8 text (.txt).');
            View::redirect('/knowledge-base?chatbot_id=' . $chatbotId);
        }

        $rawContent = (string) file_get_contents($tmpPath);
        if (str_contains($rawContent, "\0")) {
            View::flash('error', 'Binary content is not allowed in .txt knowledge uploads.');
            View::redirect('/knowledge-base?chatbot_id=' . $chatbotId);
        }

        // Store strictly outside /public web root in storage/uploads/knowledge/
        $storageDir = BASE_PATH . '/storage/uploads/knowledge';
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0750, true);
        }

        $storedName = 'kb_' . $chatbotId . '_' . bin2hex(random_bytes(12)) . '.txt';
        $destPath = $storageDir . '/' . $storedName;
        if (!move_uploaded_file($tmpPath, $destPath)) {
            View::flash('error', 'Could not store uploaded file securely.');
            View::redirect('/knowledge-base?chatbot_id=' . $chatbotId);
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') {
            $title = pathinfo($origName, PATHINFO_FILENAME) ?: 'Uploaded Text Document';
        }

        $this->kb->createUploadedTxtEntry(
            $chatbotId,
            $title,
            mb_substr($rawContent, 0, 50000),
            $origName,
            $storedName,
            $mime,
            $size
        );

        View::flash('success', 'Plain text file validated, stored outside public web root, and indexed.');
        View::redirect('/knowledge-base?chatbot_id=' . $chatbotId);
    }

    public function toggleStatus(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $id = (int) ($_POST['id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/knowledge-base?chatbot_id=' . $chatbotId);

        $next = $this->kb->toggleStatus($id, $chatbotId, (int) $_SESSION['user_id']);
        View::flash($next !== null ? 'success' : 'error', $next !== null ? "Knowledge entry set to {$next}." : 'Entry not found.');
        View::redirect('/knowledge-base?chatbot_id=' . $chatbotId);
    }

    public function delete(): void
    {
        AuthMiddleware::requireAuth();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $id = (int) ($_POST['id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/knowledge-base?chatbot_id=' . $chatbotId);

        $result = $this->kb->deleteEntry($id, $chatbotId, (int) $_SESSION['user_id']);
        if (!empty($result['stored_filename'])) {
            $baseDir = realpath(BASE_PATH . '/storage/uploads/knowledge');
            $target = $baseDir !== false ? realpath($baseDir . DIRECTORY_SEPARATOR . basename((string) $result['stored_filename'])) : false;
            if ($baseDir !== false && $target !== false && str_starts_with($target, $baseDir . DIRECTORY_SEPARATOR) && is_file($target)) {
                @unlink($target);
            }
        }

        View::flash(!empty($result['deleted']) ? 'success' : 'error', !empty($result['deleted']) ? 'Knowledge entry deleted.' : 'Entry not found.');
        View::redirect('/knowledge-base?chatbot_id=' . $chatbotId);
    }
}
