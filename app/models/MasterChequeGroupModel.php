<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

class MasterChequeGroupModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getAll(): array {
        $stmt = $this->db->query("SELECT * FROM master_cheque_groups ORDER BY group_name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(string $name): bool {
        $stmt = $this->db->prepare("INSERT INTO master_cheque_groups (group_name) VALUES (?)");
        return $stmt->execute([trim(strtoupper($name))]);
    }

    public function update(int $id, string $name): bool {
        $stmt = $this->db->prepare("UPDATE master_cheque_groups SET group_name = ? WHERE group_id = ?");
        return $stmt->execute([trim(strtoupper($name)), $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM master_cheque_groups WHERE group_id = ?");
        return $stmt->execute([$id]);
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM master_cheque_groups WHERE group_id = ?");
        $stmt->execute([$id]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }
}