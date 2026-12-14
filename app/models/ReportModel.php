<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class ReportModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getBillsForRegister(array $filters): array {
        $sql = "SELECT b.*, h.head_name, fy.year_name,
                (SELECT SUM(amount) FROM bill_sub_invoice_amounts bsa 
                 JOIN bill_sub_invoices bsi ON bsa.sub_id = bsi.sub_id 
                 WHERE bsi.bill_id = b.bill_id) AS total_amount
                 FROM bills b
                JOIN heads h ON b.head_id = h.head_id
                JOIN financial_years fy ON b.financial_year_id = fy.financial_year_id
                WHERE 1 = 1";

        $params = [];

        if (!empty($filters['month'])) {
            $sql .= " AND DATE_FORMAT(b.bill_date, '%Y-%m') = ?";
            $params[] = $filters['month'];
        }
        if (!empty($filters['head_id'])) {
            $sql .= " AND b.head_id = ?";
            $params[] = $filters['head_id'];
        }
        
        // Orders by the numerical value of the bill number
        $sql .= " ORDER BY CAST(b.bill_number AS UNSIGNED) DESC, b.bill_id DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Fetch deep data for printing a specific list of Bill IDs
    public function getPrintData(array $billIds): array {
        if (empty($billIds)) return [];

        $inQuery = implode(',', array_fill(0, count($billIds), '?'));
        
        // 1. Get Bills
        $sql = "SELECT b.*, h.head_name FROM bills b JOIN heads h ON b.head_id = h.head_id WHERE b.bill_id IN ($inQuery)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($billIds);
        $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];

        foreach ($bills as $bill) {
            $bId = $bill['bill_id'];
            
            // 2. Get Cheques
            $cStmt = $this->db->prepare("SELECT c.*, b.bank_name, v.voucher_number FROM cheques c LEFT JOIN banks b ON c.bank_id = b.bank_id LEFT JOIN vouchers v ON c.cheque_id = v.cheque_id WHERE c.bill_id = ?");
            $cStmt->execute([$bId]);
            $cheques = $cStmt->fetchAll(PDO::FETCH_ASSOC);

            // 3. Get Columns (Sorted by Order No)
            $hdStmt = $this->db->prepare("SELECT DISTINCT hd.detail_id, hd.detail_name FROM bill_sub_invoice_amounts ba JOIN bill_sub_invoices bsi ON ba.sub_id = bsi.sub_id JOIN head_details hd ON ba.detail_id = hd.detail_id WHERE bsi.bill_id = ? AND (hd.show_in_bill_register = 1 OR hd.show_in_bill_register IS NULL) ORDER BY hd.order_no ASC, hd.detail_id ASC");
            $hdStmt->execute([$bId]);
            $columns = $hdStmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($columns)) {
                $hdStmt = $this->db->prepare("SELECT hd.detail_id, hd.detail_name FROM bill_amounts ba JOIN head_details hd ON ba.detail_id = hd.detail_id WHERE ba.bill_id = ? AND (hd.show_in_bill_register = 1 OR hd.show_in_bill_register IS NULL) ORDER BY hd.order_no ASC, hd.detail_id ASC");
                $hdStmt->execute([$bId]);
                $columns = $hdStmt->fetchAll(PDO::FETCH_ASSOC);
            }

            // 4. Sub Bills
            $subStmt = $this->db->prepare("SELECT * FROM bill_sub_invoices WHERE bill_id = ?");
            $subStmt->execute([$bId]);
            $subBills = $subStmt->fetchAll(PDO::FETCH_ASSOC);

            // 5. Matrix
            $matrix = [];
            if (!empty($subBills)) {
                foreach($subBills as $sb) {
                    $aStmt = $this->db->prepare("SELECT detail_id, amount FROM bill_sub_invoice_amounts WHERE sub_id = ?");
                    $aStmt->execute([$sb['sub_id']]);
                    $matrix[$sb['sub_id']] = $aStmt->fetchAll(PDO::FETCH_KEY_PAIR);
                }
            } else {
                $aStmt = $this->db->prepare("SELECT detail_id, amount FROM bill_amounts WHERE bill_id = ?");
                $aStmt->execute([$bId]);
                $matrix['main'] = $aStmt->fetchAll(PDO::FETCH_KEY_PAIR);
            }

            // 6. Totals
            $tStmt = $this->db->prepare("SELECT detail_id, amount FROM bill_amounts WHERE bill_id = ?");
            $tStmt->execute([$bId]);
            $totalAmounts = $tStmt->fetchAll(PDO::FETCH_KEY_PAIR);

            $result[] = [
                'bill' => $bill,
                'cheques' => $cheques,
                'columns' => $columns,
                'sub_bills' => $subBills,
                'matrix' => $matrix,
                'totals' => $totalAmounts
            ];
        }

        return $result;
    }

    //cheque register part start
    public function getChequeRegisterData(string $month): array {
        // 1. Get Cheques for the selected Month
        $sql = "SELECT c.*,
                        v.voucher_number,
                        h.head_name,
                        b.expense_month,
                       b.description as bill_desc
                FROM cheques c
                LEFT JOIN vouchers v ON c.cheque_id = v.cheque_id
                LEFT JOIN bills b ON c.bill_id = b.bill_id
                LEFT JOIN heads h ON c.head_id = h.head_id
                WHERE DATE_FORMAT(c.cheque_date, '%Y-%m') = ?
                ORDER BY CAST(NULLIF(c.cheque_number, '') AS UNSIGNED) ASC, c.cheque_date ASC, c.cheque_id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$month]);
        $cheques = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Attach Fund Splits to each Cheque
        foreach ($cheques as &$chk) {
            // Initialize Columns
            $chk['gov_80'] = 0;
            $chk['corp_20'] = 0;
            $chk['gov_100'] = 0;
            $chk['corp_100'] = 0;
            $chk['lic_amount'] = 0; // NEW: Initialize LIC
            $chk['other'] = 0; // Residual

            // If cancelled, zero out the amount to maintain sequence but discard value
            if ($chk['status'] === 'CANCELLED') {
                $chk['amount'] = 0;
                $chk['payee_name'] .= ' (CANCELLED)';
                continue; // Skip calculating splits
            }

            $sStmt = $this->db->prepare("SELECT * FROM cheque_fund_split WHERE cheque_id = ?");
            $sStmt->execute([$chk['cheque_id']]);
            $splits = $sStmt->fetchAll(PDO::FETCH_ASSOC);

            $splitTotal = 0;

            foreach ($splits as $split) {
                $amt = (float)$split['amount'];
                $fundId = (int)$split['fund_id'];
                $pct = (float)$split['percentage'];
                
                $splitTotal += $amt;

                // LOGIC: Fund 1 = Govt, Fund 2 = Corp, Fund 3 = LIC
                if ($fundId === 1) { 
                    // Government
                    if ($pct >= 100) { $chk['gov_100'] += $amt; }
                    else { $chk['gov_80'] += $amt; }
                } 
                elseif ($fundId === 2) { 
                    // Corporation
                    if ($pct >= 100) { $chk['corp_100'] += $amt; }
                    else { $chk['corp_20'] += $amt; }
                }
                elseif ($fundId === 3) {
                    // LIC (New Fund)
                    $chk['lic_amount'] += $amt;
                }
                else {
                    // Unknown funds go to other
                    $chk['other'] += $amt; 
                }
            }
            
            // Calculate any rounding difference into 'Other'
            // Total Cheque Amount - Total Splits Calculated
            $diff = (float)$chk['amount'] - $splitTotal;
            if (abs($diff) > 0.01) { 
                $chk['other'] += $diff; 
            }
        }

        return $cheques;
    }

    //voucher report start
    public function getVouchers(array $filters): array {
        $sql = "SELECT v.*, c.payee_name, h.head_name 
                FROM vouchers v
                JOIN cheques c ON v.cheque_id = c.cheque_id
                JOIN heads h ON v.head_id = h.head_id
                WHERE 1=1";

        $params = [];

        // Filter by Month
        if (!empty($filters['month'])) {
            $sql .= " AND DATE_FORMAT(v.voucher_date, '%Y-%m') = ?";
            $params[] = $filters['month'];
        }

        // Filter by Head
        if (!empty($filters['head_id'])) {
            $sql .= " AND v.head_id = ?";
            $params[] = $filters['head_id'];
        }

        // Search (Voucher No or Payee)
        if (!empty($filters['search'])) {
            $sql .= " AND (v.voucher_number LIKE ? OR c.payee_name LIKE ?)";
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= " ORDER BY CAST(NULLIF(v.voucher_number, '') AS UNSIGNED) ASC, v.voucher_date ASC, v.voucher_id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function getVoucherPrintData(int $voucherId): ?array {
        // 1. Fetch Voucher + Cheque + Bill Info
        $sql = "SELECT 
                    v.*,
                    c.cheque_number, c.payee_name, c.cheque_group,
                    b.bill_id, b.description as bill_desc, b.bill_date, b.expense_month,
                    h.head_name
                FROM vouchers v
                JOIN cheques c ON v.cheque_id = c.cheque_id
                JOIN bills b ON c.bill_id = b.bill_id
                JOIN heads h ON v.head_id = h.head_id
                WHERE v.voucher_id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$voucherId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) return null;

        // 2. Fetch Sub-bills
        // FIX: We MUST fetch sub_id to later fetch the detailed amounts array
        $subSql = "SELECT 
                       bsi.sub_id, 
                       bsi.name, 
                       COALESCE(SUM(bsia.amount), 0) as calculated_amount
                   FROM bill_sub_invoices bsi
                   JOIN bill_sub_invoice_amounts bsia ON bsi.sub_id = bsia.sub_id
                   JOIN head_details hd ON bsia.detail_id = hd.detail_id
                   WHERE bsi.bill_id = ? 
                   AND hd.cheque_group = ? 
                   GROUP BY bsi.sub_id
                   HAVING calculated_amount > 0";
                   
        $subStmt = $this->db->prepare($subSql);
        $subStmt->execute([$data['bill_id'], $data['cheque_group']]);
        $subBills = $subStmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Fallback: If no sub-bills found via Group logic, check if any exist at all
        if (empty($subBills) && !empty($data['bill_id'])) {
             $subStmt = $this->db->prepare("SELECT sub_id, name, 0 as calculated_amount FROM bill_sub_invoices WHERE bill_id = ?");
             $subStmt->execute([$data['bill_id']]);
             $subBills = $subStmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // 4. FIX: Populate 'amounts' array for each sub-bill
        // The View needs this to run the CPF Formula (e.g. amounts[12])
        foreach ($subBills as &$sb) {
            if (!isset($sb['sub_id'])) {
                $sb['amounts'] = [];
                continue;
            }
            $amtStmt = $this->db->prepare("SELECT detail_id, amount FROM bill_sub_invoice_amounts WHERE sub_id = ?");
            $amtStmt->execute([$sb['sub_id']]);
            $sb['amounts'] = $amtStmt->fetchAll(PDO::FETCH_KEY_PAIR);
        }

        $data['sub_bills'] = $subBills;

        return $data;
    }
}