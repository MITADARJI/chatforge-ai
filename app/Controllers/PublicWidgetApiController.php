<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Models\ChatbotDomain;
use App\Models\PublicWidgetRepository;
use App\Services\ChatbotMatchingService;

final class PublicWidgetApiController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private PublicWidgetRepository $repo;
    private ChatbotDomain $domains;
    private ChatbotMatchingService $matcher;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(
        array $appConfig,
        ?PublicWidgetRepository $repo = null,
        ?ChatbotDomain $domains = null,
        ?ChatbotMatchingService $matcher = null
    ) {
        $this->appConfig = $appConfig;
        $this->repo = $repo ?? new PublicWidgetRepository();
        $this->domains = $domains ?? new ChatbotDomain();
        $this->matcher = $matcher ?? new ChatbotMatchingService();
    }

    public function preflight(): void
    {
        $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin !== '') {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
        } else {
            header('Access-Control-Allow-Origin: *');
        }
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        header('Access-Control-Max-Age: 600');
        http_response_code(204);
    }

    public function config(): void
    {
        $publicId = trim((string) ($_GET['public_id'] ?? ''));
        $bot = $this->repo->findActiveByPublicId($publicId);
        if ($bot === null) {
            $this->jsonError(404, 'Chatbot is unavailable or inactive.');
            return;
        }

        if (!$this->applyCorsAndVerifyDomain($bot)) {
            return;
        }

        $suggested = [];
        if (!empty($bot['suggested_questions_json'])) {
            $decoded = json_decode((string) $bot['suggested_questions_json'], true);
            if (is_array($decoded)) {
                $suggested = array_values(array_filter(array_map('strval', $decoded), static fn(string $q): bool => trim($q) !== ''));
            }
        }

        $this->jsonSuccess([
            'public_id' => (string) $bot['public_id'],
            'name' => (string) $bot['name'],
            'welcome_message' => (string) $bot['welcome_message'],
            'appearance' => [
                'primary_color' => (string) ($bot['primary_color'] ?? '#1E40AF'),
                'secondary_color' => (string) ($bot['secondary_color'] ?? '#E2E8F0'),
                'header_bg_color' => (string) ($bot['header_bg_color'] ?? '#0F172A'),
                'text_color' => (string) ($bot['text_color'] ?? '#0F172A'),
                'chat_bg_color' => (string) ($bot['chat_bg_color'] ?? '#FFFFFF'),
                'widget_position' => (string) ($bot['widget_position'] ?? 'bottom-right'),
                'input_placeholder' => (string) ($bot['input_placeholder'] ?? 'Type your question...'),
                'launcher_icon' => (string) ($bot['launcher_icon'] ?? 'bi-chat-dots-fill'),
                'widget_width' => (int) ($bot['widget_width'] ?? 380),
                'widget_height' => (int) ($bot['widget_height'] ?? 560),
                'business_logo_path' => $bot['business_logo_path'] ? (string) $bot['business_logo_path'] : null,
                'bot_avatar_path' => $bot['bot_avatar_path'] ? (string) $bot['bot_avatar_path'] : null,
                'suggested_questions' => array_slice($suggested, 0, 6),
            ],
            'lead_capture' => [
                'enabled' => !empty($bot['lead_capture_enabled']),
                'trigger_mode' => (string) ($bot['lead_trigger_mode'] ?? 'after_fallback'),
            ],
        ]);
    }

    public function message(): void
    {
        $payload = $this->readJsonBody();
        $publicId = trim((string) ($payload['public_id'] ?? ''));
        $messageText = trim((string) ($payload['message'] ?? ''));
        $visitorId = trim((string) ($payload['visitor_id'] ?? ''));
        $convToken = isset($payload['conversation_token']) ? trim((string) $payload['conversation_token']) : null;

        $bot = $this->repo->findActiveByPublicId($publicId);
        if ($bot === null) {
            $this->jsonError(404, 'Chatbot is unavailable or inactive.');
            return;
        }

        if (!$this->applyCorsAndVerifyDomain($bot)) {
            return;
        }

        if ($messageText === '' || mb_strlen($messageText) > 500) {
            $this->jsonError(422, 'Message must be between 1 and 500 characters.');
            return;
        }

        $chatbotId = (int) $bot['id'];
        $ip = Security::clientIp();
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

        if ($this->repo->countRecentEvents($chatbotId, 'widget_message', $ip, 60) >= 40) {
            $this->jsonError(429, 'Too many messages sent. Please wait a moment before trying again.');
            return;
        }

        $conversation = $this->repo->resolveOrCreateConversation($chatbotId, $visitorId, $convToken);
        $this->repo->storeMessage($conversation['id'], $chatbotId, 'visitor', $messageText);

        $match = $this->matcher->match($chatbotId, $messageText, [
            'log_unanswered' => true,
            'conversation_id' => $conversation['id'],
            'enable_typo_tolerance' => true,
        ]);

        if ($match['matched'] && $match['matched_training_id'] !== null) {
            $this->repo->incrementTrainingHit($chatbotId, (int) $match['matched_training_id']);
        }

        $this->repo->storeMessage(
            $conversation['id'],
            $chatbotId,
            'bot',
            (string) $match['answer'],
            $match['matched_training_id'],
            (float) $match['score'],
            (string) $match['match_type']
        );

        $this->repo->logUsageEvent($chatbotId, 'widget_message', $ip, $ua, [
            'matched' => (bool) $match['matched'],
            'match_type' => (string) $match['match_type'],
        ]);

        $shouldPromptLead = !empty($bot['lead_capture_enabled'])
            && !$match['matched']
            && ((string) ($bot['lead_trigger_mode'] ?? 'after_fallback') === 'after_fallback');

        $this->jsonSuccess([
            'conversation_token' => $conversation['token'],
            'reply' => (string) $match['answer'],
            'matched' => (bool) $match['matched'],
            'prompt_lead' => $shouldPromptLead,
        ]);
    }

    public function lead(): void
    {
        $payload = $this->readJsonBody();
        $publicId = trim((string) ($payload['public_id'] ?? ''));
        $name = trim((string) ($payload['name'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $message = trim((string) ($payload['message'] ?? ''));
        $convToken = trim((string) ($payload['conversation_token'] ?? ''));

        $bot = $this->repo->findActiveByPublicId($publicId);
        if ($bot === null) {
            $this->jsonError(404, 'Chatbot is unavailable or inactive.');
            return;
        }

        if (!$this->applyCorsAndVerifyDomain($bot)) {
            return;
        }

        if (empty($bot['lead_capture_enabled'])) {
            $this->jsonError(403, 'Lead capture is disabled for this chatbot.');
            return;
        }

        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $this->jsonError(422, 'Please provide your name (2-120 characters).');
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $this->jsonError(422, 'Please provide a valid email address.');
            return;
        }

        $chatbotId = (int) $bot['id'];
        $ip = Security::clientIp();
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

        if ($this->repo->countRecentEvents($chatbotId, 'widget_lead', $ip, 300) >= 10) {
            $this->jsonError(429, 'Too many lead submissions. Please try again later.');
            return;
        }

        $conversationId = $convToken !== '' ? $this->repo->findConversationIdByToken($chatbotId, $convToken) : null;
        $leadId = $this->repo->storeLead(
            $chatbotId,
            $conversationId,
            $name,
            $email,
            mb_substr($phone, 0, 40),
            mb_substr($message, 0, 1000)
        );

        $this->repo->logUsageEvent($chatbotId, 'widget_lead', $ip, $ua, ['lead_id' => $leadId]);

        $this->jsonSuccess([
            'saved' => true,
            'message' => 'Thank you! Our team has received your details and will follow up shortly.',
        ]);
    }

    /**
     * @param array<string, mixed> $bot
     */
    private function applyCorsAndVerifyDomain(array $bot): bool
    {
        $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
        $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
        $enforce = !empty($bot['enforce_domain_allowlist']);

        if (!$enforce) {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type');
            return true;
        }

        $sourceUrl = $origin !== '' ? $origin : $referer;
        $requestDomain = $sourceUrl !== '' ? ChatbotDomain::normalizeDomain($sourceUrl) : null;

        $appHost = ChatbotDomain::normalizeDomain((string) ($this->appConfig['url'] ?? ''));
        $allowed = $this->domains->activeDomainsForChatbot((int) $bot['id']);
        if ($appHost !== null) {
            $allowed[] = $appHost;
        }

        if ($requestDomain === null || !self::domainMatchesAllowlist($requestDomain, $allowed)) {
            $this->jsonError(403, 'Origin domain is not authorized for this chatbot.');
            return false;
        }

        if ($origin !== '') {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
        }
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        return true;
    }

    /**
     * @param array<int, string> $allowedDomains
     */
    public static function domainMatchesAllowlist(string $requestDomain, array $allowedDomains): bool
    {
        $reqLower = strtolower($requestDomain);
        $reqHostOnly = explode(':', $reqLower, 2)[0];
        foreach ($allowedDomains as $allowed) {
            $aLower = strtolower($allowed);
            if ($reqLower === $aLower || $reqHostOnly === $aLower) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            return $_POST;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function jsonSuccess(array $data): void
    {
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true] + $data, JSON_UNESCAPED_UNICODE);
    }

    private function jsonError(int $statusCode, string $message): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    }
}
