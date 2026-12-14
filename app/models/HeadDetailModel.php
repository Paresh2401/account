<?php
/**
 * Developer Note
 * Page Name: HeadDetailModel.php
 * Folder: acc/app/models/
 */
require_once __DIR__ . '/../config/database.php';

class HeadDetailModel
{
    private $db;

    public function __construct($db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Fetch all head details (Restored original logic)
     */
    public function getAll() {
        $stmt = $this->db->query("SELECT d.*, h.head_name FROM head_details d LEFT JOIN heads h ON d.head_id = h.head_id ORDER BY d.order_no ASC, d.detail_id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch a specific head detail by ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM head_details WHERE detail_id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Create a new head detail
     */
    public function create($data) {
        $stmt = $this->db->prepare("
            INSERT INTO head_details (head_id, detail_name, calculation_rule, order_no, status) 
            VALUES (:head_id, :detail_name, :calculation_rule, :order_no, :status)
        ");
        return $stmt->execute([
            'head_id' => $data['head_id'] ?? null,
            'detail_name' => $data['detail_name'] ?? '',
            'calculation_rule' => $data['calculation_rule'] ?? null,
            'order_no' => $data['order_no'] ?? 0,
            'status' => $data['status'] ?? 1
        ]);
    }
	
	 public function getAllActive()
    {
        $stmt = $this->db->prepare("SELECT * FROM head_details WHERE is_active = 1 ORDER BY head_id ASC, order_no ASC, detail_id ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveByHead($headId)
    {
        $stmt = $this->db->prepare("SELECT * FROM head_details WHERE head_id = :head_id AND is_active = 1 ORDER BY order_no ASC, detail_id ASC");
        $stmt->execute(['head_id' => $headId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
	
	public function createFull(array $data) {
        $sql = "INSERT INTO head_details 
                (head_id, detail_name, is_active, detail_type, cheque_group, calculation_type, order_no, calculation_rule, show_in_bill_register) 
                VALUES 
                (:head_id, :detail_name, :is_active, :detail_type, :cheque_group, :calculation_type, :order_no, :calculation_rule, :show_in_bill_register)";
        
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute([
            'head_id'          => $data['head_id'],
            'detail_name'      => $data['detail_name'],
            'is_active'        => $data['is_active'] ?? 1,
            'detail_type'      => $data['detail_type'] ?? 'INCOME',
            'cheque_group'     => $data['cheque_group'] ?? '',
            'calculation_type' => $data['calculation_type'] ?? 'MANUAL',
            'order_no'         => $data['order_no'] ?? 999,
            'calculation_rule' => $data['calculation_rule'] ?? null,
            'show_in_bill_register' => $data['show_in_bill_register'] ?? 1
        ]);
    }

    /**
     * Update an existing head detail
     */
    public function update($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE head_details 
            SET head_id = :head_id, 
                detail_name = :detail_name, 
                detail_type = :detail_type,
                cheque_group = :cheque_group,
                calculation_type = :calculation_type,
                calculation_rule = :calculation_rule,
                is_active = :is_active,
                show_in_bill_register = :show_in_bill_register
            WHERE detail_id = :id
        ");
        return $stmt->execute([
            'head_id' => $data['head_id'],
            'detail_name' => $data['detail_name'],
            'detail_type' => $data['detail_type'] ?? 'INCOME',
            'cheque_group' => $data['cheque_group'] ?? '',
            'calculation_type' => $data['calculation_type'] ?? 'MANUAL',
            'calculation_rule' => $data['calculation_rule'] ?? null,
            'is_active' => $data['is_active'] ?? 1,
            'show_in_bill_register' => $data['show_in_bill_register'] ?? 1,
            'id' => $id
        ]);
    }

    /**
     * Delete a head detail
     */
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM head_details WHERE detail_id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * RESTORED: Toggle Status for Head Detail
     */
    public function toggleStatus($id, $status) {
        $stmt = $this->db->prepare("UPDATE head_details SET status = :status WHERE detail_id = :id");
        return $stmt->execute(['status' => $status, 'id' => $id]);
    }

    /**
     * Requirement 1: SQL-level ordering fix.
     * Strictly ordered by order_no ASC, then detail_id ASC.
     */
    public function getDetailsByHead($headId) {
        $stmt = $this->db->prepare("
            SELECT * FROM head_details 
            WHERE head_id = :head_id 
            ORDER BY order_no ASC, detail_id ASC
        ");
        $stmt->execute(['head_id' => $headId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Requirement 3: Transaction-safe bulk ordering update.
     */
    public function updateBulkOrder($orderMappings) {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("UPDATE head_details SET order_no = :order_no WHERE detail_id = :detail_id");
            
            foreach ($orderMappings as $mapping) {
                $stmt->execute([
                    'order_no' => (int)$mapping['order_no'],
                    'detail_id' => (int)$mapping['detail_id']
                ]);
            }
            
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Order Update Failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Requirement 4: Optimized hierarchical fetch in a single query
     */
    public function getAllHeadsWithDetailsHierarchical() {
        $stmt = $this->db->query("
            SELECT h.head_id, h.head_name, d.detail_id, d.detail_name, d.order_no 
            FROM heads h 
            LEFT JOIN head_details d ON h.head_id = d.head_id 
            ORDER BY h.head_name ASC, d.order_no ASC, d.detail_id ASC
        ");
        
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $hierarchy = [];
        
        foreach ($results as $row) {
            $hId = $row['head_id'];
            if (!isset($hierarchy[$hId])) {
                $hierarchy[$hId] = [
                    'head_id' => $hId,
                    'head_name' => $row['head_name'],
                    'details' => []
                ];
            }
            if (!empty($row['detail_id'])) {
                $hierarchy[$hId]['details'][] = [
                    'detail_id' => $row['detail_id'],
                    'detail_name' => $row['detail_name'],
                    'order_no' => $row['order_no']
                ];
            }
        }
        return array_values($hierarchy);
    }
}