<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class HeadModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(): array
    {
        return $this->db->query(
            "SELECT * FROM heads ORDER BY head_id ASC"
        )->fetchAll();
    }

    public function getActive(): array
    {
        return $this->db->query(
            "SELECT * FROM heads WHERE is_active = 1 ORDER BY head_id ASC"
        )->fetchAll();
    }

    public function create(string $name): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO heads (head_name, is_active) VALUES (?, 1)"
        );
        $stmt->execute([$name]);
    }
	
	public function getById(int $headId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM heads WHERE head_id = ?");
        $stmt->execute([$headId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function toggle(int $headId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE heads
             SET is_active = IF(is_active=1,0,1)
             WHERE head_id = ?"
        );
        $stmt->execute([$headId]);
    }
}
