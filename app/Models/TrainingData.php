<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class TrainingData
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allByChatbot(
        int $chatbotId,
        int $userId,
        string $search = '',
        ?int $categoryId = null,
        string $status = 'all'
    ): array {
        $sql = '
            SELECT td.*, tc.name AS category_name
            FROM training_data td
            INNER JOIN chatbots c ON c.id = td.chatbot_id
            LEFT JOIN training_categories tc ON tc.id = td.category_id AND tc.chatbot_id = td.chatbot_id
            WHERE td.chatbot_id = :chatbot_id
              AND c.user_id = :user_id
        ';
        $params = ['chatbot_id' => $chatbotId, 'user_id' => $userId];

        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND td.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($status === 'active' || $status === 'inactive') {
            $sql .= ' AND td.status = :status';
            $params['status'] = $status;
        }
        $trimmed = trim($search);
        if ($trimmed !== '') {
            $sql .= ' AND (td.question LIKE :q1 OR td.answer LIKE :q2 OR td.keywords LIKE :q3)';
            $like = '%' . $trimmed . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        $sql .= ' ORDER BY td.updated_at DESC, td.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOwned(int $id, int $chatbotId, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT td.*
             FROM training_data td
             INNER JOIN chatbots c ON c.id = td.chatbot_id
             WHERE td.id = :id AND td.chatbot_id = :chatbot_id AND c.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'chatbot_id' => $chatbotId, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function existsNormalizedQuestion(int $chatbotId, string $normalizedQuestion, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM training_data WHERE chatbot_id = :chatbot_id AND normalized_question = :normalized_question';
        $params = ['chatbot_id' => $chatbotId, 'normalized_question' => $normalizedQuestion];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(int $chatbotId, array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO training_data (chatbot_id, category_id, question, normalized_question, answer, keywords, status)
             VALUES (:chatbot_id, :category_id, :question, :normalized_question, :answer, :keywords, :status)'
        );
        $stmt->execute([
            'chatbot_id' => $chatbotId,
            'category_id' => $data['category_id'],
            'question' => $data['question'],
            'normalized_question' => $data['normalized_question'],
            'answer' => $data['answer'],
            'keywords' => $data['keywords'],
            'status' => $data['status'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, int $chatbotId, int $userId, array $data): bool
    {
        if ($this->findOwned($id, $chatbotId, $userId) === null) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE training_data
             SET category_id = :category_id, question = :question, normalized_question = :normalized_question,
                 answer = :answer, keywords = :keywords, status = :status
             WHERE id = :id AND chatbot_id = :chatbot_id'
        );
        $stmt->execute([
            'category_id' => $data['category_id'],
            'question' => $data['question'],
            'normalized_question' => $data['normalized_question'],
            'answer' => $data['answer'],
            'keywords' => $data['keywords'],
            'status' => $data['status'],
            'id' => $id,
            'chatbot_id' => $chatbotId,
        ]);
        return true;
    }

    public function toggleStatus(int $id, int $chatbotId, int $userId): ?string
    {
        $row = $this->findOwned($id, $chatbotId, $userId);
        if ($row === null) {
            return null;
        }
        $next = ($row['status'] === 'active') ? 'inactive' : 'active';
        $stmt = $this->db->prepare('UPDATE training_data SET status = :status WHERE id = :id AND chatbot_id = :chatbot_id');
        $stmt->execute(['status' => $next, 'id' => $id, 'chatbot_id' => $chatbotId]);
        return $next;
    }

    public function delete(int $id, int $chatbotId, int $userId): bool
    {
        if ($this->findOwned($id, $chatbotId, $userId) === null) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM training_data WHERE id = :id AND chatbot_id = :chatbot_id');
        $stmt->execute(['id' => $id, 'chatbot_id' => $chatbotId]);
        return $stmt->rowCount() > 0;
    }

    public function countByChatbot(int $chatbotId, int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(td.id) FROM training_data td INNER JOIN chatbots c ON c.id = td.chatbot_id
             WHERE td.chatbot_id = :chatbot_id AND c.user_id = :user_id'
        );
        $stmt->execute(['chatbot_id' => $chatbotId, 'user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeByChatbotId(int $chatbotId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, chatbot_id, category_id, question, normalized_question, answer, keywords, status
             FROM training_data
             WHERE chatbot_id = :chatbot_id AND status = :status
             ORDER BY id ASC'
        );
        $stmt->execute(['chatbot_id' => $chatbotId, 'status' => 'active']);
        return $stmt->fetchAll();
    }

    public function incrementHitCount(int $id, int $chatbotId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE training_data SET hit_count = hit_count + 1 WHERE id = :id AND chatbot_id = :chatbot_id'
        );
        $stmt->execute(['id' => $id, 'chatbot_id' => $chatbotId]);
    }
}
