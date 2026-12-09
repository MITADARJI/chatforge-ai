<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Chatbot;
use App\Models\ChatbotDomain;
use App\Models\ChatbotSettings;

final class IntegrationController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private Chatbot $chatbots;
    private ChatbotDomain $domains;
    private ChatbotSettings $settings;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->chatbots = new Chatbot();
        $this->domains = new ChatbotDomain();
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

        $domainList = $activeChatbot !== null
            ? $this->domains->allByChatbot((int) $activeChatbot['id'])
            : [];

        $baseUrl = rtrim((string) ($this->appConfig['url'] ?? 'http://127.0.0.1:8080'), '/');
        $embedCode = $activeChatbot !== null
            ? self::buildEmbedSnippet($baseUrl, (string) $activeChatbot['public_id'])
            : '';

        View::render('integration/index', [
            'pageTitle' => 'Website Integration',
            'activeRoute' => '/integration',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'chatbots' => $chatbots,
            'activeChatbot' => $activeChatbot,
            'domains' => $domainList,
            'baseUrl' => $baseUrl,
            'embedCode' => $embedCode,
            'error' => View::flash('error'),
            'success' => View::flash('success'),
        ]);
    }

    public function storeDomain(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/integration');

        $userId = (int) $_SESSION['user_id'];
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $bot = $this->chatbots->findOwnedById($chatbotId, $userId);
        if ($bot === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/integration');
        }

        $rawDomain = trim((string) ($_POST['domain'] ?? ''));
        $result = $this->domains->add($chatbotId, $rawDomain);

        if ($result === null) {
            View::flash('error', 'Enter a valid hostname such as shop.example.com (wildcards are not allowed).');
        } elseif ($result === 0) {
            View::flash('error', 'That domain is already listed for this chatbot.');
        } else {
            View::flash('success', 'Allowed domain added to ' . (string) $bot['name'] . '.');
        }

        View::redirect('/integration?chatbot_id=' . $chatbotId);
    }

    public function toggleDomain(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/integration');

        $userId = (int) $_SESSION['user_id'];
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $domainId = (int) ($_POST['domain_id'] ?? 0);

        if ($this->chatbots->findOwnedById($chatbotId, $userId) === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/integration');
        }

        $this->domains->toggleActive($domainId, $chatbotId);
        View::flash('success', 'Domain status updated.');
        View::redirect('/integration?chatbot_id=' . $chatbotId);
    }

    public function deleteDomain(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/integration');

        $userId = (int) $_SESSION['user_id'];
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $domainId = (int) ($_POST['domain_id'] ?? 0);

        if ($this->chatbots->findOwnedById($chatbotId, $userId) === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/integration');
        }

        $this->domains->delete($domainId, $chatbotId);
        View::flash('success', 'Allowed domain removed.');
        View::redirect('/integration?chatbot_id=' . $chatbotId);
    }

    public function updateSecurity(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/integration');

        $userId = (int) $_SESSION['user_id'];
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $bot = $this->chatbots->findOwnedById($chatbotId, $userId);
        if ($bot === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/integration');
        }

        $enforce = !empty($_POST['enforce_domain_allowlist']);
        $this->settings->updateDomainEnforcement($chatbotId, $enforce);
        View::flash('success', $enforce ? 'Domain allowlist enforcement enabled.' : 'Domain allowlist enforcement disabled.');
        View::redirect('/integration?chatbot_id=' . $chatbotId);
    }

    public function demoPage(): void
    {
        AuthMiddleware::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $chatbotId = (int) ($_GET['chatbot_id'] ?? 0);
        $bot = $this->chatbots->findOwnedById($chatbotId, $userId);
        if ($bot === null) {
            View::flash('error', 'Chatbot not found or access denied.');
            View::redirect('/integration');
        }

        $baseUrl = rtrim((string) ($this->appConfig['url'] ?? 'http://127.0.0.1:8080'), '/');
        View::render('integration/demo', [
            'pageTitle' => 'Live Widget Embed Preview',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'chatbot' => $bot,
            'baseUrl' => $baseUrl,
        ], null);
    }

    public static function buildEmbedSnippet(string $baseUrl, string $publicId): string
    {
        $cleanBase = rtrim($baseUrl, '/');
        return sprintf(
            '<script src="%s/widget.js" data-chatbot-id="%s" async></script>',
            $cleanBase,
            $publicId
        );
    }
}
