<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class ChequeRuleModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Get ALL rules with optional filters
     */
    public function getAllWithFilters(?int $headId = null, ?int $detailId = null): array
    {
        $sql = "SELECT
                cr.*,
                h.head_name,
                hd.detail_name
             FROM cheque_rules cr
             JOIN heads h ON h.head_id = cr.head_id
             JOIN head_details hd ON hd.detail_id = cr.detail_id
             WHERE 1=1";
        
        $params = [];

        if ($headId) {
            $sql .= " AND cr.head_id = ?";
            $params[] = $headId;
        }

        if ($detailId) {
            $sql .= " AND cr.detail_id = ?";
            $params[] = $detailId;
        }

        $sql .= " ORDER BY h.head_name, cr.priority ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByHead(int $headId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                cr.rule_id, cr.head_id, cr.detail_id, cr.cheque_group,
                cr.generate_cheque, cr.combine_allowed, cr.amount_formula,
                cr.payee_id, cr.narration_template, cr.voucher_details, cr.fund_rule, cr.priority,
                hd.calculation_type
             FROM cheque_rules cr
             JOIN head_details hd ON hd.detail_id = cr.detail_id
             WHERE cr.head_id = ? AND cr.is_active = 1
             ORDER BY cr.priority ASC"
        );
        $stmt->execute([$headId]);
        return $stmt->fetchAll();
    }

    public function getById(int $ruleId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM cheque_rules WHERE rule_id = ?");
        $stmt->execute([$ruleId]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO cheque_rules
            (head_id, detail_id, cheque_group, generate_cheque, combine_allowed, amount_formula, payee_id, narration_template, voucher_details, fund_rule, priority, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['head_id'], $data['detail_id'], $data['cheque_group'], $data['generate_cheque'],
            $data['combine_allowed'], $data['amount_formula'], $data['payee_id'],
            $data['narration_template'], $data['voucher_details'], $data['fund_rule'], $data['priority'], $data['is_active']
        ]);
    }

    public function update(array $data): void
    {
        $stmt = $this->db->prepare(
            "UPDATE cheque_rules SET
                head_id = ?, detail_id = ?, cheque_group = ?, generate_cheque = ?,
                combine_allowed = ?, amount_formula = ?, payee_id = ?,
                narration_template = ?, voucher_details = ?, fund_rule = ?, priority = ?, is_active = ?, updated_at = NOW()
            WHERE rule_id = ?"
        );
        $stmt->execute([
            $data['head_id'], $data['detail_id'], $data['cheque_group'], $data['generate_cheque'],
            $data['combine_allowed'], $data['amount_formula'], $data['payee_id'], // CSV String
            $data['narration_template'], $data['voucher_details'], $data['fund_rule'], $data['priority'],
            $data['is_active'], $data['rule_id']
        ]);
    }

    public function toggle(int $ruleId): void
    {
        $stmt = $this->db->prepare("UPDATE cheque_rules SET is_active = IF(is_active=1,0,1) WHERE rule_id = ?");
        $stmt->execute([$ruleId]);
    }
}