<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class ChequeModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function deleteAutoByBill(int $billId): void
    {
        $stmt = $this->db->prepare("DELETE FROM cheques WHERE bill_id = ? AND is_auto = 1");
        $stmt->execute([$billId]);
    }

    public function create(array $data): void
    {
        // ADDED: cheque_description column
        $stmt = $this->db->prepare(
            "INSERT INTO cheques
            (bill_id, head_id, financial_year_id, cheque_group, bank_id, cheque_book_id, cheque_number, cheque_date, amount, payee_name, cheque_description, status, is_auto, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $data['bill_id'], $data['head_id'], $data['financial_year_id'], $data['cheque_group'],
            $data['bank_id'], $data['cheque_book_id'], $data['cheque_number'], $data['cheque_date'],
            $data['amount'], $data['payee_name'], 
            $data['cheque_description'] ?? '', // Added Description
            $data['status'], $data['is_auto']
        ]);
    }

    /**
     * Get the last inserted cheque (RESTORED - Required for Bill Store)
     */
    public function getLastInserted(): array
    {
        $id = (int)$this->db->lastInsertId();
        $stmt = $this->db->prepare("SELECT * FROM cheques WHERE cheque_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
    
    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("
            SELECT c.*, v.voucher_number, h.head_name 
            FROM cheques c 
            LEFT JOIN vouchers v ON c.cheque_id = v.cheque_id 
            LEFT JOIN heads h ON c.head_id = h.head_id 
            WHERE c.cheque_id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

public function getNextChequeId(array $currentCheque): ?int {
        // Find the next cheque by strictly ordering by Date -> Number -> ID
        $sql = "SELECT cheque_id FROM cheques 
                WHERE status != 'CANCELLED' 
                AND (
                    cheque_date > :date1 OR 
                    (cheque_date = :date2 AND CAST(cheque_number AS UNSIGNED) > :num1) OR 
                    (cheque_date = :date3 AND CAST(cheque_number AS UNSIGNED) = :num2 AND cheque_id > :id)
                )
                ORDER BY cheque_date ASC, CAST(cheque_number AS UNSIGNED) ASC, cheque_id ASC 
                LIMIT 1";
                
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'date1' => $currentCheque['cheque_date'],
            'date2' => $currentCheque['cheque_date'],
            'date3' => $currentCheque['cheque_date'],
            'num1'  => (int)$currentCheque['cheque_number'],
            'num2'  => (int)$currentCheque['cheque_number'],
            'id'    => $currentCheque['cheque_id']
        ]);
        
        $nextId = $stmt->fetchColumn();
        return $nextId ? (int)$nextId : null;
    }

    // Get Previous Cheque (Sorts backwards to find the one immediately before)
    public function getPrevChequeId(array $currentCheque): ?int {
        $sql = "SELECT cheque_id FROM cheques 
                WHERE status != 'CANCELLED' 
                AND (
                    cheque_date < :date1 OR 
                    (cheque_date = :date2 AND CAST(cheque_number AS UNSIGNED) < :num1) OR 
                    (cheque_date = :date3 AND CAST(cheque_number AS UNSIGNED) = :num2 AND cheque_id < :id)
                )
                ORDER BY cheque_date DESC, CAST(cheque_number AS UNSIGNED) DESC, cheque_id DESC 
                LIMIT 1";
                
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'date1' => $currentCheque['cheque_date'],
            'date2' => $currentCheque['cheque_date'],
            'date3' => $currentCheque['cheque_date'],
            'num1'  => (int)$currentCheque['cheque_number'],
            'num2'  => (int)$currentCheque['cheque_number'],
            'id'    => $currentCheque['cheque_id']
        ]);
        
        $prevId = $stmt->fetchColumn();
        return $prevId ? (int)$prevId : null;
    }

    // Move the Batch Select query here so the Controller doesn't access $db directly
    public function getChequesByMonth(string $month): array {
        $sql = "SELECT c.*, h.head_name 
                FROM cheques c 
                LEFT JOIN heads h ON c.head_id = h.head_id 
                WHERE c.status != 'CANCELLED' 
                AND DATE_FORMAT(c.cheque_date, '%Y-%m') = ? 
                ORDER BY c.cheque_date ASC, CAST(c.cheque_number AS UNSIGNED) ASC, c.cheque_id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$month]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByBill(int $billId): array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, b.bank_name, v.voucher_number, v.voucher_date, v.voucher_details
             FROM cheques c
             LEFT JOIN banks b ON c.bank_id = b.bank_id
             LEFT JOIN vouchers v ON v.cheque_id = c.cheque_id
             WHERE c.bill_id = ?"
        );
        $stmt->execute([$billId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * MAIN FETCH: Cheques + Bank Name + Voucher Details
     */
    public function getWithFilters(?int $billId = null, string $statusFilter = 'ACTIVE'): array
    {
        $sql = "SELECT 
                    c.*, 
                    b.bank_name, 
                    h.head_name,
                    v.voucher_id,
                    v.voucher_number,
                    v.voucher_date as v_date,
                    v.voucher_details as v_details
                FROM cheques c
                LEFT JOIN banks b ON b.bank_id = c.bank_id
                LEFT JOIN heads h ON c.head_id = h.head_id
                LEFT JOIN vouchers v ON v.cheque_id = c.cheque_id
                WHERE 1=1";

        $params = [];

        if ($billId) {
            $sql .= " AND c.bill_id = ?";
            $params[] = $billId;
        }

        if ($statusFilter === 'ACTIVE') {
            $sql .= " AND c.status IN ('PENDING', 'UNCLEARED')";
        } elseif ($statusFilter !== 'ALL') {
            $sql .= " AND c.status = ?";
            $params[] = $statusFilter;
        }

        $sql .= " ORDER BY c.cheque_date DESC, c.cheque_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateEditable(array $data): void
    {
        $stmt = $this->db->prepare(
            "UPDATE cheques SET
                bank_id = ?, cheque_book_id = ?, cheque_number = ?, cheque_date = ?,
                payee_name = ?, status = ?, clearance_date = ?, cheque_description = ?, updated_at = NOW()
            WHERE cheque_id = ?"
        );
        $stmt->execute([
            $data['bank_id'], $data['cheque_book_id'], $data['cheque_number'], $data['cheque_date'],
            $data['payee_name'], $data['status'], $data['clearance_date'], $data['description'], $data['cheque_id']
        ]);
    }

    public function updateStatus(int $chequeId, string $status, ?string $clearanceDate): void
    {
        $stmt = $this->db->prepare(
            "UPDATE cheques SET status = ?, clearance_date = ?, updated_at = NOW() WHERE cheque_id = ?"
        );
        $stmt->execute([$status, $clearanceDate, $chequeId]);
    }
	
	// Update the getAll function to accept Month and Year
    /**
     * GET ALL CHEQUES (Corrected to include Voucher Data)
     */
    /**
     * GET ALL CHEQUES (Sorted by Voucher Number for Bulk Assignment Page Load)
     */
    public function getAll(string $month = '', string $year = '', ?int $billId = null, string $status = 'ACTIVE', int $fyId = 0): array
    {
        $sql = "SELECT 
                    c.*, 
                    b.bank_name, 
                    h.head_name,
                    v.voucher_id,
                    v.voucher_number,
                    v.voucher_date as v_date,
                    v.voucher_details as v_details,
                    GROUP_CONCAT(DISTINCT hd.detail_name SEPARATOR ', ') as detail_names
                FROM cheques c
                LEFT JOIN banks b ON c.bank_id = b.bank_id
                LEFT JOIN heads h ON c.head_id = h.head_id
                LEFT JOIN vouchers v ON v.cheque_id = c.cheque_id
                
                -- NEW JOINS for Detail Name
                LEFT JOIN cheque_rules cr ON c.head_id = cr.head_id AND c.cheque_group = cr.cheque_group
                LEFT JOIN head_details hd ON cr.detail_id = hd.detail_id
                
                WHERE 1=1";

        $params = [];

        // 1. Month Filter
        if (!empty($month)) {
            $sql .= " AND MONTH(c.cheque_date) = ?";
            $params[] = $month;
        }

        // 2. Year Filter
        if (!empty($year)) {
            $sql .= " AND YEAR(c.cheque_date) = ?";
            $params[] = $year;
        }

        // 3. Bill Filter
        if (!empty($billId)) {
            $sql .= " AND c.bill_id = ?";
            $params[] = $billId;
        }

        // 4. Status Filter
        if ($status === 'ACTIVE') {
            $sql .= " AND c.status IN ('PENDING', 'UNCLEARED')";
        } elseif ($status !== 'ALL') {
            $sql .= " AND c.status = ?";
            $params[] = $status;
        }

        // 5. FY Filter
        if ($fyId > 0) {
            $sql .= " AND c.financial_year_id = ?";
            $params[] = $fyId;
        }

        $sql .= " GROUP BY c.cheque_id ";
        
        // CHANGED: Order dynamically by voucher number first, handling empty or non-numeric values gracefully
        $sql .= " ORDER BY 
                    CASE WHEN v.voucher_number IS NULL OR v.voucher_number = '' THEN 1 ELSE 0 END ASC,
                    CAST(NULLIF(v.voucher_number, '') AS UNSIGNED) ASC, 
                    c.cheque_date ASC, 
                    c.cheque_id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch Cheques by Payee Name and Date Range (For Payee Balance Sheet)
     */
    public function getByPayeeNameAndDateRange(string $payeeName, string $startDate, string $endDate): array
    {
        $sql = "SELECT 
                    c.*, 
                    b.bank_name,
                    v.voucher_number
                FROM cheques c
                LEFT JOIN banks b ON c.bank_id = b.bank_id
                LEFT JOIN vouchers v ON v.cheque_id = c.cheque_id
                WHERE c.payee_name = ? 
                  AND c.cheque_date BETWEEN ? AND ?
                ORDER BY c.cheque_date ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$payeeName, $startDate, $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch Cheques by Head Detail ID (mapped via Cheque Rules)
     */
    public function getByDetailAndDateRange(int $detailId, string $startDate, string $endDate): array
    {
        $sql = "SELECT 
                    c.*, 
                    b.bank_name,
                    v.voucher_number,
                    hd.detail_name,
                    h.head_name
                FROM cheques c
                -- Join Rules to link Cheque -> Detail
                JOIN cheque_rules cr ON c.head_id = cr.head_id AND c.cheque_group = cr.cheque_group
                JOIN head_details hd ON cr.detail_id = hd.detail_id
                JOIN heads h ON c.head_id = h.head_id
                
                LEFT JOIN banks b ON c.bank_id = b.bank_id
                LEFT JOIN vouchers v ON v.cheque_id = c.cheque_id
                
                WHERE cr.detail_id = ? 
                  AND c.cheque_date BETWEEN ? AND ?
                  AND c.status != 'CANCELLED'
                ORDER BY c.cheque_date ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$detailId, $startDate, $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * BULK ASSIGNMENT: Calculate smart starting sequences
     */
    public function getAutoFillData(string $fyStartDate, string $fyEndDate): array
    {
        // 1. Fetch Active Books sorted by sequence
        $stmtBooks = $this->db->query("SELECT * FROM cheque_books WHERE status = 'ACTIVE' ORDER BY cheque_from ASC");
        $books = $stmtBooks->fetchAll(PDO::FETCH_ASSOC);

        // 2. Find Next Voucher Number (For current Financial Year)
        $stmtV = $this->db->prepare("SELECT MAX(CAST(voucher_number AS UNSIGNED)) FROM vouchers WHERE voucher_date BETWEEN ? AND ?");
        $stmtV->execute([$fyStartDate, $fyEndDate]);
        $maxV = $stmtV->fetchColumn();
        $nextVoucher = $maxV ? (int)$maxV + 1 : 1; // Start at 1 for new FY
        
        // 3. Find Next Cheque Number (Global latest)
        $stmtC = $this->db->query("SELECT MAX(CAST(cheque_number AS UNSIGNED)) FROM cheques WHERE cheque_number REGEXP '^[0-9]+$'");
        $maxC = $stmtC->fetchColumn();
        $nextCheque = $maxC ? (int)$maxC + 1 : '';

        return [
            'books' => $books,
            'next_voucher' => $nextVoucher,
            'next_cheque' => $nextCheque
        ];
    }

    /**
     * BULK ASSIGNMENT: Update Cheques and Vouchers in a single transaction
     */
    /**
     * BULK ASSIGNMENT: Update Cheques and Vouchers in a single transaction
     * VALIDATION: Restricts duplicate voucher numbers within the same Financial Year
     */
    public function updateBulkChequesAndVouchers(array $items): void
    {
        if (!empty($items)) {
            // 1. Extract all cheque IDs being updated in this batch
            $chequeIds = array_map('intval', array_column($items, 'cheque_id'));
            $currentVoucherIds = array_filter(array_unique(array_map('intval', array_column($items, 'voucher_id'))));
            
            // 2. Fetch the corresponding financial_year_id for all cheques in this batch
            $placeholders = implode(',', array_fill(0, count($chequeIds), '?'));
            $stmtFy = $this->db->prepare(
                "SELECT cheque_id, financial_year_id FROM cheques WHERE cheque_id IN ($placeholders)"
            );
            $stmtFy->execute($chequeIds);
            $chequeFyMap = $stmtFy->fetchAll(PDO::FETCH_KEY_PAIR); // Map: [cheque_id => financial_year_id]

            // 3. Identify all distinct Financial Years involved in this update
            $fyIds = array_filter(array_unique(array_values($chequeFyMap)));

            if (!empty($fyIds)) {
                $fyPlaceholders = implode(',', array_fill(0, count($fyIds), '?'));
                
                // Fetch all existing voucher numbers currently in the DB for these specific Financial Years
                $sqlExisting = "SELECT v.voucher_number, c.financial_year_id, v.voucher_id 
                                FROM vouchers v
                                JOIN cheques c ON v.cheque_id = c.cheque_id
                                WHERE c.financial_year_id IN ($fyPlaceholders) 
                                  AND v.voucher_number IS NOT NULL 
                                  AND v.voucher_number != ''";
                                  
                $stmtExisting = $this->db->prepare($sqlExisting);
                $stmtExisting->execute(array_values($fyIds));
                $existingDbVouchers = $stmtExisting->fetchAll(PDO::FETCH_ASSOC);

                // 4. Build a tracking registry of voucher numbers categorized by Financial Year
                $trackedVouchers = []; // Structure: [$financial_year_id => [$voucher_number => $voucher_id]]

                // Populate with DB records, excluding the vouchers we are explicitly updating right now
                foreach ($existingDbVouchers as $dbV) {
                    if (!in_array((int)$dbV['voucher_id'], $currentVoucherIds, true)) {
                        $trackedVouchers[$dbV['financial_year_id']][$dbV['voucher_number']] = (int)$dbV['voucher_id'];
                    }
                }

                // 5. Cross-reference the incoming updates against our registry and each other
                foreach ($items as $item) {
                    $vNum = trim((string)($item['voucher_number'] ?? ''));
                    $cId  = (int)$item['cheque_id'];
                    $vId  = !empty($item['voucher_id']) ? (int)$item['voucher_id'] : null;
                    
                    // Grab the financial year linked to this cheque from our map
                    $fyId = $chequeFyMap[$cId] ?? null;

                    if ($vNum === '' || !$fyId) {
                        continue; // Skip validation for blank voucher fields
                    }

                    // Trigger an exception if the voucher number is already taken inside this financial year
                    if (isset($trackedVouchers[$fyId][$vNum])) {
                        throw new Exception("Validation Error: Voucher Number '{$vNum}' is already assigned within this Financial Year.");
                    }

                    // Dynamically register the voucher number to block duplicates inside the same batch array
                    $trackedVouchers[$fyId][$vNum] = $vId;
                }
            }
        }

        // 6. Validation Succeeded - Process updates within a database transaction
        try {
            $this->db->beginTransaction();

            $stmtCheque = $this->db->prepare(
                "UPDATE cheques 
                 SET cheque_number = ?, cheque_date = ?, payee_name = ?, cheque_description = ?, 
                     bank_id = ?, cheque_book_id = ?, status = ?, updated_at = NOW() 
                 WHERE cheque_id = ?"
            );
            $stmtVoucher = $this->db->prepare(
                "UPDATE vouchers 
                 SET voucher_number = ?, voucher_date = ?, voucher_details = ? 
                 WHERE voucher_id = ?"
            );

            foreach ($items as $item) {
                // Update Cheque record
                $stmtCheque->execute([
                    $item['cheque_number'] !== '' ? $item['cheque_number'] : null,
                    $item['date'] !== '' ? $item['date'] : null,
                    trim($item['payee_name'] ?? ''),
                    trim($item['cheque_description'] ?? ''),
                    !empty($item['bank_id']) ? (int)$item['bank_id'] : null,
                    !empty($item['cheque_book_id']) ? (int)$item['cheque_book_id'] : null,
                    $item['status'] ?? 'PENDING',
                    (int)$item['cheque_id']
                ]);

                // Update Voucher record if it exists
                if (!empty($item['voucher_id'])) {
                    $stmtVoucher->execute([
                        $item['voucher_number'] !== '' ? $item['voucher_number'] : null,
                        $item['date'] !== '' ? $item['date'] : null,
                        trim($item['voucher_details'] ?? ''),
                        (int)$item['voucher_id']
                    ]);
                }
            }

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}