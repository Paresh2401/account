<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class FinancialYearModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Get the single currently ACTIVE financial year
     */
    public function getActive(): array
    {
        $stmt = $this->db->query(
            "SELECT * FROM financial_years WHERE status = 'ACTIVE' LIMIT 1"
        );
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get ALL years for management list
     */
    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT * FROM financial_years ORDER BY start_date DESC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Toggle Status (ACTIVE <-> CLOSED)
     * Note: If activating, it's best practice to close others, 
     * but per your request, this is a simple toggle.
     */
    public function toggle(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE financial_years 
             SET status = IF(status = 'ACTIVE', 'CLOSED', 'ACTIVE'),
                 updated_at = NOW()
             WHERE financial_year_id = ?"
        );
        $stmt->execute([$id]);
    }
	
	public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM financial_years WHERE financial_year_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Validation check used by Controllers
     */
    public function isActive(int $id): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM financial_years 
             WHERE financial_year_id = ? AND status = 'ACTIVE'"
        );
        $stmt->execute([$id]);
        return (bool)$stmt->fetchColumn();
    }
}