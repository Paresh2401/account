<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

class DashboardModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getStats(int $fyId): array {
        $currentMonth = date('Y-m');

        return [
            'bills'    => $this->getBillStats($fyId, $currentMonth),
            'pending'  => $this->getChequeStats('PENDING', $fyId, $currentMonth),
            'cleared'  => $this->getChequeStats('CLEARED', $fyId, $currentMonth),
            'vouchers' => $this->getVoucherStats($fyId, $currentMonth)
        ];
    }

    private function getBillStats(int $fyId, string $month): array {
        $sql = "SELECT 
                COUNT(*) as total, 
                SUM(CASE WHEN DATE_FORMAT(bill_date, '%Y-%m') = ? THEN 1 ELSE 0 END) as month 
                FROM bills WHERE financial_year_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$month, $fyId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getChequeStats(string $type, int $fyId, string $month): array {
        if ($type === 'CLEARED') {
            $sql = "SELECT COUNT(*) as total, SUM(CASE WHEN DATE_FORMAT(clearance_date, '%Y-%m') = ? THEN 1 ELSE 0 END) as month FROM cheques WHERE financial_year_id = ? AND status = 'CLEARED'";
        } else {
            // Pending excludes UNCLEARED and CANCELLED, ensuring accurate issued expenditure
            $sql = "SELECT COUNT(*) as total, SUM(CASE WHEN DATE_FORMAT(cheque_date, '%Y-%m') = ? THEN 1 ELSE 0 END) as month FROM cheques WHERE financial_year_id = ? AND status = 'PENDING'";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$month, $fyId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getVoucherStats(int $fyId, string $month): array {
        $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN DATE_FORMAT(voucher_date, '%Y-%m') = ? THEN 1 ELSE 0 END) as month
                FROM vouchers WHERE financial_year_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$month, $fyId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // --- CHARTS DATA ---

    public function getMonthlyExpense(int $fyId): array {
        $sql = "SELECT 
                    DATE_FORMAT(cheque_date, '%b %Y') as month_label, 
                    SUM(amount) as total 
                FROM cheques 
                WHERE financial_year_id = ?
                AND status NOT IN ('UNCLEARED', 'CANCELLED')
                GROUP BY DATE_FORMAT(cheque_date, '%Y-%m')
                ORDER BY cheque_date ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$fyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getHeadWiseExpense(int $fyId): array {
        $sql = "SELECT 
                    h.head_name, 
                    SUM(c.amount) as total 
                FROM cheques c
                JOIN heads h ON c.head_id = h.head_id
                WHERE c.financial_year_id = ?
                AND c.status NOT IN ('UNCLEARED', 'CANCELLED')
                GROUP BY h.head_id
                ORDER BY total DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$fyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}