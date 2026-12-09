<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Chatbot;
use App\Models\ChatbotSettings;

final class AppearanceController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private Chatbot $chatbots;
    private ChatbotSettings $settings;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->chatbots = new Chatbot();
        $this->settings = new ChatbotSettings();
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

        $settingsRow = $activeChatbot !== null
            ? ($this->settings->findByChatbotId((int) $activeChatbot['id']) ?? [])
            : [];

        $suggested = [];
        if (!empty($settingsRow['suggested_questions_json'])) {
            $decoded = json_decode((string) $settingsRow['suggested_questions_json'], true);
            if (is_array($decoded)) {
                $suggested = array_values(array_map('strval', $decoded));
            }
        }

        View::render('appearance/index', [
            'pageTitle' => 'Appearance Studio',
            'activeRoute' => '/appearance',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'chatbots' => $chatbots,
            'activeChatbot' => $activeChatbot,
            'settings' => $settingsRow,
            'suggestedQuestions' => $suggested,
            'allowedIcons' => ChatbotSettings::ALLOWED_ICONS,
            'error' => View::flash('error'),
            'success' => View::flash('success'),
        ]);
    }

    public function update(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/appearance');

        $userId = (int) $_SESSION['user_id'];
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $bot = $this->chatbots->findOwnedById($chatbotId, $userId);
        if ($bot === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/appearance');
        }

        $existing = $this->settings->findByChatbotId($chatbotId) ?? [];

        $logoPath = $existing['business_logo_path'] ?? null;
        $avatarPath = $existing['bot_avatar_path'] ?? null;

        if (!empty($_POST['remove_logo'])) {
            $logoPath = null;
        }
        if (!empty($_POST['remove_avatar'])) {
            $avatarPath = null;
        }

        $logoUpload = $this->handleImageUpload($_FILES['business_logo'] ?? null, 'logo');
        if ($logoUpload['error'] !== null) {
            View::flash('error', $logoUpload['error']);
            View::redirect('/appearance?chatbot_id=' . $chatbotId);
        }
        if ($logoUpload['path'] !== null) {
            $logoPath = $logoUpload['path'];
        }

        $avatarUpload = $this->handleImageUpload($_FILES['bot_avatar'] ?? null, 'avatar');
        if ($avatarUpload['error'] !== null) {
            View::flash('error', $avatarUpload['error']);
            View::redirect('/appearance?chatbot_id=' . $chatbotId);
        }
        if ($avatarUpload['path'] !== null) {
            $avatarPath = $avatarUpload['path'];
        }

        $rawSuggested = trim((string) ($_POST['suggested_questions'] ?? ''));
        $lines = preg_split('/\r\n|\r|\n/', $rawSuggested) ?: [];
        $suggested = [];
        foreach ($lines as $line) {
            $clean = trim($line);
            if ($clean !== '' && count($suggested) < 6) {
                $suggested[] = mb_substr($clean, 0, 120);
            }
        }

        $width = max(300, min(480, (int) ($_POST['widget_width'] ?? 380)));
        $height = max(420, min(720, (int) ($_POST['widget_height'] ?? 560)));
        $position = ((string) ($_POST['widget_position'] ?? 'bottom-right')) === 'bottom-left'
            ? 'bottom-left'
            : 'bottom-right';
        $triggerMode = (string) ($_POST['lead_trigger_mode'] ?? 'after_fallback');
        if (!in_array($triggerMode, ['manual', 'before_chat', 'after_fallback'], true)) {
            $triggerMode = 'after_fallback';
        }

        $placeholder = mb_substr(trim((string) ($_POST['input_placeholder'] ?? 'Type your question...')), 0, 150);
        if ($placeholder === '') {
            $placeholder = 'Type your question...';
        }

        $this->settings->updateAppearance($chatbotId, [
            'primary_color' => ChatbotSettings::sanitizeHexColor((string) ($_POST['primary_color'] ?? ''), '#1E40AF'),
            'secondary_color' => ChatbotSettings::sanitizeHexColor((string) ($_POST['secondary_color'] ?? ''), '#E2E8F0'),
            'header_bg_color' => ChatbotSettings::sanitizeHexColor((string) ($_POST['header_bg_color'] ?? ''), '#0F172A'),
            'text_color' => ChatbotSettings::sanitizeHexColor((string) ($_POST['text_color'] ?? ''), '#0F172A'),
            'chat_bg_color' => ChatbotSettings::sanitizeHexColor((string) ($_POST['chat_bg_color'] ?? ''), '#FFFFFF'),
            'widget_position' => $position,
            'input_placeholder' => $placeholder,
            'launcher_icon' => ChatbotSettings::sanitizeLauncherIcon((string) ($_POST['launcher_icon'] ?? '')),
            'suggested_questions_json' => json_encode($suggested, JSON_UNESCAPED_UNICODE),
            'widget_width' => $width,
            'widget_height' => $height,
            'lead_capture_enabled' => !empty($_POST['lead_capture_enabled']) ? 1 : 0,
            'lead_trigger_mode' => $triggerMode,
            'business_logo_path' => $logoPath,
            'bot_avatar_path' => $avatarPath,
        ]);

        View::flash('success', 'Appearance settings saved for ' . (string) $bot['name'] . '.');
        View::redirect('/appearance?chatbot_id=' . $chatbotId);
    }

    /**
     * Validate and store PNG/JPEG/WEBP branding assets safely (blocks SVG/PHP uploads).
     *
     * @param array<string, mixed>|null $file
     * @return array{path: ?string, error: ?string}
     */
    private function handleImageUpload(?array $file, string $prefix): array
    {
        if ($file === null || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['path' => null, 'error' => null];
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return ['path' => null, 'error' => 'Image upload failed. Please try a smaller PNG, JPG, or WEBP file.'];
        }
        if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
            return ['path' => null, 'error' => 'Branding images must be 2 MB or smaller.'];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['path' => null, 'error' => 'Invalid uploaded image file.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpName);
        $mimeMap = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ];
        if (!isset($mimeMap[$mime])) {
            return ['path' => null, 'error' => 'Only PNG, JPEG, and WEBP images are allowed (SVG is blocked for security).'];
        }

        $uploadDir = BASE_PATH . '/public/uploads/branding';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = $prefix . '_' . bin2hex(random_bytes(12)) . '.' . $mimeMap[$mime];
        $destPath = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($tmpName, $destPath)) {
            return ['path' => null, 'error' => 'Could not save uploaded image to branding directory.'];
        }

        return ['path' => '/uploads/branding/' . $filename, 'error' => null];
    }
}
