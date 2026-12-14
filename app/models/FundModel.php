<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class FundModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getByName(string $name): int {
        $stmt = $this->db->prepare("SELECT fund_id FROM funds WHERE fund_name = ?");
        $stmt->execute([$name]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Fetch all active funds for dynamic dropdowns
     */
    public function getAll(): array {
        $stmt = $this->db->query("SELECT * FROM funds ORDER BY fund_name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
