<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/HeadDetailModel.php';
require_once __DIR__ . '/../models/FinancialYearModel.php';
require_once __DIR__ . '/../models/ChequeModel.php';

class HeadDetailReportController
{
    public function index(): void
    {
        Auth::check();
        
        // 1. Fetch Financial Years
        $fyModel = new FinancialYearModel();
        $years = $fyModel->getAll();

        require_once __DIR__ . '/../models/HeadModel.php';
        
        // 2. Fetch Heads (For 1st Dropdown)
        $headModel = new HeadModel();
        $heads = $headModel->getAll();

        // 3. Fetch Only Details that exist in Cheque Rules (For 2nd Dropdown)
        $db = Database::getConnection();
        // Added JOIN with cheque_rules and DISTINCT to avoid duplicates
        $stmt = $db->query("SELECT DISTINCT hd.detail_id, hd.detail_name, hd.head_id 
                            FROM head_details hd 
                            JOIN cheque_rules cr ON hd.detail_id = cr.detail_id
                            WHERE hd.is_active = 1
                            ORDER BY hd.detail_name ASC");
        $allDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);

        require __DIR__ . '/../views/reports/head_detail_wise_ledger/index.php';
    }

    public function generate(): void
    {
        Auth::check();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/reports/detail-wise-ledger');
            exit;
        }

        $detailId = (int)$_POST['detail_id'];
        $fyId     = (int)$_POST['financial_year_id'];

        // 1. Get Detail Info
        $detailModel = new HeadDetailModel();
        $detail = $detailModel->getById($detailId);
        if (!$detail) {
            die("Invalid Head Detail Selected");
        }

        // 2. NEW: Get Head Info (To show Head Name even if no transactions exist)
        require_once __DIR__ . '/../models/HeadModel.php';
        $headModel = new HeadModel();
        $head = $headModel->getById((int)$detail['head_id']);

        // 3. Get Financial Year
        $fyModel = new FinancialYearModel();
        $fy = $fyModel->getById($fyId);
        if (!$fy) {
            die("Invalid Financial Year Selected");
        }

        // 4. Fetch Transactions
        $chequeModel = new ChequeModel();
        $transactions = $chequeModel->getByDetailAndDateRange(
            $detailId, 
            $fy['start_date'], 
            $fy['end_date']
        );

        // 5. Load Print View
        require __DIR__ . '/../views/reports/head_detail_wise_ledger/print.php';
    }
}