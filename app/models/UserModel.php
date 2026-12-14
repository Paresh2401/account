<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT user_id, username, role, is_active, created_at
             FROM users
             ORDER BY created_at DESC"
        );
        return $stmt->fetchAll();
    }

    public function create(string $username, string $password, string $role): bool
    {
        // 1. Hash Password
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // 2. Insert
        $stmt = $this->db->prepare(
            "INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)"
        );
        return $stmt->execute([$username, $hash, $role]);
    }

    public function toggleStatus(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE users
             SET is_active = IF(is_active=1,0,1)
             WHERE user_id = :id"
        );
        $stmt->execute([':id' => $id]);
    }

    public function updatePassword(int $userId, string $plainPassword): bool {
        
        // 1. Convert to Hash here (Internal)
        $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);

        // 2. Save to Database
        $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        return $stmt->execute([$newHash, $userId]);
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $user ?: null;
    }
}
