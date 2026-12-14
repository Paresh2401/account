<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class ChequeGroupModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getActive(): array
    {
        return $this->db->query(
            "SELECT * FROM cheque_groups WHERE is_active = 1"
        )->fetchAll();
    }
}
