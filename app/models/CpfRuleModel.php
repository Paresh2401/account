<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class CpfRuleModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getActiveRule(string $date): ?array
    {
        // Finds the rule where the date falls between effective_from and effective_to
        // If effective_to is NULL, it means "Until Forever"
        $sql = "SELECT * FROM cpf_rules 
                WHERE effective_from <= ? 
                AND (effective_to IS NULL OR effective_to >= ?) 
                ORDER BY effective_from DESC 
                LIMIT 1";
                
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$date, $date]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(array $data): void
    {
        $stmt = $this->db->prepare("INSERT INTO cpf_rules (employee_percent, government_percent, effective_from, effective_to) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $data['employee_percent'],
            $data['government_percent'],
            $data['effective_from'],
            $data['effective_to'] ?? null
        ]);
    }
}