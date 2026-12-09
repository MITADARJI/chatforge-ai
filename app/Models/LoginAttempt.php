<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class LoginAttempt
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function recentFailedCount(string $email, string $ipAddress, int $windowMinutes = 15): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM login_attempts
             WHERE email = :email
               AND ip_address = :ip
               AND is_successful = 0
               AND attempted_at >= (NOW() - INTERVAL :mins MINUTE)'
        );
        $stmt->bindValue(':email', strtolower(trim($email)), PDO::PARAM_STR);
        $stmt->bindValue(':ip', $ipAddress, PDO::PARAM_STR);
        $stmt->bindValue(':mins', max(1, $windowMinutes), PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function record(string $email, string $ipAddress, bool $successful): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO login_attempts (email, ip_address, is_successful)
             VALUES (:email, :ip, :ok)'
        );
        $stmt->execute([
            'email' => strtolower(trim($email)),
            'ip' => $ipAddress,
            'ok' => $successful ? 1 : 0,
        ]);
    }

    public function clearFailed(string $email, string $ipAddress): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip AND is_successful = 0'
        );
        $stmt->execute([
            'email' => strtolower(trim($email)),
            'ip' => $ipAddress,
        ]);
    }
}
