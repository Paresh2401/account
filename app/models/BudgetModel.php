<?php
/**
 * Developer Note
 * Page Name: BudgetModel.php
 * Folder: app/models/
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class BudgetModel {
    private $db;

    public function __construct($db = null) {
        $this->db = $db ?? Database::getConnection();
    }

    // --- Master Budget CRUD ---
    public function getAll() {
        $stmt = $this->db->query("SELECT * FROM budgets ORDER BY id DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM budgets WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($title, $targetYear, $currYear, $prevYear) {
        $stmt = $this->db->prepare("INSERT INTO budgets (title, target_year, curr_year, prev_year) VALUES (:title, :ty, :cy, :py)");
        $stmt->execute(['title' => $title, 'ty' => $targetYear, 'cy' => $currYear, 'py' => $prevYear]);
        return $this->db->lastInsertId();
    }

    // --- Budget Heads CRUD ---
    public function getHeads($budgetId) {
        $stmt = $this->db->prepare("SELECT * FROM budget_heads WHERE budget_id = :id ORDER BY order_no ASC, id ASC");
        $stmt->execute(['id' => $budgetId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addHead($budgetId, $headName, $d1, $d2, $d3, $orderNo = 0) {
        $stmt = $this->db->prepare("INSERT INTO budget_heads (budget_id, head_name, detail_1, detail_2, detail_3, order_no) VALUES (:b_id, :hn, :d1, :d2, :d3, :ord)");
        $stmt->execute([
            'b_id' => $budgetId, 'hn' => $headName,
            'd1' => $d1, 'd2' => $d2, 'd3' => $d3, 'ord' => $orderNo
        ]);
        return $this->db->lastInsertId();
    }

    // --- Budget Items CRUD ---
    public function addItem($headId, $itemName, $orderNo = 0) {
        $stmt = $this->db->prepare("INSERT INTO budget_items (budget_head_id, item_name, order_no) VALUES (:h_id, :name, :ord)");
        $stmt->execute(['h_id' => $headId, 'name' => $itemName, 'ord' => $orderNo]);
        return $this->db->lastInsertId();
    }

    public function addItemMapping($itemId, $headId, $detailId = null) {
        $stmt = $this->db->prepare("INSERT INTO budget_item_mappings (budget_item_id, head_id, detail_id) VALUES (:item_id, :head_id, :detail_id)");
        return $stmt->execute(['item_id' => $itemId, 'head_id' => $headId, 'detail_id' => $detailId]);
    }

    public function getItems($headId) {
        $stmt = $this->db->prepare("SELECT * FROM budget_items WHERE budget_head_id = :id ORDER BY order_no ASC, id ASC");
        $stmt->execute(['id' => $headId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateItem($itemId, $c1, $c2, $c3, $col4Percent, $col4Amount, $col5Percent, $col5Amount) {
        $stmt = $this->db->prepare("UPDATE budget_items SET col1_amount = :c1, col2_amount = :c2, col3_amount = :c3, col4_percent = :c4p, col4_amount = :c4a, col5_percent = :c5p, col5_amount = :c5a WHERE id = :id");
        return $stmt->execute([
            'c1' => $c1, 'c2' => $c2, 'c3' => $c3,
            'c4p' => $col4Percent, 'c4a' => $col4Amount,
            'c5p' => $col5Percent, 'c5a' => $col5Amount,
            'id' => $itemId
        ]);
    }

    // --- Live Actuals Calculation ---
    public function getYearDates($yearStr, $fourMonthsOnly = false) {
        $parts = explode('-', $yearStr);
        if (count($parts) != 2) return null;
        $startYear = (int)$parts[0];
        if ($startYear < 100) $startYear += 2000; 
        
        $startDate = $startYear . '-04-01';
        $endDate = $fourMonthsOnly ? ($startYear . '-07-31') : (($startYear + 1) . '-03-31');
        return ['start' => $startDate, 'end' => $endDate];
    }

    // Sums actuals directly from bills/bill_amounts based on the direct head/detail mapping
    public function getActualAmount($budgetItemId, $startDate, $endDate) {
        $stmt = $this->db->prepare("
            SELECT SUM(ba.amount) AS total_amount
            FROM bills b
            JOIN bill_amounts ba ON b.bill_id = ba.bill_id
            WHERE b.bill_date >= :start_date AND b.bill_date <= :end_date
              AND EXISTS (
                  SELECT 1 FROM budget_item_mappings bim
                  WHERE bim.budget_item_id = :item_id
                    AND bim.head_id = b.head_id
                    AND (bim.detail_id IS NULL OR bim.detail_id = ba.detail_id)
              )
        ");
        $stmt->execute([
            'item_id' => $budgetItemId,
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
        return (float)$stmt->fetchColumn();
    }

    // --- Edit/Update Methods ---
    public function updateHead($id, $headName, $d1, $d2, $d3, $orderNo) {
        $stmt = $this->db->prepare("UPDATE budget_heads SET head_name = :hn, detail_1 = :d1, detail_2 = :d2, detail_3 = :d3, order_no = :ord WHERE id = :id");
        return $stmt->execute(['hn' => $headName, 'd1' => $d1, 'd2' => $d2, 'd3' => $d3, 'ord' => $orderNo, 'id' => $id]);
    }

    public function updateItemName($id, $itemName, $orderNo) {
        $stmt = $this->db->prepare("UPDATE budget_items SET item_name = :name, order_no = :ord WHERE id = :id");
        return $stmt->execute(['name' => $itemName, 'ord' => $orderNo, 'id' => $id]);
    }

    public function clearItemMappings($itemId) {
        $stmt = $this->db->prepare("DELETE FROM budget_item_mappings WHERE budget_item_id = :id");
        return $stmt->execute(['id' => $itemId]);
    }

    public function getItemMappings($itemId) {
        $stmt = $this->db->prepare("SELECT head_id, detail_id FROM budget_item_mappings WHERE budget_item_id = :id");
        $stmt->execute(['id' => $itemId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}