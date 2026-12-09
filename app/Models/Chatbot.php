<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;
use Throwable;

final class Chatbot
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function generateUniquePublicId(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = 'cb_' . bin2hex(random_bytes(12));
            $stmt = $this->db->prepare('SELECT 1 FROM chatbots WHERE public_id = :public_id LIMIT 1');
            $stmt->execute(['public_id' => $candidate]);
            if ($stmt->fetchColumn() === false) {
                return $candidate;
            }
        }
        throw new \RuntimeException('Failed to generate a unique public chatbot ID.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allByUser(int $userId, string $search = '', string $status = 'all'): array
    {
        $sql = '
            SELECT c.*,
                (SELECT COUNT(*) FROM training_data td WHERE td.chatbot_id = c.id) AS training_count,
                (SELECT COUNT(*) FROM conversations conv WHERE conv.chatbot_id = c.id) AS conversation_count,
                (SELECT COUNT(*) FROM messages m WHERE m.chatbot_id = c.id) AS message_count
            FROM chatbots c
            WHERE c.user_id = :user_id
        ';
        $params = ['user_id' => $userId];

        if ($status === 'active' || $status === 'inactive') {
            $sql .= ' AND c.status = :status';
            $params['status'] = $status;
        }
        $trimmedSearch = trim($search);
        if ($trimmedSearch !== '') {
            $sql .= ' AND (c.name LIKE :q_name OR c.public_id LIKE :q_pid OR c.website_url LIKE :q_url)';
            $like = '%' . $trimmedSearch . '%';
            $params['q_name'] = $like;
            $params['q_pid'] = $like;
            $params['q_url'] = $like;
        }
        $sql .= ' ORDER BY c.created_at DESC, c.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOwnedById(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, s.primary_color, s.widget_position, s.input_placeholder,
                    s.enforce_domain_allowlist, s.lead_capture_enabled, s.lead_trigger_mode,
                    (SELECT COUNT(*) FROM training_data td WHERE td.chatbot_id = c.id) AS training_count,
                    (SELECT COUNT(*) FROM conversations conv WHERE conv.chatbot_id = c.id) AS conversation_count,
                    (SELECT COUNT(*) FROM leads l WHERE l.chatbot_id = c.id) AS lead_count
             FROM chatbots c
             LEFT JOIN chatbot_settings s ON s.chatbot_id = c.id
             WHERE c.id = :id AND c.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, user_id, name, public_id, welcome_message, fallback_message, no_match_message, matching_threshold, status
             FROM chatbots WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(int $userId, array $data): int
    {
        $publicId = $this->generateUniquePublicId();
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO chatbots (
                    user_id, name, public_id, description, website_url,
                    welcome_message, fallback_message, no_match_message, matching_threshold, status
                 ) VALUES (
                    :user_id, :name, :public_id, :description, :website_url,
                    :welcome_message, :fallback_message, :no_match_message, :matching_threshold, :status
                 )'
            );
            $stmt->execute([
                'user_id' => $userId,
                'name' => $data['name'],
                'public_id' => $publicId,
                'description' => $data['description'],
                'website_url' => $data['website_url'],
                'welcome_message' => $data['welcome_message'],
                'fallback_message' => $data['fallback_message'],
                'no_match_message' => $data['no_match_message'],
                'matching_threshold' => $data['matching_threshold'],
                'status' => $data['status'],
            ]);
            $chatbotId = (int) $this->db->lastInsertId();

            $settingsStmt = $this->db->prepare(
                'INSERT INTO chatbot_settings (chatbot_id, primary_color, widget_position, input_placeholder, enforce_domain_allowlist, lead_capture_enabled, lead_trigger_mode)
                 VALUES (:chatbot_id, :primary_color, :widget_position, :input_placeholder, :enforce_domain_allowlist, :lead_capture_enabled, :lead_trigger_mode)'
            );
            $settingsStmt->execute([
                'chatbot_id' => $chatbotId,
                'primary_color' => $data['primary_color'] ?? '#1E40AF',
                'widget_position' => $data['widget_position'] ?? 'bottom-right',
                'input_placeholder' => $data['input_placeholder'] ?? 'Type your question...',
                'enforce_domain_allowlist' => !empty($data['enforce_domain_allowlist']) ? 1 : 0,
                'lead_capture_enabled' => !empty($data['lead_capture_enabled']) ? 1 : 0,
                'lead_trigger_mode' => $data['lead_trigger_mode'] ?? 'after_fallback',
            ]);
            $this->db->commit();
            return $chatbotId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, int $userId, array $data): bool
    {
        if ($this->findOwnedById($id, $userId) === null) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE chatbots
             SET name = :name, description = :description, website_url = :website_url,
                 welcome_message = :welcome_message, fallback_message = :fallback_message,
                 no_match_message = :no_match_message, matching_threshold = :matching_threshold, status = :status
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'name' => $data['name'],
            'description' => $data['description'],
            'website_url' => $data['website_url'],
            'welcome_message' => $data['welcome_message'],
            'fallback_message' => $data['fallback_message'],
            'no_match_message' => $data['no_match_message'],
            'matching_threshold' => $data['matching_threshold'],
            'status' => $data['status'],
            'id' => $id,
            'user_id' => $userId,
        ]);
        return true;
    }

    public function toggleStatus(int $id, int $userId): ?string
    {
        $bot = $this->findOwnedById($id, $userId);
        if ($bot === null) {
            return null;
        }
        $nextStatus = ($bot['status'] === 'active') ? 'inactive' : 'active';
        $stmt = $this->db->prepare('UPDATE chatbots SET status = :status WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['status' => $nextStatus, 'id' => $id, 'user_id' => $userId]);
        return $nextStatus;
    }

    public function duplicate(int $id, int $userId): ?int
    {
        $source = $this->findOwnedById($id, $userId);
        if ($source === null) {
            return null;
        }
        return $this->create($userId, [
            'name' => mb_substr((string) $source['name'], 0, 140) . ' (Copy)',
            'description' => $source['description'],
            'website_url' => $source['website_url'],
            'welcome_message' => $source['welcome_message'],
            'fallback_message' => $source['fallback_message'],
            'no_match_message' => $source['no_match_message'],
            'matching_threshold' => (int) $source['matching_threshold'],
            'status' => 'inactive',
            'primary_color' => $source['primary_color'] ?? '#1E40AF',
            'widget_position' => $source['widget_position'] ?? 'bottom-right',
            'input_placeholder' => $source['input_placeholder'] ?? 'Type your question...',
            'enforce_domain_allowlist' => $source['enforce_domain_allowlist'] ?? 0,
            'lead_capture_enabled' => $source['lead_capture_enabled'] ?? 1,
            'lead_trigger_mode' => $source['lead_trigger_mode'] ?? 'after_fallback',
        ]);
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM chatbots WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
