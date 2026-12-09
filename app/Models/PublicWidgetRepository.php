<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class PublicWidgetRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Resolve an active chatbot and its appearance/security settings by public_id only.
     *
     * @return array<string, mixed>|null
     */
    public function findActiveByPublicId(string $publicId): ?array
    {
        if (preg_match('/^cb_[a-f0-9]{16,48}$/', $publicId) !== 1) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT c.id, c.name, c.public_id, c.welcome_message, c.fallback_message, c.no_match_message,
                    c.matching_threshold, c.status,
                    s.business_logo_path, s.bot_avatar_path, s.primary_color, s.secondary_color,
                    s.header_bg_color, s.text_color, s.chat_bg_color, s.widget_position,
                    s.input_placeholder, s.launcher_icon, s.suggested_questions_json,
                    s.widget_width, s.widget_height, s.enforce_domain_allowlist,
                    s.lead_capture_enabled, s.lead_trigger_mode
             FROM chatbots c
             LEFT JOIN chatbot_settings s ON s.chatbot_id = c.id
             WHERE c.public_id = :public_id AND c.status = \'active\'
             LIMIT 1'
        );
        $stmt->execute(['public_id' => $publicId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function countRecentEvents(int $chatbotId, string $eventType, string $ipAddress, int $windowSeconds = 60): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM usage_logs
             WHERE chatbot_id = :chatbot_id
               AND event_type = :event_type
               AND ip_address = :ip_address
               AND created_at >= DATE_SUB(NOW(), INTERVAL :window_sec SECOND)'
        );
        $stmt->bindValue(':chatbot_id', $chatbotId, PDO::PARAM_INT);
        $stmt->bindValue(':event_type', $eventType, PDO::PARAM_STR);
        $stmt->bindValue(':ip_address', $ipAddress, PDO::PARAM_STR);
        $stmt->bindValue(':window_sec', $windowSeconds, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function logUsageEvent(?int $chatbotId, string $eventType, string $ipAddress, string $userAgent, array $metadata = []): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO usage_logs (chatbot_id, event_type, ip_address, user_agent, metadata_json)
             VALUES (:chatbot_id, :event_type, :ip_address, :user_agent, :metadata_json)'
        );
        $stmt->execute([
            'chatbot_id' => $chatbotId,
            'event_type' => substr($eventType, 0, 60),
            'ip_address' => substr($ipAddress, 0, 45),
            'user_agent' => substr($userAgent, 0, 255),
            'metadata_json' => json_encode($metadata, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * Find or create a conversation strictly scoped to chatbot_id.
     *
     * @return array{id: int, token: string}
     */
    public function resolveOrCreateConversation(int $chatbotId, string $visitorId, ?string $conversationToken = null): array
    {
        $cleanVisitor = preg_replace('/[^a-zA-Z0-9_-]/', '', $visitorId) ?? '';
        if ($cleanVisitor === '') {
            $cleanVisitor = 'vis_' . bin2hex(random_bytes(8));
        }
        $cleanVisitor = substr($cleanVisitor, 0, 64);

        if ($conversationToken !== null && preg_match('/^conv_[a-f0-9]{24,48}$/', $conversationToken) === 1) {
            $stmt = $this->db->prepare(
                'SELECT id, conversation_token
                 FROM conversations
                 WHERE chatbot_id = :chatbot_id AND conversation_token = :token
                 LIMIT 1'
            );
            $stmt->execute(['chatbot_id' => $chatbotId, 'token' => $conversationToken]);
            $existing = $stmt->fetch();
            if (is_array($existing)) {
                return ['id' => (int) $existing['id'], 'token' => (string) $existing['conversation_token']];
            }
        }

        $newToken = 'conv_' . bin2hex(random_bytes(16));
        $insert = $this->db->prepare(
            'INSERT INTO conversations (chatbot_id, conversation_token, visitor_id, status)
             VALUES (:chatbot_id, :token, :visitor_id, \'open\')'
        );
        $insert->execute([
            'chatbot_id' => $chatbotId,
            'token' => $newToken,
            'visitor_id' => $cleanVisitor,
        ]);

        return ['id' => (int) $this->db->lastInsertId(), 'token' => $newToken];
    }

    public function findConversationIdByToken(int $chatbotId, string $conversationToken): ?int
    {
        if (preg_match('/^conv_[a-f0-9]{24,48}$/', $conversationToken) !== 1) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT id FROM conversations WHERE chatbot_id = :chatbot_id AND conversation_token = :token LIMIT 1'
        );
        $stmt->execute(['chatbot_id' => $chatbotId, 'token' => $conversationToken]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }

    public function storeMessage(
        int $conversationId,
        int $chatbotId,
        string $senderType,
        string $message,
        ?int $matchedTrainingId = null,
        ?float $matchScore = null,
        ?string $matchType = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO messages (conversation_id, chatbot_id, sender_type, message, matched_training_id, match_score, match_type)
             VALUES (:conversation_id, :chatbot_id, :sender_type, :message, :matched_training_id, :match_score, :match_type)'
        );
        $stmt->execute([
            'conversation_id' => $conversationId,
            'chatbot_id' => $chatbotId,
            'sender_type' => $senderType,
            'message' => $message,
            'matched_training_id' => $matchedTrainingId,
            'match_score' => $matchScore,
            'match_type' => $matchType,
        ]);

        $touch = $this->db->prepare('UPDATE conversations SET updated_at = NOW() WHERE id = :id AND chatbot_id = :chatbot_id');
        $touch->execute(['id' => $conversationId, 'chatbot_id' => $chatbotId]);

        return (int) $this->db->lastInsertId();
    }

    public function incrementTrainingHit(int $chatbotId, int $trainingId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE training_data SET hit_count = hit_count + 1 WHERE id = :id AND chatbot_id = :chatbot_id'
        );
        $stmt->execute(['id' => $trainingId, 'chatbot_id' => $chatbotId]);
    }

    public function storeLead(
        int $chatbotId,
        ?int $conversationId,
        string $name,
        string $email,
        string $phone,
        string $message
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO leads (chatbot_id, conversation_id, name, email, phone, message, status)
             VALUES (:chatbot_id, :conversation_id, :name, :email, :phone, :message, \'new\')'
        );
        $stmt->execute([
            'chatbot_id' => $chatbotId,
            'conversation_id' => $conversationId,
            'name' => $name,
            'email' => $email,
            'phone' => $phone !== '' ? $phone : null,
            'message' => $message !== '' ? $message : null,
        ]);

        if ($conversationId !== null) {
            $upd = $this->db->prepare(
                'UPDATE conversations SET visitor_name = :name, visitor_email = :email WHERE id = :id AND chatbot_id = :chatbot_id'
            );
            $upd->execute([
                'name' => $name,
                'email' => $email,
                'id' => $conversationId,
                'chatbot_id' => $chatbotId,
            ]);
        }

        return (int) $this->db->lastInsertId();
    }
}
