<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class Lead
{
    private PDO $db;

    public const ALLOWED_STATUSES = ['new', 'contacted', 'qualified', 'converted', 'closed'];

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
            SELECT l.id, l.chatbot_id, l.conversation_id, l.name, l.email, l.phone,
                   l.message, l.status, l.created_at, l.updated_at,
                   c.name AS chatbot_name
            FROM leads l
            INNER JOIN chatbots c ON c.id = l.chatbot_id
            WHERE c.user_id = :user_id
        ';
        $params = ['user_id' => $userId];

        if ($chatbotId !== null && $chatbotId > 0) {
            $sql .= ' AND l.chatbot_id = :chatbot_id';
            $params['chatbot_id'] = $chatbotId;
        }
        if (in_array($status, self::ALLOWED_STATUSES, true)) {
            $sql .= ' AND l.status = :status';
            $params['status'] = $status;
        }
        $q = trim($search);
        if ($q !== '') {
            $sql .= ' AND (l.name LIKE :q_name OR l.email LIKE :q_email OR l.phone LIKE :q_phone)';
            $like = '%' . $q . '%';
            $params['q_name'] = $like;
            $params['q_email'] = $like;
            $params['q_phone'] = $like;
        }

        $sql .= ' ORDER BY l.created_at DESC, l.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateStatus(int $leadId, int $userId, string $status): bool
    {
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE leads l
             INNER JOIN chatbots c ON c.id = l.chatbot_id
             SET l.status = :status
             WHERE l.id = :id AND c.user_id = :user_id'
        );
        $stmt->execute(['status' => $status, 'id' => $leadId, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $leadId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE l FROM leads l
             INNER JOIN chatbots c ON c.id = l.chatbot_id
             WHERE l.id = :id AND c.user_id = :user_id'
        );
        $stmt->execute(['id' => $leadId, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public static function safeCsvCell(?string $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
            $str = "'" . $str;
        }
        if (preg_match('/[",\n\r]/', $str) === 1) {
            return '"' . str_replace('"', '""', $str) . '"';
        }
        return $str;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public static function formatCsv(array $rows): string
    {
        $lines = ['id,chatbot,name,email,phone,status,message,created_at'];
        foreach ($rows as $r) {
            $lines[] = implode(',', [
                self::safeCsvCell((string) ($r['id'] ?? '')),
                self::safeCsvCell((string) ($r['chatbot_name'] ?? '')),
                self::safeCsvCell((string) ($r['name'] ?? '')),
                self::safeCsvCell((string) ($r['email'] ?? '')),
                self::safeCsvCell((string) ($r['phone'] ?? '')),
                self::safeCsvCell((string) ($r['status'] ?? '')),
                self::safeCsvCell((string) ($r['message'] ?? '')),
                self::safeCsvCell((string) ($r['created_at'] ?? '')),
            ]);
        }
        return implode("\n", $lines) . "\n";
    }
}
