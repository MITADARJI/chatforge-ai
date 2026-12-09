<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class Conversation
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForUser(
        int $userId,
        ?int $chatbotId = null,
        string $status = 'all',
        string $search = ''
    ): array {
        $sql = '
            SELECT conv.id, conv.chatbot_id, conv.conversation_token, conv.visitor_id,
                   conv.visitor_name, conv.visitor_email, conv.status, conv.created_at, conv.updated_at,
                   c.name AS chatbot_name,
                   (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = conv.id) AS message_count,
                   (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = conv.id AND m.sender_type = \'bot\' AND m.match_type = \'fallback\') AS fallback_count
            FROM conversations conv
            INNER JOIN chatbots c ON c.id = conv.chatbot_id
            WHERE c.user_id = :user_id
        ';
        $params = ['user_id' => $userId];

        if ($chatbotId !== null && $chatbotId > 0) {
            $sql .= ' AND conv.chatbot_id = :chatbot_id';
            $params['chatbot_id'] = $chatbotId;
        }
        if (in_array($status, ['open', 'resolved', 'archived'], true)) {
            $sql .= ' AND conv.status = :status';
            $params['status'] = $status;
        }
        $q = trim($search);
        if ($q !== '') {
            $sql .= ' AND (conv.visitor_name LIKE :q_name OR conv.visitor_email LIKE :q_email OR conv.visitor_id LIKE :q_vid)';
            $like = '%' . $q . '%';
            $params['q_name'] = $like;
            $params['q_email'] = $like;
            $params['q_vid'] = $like;
        }

        $sql .= ' ORDER BY conv.updated_at DESC, conv.id DESC LIMIT 100';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOwned(int $conversationId, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT conv.*, c.name AS chatbot_name, c.public_id AS chatbot_public_id
             FROM conversations conv
             INNER JOIN chatbots c ON c.id = conv.chatbot_id
             WHERE conv.id = :id AND c.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $conversationId, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function messagesForConversation(int $conversationId, int $chatbotId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.id, m.sender_type, m.message, m.matched_training_id, m.match_score, m.match_type, m.created_at,
                    td.question AS matched_question
             FROM messages m
             LEFT JOIN training_data td ON td.id = m.matched_training_id
             WHERE m.conversation_id = :conversation_id AND m.chatbot_id = :chatbot_id
             ORDER BY m.created_at ASC, m.id ASC'
        );
        $stmt->execute([
            'conversation_id' => $conversationId,
            'chatbot_id' => $chatbotId,
        ]);
        return $stmt->fetchAll();
    }

    public function updateStatus(int $conversationId, int $userId, string $status): bool
    {
        if (!in_array($status, ['open', 'resolved', 'archived'], true)) {
            return false;
        }
        $conv = $this->findOwned($conversationId, $userId);
        if ($conv === null) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE conversations SET status = :status WHERE id = :id AND chatbot_id = :chatbot_id'
        );
        return $stmt->execute([
            'status' => $status,
            'id' => $conversationId,
            'chatbot_id' => (int) $conv['chatbot_id'],
        ]);
    }
}
