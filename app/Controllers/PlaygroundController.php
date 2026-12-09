<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Chatbot;
use App\Models\TrainingData;
use App\Models\UnansweredQuestion;
use App\Services\ChatbotMatchingService;
use App\Services\TrainingService;

final class PlaygroundController
{
    /** @var array<string, mixed> */
    private array $appConfig;
    private Chatbot $chatbotModel;
    private TrainingData $trainingModel;
    private UnansweredQuestion $unansweredModel;
    private ChatbotMatchingService $matchingService;
    private TrainingService $trainingService;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(array $appConfig)
    {
        $this->appConfig = $appConfig;
        $this->chatbotModel = new Chatbot();
        $this->trainingModel = new TrainingData();
        $this->unansweredModel = new UnansweredQuestion();
        $this->matchingService = new ChatbotMatchingService($this->trainingModel, $this->chatbotModel, $this->unansweredModel);
        $this->trainingService = new TrainingService($this->trainingModel, null, $this->chatbotModel);
    }

    public function index(): void
    {
        AuthMiddleware::requireAuth();
        $userId = AuthMiddleware::userId();
        $chatbots = $this->chatbotModel->allByUser($userId);
        $requestedBotId = isset($_GET['chatbot_id']) ? (int) $_GET['chatbot_id'] : 0;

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

        $activeTrainingCount = 0;
        $unanswered = [];
        $sampleQuestions = [];

        if ($selectedChatbot !== null) {
            $botId = (int) $selectedChatbot['id'];
            $activeRecords = $this->trainingModel->allByChatbot($botId, $userId, '', null, 'active');
            $activeTrainingCount = count($activeRecords);
            $sampleQuestions = array_map(
                static fn (array $row): string => (string) $row['question'],
                array_slice($activeRecords, 0, 4)
            );
            $unanswered = $this->unansweredModel->allByChatbot($botId, $userId, 'pending', 15);
        }

        View::render('playground/index', [
            'pageTitle' => 'Chatbot Playground',
            'appName' => (string) ($this->appConfig['name'] ?? 'ChatForge AI'),
            'activeRoute' => '/playground',
            'chatbots' => $chatbots,
            'selectedChatbot' => $selectedChatbot,
            'activeTrainingCount' => $activeTrainingCount,
            'sampleQuestions' => $sampleQuestions,
            'unanswered' => $unanswered,
            'success' => View::flash('success'),
            'error' => View::flash('error'),
        ]);
    }

    public function testMatch(): void
    {
        AuthMiddleware::requireAuth();
        header('Content-Type: application/json; charset=UTF-8');

        $token = (string) ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!Security::verifyCsrfToken($token)) {
            http_response_code(419);
            echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token. Reload the page and retry.']);
            return;
        }

        $userId = AuthMiddleware::userId();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $question = trim((string) ($_POST['question'] ?? ''));

        if ($question === '' || mb_strlen($question) > 500) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Please enter a test question (1–500 characters).']);
            return;
        }

        if ($this->chatbotModel->findOwnedById($chatbotId, $userId) === null) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Chatbot not found or access denied.']);
            return;
        }

        $thresholdOverride = isset($_POST['threshold_override']) && $_POST['threshold_override'] !== ''
            ? (int) $_POST['threshold_override']
            : null;
        $enableTypo = !isset($_POST['typo_tolerance']) || (string) $_POST['typo_tolerance'] !== '0';
        $logUnanswered = !isset($_POST['log_unanswered']) || (string) $_POST['log_unanswered'] !== '0';

        $result = $this->matchingService->matchForChatbot($chatbotId, $question, [
            'threshold_override' => $thresholdOverride,
            'enable_typo_tolerance' => $enableTypo,
            'log_unanswered' => $logUnanswered,
            'increment_hit_count' => false,
        ]);

        echo json_encode([
            'ok' => true,
            'result' => $result,
            'unanswered' => $this->unansweredModel->allByChatbot($chatbotId, $userId, 'pending', 15),
        ]);
    }

    public function quickTrain(): void
    {
        AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyOrRedirect('/playground');

        $userId = AuthMiddleware::userId();
        $chatbotId = (int) ($_POST['chatbot_id'] ?? 0);
        $question = trim((string) ($_POST['question'] ?? ''));
        $answer = trim((string) ($_POST['answer'] ?? ''));
        $keywords = trim((string) ($_POST['keywords'] ?? ''));

        $saveRes = $this->trainingService->saveRecord($chatbotId, $userId, [
            'question' => $question,
            'answer' => $answer,
            'keywords' => $keywords,
            'category_id' => null,
            'status' => 'active',
        ]);

        if (!$saveRes['ok']) {
            View::flash('error', (string) ($saveRes['error'] ?? 'Could not save training Q&A.'));
            View::redirect('/playground?chatbot_id=' . $chatbotId);
        }

        $this->unansweredModel->markConverted($chatbotId, ChatbotMatchingService::normalizeText($question));
        View::flash('success', 'Saved answer to Training Center and marked the unanswered question as converted.');
        View::redirect('/playground?chatbot_id=' . $chatbotId);
    }
}
