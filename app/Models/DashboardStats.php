<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class DashboardStats
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @return array<string, int>
     */
    public function kpisForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                (SELECT COUNT(*) FROM chatbots WHERE user_id = :u1) AS total_chatbots,
                (SELECT COUNT(*) FROM chatbots WHERE user_id = :u2 AND status = "active") AS active_chatbots,
                (SELECT COUNT(*) FROM training_data td INNER JOIN chatbots c ON c.id = td.chatbot_id WHERE c.user_id = :u3) AS total_training_questions,
                (SELECT COUNT(*) FROM conversations conv INNER JOIN chatbots c ON c.id = conv.chatbot_id WHERE c.user_id = :u4) AS total_conversations,
                (SELECT COUNT(*) FROM messages m INNER JOIN chatbots c ON c.id = m.chatbot_id WHERE c.user_id = :u5) AS total_messages,
                (SELECT COUNT(*) FROM leads l INNER JOIN chatbots c ON c.id = l.chatbot_id WHERE c.user_id = :u6) AS total_leads'
        );
        $stmt->execute([
            'u1' => $userId,
            'u2' => $userId,
            'u3' => $userId,
            'u4' => $userId,
            'u5' => $userId,
            'u6' => $userId,
        ]);
        $row = $stmt->fetch();

        return [
            'total_chatbots' => (int) ($row['total_chatbots'] ?? 0),
            'active_chatbots' => (int) ($row['active_chatbots'] ?? 0),
            'total_training_questions' => (int) ($row['total_training_questions'] ?? 0),
            'total_conversations' => (int) ($row['total_conversations'] ?? 0),
            'total_messages' => (int) ($row['total_messages'] ?? 0),
            'total_leads' => (int) ($row['total_leads'] ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentConversations(int $userId, int $limit = 6): array
    {
        $stmt = $this->db->prepare(
            'SELECT conv.id, conv.visitor_name, conv.visitor_email, conv.status, conv.updated_at, c.name AS chatbot_name
             FROM conversations conv
             INNER JOIN chatbots c ON c.id = conv.chatbot_id
             WHERE c.user_id = :user_id
             ORDER BY conv.updated_at DESC
             LIMIT ' . max(1, min(50, $limit))
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function mostUsedChatbots(int $userId, int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.name, c.status,
                    (SELECT COUNT(*) FROM conversations conv WHERE conv.chatbot_id = c.id) AS conversations,
                    (SELECT COUNT(*) FROM messages m WHERE m.chatbot_id = c.id) AS messages
             FROM chatbots c
             WHERE c.user_id = :user_id
             ORDER BY conversations DESC, messages DESC
             LIMIT ' . max(1, min(20, $limit))
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function popularQuestions(int $userId, int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            'SELECT td.id, td.question, td.hit_count, c.name AS chatbot_name
             FROM training_data td
             INNER JOIN chatbots c ON c.id = td.chatbot_id
             WHERE c.user_id = :user_id
             ORDER BY td.hit_count DESC
             LIMIT ' . max(1, min(20, $limit))
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function unansweredQuestions(int $userId, int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            'SELECT uq.id, uq.question, uq.occurrence_count, c.name AS chatbot_name
             FROM unanswered_questions uq
             INNER JOIN chatbots c ON c.id = uq.chatbot_id
             WHERE c.user_id = :user_id AND uq.status = "pending"
             ORDER BY uq.occurrence_count DESC, uq.last_asked_at DESC
             LIMIT ' . max(1, min(20, $limit))
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }
}
