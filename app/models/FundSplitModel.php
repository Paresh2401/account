<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class FundSplitModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Delete old auto splits (safe re-generate)
     */
    public function deleteByCheque(int $chequeId): void
    {
        $stmt = $this->db->prepare(
            "DELETE FROM cheque_fund_split WHERE cheque_id = ?"
        );
        $stmt->execute([$chequeId]);
    }

    /**
     * Insert fund split row
     */
    public function create(
        int $chequeId,
        int $fundId,
        float $percentage,
        float $amount
    ): void {
        $stmt = $this->db->prepare(
            "INSERT INTO cheque_fund_split
             (cheque_id, fund_id, percentage, amount, created_at)
             VALUES (?, ?, ?, ?, NOW())"
        );

        $stmt->execute([
            $chequeId,
            $fundId,
            round($percentage, 2),
            round($amount, 0)
        ]);
    }
}
