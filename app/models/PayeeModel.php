<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class PayeeModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM payees ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActive(): array
    {
        $stmt = $this->db->query("SELECT * FROM payees WHERE is_active = 1 ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM payees WHERE payee_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Fetch multiple names based on CSV IDs (e.g., "1,2,5")
     */
    public function getNamesByIds(string $ids): array
    {
        if (empty($ids)) return [];
        
        // Sanitize IDs
        $idArray = explode(',', $ids);
        $idArray = array_map('intval', $idArray);
        $inQuery = implode(',', array_fill(0, count($idArray), '?'));

        $stmt = $this->db->prepare("SELECT name FROM payees WHERE payee_id IN ($inQuery) ORDER BY FIELD(payee_id, " . implode(',', $idArray) . ")");
        $stmt->execute($idArray);
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO payees (name, description, bank_name, ifsc_code, branch, account_number, is_active, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        return $stmt->execute([
            trim($data['name']),
            trim($data['description'] ?? ''),
            trim($data['bank_name'] ?? ''),
            trim($data['ifsc_code'] ?? ''),
            trim($data['branch'] ?? ''),
            trim($data['account_number'] ?? ''),
            isset($data['is_active']) ? 1 : 0
        ]);
    }

    public function update(array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE payees SET 
                name = ?, description = ?, bank_name = ?, ifsc_code = ?, 
                branch = ?, account_number = ?, is_active = ?, updated_at = NOW() 
             WHERE payee_id = ?"
        );
        return $stmt->execute([
            trim($data['name']),
            trim($data['description'] ?? ''),
            trim($data['bank_name'] ?? ''),
            trim($data['ifsc_code'] ?? ''),
            trim($data['branch'] ?? ''),
            trim($data['account_number'] ?? ''),
            isset($data['is_active']) ? 1 : 0,
            $data['payee_id']
        ]);
    }

    public function toggle(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE payees SET is_active = IF(is_active=1, 0, 1) WHERE payee_id = ?");
        $stmt->execute([$id]);
    }
}