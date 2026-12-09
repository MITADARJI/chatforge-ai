<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class ChatbotDomain
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public static function normalizeDomain(string $raw): ?string
    {
        $trimmed = strtolower(trim($raw));
        if ($trimmed === '' || str_contains($trimmed, '*')) {
            return null;
        }

        if (str_contains($trimmed, '://')) {
            $host = parse_url($trimmed, PHP_URL_HOST);
            $port = parse_url($trimmed, PHP_URL_PORT);
            if (!is_string($host) || $host === '') {
                return null;
            }
            $trimmed = $port !== null ? $host . ':' . $port : $host;
        } else {
            $trimmed = explode('/', $trimmed, 2)[0];
        }

        $trimmed = rtrim($trimmed, '.');

        if (!preg_match('/^(localhost|127\.0\.0\.1|[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+)(?::\d{1,5})?$/', $trimmed)) {
            return null;
        }

        return substr($trimmed, 0, 255);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allByChatbot(int $chatbotId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, chatbot_id, domain, is_active, created_at
             FROM chatbot_domains
             WHERE chatbot_id = :chatbot_id
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute(['chatbot_id' => $chatbotId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, string>
     */
    public function activeDomainsForChatbot(int $chatbotId): array
    {
        $stmt = $this->db->prepare(
            'SELECT domain FROM chatbot_domains WHERE chatbot_id = :chatbot_id AND is_active = 1'
        );
        $stmt->execute(['chatbot_id' => $chatbotId]);
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function add(int $chatbotId, string $rawDomain): ?int
    {
        $normalized = self::normalizeDomain($rawDomain);
        if ($normalized === null) {
            return null;
        }

        $check = $this->db->prepare(
            'SELECT id FROM chatbot_domains WHERE chatbot_id = :chatbot_id AND domain = :domain LIMIT 1'
        );
        $check->execute(['chatbot_id' => $chatbotId, 'domain' => $normalized]);
        if ($check->fetchColumn() !== false) {
            return 0; // duplicate signal
        }

        $stmt = $this->db->prepare(
            'INSERT INTO chatbot_domains (chatbot_id, domain, is_active) VALUES (:chatbot_id, :domain, 1)'
        );
        $stmt->execute(['chatbot_id' => $chatbotId, 'domain' => $normalized]);
        return (int) $this->db->lastInsertId();
    }

    public function toggleActive(int $id, int $chatbotId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE chatbot_domains SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id AND chatbot_id = :chatbot_id'
        );
        $stmt->execute(['id' => $id, 'chatbot_id' => $chatbotId]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id, int $chatbotId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM chatbot_domains WHERE id = :id AND chatbot_id = :chatbot_id'
        );
        $stmt->execute(['id' => $id, 'chatbot_id' => $chatbotId]);
        return $stmt->rowCount() > 0;
    }
}
