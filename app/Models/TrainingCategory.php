<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class TrainingCategory
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public static function slugify(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? $slug;
        $slug = trim($slug, '-');
        return $slug !== '' ? substr($slug, 0, 120) : 'category';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allByChatbot(int $chatbotId, int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT tc.id, tc.chatbot_id, tc.name, tc.slug, tc.description, tc.created_at,
                    (SELECT COUNT(*) FROM training_data td WHERE td.category_id = tc.id AND td.chatbot_id = tc.chatbot_id) AS item_count
             FROM training_categories tc
             INNER JOIN chatbots c ON c.id = tc.chatbot_id
             WHERE tc.chatbot_id = :chatbot_id AND c.user_id = :user_id
             ORDER BY tc.name ASC'
        );
        $stmt->execute([
            'chatbot_id' => $chatbotId,
            'user_id' => $userId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOwned(int $id, int $chatbotId, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT tc.*
             FROM training_categories tc
             INNER JOIN chatbots c ON c.id = tc.chatbot_id
             WHERE tc.id = :id AND tc.chatbot_id = :chatbot_id AND c.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $id,
            'chatbot_id' => $chatbotId,
            'user_id' => $userId,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(int $chatbotId, string $name, string $description = ''): int
    {
        $cleanName = trim($name);
        $baseSlug = self::slugify($cleanName);
        $slug = $baseSlug;
        $suffix = 2;

        while ($this->slugExists($chatbotId, $slug)) {
            $slug = substr($baseSlug, 0, 110) . '-' . $suffix++;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO training_categories (chatbot_id, name, slug, description)
             VALUES (:chatbot_id, :name, :slug, :description)'
        );
        $stmt->execute([
            'chatbot_id' => $chatbotId,
            'name' => $cleanName,
            'slug' => $slug,
            'description' => trim($description) !== '' ? substr(trim($description), 0, 255) : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findOrCreateByName(int $chatbotId, string $name): int
    {
        $slug = self::slugify($name);
        $stmt = $this->db->prepare(
            'SELECT id FROM training_categories WHERE chatbot_id = :chatbot_id AND slug = :slug LIMIT 1'
        );
        $stmt->execute([
            'chatbot_id' => $chatbotId,
            'slug' => $slug,
        ]);
        $existingId = $stmt->fetchColumn();
        if ($existingId !== false) {
            return (int) $existingId;
        }

        return $this->create($chatbotId, $name);
    }

    public function delete(int $id, int $chatbotId, int $userId): bool
    {
        if ($this->findOwned($id, $chatbotId, $userId) === null) {
            return false;
        }

        $stmt = $this->db->prepare(
            'DELETE FROM training_categories WHERE id = :id AND chatbot_id = :chatbot_id'
        );
        $stmt->execute([
            'id' => $id,
            'chatbot_id' => $chatbotId,
        ]);

        return $stmt->rowCount() > 0;
    }

    private function slugExists(int $chatbotId, string $slug): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM training_categories WHERE chatbot_id = :chatbot_id AND slug = :slug LIMIT 1'
        );
        $stmt->execute([
            'chatbot_id' => $chatbotId,
            'slug' => $slug,
        ]);
        return $stmt->fetchColumn() !== false;
    }
}
