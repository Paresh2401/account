<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class BillModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(string $month = '', string $headId = '', int $fyId = 0): array
    {
        $sql = "SELECT b.*, h.head_name, fy.year_name,
                (SELECT SUM(amount) FROM cheques WHERE bill_id = b.bill_id AND status != 'CANCELLED') AS total_amount
                FROM bills b 
                LEFT JOIN heads h ON b.head_id = h.head_id 
                LEFT JOIN financial_years fy ON b.financial_year_id = fy.financial_year_id 
                WHERE 1=1";
                
        $params = [];

        if ($fyId > 0) {
            $sql .= " AND b.financial_year_id = ?";
            $params[] = $fyId;
        }
        
        if (!empty($month)) {
            $sql .= " AND DATE_FORMAT(b.bill_date, '%Y-%m') = ?";
            $params[] = $month;
        }
        
        if (!empty($headId)) {
            $sql .= " AND b.head_id = ?";
            $params[] = $headId;
        }

        $sql .= " ORDER BY CAST(b.bill_number AS UNSIGNED) DESC, b.bill_id DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createBill(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO bills (head_id, financial_year_id, bill_date, expense_month, description, bill_number, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$data['head_id'], $data['financial_year_id'], $data['bill_date'], $data['expense_month'], $data['description'], $data['bill_number'] ?? null, $data['status'], $data['created_by']]);
        return (int)$this->db->lastInsertId();
    }

    public function updateBill(int $billId, array $data): void
    {
        $stmt = $this->db->prepare("UPDATE bills SET bill_date = ?, expense_month = ?, description = ?, bill_number = ?, status = ?, updated_at = NOW() WHERE bill_id = ?");
        $stmt->execute([$data['bill_date'], $data['expense_month'], $data['description'], $data['bill_number'] ?? null, $data['status'], $billId]);
    }
    /**
     * CORE ACCOUNTING: Save the TOTALS to 'bill_amounts' (Used for Cheques/Reports)
     */
    public function saveBillAmounts(int $billId, array $amounts): void
    {
        $this->db->prepare("DELETE FROM bill_amounts WHERE bill_id = ?")->execute([$billId]);
        $stmt = $this->db->prepare("INSERT INTO bill_amounts (bill_id, detail_id, amount) VALUES (?, ?, ?)");
        foreach ($amounts as $detailId => $amount) {
            $stmt->execute([$billId, (int)$detailId, round((float)$amount, 2)]);
        }
    }

    /**
     * SUB-BILL BREAKDOWN: Save the detailed split (Bill A/B)
     */
    public function saveSubInvoices(int $billId, array $subBills): void
    {
        // 1. Clear old sub-data
        // (Cascading delete in SQL will remove amounts when we delete the invoice header)
        $this->db->prepare("DELETE FROM bill_sub_invoices WHERE bill_id = ?")->execute([$billId]);

        if (empty($subBills)) return;

        $invoiceStmt = $this->db->prepare("INSERT INTO bill_sub_invoices (bill_id, name) VALUES (?, ?)");
        $amountStmt  = $this->db->prepare("INSERT INTO bill_sub_invoice_amounts (sub_id, detail_id, amount) VALUES (?, ?, ?)");

        foreach ($subBills as $sb) {
            // Save Header (e.g., "Bill A")
            $invoiceStmt->execute([$billId, $sb['name']]);
            $subId = $this->db->lastInsertId();

            // Save Amounts (e.g., Basic=100, DA=50)
            if (!empty($sb['amounts'])) {
                foreach ($sb['amounts'] as $detailId => $amt) {
                    if ((float)$amt != 0) {
                        $amountStmt->execute([$subId, $detailId, (float)$amt]);
                    }
                }
            }
        }
    }

    /**
     * FETCH BREAKDOWN: Returns structure for the UI Matrix
     */
    public function getSubInvoices(int $billId): array
    {
        // 1. Get Columns (Bill A, Bill B)
        $stmt = $this->db->prepare("SELECT * FROM bill_sub_invoices WHERE bill_id = ? ORDER BY sub_id ASC");
        $stmt->execute([$billId]);
        $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Get Data Points
        foreach ($invoices as &$inv) {
            $stmtAmt = $this->db->prepare("SELECT detail_id, amount FROM bill_sub_invoice_amounts WHERE sub_id = ?");
            $stmtAmt->execute([$inv['sub_id']]);
            // Convert to map: [detail_id => amount]
            $inv['amounts'] = $stmtAmt->fetchAll(PDO::FETCH_KEY_PAIR);
        }

        return $invoices;
    }

    // ... [Keep delete, deleteAutoCheques, getBillById, getBillAmounts] ...
    public function deleteAutoCheques(int $billId): void {
        $this->db->prepare("DELETE FROM vouchers WHERE cheque_id IN (SELECT cheque_id FROM cheques WHERE bill_id = ? AND is_auto = 1)")->execute([$billId]);
        $this->db->prepare("DELETE FROM cheque_fund_split WHERE cheque_id IN (SELECT cheque_id FROM cheques WHERE bill_id = ? AND is_auto = 1)")->execute([$billId]);
        $this->db->prepare("DELETE FROM cheques WHERE bill_id = ? AND is_auto = 1")->execute([$billId]);
    }

    public function getNextBillNumber(int $fyId): string {
        $stmt = $this->db->prepare("SELECT bill_number FROM bills WHERE financial_year_id = ? AND bill_number IS NOT NULL AND bill_number != '' ORDER BY bill_id DESC LIMIT 1");
        $stmt->execute([$fyId]);
        $lastBill = $stmt->fetchColumn();
        
        if (!$lastBill) return '1';
        
        // Extract the last number. If "6-10", extract "10" and add 1
        if (preg_match('/(\d+)$/', (string)$lastBill, $matches)) {
            $lastNum = (int)$matches[1];
            return (string)($lastNum + 1);
        }
        return '1';
    }

    public function getBillById(int $billId): ?array {
        $stmt = $this->db->prepare("SELECT b.*, h.head_name, fy.year_name FROM bills b LEFT JOIN heads h ON b.head_id = h.head_id LEFT JOIN financial_years fy ON b.financial_year_id = fy.financial_year_id WHERE b.bill_id = ?");
        $stmt->execute([$billId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getBillAmounts(int $billId): array {
        $stmt = $this->db->prepare("SELECT ba.detail_id, ba.amount, hd.detail_name, hd.detail_type FROM bill_amounts ba JOIN head_details hd ON ba.detail_id = hd.detail_id WHERE ba.bill_id = ?");
        $stmt->execute([$billId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $billId): void {
        $this->db->prepare("DELETE FROM vouchers WHERE cheque_id IN (SELECT cheque_id FROM cheques WHERE bill_id = ?)")->execute([$billId]);
        $this->db->prepare("DELETE FROM cheque_fund_split WHERE cheque_id IN (SELECT cheque_id FROM cheques WHERE bill_id = ?)")->execute([$billId]);
        $this->db->prepare("DELETE FROM cheques WHERE bill_id = ?")->execute([$billId]);
        $this->db->prepare("DELETE FROM bill_amounts WHERE bill_id = ?")->execute([$billId]);
        $this->db->prepare("DELETE FROM bill_sub_invoices WHERE bill_id = ?")->execute([$billId]); // Delete Sub-bills
        $this->db->prepare("DELETE FROM bills WHERE bill_id = ?")->execute([$billId]);
    }
}