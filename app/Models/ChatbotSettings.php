<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class ChatbotSettings
{
    private PDO $db;

    public const ALLOWED_ICONS = [
        'bi-chat-dots-fill',
        'bi-chat-left-text-fill',
        'bi-headset',
        'bi-question-circle-fill',
        'bi-life-preserver',
    ];

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByChatbotId(int $chatbotId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM chatbot_settings WHERE chatbot_id = :chatbot_id LIMIT 1');
        $stmt->execute(['chatbot_id' => $chatbotId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateAppearance(int $chatbotId, array $data): bool
    {
        $existing = $this->findByChatbotId($chatbotId);
        if ($existing === null) {
            $insert = $this->db->prepare('INSERT INTO chatbot_settings (chatbot_id) VALUES (:chatbot_id)');
            $insert->execute(['chatbot_id' => $chatbotId]);
        }

        $stmt = $this->db->prepare(
            'UPDATE chatbot_settings
             SET primary_color = :primary_color,
                 secondary_color = :secondary_color,
                 header_bg_color = :header_bg_color,
                 text_color = :text_color,
                 chat_bg_color = :chat_bg_color,
                 widget_position = :widget_position,
                 input_placeholder = :input_placeholder,
                 launcher_icon = :launcher_icon,
                 suggested_questions_json = :suggested_questions_json,
                 widget_width = :widget_width,
                 widget_height = :widget_height,
                 lead_capture_enabled = :lead_capture_enabled,
                 lead_trigger_mode = :lead_trigger_mode,
                 business_logo_path = :business_logo_path,
                 bot_avatar_path = :bot_avatar_path
             WHERE chatbot_id = :chatbot_id'
        );

        return $stmt->execute([
            'primary_color' => $data['primary_color'],
            'secondary_color' => $data['secondary_color'],
            'header_bg_color' => $data['header_bg_color'],
            'text_color' => $data['text_color'],
            'chat_bg_color' => $data['chat_bg_color'],
            'widget_position' => $data['widget_position'],
            'input_placeholder' => $data['input_placeholder'],
            'launcher_icon' => $data['launcher_icon'],
            'suggested_questions_json' => $data['suggested_questions_json'],
            'widget_width' => $data['widget_width'],
            'widget_height' => $data['widget_height'],
            'lead_capture_enabled' => $data['lead_capture_enabled'],
            'lead_trigger_mode' => $data['lead_trigger_mode'],
            'business_logo_path' => $data['business_logo_path'],
            'bot_avatar_path' => $data['bot_avatar_path'],
            'chatbot_id' => $chatbotId,
        ]);
    }

    public function updateDomainEnforcement(int $chatbotId, bool $enforce): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE chatbot_settings SET enforce_domain_allowlist = :enforce WHERE chatbot_id = :chatbot_id'
        );
        return $stmt->execute([
            'enforce' => $enforce ? 1 : 0,
            'chatbot_id' => $chatbotId,
        ]);
    }

    public static function sanitizeHexColor(string $color, string $fallback): string
    {
        $trimmed = trim($color);
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $trimmed) === 1) {
            return strtoupper($trimmed);
        }
        return $fallback;
    }

    public static function sanitizeLauncherIcon(string $icon): string
    {
        return in_array($icon, self::ALLOWED_ICONS, true) ? $icon : 'bi-chat-dots-fill';
    }
}
