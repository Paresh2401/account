<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class BankModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getDefault(): array {
        $stmt = Database::getConnection()->query(
            "SELECT bank_id FROM banks ORDER BY bank_id ASC LIMIT 1"
        );
        return $stmt->fetch();
    }

    /**
     * Get all banks
     */
    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT *
             FROM banks
             ORDER BY bank_name ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get single bank by ID
     */
    public function getById(int $bankId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM banks WHERE bank_id = ?"
        );
        $stmt->execute([$bankId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }



    public function create(array $data): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO banks
            (bank_name, branch, account_number, ifsc_code)
            VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['bank_name'],
            $data['branch'],
            $data['account_number'],
            $data['ifsc_code']
        ]);
    }

    public function update(array $data): void
    {
        $stmt = $this->db->prepare(
            "UPDATE banks SET
                bank_name = ?,
                branch = ?,
                account_number = ?,
                ifsc_code = ?,
                updated_at = NOW()
             WHERE bank_id = ?"
        );
        $stmt->execute([
            $data['bank_name'],
            $data['branch'],
            $data['account_number'],
            $data['ifsc_code'],
            $data['bank_id']
        ]);
    }

}
