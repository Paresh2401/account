<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class VoucherModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function deleteAutoByCheque(int $chequeId): void
    {
        $stmt = $this->db->prepare(
            "DELETE FROM vouchers WHERE cheque_id = ?"
        );
        $stmt->execute([$chequeId]);
    }

    public function create(array $data): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO vouchers
            (
                voucher_number,
                cheque_id,
                head_id,
                financial_year_id,
                voucher_date,
                voucher_amount,
                voucher_details,
                created_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
        );

        $stmt->execute([
            $data['voucher_number'],
            $data['cheque_id'],
            $data['head_id'],
            $data['financial_year_id'],
            $data['voucher_date'],
            $data['voucher_amount'],
            $data['voucher_details']
        ]);
    }

    public function getByCheque(int $chequeId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM vouchers WHERE cheque_id = ?"
        );
        $stmt->execute([$chequeId]);
        return $stmt->fetch() ?: null;
    }

    public function getById(int $voucherId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM vouchers WHERE voucher_id = ?"
        );
        $stmt->execute([$voucherId]);
        return $stmt->fetch() ?: null;
    }

    public function updateManual(array $data): void
    {
        $stmt = $this->db->prepare(
            "UPDATE vouchers SET
                voucher_number = ?,
                voucher_date = ?,
                voucher_details = ?,
                updated_at = NOW()
            WHERE voucher_id = ?"
        );

        $stmt->execute([
            $data['voucher_number'],
            $data['voucher_date'],
            $data['voucher_details'],
            $data['voucher_id']
        ]);
    }
	
	public function getNextNumber(int $financialYearId): int
    {
        // Fetch the highest number for this FY. CAST ensures 10 > 2 (numeric sort).
        // If no vouchers exist, it returns 0, so next is 1.
        $stmt = $this->db->prepare(
            "SELECT MAX(CAST(voucher_number AS UNSIGNED)) as max_num 
             FROM vouchers 
             WHERE financial_year_id = ?"
        );
        $stmt->execute([$financialYearId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $max = $result['max_num'] ?? 0;
        return (int)$max + 1;
    }

}
