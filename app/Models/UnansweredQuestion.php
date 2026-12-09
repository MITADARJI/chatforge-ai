<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class UnansweredQuestion
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function logOccurrence(
        int $chatbotId,
        string $question,
        string $normalizedQuestion,
        ?int $conversationId = null
    ): int {
        $cleanQuestion = trim($question);
        if ($cleanQuestion === '' || $normalizedQuestion === '') {
            return 0;
        }

        $stmt = $this->db->prepare(
            'SELECT id FROM unanswered_questions
             WHERE chatbot_id = :chatbot_id AND normalized_question = :normalized_question AND status = :status
             LIMIT 1'
        );
        $stmt->execute([
            'chatbot_id' => $chatbotId,
            'normalized_question' => $normalizedQuestion,
            'status' => 'pending',
        ]);
        $existingId = $stmt->fetchColumn();

        if ($existingId !== false) {
            $update = $this->db->prepare(
                'UPDATE unanswered_questions
                 SET occurrence_count = occurrence_count + 1,
                     last_asked_at = CURRENT_TIMESTAMP,
                     conversation_id = COALESCE(:conversation_id, conversation_id)
                 WHERE id = :id AND chatbot_id = :chatbot_id'
            );
            $update->execute([
                'conversation_id' => $conversationId,
                'id' => (int) $existingId,
                'chatbot_id' => $chatbotId,
            ]);
            return (int) $existingId;
        }

        $insert = $this->db->prepare(
            'INSERT INTO unanswered_questions (chatbot_id, conversation_id, question, normalized_question, occurrence_count, status)
             VALUES (:chatbot_id, :conversation_id, :question, :normalized_question, 1, :status)'
        );
        $insert->execute([
            'chatbot_id' => $chatbotId,
            'conversation_id' => $conversationId,
            'question' => $cleanQuestion,
            'normalized_question' => $normalizedQuestion,
            'status' => 'pending',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allByChatbot(int $chatbotId, int $userId, string $status = 'pending', int $limit = 20): array
    {
        $safeLimit = max(1, min(100, $limit));
        $sql = '
            SELECT uq.id, uq.chatbot_id, uq.question, uq.normalized_question, uq.occurrence_count, uq.status, uq.last_asked_at
            FROM unanswered_questions uq
            INNER JOIN chatbots c ON c.id = uq.chatbot_id
            WHERE uq.chatbot_id = :chatbot_id AND c.user_id = :user_id
        ';
        $params = ['chatbot_id' => $chatbotId, 'user_id' => $userId];
        if (in_array($status, ['pending', 'converted', 'ignored', 'reviewed'], true)) {
            $sql .= ' AND uq.status = :status';
            $params['status'] = $status;
        }
        $sql .= ' ORDER BY uq.occurrence_count DESC, uq.last_asked_at DESC LIMIT ' . $safeLimit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function markConverted(int $chatbotId, string $normalizedQuestion): void
    {
        if ($normalizedQuestion === '') {
            return;
        }
        $stmt = $this->db->prepare(
            'UPDATE unanswered_questions SET status = :converted
             WHERE chatbot_id = :chatbot_id AND normalized_question = :normalized_question AND status = :pending'
        );
        $stmt->execute([
            'converted' => 'converted',
            'chatbot_id' => $chatbotId,
            'normalized_question' => $normalizedQuestion,
            'pending' => 'pending',
        ]);
    }
}
