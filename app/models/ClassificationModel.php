<?php
/**
 * Developer Note
 * Page Name: ClassificationModel.php
 * Folder: app/models/
 */

require_once __DIR__ . '/../config/database.php';

class ClassificationModel {
    private $db;

    public function __construct($db = null) {
        $this->db = $db ?? Database::getConnection();
    }

    // --- CRUD for Classification Documents ---
    
    public function getAll() {
        $stmt = $this->db->query("SELECT * FROM classification_documents ORDER BY order_no ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM classification_documents WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($name, $description = '') {
        $stmt = $this->db->prepare("INSERT INTO classification_documents (name, description) VALUES (:name, :description)");
        return $stmt->execute(['name' => $name, 'description' => $description]);
    }

    // --- Mapping Logic (Adding Heads/Details) ---

    public function getMappedItems($documentId) {
        $stmt = $this->db->prepare("
            SELECT cdh.*, h.head_name, hd.detail_name 
            FROM classification_document_heads cdh
            LEFT JOIN heads h ON cdh.head_id = h.head_id
            LEFT JOIN head_details hd ON cdh.head_detail_id = hd.detail_id
            WHERE cdh.classification_document_id = :doc_id
            ORDER BY cdh.display_order ASC, cdh.id ASC
        ");
        
        $stmt->execute(['doc_id' => $documentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addMapping($docId, $headId, $detailId = null) {
        $checkSql = "SELECT count(*) FROM classification_document_heads 
                     WHERE classification_document_id = :doc_id AND head_id = :hid";
        $params = ['doc_id' => $docId, 'hid' => $headId];

        if ($detailId) {
            $checkSql .= " AND head_detail_id = :did";
            $params['did'] = $detailId;
        } else {
            $checkSql .= " AND head_detail_id IS NULL";
        }

        $stmt = $this->db->prepare($checkSql);
        $stmt->execute($params);
        if ($stmt->fetchColumn() > 0) {
            return false;
        }

        $insSql = "INSERT INTO classification_document_heads (classification_document_id, head_id, head_detail_id) VALUES (:doc_id, :hid, :did)";
        $stmt = $this->db->prepare($insSql);
        return $stmt->execute(['doc_id' => $docId, 'hid' => $headId, 'did' => $detailId]);
    }

    public function removeMapping($itemId) {
        $stmt = $this->db->prepare("DELETE FROM classification_document_heads WHERE id = :id");
        return $stmt->execute(['id' => $itemId]);
    }

    // --- Report Logic ---

    /**
     * Requirement: Monthly Classification Output
     */
    public function getMonthlyClassificationReport($documentId, $month, $year) {
        // 1. Fetch exact mapped items to guarantee column presence and correct sorting
        $mappedItems = $this->getMappedItems($documentId);
        $columns = [];
        foreach ($mappedItems as $item) {
            $colName = !empty($item['custom_name']) ? $item['custom_name'] : (!empty($item['detail_name']) ? $item['detail_name'] : $item['head_name']);
            if (!in_array($colName, $columns)) {
                $columns[] = $colName;
            }
        }

        // 2. Query actual data
        $stmt = $this->db->prepare("
            SELECT 
                b.bill_id,
                b.bill_date AS date,
                (SELECT GROUP_CONCAT(DISTINCT v.voucher_number SEPARATOR ', ') 
                 FROM vouchers v 
                 JOIN cheques c ON v.cheque_id = c.cheque_id 
                 WHERE c.bill_id = b.bill_id AND v.voucher_number IS NOT NULL AND v.voucher_number != '') AS voucher_no,
                COALESCE(cdh.custom_name, hd.detail_name, h.head_name) AS classification_column,
                SUM(ba.amount) AS total_amount
            FROM bills b
            JOIN bill_amounts ba ON b.bill_id = ba.bill_id
            LEFT JOIN head_details hd ON ba.detail_id = hd.detail_id
            LEFT JOIN heads h ON b.head_id = h.head_id
            JOIN classification_document_heads cdh 
                ON (
                    ( (cdh.head_detail_id IS NULL OR cdh.head_detail_id = '') AND cdh.head_id = b.head_id )
                    OR 
                    ( cdh.head_detail_id IS NOT NULL AND cdh.head_detail_id != '' AND FIND_IN_SET(ba.detail_id, REPLACE(REPLACE(cdh.head_detail_id, ' ', ''), '+', ',')) > 0 )
                )
            WHERE cdh.classification_document_id = :doc_id
              AND MONTH(b.bill_date) = :month
              AND YEAR(b.bill_date) = :year
            GROUP BY b.bill_id, date, classification_column
            ORDER BY date ASC, b.bill_id ASC
        ");
        
        $stmt->execute(['doc_id' => $documentId, 'month' => $month, 'year' => $year]);
        $rawData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $matrix = [];
        
        foreach ($rawData as $row) {
            $rawVoucherStr = (string)($row['voucher_no'] ?? ''); 
            $voucherNoStr = '-';
            
            if (trim($rawVoucherStr) !== '') {
                $vouchers = array_unique(array_filter(array_map('trim', explode(',', $rawVoucherStr))));
                
                $numericVouchers = [];
                $stringVouchers = [];
                
                // Separate numeric and non-numeric vouchers
                foreach ($vouchers as $v) {
                    if (is_numeric($v)) {
                        $numericVouchers[] = (int)$v;
                    } else {
                        $stringVouchers[] = $v;
                    }
                }
                
                sort($numericVouchers, SORT_NUMERIC);
                $ranges = [];
                $length = count($numericVouchers);
                
                // Convert continuous numbers into ranges
                for ($i = 0; $i < $length; $i++) {
                    $start = $numericVouchers[$i];
                    while ($i + 1 < $length && $numericVouchers[$i + 1] - $numericVouchers[$i] == 1) {
                        $i++;
                    }
                    $end = $numericVouchers[$i];
                    if ($start == $end) {
                        $ranges[] = $start;
                    } else {
                        $ranges[] = $start . ' થી ' . $end;
                    }
                }
                
                // Merge ranges back with any string-based vouchers (like "A-1")
                $finalVouchers = array_merge($ranges, $stringVouchers);
                $voucherNoStr = implode(', ', $finalVouchers);
            }
            
            $billId = $row['bill_id'];
            // Using ONLY bill_id for the row key guarantees 1 row = 1 bill
            $rowKey = 'bill_' . $billId; 
            
            $colName = $row['classification_column'];
            $amount = (float)$row['total_amount'];
            
            if (!isset($matrix[$rowKey])) {
                $matrix[$rowKey] = [
                    'date' => $row['date'],
                    'voucher_no' => $voucherNoStr,
                    'row_total' => 0
                ];
                // Initialize all mapped columns to 0.00
                foreach ($columns as $c) {
                    $matrix[$rowKey][$c] = 0.00;
                }
            }
            
            if (in_array($colName, $columns)) {
                $matrix[$rowKey][$colName] += $amount;
                $matrix[$rowKey]['row_total'] += $amount;
            }
        }
        
        // Remove bill rows where the total sum of the mapped columns is 0
        $matrix = array_filter($matrix, function($row) {
            return $row['row_total'] != 0;
        });
        
        // 3. Fallback for completely empty months so the user can still print
        if (empty($matrix)) {
            $blankRow = [
                'date' => date('Y-m-d', mktime(0, 0, 0, $month, 1, $year)),
                'voucher_no' => '-',
                'row_total' => 0.00
            ];
            foreach ($columns as $c) {
                $blankRow[$c] = 0.00;
            }
            $matrix[] = $blankRow;
        }
        
        return [
            'columns' => $columns,
            'data' => array_values($matrix)
        ];
    }

    /**
     * Requirement: Yearly (Financial Year) Classification Output
     */
    public function getYearlyClassificationReport($documentId, $financialYearId) {
        $stmt = $this->db->prepare("
            SELECT 
                MONTH(b.bill_date) as month_num,
                YEAR(b.bill_date) as year_num,
                COALESCE(cdh.custom_name, hd.detail_name, h.head_name) AS classification_column,
                MIN(cdh.display_order) AS col_order,
                SUM(ba.amount) AS total_amount
            FROM bills b
            JOIN bill_amounts ba ON b.bill_id = ba.bill_id
            LEFT JOIN head_details hd ON ba.detail_id = hd.detail_id
            LEFT JOIN heads h ON b.head_id = h.head_id
            JOIN classification_document_heads cdh 
                ON (
                    ( (cdh.head_detail_id IS NULL OR cdh.head_detail_id = '') AND cdh.head_id = b.head_id )
                    OR 
                    ( cdh.head_detail_id IS NOT NULL AND cdh.head_detail_id != '' AND FIND_IN_SET(ba.detail_id, REPLACE(REPLACE(cdh.head_detail_id, ' ', ''), '+', ',')) > 0 )
                )
            WHERE cdh.classification_document_id = :doc_id
              AND b.financial_year_id = :fy_id
            GROUP BY year_num, month_num, classification_column
            ORDER BY year_num ASC, month_num ASC
        ");
        
        $stmt->execute([
            'doc_id' => $documentId,
            'fy_id' => $financialYearId
        ]);
        
        $rawData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $matrix = [];
        $columns = [];
        $colOrderMap = []; // Properly initialize array
        
        foreach ($rawData as $row) {
            $monthName = date('F', mktime(0, 0, 0, $row['month_num'], 10)) . ' - ' . $row['year_num'];
            $rowKey = $row['year_num'] . str_pad((string)$row['month_num'], 2, '0', STR_PAD_LEFT);
            $colName = $row['classification_column'];
            $colOrderMap[$colName] = (int)($row['col_order'] ?? 0);
            $amount = (float)$row['total_amount'];
            
            if (!isset($matrix[$rowKey])) {
                $matrix[$rowKey] = [
                    'display_month' => $monthName,
                    'row_total' => 0
                ];
            }
            
            $matrix[$rowKey][$colName] = $amount;
            $matrix[$rowKey]['row_total'] += $amount;
            
            if (!in_array($colName, $columns)) {
                $columns[] = $colName;
            }
        }
        
        usort($columns, function($a, $b) use ($colOrderMap) {
            return $colOrderMap[$a] <=> $colOrderMap[$b];
        });
        ksort($matrix); // Ensure correct chronological order
        
        return [
            'columns' => $columns,
            'data' => array_values($matrix)
        ];
    }

    public function getCustomClassificationReport($documentId, $fromMonth, $fromYear, $toMonth, $toYear) {
        $mappedItems = $this->getMappedItems($documentId);
        $columns = [];
        foreach ($mappedItems as $item) {
            $colName = !empty($item['custom_name']) ? $item['custom_name'] : (!empty($item['detail_name']) ? $item['detail_name'] : $item['head_name']);
            if (!in_array($colName, $columns)) {
                $columns[] = $colName;
            }
        }

        $startDate = date('Y-m-d', mktime(0, 0, 0, $fromMonth, 1, $fromYear));
        $endDate = date('Y-m-t', mktime(0, 0, 0, $toMonth, 1, $toYear));

        $stmt = $this->db->prepare("
            SELECT 
                MONTH(b.bill_date) as month_num,
                YEAR(b.bill_date) as year_num,
                COALESCE(cdh.custom_name, hd.detail_name, h.head_name) AS classification_column,
                SUM(ba.amount) AS total_amount
            FROM bills b
            JOIN bill_amounts ba ON b.bill_id = ba.bill_id
            LEFT JOIN head_details hd ON ba.detail_id = hd.detail_id
            LEFT JOIN heads h ON b.head_id = h.head_id
            JOIN classification_document_heads cdh 
                ON (
                    ( (cdh.head_detail_id IS NULL OR cdh.head_detail_id = '') AND cdh.head_id = b.head_id )
                    OR 
                    ( cdh.head_detail_id IS NOT NULL AND cdh.head_detail_id != '' AND FIND_IN_SET(ba.detail_id, REPLACE(REPLACE(cdh.head_detail_id, ' ', ''), '+', ',')) > 0 )
                )
            WHERE cdh.classification_document_id = :doc_id
              AND b.bill_date >= :start_date 
              AND b.bill_date <= :end_date
            GROUP BY year_num, month_num, classification_column
            ORDER BY year_num ASC, month_num ASC
        ");
        
        $stmt->execute(['doc_id' => $documentId, 'start_date' => $startDate, 'end_date' => $endDate]);
        $rawData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $matrix = [];
        
        foreach ($rawData as $row) {
            $monthName = date('F', mktime(0, 0, 0, $row['month_num'], 10)) . ' - ' . $row['year_num'];
            $rowKey = $row['year_num'] . str_pad((string)$row['month_num'], 2, '0', STR_PAD_LEFT);
            $colName = $row['classification_column'];
            $amount = (float)$row['total_amount'];
            
            if (!isset($matrix[$rowKey])) {
                $matrix[$rowKey] = [
                    'display_month' => $monthName,
                    'row_total' => 0
                ];
                foreach ($columns as $c) {
                    $matrix[$rowKey][$c] = 0.00;
                }
            }
            
            if (in_array($colName, $columns)) {
                $matrix[$rowKey][$colName] += $amount;
                $matrix[$rowKey]['row_total'] += $amount;
            }
        }
        
        ksort($matrix);
        
        if (empty($matrix)) {
            $blankRow = [
                'display_month' => 'No Data',
                'row_total' => 0.00
            ];
            foreach ($columns as $c) {
                $blankRow[$c] = 0.00;
            }
            $matrix[] = $blankRow;
        }
        
        return [
            'columns' => $columns,
            'data' => array_values($matrix)
        ];
    }
}