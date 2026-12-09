<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\TrainingCategory;
use App\Models\TrainingData;
use App\Models\UnansweredQuestion;
use App\Services\TrainingService;

final class ConversationController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private Chatbot $chatbots;
    private Conversation $conversations;
    private TrainingService $trainingService;
    private UnansweredQuestion $unanswered;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->chatbots = new Chatbot();
        $this->conversations = new Conversation();
        $this->trainingService = new TrainingService(new TrainingData(), new TrainingCategory(), $this->chatbots);
        $this->unanswered = new UnansweredQuestion();
    }

    public function index(): void
    {
        AuthMiddleware::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $chatbots = $this->chatbots->allByUser($userId);

        $chatbotFilter = isset($_GET['chatbot_id']) && $_GET['chatbot_id'] !== '' ? (int) $_GET['chatbot_id'] : null;
        $statusFilter = (string) ($_GET['status'] ?? 'all');
        $search = trim((string) ($_GET['search'] ?? ''));

        $list = $this->conversations->listForUser($userId, $chatbotFilter, $statusFilter, $search);
        $selectedConvId = (int) ($_GET['id'] ?? ($list[0]['id'] ?? 0));
        $activeConversation = $selectedConvId > 0 ? $this->conversations->findOwned($selectedConvId, $userId) : null;
        $messages = $activeConversation !== null
            ? $this->conversations->messagesForConversation((int) $activeConversation['id'], (int) $activeConversation['chatbot_id'])
            : [];

        View::render('conversations/index', [
            'pageTitle' => 'Conversations',
            'activeRoute' => '/conversations',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'chatbots' => $chatbots,
            'conversations' => $list,
            'activeConversation' => $activeConversation,
            'messages' => $messages,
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
        $id = (int) ($_POST['id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/conversations?id=' . $id);

        $status = (string) ($_POST['status'] ?? 'open');
        $ok = $this->conversations->updateStatus($id, (int) $_SESSION['user_id'], $status);
        View::flash($ok ? 'success' : 'error', $ok ? "Conversation marked as {$status}." : 'Could not update conversation status.');
        View::redirect('/conversations?id=' . $id);
    }

    public function convertToTraining(): void
    {
        AuthMiddleware::requireAuth();
        $convId = (int) ($_POST['conversation_id'] ?? 0);
        CsrfMiddleware::verifyOrRedirect('/conversations?id=' . $convId);

        $userId = (int) $_SESSION['user_id'];
        $conv = $this->conversations->findOwned($convId, $userId);
        if ($conv === null) {
            View::flash('error', 'Conversation not found or access denied.');
            View::redirect('/conversations');
        }

        $chatbotId = (int) $conv['chatbot_id'];
        $question = trim((string) ($_POST['question'] ?? ''));
        $answer = trim((string) ($_POST['answer'] ?? ''));
        $keywords = trim((string) ($_POST['keywords'] ?? ''));

        $saved = $this->trainingService->saveRecord($chatbotId, $userId, [
            'question' => $question,
            'answer' => $answer,
            'keywords' => $keywords,
            'category_id' => null,
            'status' => 'active',
        ]);

        if (!$saved['ok']) {
            View::flash('error', (string) ($saved['error'] ?? 'Could not save training Q&A.'));
            View::redirect('/conversations?id=' . $convId);
        }

        $this->unanswered->markConverted($chatbotId, $question);
        View::flash('success', 'Converted unanswered visitor question into an active training record.');
        View::redirect('/conversations?id=' . $convId);
    }
}
