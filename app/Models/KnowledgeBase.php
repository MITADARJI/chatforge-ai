<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class KnowledgeBase
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function entriesByChatbot(int $chatbotId, int $userId, string $search = '', string $status = 'all'): array
    {
        $sql = '
            SELECT ke.id, ke.chatbot_id, ke.knowledge_file_id, ke.title, ke.content,
                   ke.source_type, ke.status, ke.created_at, ke.updated_at,
                   kf.original_filename, kf.file_size
            FROM knowledge_entries ke
            INNER JOIN chatbots c ON c.id = ke.chatbot_id
            LEFT JOIN knowledge_files kf ON kf.id = ke.knowledge_file_id
            WHERE ke.chatbot_id = :chatbot_id AND c.user_id = :user_id
        ';
        $params = ['chatbot_id' => $chatbotId, 'user_id' => $userId];

        if ($status === 'active' || $status === 'inactive') {
            $sql .= ' AND ke.status = :status';
            $params['status'] = $status;
        }
        $q = trim($search);
        if ($q !== '') {
            $sql .= ' AND (ke.title LIKE :q_title OR ke.content LIKE :q_content)';
            $like = '%' . $q . '%';
            $params['q_title'] = $like;
            $params['q_content'] = $like;
        }
        $sql .= ' ORDER BY ke.updated_at DESC, ke.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function createManualEntry(int $chatbotId, string $title, string $content, string $status = 'active'): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO knowledge_entries (chatbot_id, knowledge_file_id, title, content, source_type, status)
             VALUES (:chatbot_id, NULL, :title, :content, \'manual\', :status)'
        );
        $stmt->execute([
            'chatbot_id' => $chatbotId,
            'title' => mb_substr(trim($title), 0, 180),
            'content' => trim($content),
            'status' => $status === 'inactive' ? 'inactive' : 'active',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function createUploadedTxtEntry(
        int $chatbotId,
        string $title,
        string $content,
        string $originalFilename,
        string $storedFilename,
        string $mimeType,
        int $fileSize
    ): int {
        $this->db->beginTransaction();
        try {
            $fileStmt = $this->db->prepare(
                'INSERT INTO knowledge_files (chatbot_id, original_filename, stored_filename, mime_type, file_size, status)
                 VALUES (:chatbot_id, :original_filename, :stored_filename, :mime_type, :file_size, \'active\')'
            );
            $fileStmt->execute([
                'chatbot_id' => $chatbotId,
                'original_filename' => mb_substr($originalFilename, 0, 255),
                'stored_filename' => mb_substr($storedFilename, 0, 255),
                'mime_type' => mb_substr($mimeType, 0, 100),
                'file_size' => max(0, $fileSize),
            ]);
            $fileId = (int) $this->db->lastInsertId();

            $entryStmt = $this->db->prepare(
                'INSERT INTO knowledge_entries (chatbot_id, knowledge_file_id, title, content, source_type, status)
                 VALUES (:chatbot_id, :file_id, :title, :content, \'txt_upload\', \'active\')'
            );
            $entryStmt->execute([
                'chatbot_id' => $chatbotId,
                'file_id' => $fileId,
                'title' => mb_substr(trim($title), 0, 180),
                'content' => trim($content),
            ]);
            $entryId = (int) $this->db->lastInsertId();
            $this->db->commit();
            return $entryId;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function toggleStatus(int $id, int $chatbotId, int $userId): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT ke.status
             FROM knowledge_entries ke
             INNER JOIN chatbots c ON c.id = ke.chatbot_id
             WHERE ke.id = :id AND ke.chatbot_id = :chatbot_id AND c.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'chatbot_id' => $chatbotId, 'user_id' => $userId]);
        $current = $stmt->fetchColumn();
        if ($current === false) {
            return null;
        }
        $next = ($current === 'active') ? 'inactive' : 'active';
        $upd = $this->db->prepare(
            'UPDATE knowledge_entries SET status = :status WHERE id = :id AND chatbot_id = :chatbot_id'
        );
        $upd->execute(['status' => $next, 'id' => $id, 'chatbot_id' => $chatbotId]);
        return $next;
    }

    /**
     * Deletes an entry owned by userId/chatbotId and returns any stored_filename to unlink safely.
     */
    public function deleteEntry(int $id, int $chatbotId, int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ke.id, ke.knowledge_file_id, kf.stored_filename
             FROM knowledge_entries ke
             INNER JOIN chatbots c ON c.id = ke.chatbot_id
             LEFT JOIN knowledge_files kf ON kf.id = ke.knowledge_file_id
             WHERE ke.id = :id AND ke.chatbot_id = :chatbot_id AND c.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'chatbot_id' => $chatbotId, 'user_id' => $userId]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return ['deleted' => false, 'stored_filename' => null];
        }

        $del = $this->db->prepare('DELETE FROM knowledge_entries WHERE id = :id AND chatbot_id = :chatbot_id');
        $del->execute(['id' => $id, 'chatbot_id' => $chatbotId]);

        if (!empty($row['knowledge_file_id'])) {
            $delFile = $this->db->prepare('DELETE FROM knowledge_files WHERE id = :file_id AND chatbot_id = :chatbot_id');
            $delFile->execute(['file_id' => (int) $row['knowledge_file_id'], 'chatbot_id' => $chatbotId]);
        }

        return [
            'deleted' => true,
            'stored_filename' => !empty($row['stored_filename']) ? (string) $row['stored_filename'] : null,
        ];
    }
}
