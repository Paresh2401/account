<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/PayeeModel.php';
require_once __DIR__ . '/../models/FinancialYearModel.php';
require_once __DIR__ . '/../models/ChequeModel.php';

class PayeeReportController
{
    public function index(): void
    {
        Auth::check();
        
        // Fetch Payees for Dropdown
        $payeeModel = new PayeeModel();
        $payees = $payeeModel->getAll();

        // Fetch Financial Years
        $fyModel = new FinancialYearModel();
        $years = $fyModel->getAll();

        require __DIR__ . '/../views/reports/payee_balance_sheet/index.php';
    }

    public function generate(): void
    {
        Auth::check();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/reports/payee-balance-sheet');
            exit;
        }

        $payeeId = (int)$_POST['payee_id'];
        $fyId    = (int)$_POST['financial_year_id'];

        // 1. Get Payee Details
        $payeeModel = new PayeeModel();
        $payee = $payeeModel->getById($payeeId);
        if (!$payee) {
            die("Invalid Payee Selected");
        }

        // 2. Get Financial Year Dates
        $fyModel = new FinancialYearModel();
        $fy = $fyModel->getById($fyId);
        if (!$fy) {
            die("Invalid Financial Year Selected");
        }

        // 3. Fetch Transactions (Cheques)
        $chequeModel = new ChequeModel();
        $transactions = $chequeModel->getByPayeeNameAndDateRange(
            $payee['name'], 
            $fy['start_date'], 
            $fy['end_date']
        );

        // 4. Calculate Total
        $totalAmount = 0;
        foreach ($transactions as $t) {
            $totalAmount += (float)$t['amount'];
        }

        // 5. Load Print View
        require __DIR__ . '/../views/reports/payee_balance_sheet/print.php';
    }
}